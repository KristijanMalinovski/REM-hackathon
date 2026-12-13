@if ($paginator->hasPages())
<nav class="pager" aria-label="{{ __('Listing pages') }}">
  @if ($paginator->onFirstPage())<span aria-disabled="true">‹ {{ __('Previous') }}</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ {{ __('Previous') }}</a>@endif
  @foreach (range(1, $paginator->lastPage()) as $page)
    @if ($page === $paginator->currentPage())<span aria-current="page">{{ $page }}</span>@else<a href="{{ $paginator->url($page) }}">{{ $page }}</a>@endif
  @endforeach
  @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }} ›</a>@else<span aria-disabled="true">{{ __('Next') }} ›</span>@endif
</nav>
@endif
