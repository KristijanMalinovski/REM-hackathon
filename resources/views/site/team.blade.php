@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
<div class="grid">
@foreach ($team as $m)
  <div class="card">
    @if ($m->photo)<img src="{{ $m->photo }}" alt="{{ $m->name }}">@endif
    <b>{{ $m->name }}</b>@if ($m->name_local) ({{ $m->name_local }})@endif<br>{{ $m->t('role') }}
    @if ($m->t('bio'))<p>{{ $m->t('bio') }}</p>@endif
  </div>
@endforeach
</div>
@endsection
