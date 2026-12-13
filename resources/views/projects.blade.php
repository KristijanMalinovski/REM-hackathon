@extends('layout')
@section('content')
<h1>{{ __('Projects') }}</h1>
<p><a href="?status=active">{{ __('Active') }}</a> | <a href="?status=completed">{{ __('Completed') }}</a></p>
<form method="get" action="/portal/projects">
  <input type="hidden" name="status" value="{{ $status }}">
  <label>{{ __('Search') }} <input name="q" value="{{ request('q') }}"></label>
  <select name="category"><option value="">{{ __('All categories') }}</option>
    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->t('name') }}</option>@endforeach
  </select>
  <button>{{ __('Search') }}</button>
</form>
<div class="grid wide">
@forelse ($projects as $p)
  <a class="card" href="/portal/projects/{{ $p->id }}">
    @if ($p->image_url)<img src="{{ $p->image_url }}" alt="">@endif
    <b>{{ $p->name }}</b><br>{{ $p->category->t('name') }}, {{ $p->location }}<br>
    {{ number_format($p->invested, 0, ',', '.') }} € → {{ number_format($p->target_value, 0, ',', '.') }} €
    <progress max="100" value="{{ $p->progress }}"></progress>
  </a>
@empty <p>{{ __('No projects yet.') }}</p>
@endforelse
</div>
@endsection
