{{-- Pagination in the admin.css .ad-pager style. Use: $items->links('partials.admin.pagination') --}}
@if ($paginator->hasPages())
<nav aria-label="Pages">
  <ul class="pagination pagination-sm ad-pager mb-0">
    @if ($paginator->onFirstPage())
      <li class="page-item disabled"><span class="page-link" aria-hidden="true"><i class="fa-solid fa-chevron-left"></i></span></li>
    @else
      <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></a></li>
    @endif

    @foreach ($elements as $element)
      @if (is_string($element))
        <li class="page-item disabled"><span class="page-link">{{ $element }}</span></li>
      @endif
      @if (is_array($element))
        @foreach ($element as $page => $url)
          @if ($page == $paginator->currentPage())
            <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
          @else
            <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
          @endif
        @endforeach
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></a></li>
    @else
      <li class="page-item disabled"><span class="page-link" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span></li>
    @endif
  </ul>
</nav>
@endif
