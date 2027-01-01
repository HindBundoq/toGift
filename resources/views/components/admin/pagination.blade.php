@props(['paginator', 'summary'])

@if($paginator->total())
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top px-3 py-2 small">
        <span class="text-body-secondary">{{ __($summary, ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</span>
        @if($paginator->hasPages())
            {{ $paginator->onEachSide(1)->links('components.admin.pagination-links') }}
        @endif
    </div>
@endif
