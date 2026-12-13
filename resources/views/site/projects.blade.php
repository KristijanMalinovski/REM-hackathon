@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
<div class="grid wide">
@forelse ($projects as $pr)
  <a class="card" href="{{ lurl('projects/'.$pr->slug) }}">
    @if ($pr->image_url)<img src="{{ $pr->image_url }}" alt="" loading="lazy">@endif
    <b>{{ $pr->name }}</b><br>{{ $pr->category->t('name') }} · {{ $pr->location }}<br>
    {{ __($pr->status === 'active' ? 'Target return' : 'Actual return') }}: +{{ $pr->return_pct }}%
  </a>
@empty <p>{{ __('Case studies are coming soon.') }}</p>
@endforelse
</div>
<p class="demo">{{ __('Historical returns are not guarantees.') }}</p>
@endsection
