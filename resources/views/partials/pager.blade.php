@if($paginator->hasPages())
<nav class="pager row sp" aria-label="Pagination">
  @if($paginator->onFirstPage())<span class="btn sm ghost" aria-disabled="true">Previous</span>@else<a class="btn sm" rel="prev" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
  <span class="small muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
  @if($paginator->hasMorePages())<a class="btn sm" rel="next" href="{{ $paginator->nextPageUrl() }}">Next</a>@else<span class="btn sm ghost" aria-disabled="true">Next</span>@endif
</nav>
@endif
