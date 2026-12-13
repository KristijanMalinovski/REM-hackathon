@extends('layout')
@section('title', __('invest.nav.projects').' · REM INVEST')
@section('content')
<div class="catalog">
  <div class="dash-line">
    <h1>{{ __('invest.nav.projects') }}</h1>
    <nav class="portal-switch" aria-label="{{ __('Status') }}">
      @foreach (['active' => __('Active'), 'completed' => __('Completed')] as $key => $label)
        <a href="{{ request()->fullUrlWithQuery(['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </nav>
  </div>
  <form class="catalog-tools" method="get" action="/portal/projects">
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="search" name="q" value="{{ request('q') }}" aria-label="{{ __('Search') }}" placeholder="{{ __('Search') }}">
    <select name="category" aria-label="{{ __('invest.categories') }}">
      <option value="">{{ __('All categories') }}</option>
      @foreach ($categories as $c)
        <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->t('name') }}</option>
      @endforeach
    </select>
    <button class="primary">{{ __('Search') }}</button>
    @if (request()->filled('category') || request()->filled('q'))
      <a href="?status={{ $status }}">{{ __('Clear filters') }}</a>
    @endif
  </form>
  <div class="project-list">
    @forelse ($projects as $p)
      <a class="project-tile" href="/portal/projects/{{ $p->id }}">
        <div class="project-cover">
          @include('portal._skyline', ['variant' => $p->id % 4])
          @if ($p->image_url)
            <img src="{{ $p->image_url }}" alt="" loading="lazy" onerror="this.remove()">
          @endif
          <span>{{ $p->location }}</span>
        </div>
        <div class="project-info">
          <p class="eyebrow">{{ $p->category->t('name') }}</p>
          <h2>{{ $p->name }} <x-portal.icon name="arrow"/></h2>
          <div class="project-money">
            <span>{{ __('Invested') }}<b>{{ eur($p->invested) }}</b></span>
            <span>{{ __('Target value') }}<b>{{ eur($p->target_value) }}</b></span>
          </div>
          <div class="dash-line">
            <span>{{ __($status === 'active' ? 'Target return' : 'Actual return') }}</span>
            <b @class(['up' => $p->return_pct >= 0, 'err' => $p->return_pct < 0])>{{ $p->return_pct }}%</b>
          </div>
          <div class="dash-line"><span>{{ __('invest.project_progress') }}</span><b>{{ $p->progress }}%</b></div>
          <div class="dash-track" aria-hidden="true"><i style="width:{{ $p->progress }}%"></i></div>
        </div>
      </a>
    @empty
      <p>{{ __('No projects yet.') }}</p>
    @endforelse
  </div>
</div>
@endsection
