<div class="owner-product-actions">
    <a href="{{ route('vendor.products.edit', $product) }}" class="btn btn-sm btn-outline-primary" aria-label="{{ __('owner_products.edit') }}: {{ $product->name }}"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('owner_products.edit') }}</a>
    @if($storeCanSell && $product->status === 'active' && $product->stock > 0 && $product->category?->is_active)
        <a href="{{ route('products.show', $product) }}" class="btn btn-sm owner-catalog-icon-action" target="_blank" rel="noopener" aria-label="{{ __('owner_products.view_public') }}: {{ $product->name }}" title="{{ __('owner_products.view_public') }}"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
    @endif
    @unless($product->status === 'blocked')
        <form method="POST" action="{{ route('vendor.products.toggle', $product) }}" @if($product->status === 'active') data-confirm="{{ __('owner_products.hide_confirm') }}" @endif>
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-sm owner-catalog-icon-action" aria-label="{{ __('owner_products.'.($product->status === 'active' ? 'hide' : 'show')) }}: {{ $product->name }}" title="{{ __('owner_products.'.($product->status === 'active' ? 'hide' : 'show')) }}"><i class="bi bi-{{ $product->status === 'active' ? 'eye-slash' : 'eye' }}" aria-hidden="true"></i> {{ __('owner_products.'.($product->status === 'active' ? 'hide' : 'show')) }}</button>
        </form>
    @endunless
</div>
