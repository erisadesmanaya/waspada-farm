<nav class="data-pagination" aria-label="{{ $paginationLabel ?? 'Halaman tabel' }}">
    <p>@if($items->total()) {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} data @else 0 data @endif</p>
    <div>
        @if($items->previousPageUrl())
            <a class="button soft" href="{{ $items->previousPageUrl() }}">Sebelumnya</a>
        @else
            <span class="pagination-disabled" aria-disabled="true">Sebelumnya</span>
        @endif
        <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
        @if($items->nextPageUrl())
            <a class="button soft" href="{{ $items->nextPageUrl() }}">Berikutnya</a>
        @else
            <span class="pagination-disabled" aria-disabled="true">Berikutnya</span>
        @endif
    </div>
</nav>
