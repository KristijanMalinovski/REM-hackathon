@extends('site.layout')
@include('site._meta')
@section('content')
@if ($page->slug === 'about')
<div class="mobile-design about-page">
  @include('site.mobile.about')
</div>
@else

<h1>{{ $page->t('title') }}</h1>
{{-- Body is plain text for now; switch to sanitised HTML/Markdown when the admin editor exists. --}}
@if ($page->t('body'))<p>{!! nl2br(e($page->t('body'))) !!}</p>@endif
@endif
@endsection
