<div class="owner-catalog-stock">
    <strong class="owner-stock {{ $product->stock === 0 ? 'owner-stock-out' : ($product->stock <= $lowStockLimit ? 'owner-stock-low' : 'owner-stock-ok') }}">
        {{ __('owner_products.units', ['count' => $product->stock]) }}
    </strong>
    @if($product->stock === 0)
        <small class="owner-stock-out">{{ __('owner_products.out') }}</small>
    @elseif($product->stock <= $lowStockLimit)
        <small class="owner-stock-low">{{ __('owner_products.low') }}</small>
    @endif
</div>
