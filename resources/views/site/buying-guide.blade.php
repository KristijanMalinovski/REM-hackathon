{{-- How buying with REM works. Only claims the site already makes: REM arranges viewings and helps with the offer, paperwork and purchase. --}}
@extends('site.layout')
@include('site._meta')
@section('content')
<h1>{{ $page->t('title') }}</h1>
<p>{{ $page->t('body') ?: __('Tell us what you want to buy. REM arranges the viewings and helps with the offer, the paperwork and the purchase.') }}</p>
<div class="guide-cta">
  <a class="btn gold" href="#seek-title">{{ __('Ask a buying advisor') }}</a>
  <a class="btn" href="{{ lurl('buy') }}">{{ __('Browse properties') }}</a>
</div>

<ol class="guide">
  @foreach ([
      ['Share what you need', 'Send your preferred area, budget and property type, or share a listing you like.'],
      ['Shortlist properties', 'Browse the listings on your own, or ask us about one that interests you.'],
      ['View in person', 'REM arranges the viewings.'],
      ['Make an offer', 'When you find the right place, REM helps you with the offer.'],
      ['Paperwork and purchase', 'REM helps you through the documents until the purchase is done.'],
  ] as [$title, $text])
  <li><h2>{{ __($title) }}</h2><p>{{ __($text) }}</p></li>
  @endforeach
</ol>

@if ($fee)
<aside class="guide-fee">
  <b>{{ $fee }}%</b>
  <p>{{ __('Sales fee per party: the buyer and the seller each pay it.') }} <a href="{{ lurl('pricing') }}">{{ __('See pricing') }}</a></p>
</aside>
@endif

@include('site._seek', ['listingType' => 'sale'])
@endsection
