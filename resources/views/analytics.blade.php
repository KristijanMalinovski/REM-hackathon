@extends('layout')
@section('title', __('invest.nav.analytics').' · REM INVEST')
@section('content')
<div class="dashboard insights">
  <div class="dash-line">
    <h1>{{ __('invest.nav.analytics') }}</h1>
    <a href="/portal/investments">{{ __('invest.title') }} →</a>
  </div>
  @if ($plan)
    <section class="dash-plan insight-totals">
      <div>
        <p class="eyebrow">{{ __('invest.committed') }}</p>
        <strong>{{ eur($plan->capital) }}</strong>
        {{ __('invest.status.'.$plan->status) }}
      </div>
      <div>
        <p class="eyebrow">{{ __('invest.allocated_label') }}</p>
        <strong>{{ eur($plan->amount($total)) }}</strong>
        <span @class(['dash-warning' => $total > 100])>{{ __('invest.bar.'.($total > 100 ? 'over' : 'remaining'), ['percent' => abs(100 - $total), 'amount' => eur($plan->amount(abs(100 - $total)))]) }}</span>
      </div>
      <div>
        <p class="eyebrow">{{ __('Weighted historical return') }}</p>
        <strong>{{ $total === 100 ? $plan->weightedReturn().'%' : '—' }}</strong>
        {{ $total === 100 ? __('invest.historical') : __('invest.full_plan') }}
      </div>
    </section>
  @else
    <p>{{ __('invest.no_plan.1') }}</p>
  @endif

  @include('portal._budget', ['byProject' => true])

  <section>
    <div class="dash-line">
      <div>
        <p class="eyebrow">{{ __('Active projects') }}</p>
        <h2>{{ __('invest.project_values') }}</h2>
      </div>
      @if ($canFilter)
        <nav class="portal-switch" aria-label="{{ __('invest.nav.projects') }}">
          <a href="?scope=mine" @if ($mine) aria-current="page" @endif>{{ __('invest.in_plan') }}</a>
          <a href="?scope=all" @unless ($mine) aria-current="page" @endunless>{{ __('invest.all_projects') }}</a>
        </nav>
      @endif
    </div>
    @if ($projects->isNotEmpty())
      <div class="dash-key">
        <span><i class="basis"></i>{{ __('Invested') }} · <b>{{ eur($projects->sum('invested')) }}</b></span>
        <span><i class="goal"></i>{{ __('Target value') }} · <b>{{ eur($projects->sum('target_value')) }}</b></span>
      </div>
      <div class="value-plot" tabindex="0" role="group" aria-label="{{ __('invest.project_values') }}">
        @foreach ($projects as $project)
          <a href="/portal/projects/{{ $project->id }}">
            <span class="value-pair">
              <span class="basis" style="height:{{ 100 * $project->invested / $ceiling }}%"><span><i class="sr-only">{{ __('Invested') }}</i>{{ eur($project->invested) }}</span></span>
              <span class="goal" style="height:{{ 100 * $project->target_value / $ceiling }}%"><span><i class="sr-only">{{ __('Target value') }}</i>{{ eur($project->target_value) }}</span></span>
            </span>
            <b>{{ $project->name }}</b>
          </a>
        @endforeach
      </div>
      <p class="muted">{{ __('invest.project_note') }}</p>
    @else
      <p>{{ __('No projects yet.') }}</p>
    @endif
  </section>

  <div class="dash-charts">
    <section>
      <p class="eyebrow">{{ __('invest.categories') }}</p>
      <h2>{{ __('invest.returns') }}</h2>
      @php($range = max(1, $high - $low))
      @foreach ($categories as $category)
        <div class="dash-row">
          <div class="dash-line"><span>{{ $category->t('name') }}</span><b>{{ $category->historical_return }}%</b></div>
          <div class="dash-track" aria-hidden="true">
            <i style="margin-left:{{ (min($category->historical_return, 0) - $low) / $range * 100 }}%;width:{{ abs($category->historical_return) / $range * 100 }}%;background:var(--{{ $category->historical_return < 0 ? 'red' : 'c'.($category->id % 6) }})"></i>
          </div>
        </div>
      @endforeach
    </section>
    <section>
      <p class="eyebrow">{{ __('invest.title') }}</p>
      <h2>{{ __('invest.contribution') }}</h2>
      @if ($total === 100)
        <p class="muted">{{ __('invest.contribution_note') }}</p>
        @foreach ($allocations->sortByDesc('percent') as $allocation)
          @php($points = $allocation->percent * $allocation->category->historical_return / 100)
          <div class="dash-row">
            <b>{{ $allocation->category->t('name') }}</b>
            <div class="dash-line">
              <span>{{ $allocation->percent }}% × {{ $allocation->category->historical_return }}%</span>
              <b>{{ round($points, 2) }} {{ __('invest.points') }}</b>
            </div>
            <div class="dash-track" aria-hidden="true">
              <i style="width:{{ 100 * abs($points) / max(1, abs($low), $high) }}%;background:var(--{{ $points < 0 ? 'red' : 'c'.($allocation->category_id % 6) }})"></i>
            </div>
          </div>
        @endforeach
        <div class="dash-line dash-event"><b>{{ __('Weighted historical return') }}</b><b>{{ $plan->weightedReturn() }}%</b></div>
      @else
        <p>{{ $plan ? __('invest.full_plan') : __('invest.no_plan.0') }}</p>
      @endif
      <a href="/portal/investments">{{ __('invest.title') }} →</a>
    </section>
  </div>
</div>
@endsection
