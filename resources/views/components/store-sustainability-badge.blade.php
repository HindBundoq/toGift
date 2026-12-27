@props(['store', 'interactive' => true])

@if($store->approvedSustainabilityClaims->isNotEmpty())
    @php($badgeLabels = $store->approvedSustainabilityClaims->map(fn ($claim) => __(\App\Models\StoreSustainabilityClaim::BADGES[$claim->badge]['label']))->implode(' · '))
    @php($badgeTitle = __('Sustainability badges').': '.$badgeLabels)
    @if($interactive)
        <button type="button" class="store-sustainability-mark" data-store-sustainability
                title="{{ $badgeTitle }}" aria-label="{{ $badgeTitle }}">
            <i class="bi bi-tree-fill" aria-hidden="true"></i>
        </button>
    @else
        <span class="store-sustainability-mark" data-store-sustainability role="img"
              title="{{ $badgeTitle }}" aria-label="{{ $badgeTitle }}">
            <i class="bi bi-tree-fill" aria-hidden="true"></i>
        </span>
    @endif
@endif
