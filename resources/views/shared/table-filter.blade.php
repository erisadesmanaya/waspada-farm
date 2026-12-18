@php
    $searchKey = $searchKey ?? 'q';
    $statusKey = $statusKey ?? 'status';
    $pageKey = $pageKey ?? 'page';
    $otherFilters = request()->except([$searchKey, $statusKey, $pageKey]);
    $statusValue = $statusValue ?? $tableStatus ?? '';
    $searchValue = $searchValue ?? $tableSearch ?? '';
    $statusOptions = $statusOptions ?? $tableOptions ?? [];
@endphp
<form class="data-filters" method="get" action="{{ url()->current() }}" role="search" aria-label="{{ $filterLabel ?? 'Filter daftar' }}">
    @foreach($otherFilters as $key => $value)
        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <label>{{ $searchLabel ?? 'Cari' }}<input type="search" name="{{ $searchKey }}" value="{{ $searchValue }}" maxlength="100" placeholder="{{ $placeholder ?? 'Nomor pesanan atau nama' }}"></label>
    @if(count($statusOptions))
        <label>{{ $statusLabel ?? 'Status' }}<select name="{{ $statusKey }}">
            <option value="">Semua</option>
            @foreach($statusOptions as $key => $label)
                <option value="{{ $key }}" @selected((string) $key === $statusValue)>{{ $label }}</option>
            @endforeach
        </select></label>
    @endif
    <button type="submit">Filter</button>
    @if($searchValue !== '' || $statusValue !== '')
        <a class="button soft" href="{{ url()->current().($otherFilters ? '?'.http_build_query($otherFilters) : '') }}">Reset</a>
    @endif
</form>
