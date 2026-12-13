@extends('layout')
@section('title', __('Dashboard').' · REM INVEST')
@section('content')
<div class="dashboard">
  <div class="dash-line">
    <h1>{{ __('Dashboard') }}</h1>
    <a href="/portal/analytics">{{ __('invest.nav.analytics') }} →</a>
  </div>
  <section class="dash-plan">
    @if ($plan)
      <div class="dash-line">
        <div><p class="eyebrow">{{ __('invest.committed') }}</p><strong>{{ eur($plan->capital) }}</strong></div>
        <a href="/portal/investments">{{ __('invest.status.'.$plan->status) }} · {{ $total ? __('invest.nav.investments') : __('Create your plan') }} →</a>
      </div>
      <div class="dash-line">
        <b>{{ __('invest.bar.allocated', ['percent' => $total, 'amount' => eur($plan->amount($total))]) }}</b>
        @if ($total === 100)
          <span>{{ __('Weighted historical return') }} · {{ $plan->weightedReturn() }}%</span>
        @else
          <span @class(['dash-warning' => $total > 100])>{{ __('invest.bar.'.($total > 100 ? 'over' : 'remaining'), ['percent' => abs(100 - $total), 'amount' => eur($plan->amount(abs(100 - $total)))]) }}</span>
        @endif
      </div>
      @if ($plan->confirmed_at)
        <p>{{ __('invest.confirmed.0', ['date' => $plan->confirmed_at->format('d.m.Y')]) }}</p>
      @elseif ($plan->status === 'submitted')
        <p>{{ __('invest.pending.0') }} · {{ $plan->submitted_at?->format('d.m.Y') }}</p>
      @elseif ($plan->status === 'changes_requested')
        <a href="/portal/investments">{{ __('invest.changes.0') }} · {{ __('invest.edit') }} →</a>
      @endif
    @else
      <h2>{{ __('invest.no_plan.0') }}</h2>
      <p>{{ __('invest.no_plan.1') }}</p>
      <a href="{{ lurl('contact') }}">{{ __('invest.contact') }} →</a>
    @endif
  </section>

  @include('portal._budget', ['byProject' => false])

  <div class="dash-charts">
    <section>
      <p class="eyebrow">REM · {{ __('invest.nav.projects') }}</p>
      <h2>{{ __('invest.project_progress') }}</h2>
      <div class="dash-links">
        <a href="/portal/projects">{{ __('Active projects') }} · {{ $active->count() }}</a>
        <a href="/portal/projects?status=completed">{{ __('Completed') }} · {{ $completed }}</a>
      </div>
      @foreach ($active->take(6) as $project)
        <a class="dash-row" href="/portal/projects/{{ $project->id }}">
          <span class="dash-line"><b>{{ $project->name }}</b><b>{{ $project->progress }}%</b></span>
          <span class="dash-track" aria-hidden="true"><i style="width:{{ $project->progress }}%"></i></span>
          @if ($shares->has($project->id))
            <small>{{ __('invest.bar.allocated', ['percent' => $shares[$project->id], 'amount' => eur($plan->amount($shares[$project->id]))]) }}</small>
          @endif
        </a>
      @endforeach
      @if ($active->count() > 6)<a href="/portal/projects">{{ __('invest.nav.projects') }} →</a>@endif
    </section>
    <section>
      <p class="eyebrow">REM · {{ __('invest.nav.analytics') }}</p>
      <h2>{{ __('invest.returns') }}</h2>
      <p class="muted">{{ __('invest.historical') }}</p>
      @foreach ($categories as $category)
        <div class="dash-row">
          <div class="dash-line"><span>{{ $category->t('name') }}</span><b>{{ $category->historical_return }}%</b></div>
          <div class="dash-track" aria-hidden="true"><i style="width:{{ abs($category->historical_return) / $scale * 100 }}%;background:var(--c{{ $category->id % 6 }})"></i></div>
        </div>
      @endforeach
      <a href="/portal/analytics">{{ __('invest.nav.analytics') }} →</a>
    </section>
  </div>

  <div class="dash-charts">
  <section>
    <p class="eyebrow">REM · {{ __('invest.nav.projects') }}</p>
    <h2>{{ __('invest.weekly') }}</h2>
    <div class="update-plot">
      @foreach ($weeks as $week)
        <div>
          <b>{{ $week['count'] }}</b>
          <i aria-hidden="true" style="height:{{ 100 * $week['count'] / max(1, $weeks->max('count')) }}px"></i>
          <span>{{ $week['label'] }}</span>
        </div>
      @endforeach
    </div>
  </section>
  <section>
    <p class="eyebrow">REM · {{ __('invest.nav.projects') }}</p>
    <h2>{{ __('Recent activity') }}</h2>
    @forelse ($recent as $update)
      <a class="dash-line dash-event" href="/portal/projects/{{ $update->project_id }}">
        <span><b>{{ $update->project->name }}</b><br>{{ $update->t('title') }}</span>
        <time datetime="{{ $update->published_at->toDateString() }}">{{ $update->published_at->format('d.m.Y') }} →</time>
      </a>
    @empty
      <p class="muted">{{ __('invest.no_updates') }}</p>
    @endforelse
  </section>
  </div>
</div>
@endsection
