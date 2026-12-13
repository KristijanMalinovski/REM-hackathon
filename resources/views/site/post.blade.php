@extends('site.layout')
@section('title', $post->t('meta_title') ?? $post->t('title').' - REM')
@section('description', $post->t('meta_description') ?? $post->t('excerpt') ?? '')
@section('content')
<article>
<h1>{{ $post->t('title') }}</h1>
<small>{{ $post->published_at->format('d.m.Y') }}@if ($post->author) · {{ $post->author->name }}@endif</small>
@if ($post->cover)<img src="{{ $post->cover }}" alt="">@endif
{{-- Plain text until the admin editor exists; then switch to sanitised HTML or Markdown. --}}
@if ($post->t('body'))<p>{!! nl2br(e($post->t('body'))) !!}</p>@endif
</article>
@php($door = ['buyer' => ['buy', 'Browse properties for sale'], 'investor' => ['invest', 'Invest with REM'], 'owner' => ['services', 'Services for owners']][$post->audience] ?? null)
@if ($door)<a href="{{ lurl($door[0]) }}">{{ __($door[1]) }}</a>@endif
@endsection
