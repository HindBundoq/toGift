<nav class="d-flex align-items-center gap-1" aria-label="{{ app()->getLocale() === 'ar' ? 'التنقل بين الصفحات' : 'Page navigation' }}">
    @php($rtl = app()->getLocale() === 'ar')
    @if($paginator->onFirstPage())
        <span class="px-2 text-body-tertiary" aria-disabled="true"><i class="bi bi-chevron-{{ $rtl ? 'right' : 'left' }}" aria-hidden="true"></i><span class="visually-hidden">{{ __('pagination.previous') }}</span></span>
    @else
        <a class="px-2 py-1 text-body-secondary text-decoration-none" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}"><i class="bi bi-chevron-{{ $rtl ? 'right' : 'left' }}" aria-hidden="true"></i></a>
    @endif
    @foreach($elements as $element)
        @if(is_string($element))
            <span class="px-1 text-body-secondary">{{ $element }}</span>
        @else
            @foreach($element as $page => $url)
                @if($page === $paginator->currentPage())
                    <span class="px-2 py-1 rounded fw-semibold text-cherry" style="background:#f0e0e5" aria-current="page">{{ $page }}</span>
                @else
                    <a class="px-2 py-1 text-body-secondary text-decoration-none" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach
        @endif
    @endforeach
    @if($paginator->hasMorePages())
        <a class="px-2 py-1 text-body-secondary text-decoration-none" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}"><i class="bi bi-chevron-{{ $rtl ? 'left' : 'right' }}" aria-hidden="true"></i></a>
    @else
        <span class="px-2 text-body-tertiary" aria-disabled="true"><i class="bi bi-chevron-{{ $rtl ? 'left' : 'right' }}" aria-hidden="true"></i><span class="visually-hidden">{{ __('pagination.next') }}</span></span>
    @endif
</nav>
