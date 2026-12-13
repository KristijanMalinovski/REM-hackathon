@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
@forelse ($posts as $post)
  <article class="card">@if ($post->cover)<img src="{{ $post->cover }}" alt="" loading="lazy">@endif
    <h2><a href="{{ lurl('blog/'.$post->slug) }}">{{ $post->t('title') }}</a></h2>
    <small>{{ $post->published_at->format('d.m.Y') }}</small>@if ($post->t('excerpt'))<p>{{ $post->t('excerpt') }}</p>@endif</article>
@empty <p>{{ __('No articles yet.') }}</p>
@endforelse
{{ $posts->links() }}
@endsection
