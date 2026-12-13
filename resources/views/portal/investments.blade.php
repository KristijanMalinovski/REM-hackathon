@extends('layout')
@section('title', __('invest.title').' · REM INVEST')
@section('own-messages', '1')
@section('content')
@php
    $status = $plan?->status ?? 'draft';
    $editable = (bool) $plan?->isEditable();
    $posted = old('percent'); // keep what the investor typed if the server rejected it
    $rows = $plan ? $categories->map(function ($c) use ($plan, $posted) {
        $saved = $plan->allocations->firstWhere('category_id', $c->id);
        $percent = (int) ($posted !== null ? ($posted[$c->id] ?? 0) : ($saved?->percent ?? 0));
        // While editable only open projects can be chosen; a locked plan shows what was saved.
        $projects = $plan->isEditable() ? $c->openProjects : ($saved?->projects->map->project ?? collect());

        return (object) ['category' => $c, 'percent' => $percent, 'colour' => $c->id % 6,
            'projects' => $projects->map(function ($p) use ($saved, $posted, $percent, $projects) {
                $own = $posted !== null ? (int) old("project.$p->id", 0) : (int) ($saved?->projects->firstWhere('project_id', $p->id)?->percent ?? 0);
                if ($own === 0 && $projects->count() === 1) {
                    $own = $percent; // a category with one project: the project takes all of it
                }

                return (object) ['model' => $p, 'percent' => $own];
            })];
    }) : collect();
    $total = $rows->sum('percent');
    $mismatch = $editable && $rows->contains(fn ($r) => $r->percent > 0 && $r->projects->isNotEmpty() && $r->projects->sum('percent') !== $r->percent);
    $date = fn ($d) => $d?->translatedFormat('j M Y') ?? '—';
    $pct = fn ($v) => number_format((float) $v, 1, ',', '.').'%';
    $contact = lurl('contact');
@endphp
<div class="inv">
  <header class="inv-head">
    <div class="context">
      <p class="eyebrow crumb">{{ __('invest.crumb') }}</p><p class="eyebrow mobile-crumb">{{ __('invest.portal') }}</p>
      <span class="tag">{{ __('invest.demo') }}</span>
    </div>
    <h1>{{ __('invest.title') }}</h1>
    <p>{{ __('invest.subtitle.'.$status) }}</p>
  </header>

  @if (! $plan)
    <section class="notice" role="status">
      <x-portal.icon name="info"/>
      <div><b>{{ __('invest.no_plan.0') }}</b><p>{{ __('invest.no_plan.1') }}</p><a class="outline" href="{{ $contact }}">{{ __('invest.contact') }}</a></div>
    </section>
  @else
    <section class="agreement">
      <div>
        <p class="eyebrow muted">{{ __('invest.committed') }}</p>
        <p class="capital">{{ eur($plan->capital) }} <span title="{{ __('invest.readonly') }}"><x-portal.icon name="lock"/><span class="sr-only">{{ __('invest.readonly') }}</span></span></p>
        <p class="signed">{{ __('invest.signed', ['date' => $date($plan->agreement_signed_at)]) }}</p>
      </div>
      <div class="workflow">
        <span @class(['tag', 'status', $status])><x-portal.icon :name="['draft' => 'info', 'submitted' => 'clock', 'changes_requested' => 'info', 'confirmed' => 'lock'][$status]"/>{{ __('invest.status.'.$status) }}</span>
        <ol class="steps" aria-label="{{ __('invest.progress') }}">
          @php($step = ['draft' => 0, 'changes_requested' => 0, 'submitted' => 1, 'confirmed' => 2][$status])
          @foreach (['draft', 'submitted', 'confirmed'] as $i => $name)
            <li @if ($i === $step) aria-current="step" @endif><span aria-hidden="true">{{ $i === $step ? '●' : sprintf('%02d', $i + 1) }}</span> {{ __('invest.status.'.$name) }}</li>
          @endforeach
        </ol>
      </div>
    </section>

    @if (session('ok'))<p class="notice good" role="status"><x-portal.icon name="check"/><span>{{ session('ok') }}</span></p>@endif
    @if ($errors->any())<p class="notice bad" role="alert"><x-portal.icon name="info"/><span>{{ $errors->first() }}</span></p>@endif

    @if ($status === 'submitted')
      <div class="notice gold"><x-portal.icon name="clock"/><div><b>{{ __('invest.pending.0') }}</b><p>{{ __('invest.pending.1', ['date' => $date($plan->submitted_at)]) }}</p></div></div>
    @elseif ($status === 'changes_requested')
      <div class="notice gold"><x-portal.icon name="info"/><div><b>{{ __('invest.changes.0') }}</b><p>{{ __('invest.changes.1', ['date' => $date($plan->review_note_at)]) }}</p><p class="note">{{ $plan->review_note }}</p></div></div>
    @elseif ($status === 'confirmed')
      <div class="notice good"><x-portal.icon name="lock"/><div><b>{{ __('invest.confirmed.0', ['date' => $date($plan->confirmed_at)]) }}</b><p>{{ __('invest.confirmed.1') }}</p></div></div>
    @endif

    @if ($editable)
      @php($kind = $total > 100 ? 'over' : ($total < 100 ? 'under' : 'mismatch'))
      <div class="notice bad" id="check" role="status" @if ($total === 0 || ($total === 100 && ! $mismatch)) hidden @endif>
        <x-portal.icon name="info"/>
        <div><b data-title>{{ __("invest.$kind.0", ['percent' => abs(100 - $total)]) }}</b><p data-text>{{ __("invest.$kind.1", ['percent' => abs(100 - $total)]) }}</p></div>
      </div>

      <form method="post" action="/portal/investments" id="plan" data-capital="{{ $plan->capital }}"
            data-text="{{ json_encode(['bar' => __('invest.bar'), 'under' => __('invest.under'), 'over' => __('invest.over'), 'mismatch' => __('invest.mismatch'),
                'assigned' => __('invest.assigned'), 'saving' => __('invest.saving'), 'dialog' => __('invest.dialog.total')]) }}">
        @csrf
        <div class="workspace">
          <section class="editor">
            <p class="eyebrow">{{ __('invest.allocation') }}</p>
            <h2>{{ __('invest.categories') }}</h2>
            <p class="muted">{{ __('invest.categories_hint') }}</p>
            <div class="cats">
              @foreach ($rows as $row)
                @php($c = $row->category)
                <article @class(['cat', 'on' => $row->percent > 0]) data-cat="{{ $c->id }}">
                  <div class="cat-head">
                    <label><input type="checkbox" class="pick" @checked($row->percent > 0)><span>{{ $c->t('name') }}</span></label>
                    <button type="button" class="fold" aria-expanded="true" aria-label="{{ __('invest.toggle') }}"><x-portal.icon name="down"/></button>
                  </div>
                  <p class="hist">{{ $pct($c->historical_return) }}  ·  {{ __('invest.historical') }}</p>
                  <div class="controls">
                    <output data-eur>{{ eur($plan->amount($row->percent)) }}</output>
                    <span class="pct"><input type="number" name="percent[{{ $c->id }}]" class="num" min="0" max="100" step="5" value="{{ $row->percent }}" inputmode="numeric" aria-label="{{ __('invest.percent_of', ['name' => $c->t('name')]) }}">%</span>
                  </div>
                  <input type="range" min="0" max="100" step="5" value="{{ $row->percent }}" style="--v:{{ $row->percent }}" aria-label="{{ __('invest.percent_of', ['name' => $c->t('name')]) }}">
                  <p class="limits"><span>0%</span><span>{{ __('invest.steps') }}</span><span>100%</span></p>
                  <div class="cat-body">
                    @if ($row->projects->isEmpty())
                      <p class="propose"><x-portal.icon name="info"/>{{ __('invest.propose') }}</p>
                    @else
                      <p class="eyebrow muted">{{ __('invest.projects_title') }}</p>
                      @foreach ($row->projects as $item)
                        @php($p = $item->model)
                        <div class="proj" data-project="{{ $p->id }}">
                          <div class="proj-head">
                            @if ($p->image_url)<img src="{{ $p->image_url }}" alt="" width="64" height="52" loading="lazy">@else<span class="nophoto"><x-portal.icon name="projects"/></span>@endif
                            <div><b>{{ $p->name }}</b><small>{{ $p->location }}</small><strong>{{ __('invest.target', ['value' => $pct($p->return_pct)]) }}</strong></div>
                          </div>
                          <p class="proj-progress"><span>{{ __('invest.project_progress') }}</span><b>{{ $p->progress }}%</b></p>
                          <progress max="100" value="{{ $p->progress }}" aria-label="{{ __('invest.project_progress') }}"></progress>
                          <div class="controls">
                            <output data-eur>{{ eur($plan->amount($item->percent)) }}</output>
                            <span class="pct"><input type="number" name="project[{{ $p->id }}]" class="num" min="0" max="100" step="5" value="{{ $item->percent }}" inputmode="numeric" aria-label="{{ __('invest.percent_of', ['name' => $p->name]) }}">%</span>
                          </div>
                        </div>
                      @endforeach
                      <p class="assigned" hidden></p>
                    @endif
                  </div>
                </article>
              @endforeach
            </div>
          </section>
          @include('portal._summary')
        </div>
        <p class="funds"><x-portal.icon name="info"/>{{ __('invest.no_funds') }}</p>

        <div class="totalbar">
          <div class="totals" aria-live="polite">
            <b id="allocated">{{ __('invest.bar.allocated', ['percent' => $total, 'amount' => eur($plan->amount($total))]) }}</b>
            <span id="remaining" @class(['ok' => $total === 100, 'bad' => $total !== 100 && $total > 0])>{{ __($total > 100 ? 'invest.bar.over' : 'invest.bar.remaining', ['percent' => abs(100 - $total), 'amount' => eur($plan->amount(abs(100 - $total)))]) }}</span>
          </div>
          <div class="actions">
            <button type="submit" name="action" value="draft" class="outline">{{ __('invest.save') }}</button>
            <button type="submit" name="action" value="submit" class="primary" id="submit" @disabled($total !== 100 || $mismatch)>{{ __('invest.submit') }}<x-portal.icon name="arrow"/></button>
          </div>
        </div>

        <dialog id="confirm" aria-labelledby="confirm-title">
          <span class="tag gold"><x-portal.icon name="lock"/>{{ __('invest.dialog.eyebrow') }}</span>
          <h2 id="confirm-title">{{ __('invest.dialog.title') }}</h2>
          <p>{{ __('invest.dialog.text') }}</p>
          <p class="dialog-total"></p>
          <div class="actions">
            <button type="button" class="outline" data-close>{{ __('invest.dialog.cancel') }}</button>
            <button type="submit" name="action" value="submit" class="primary">{{ __('invest.submit') }}</button>
          </div>
        </dialog>
      </form>
    @else
      @include('portal._summary', ['wide' => true])
      @if ($status === 'submitted')
        <form method="post" action="/portal/investments/reopen">@csrf<button type="submit" class="outline">{{ __('invest.edit') }}</button></form>
      @else
        <p class="ask"><x-portal.icon name="mail"/><a href="{{ $contact }}">{{ __('invest.contact') }}</a> {{ __('invest.questions') }}</p>
      @endif
      <p class="funds"><x-portal.icon name="info"/>{{ __('invest.no_funds') }}</p>
    @endif
  @endif
</div>
@endsection
@push('after')
<script defer src="/js/investments.js?v={{ filemtime(public_path('js/investments.js')) }}"></script>
@endpush
