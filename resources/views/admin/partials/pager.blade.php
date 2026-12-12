@if ($p->lastPage() > 1)
<div class="pager">
    @if ($p->previousPageUrl())<a class="sm-btn" href="{{ $p->previousPageUrl() }}">Previous</a>@endif
    <span>Page {{ $p->currentPage() }} of {{ $p->lastPage() }}</span>
    @if ($p->nextPageUrl())<a class="sm-btn" href="{{ $p->nextPageUrl() }}">Next</a>@endif
</div>
@endif
