@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
@include('site._inquiry')
@endsection
