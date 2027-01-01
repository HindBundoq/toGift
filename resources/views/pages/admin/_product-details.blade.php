    <div class="mb-3">
        <div class="d-flex flex-column gap-3">
            <div class="d-flex flex-wrap gap-2">
                @forelse($product->photoUrls() as $photo)
                    <a href="{{ $photo }}" target="_blank" rel="noopener noreferrer"><img src="{{ $photo }}" alt="{{ $product->name }}" class="rounded object-fit-contain" style="width:104px;height:104px" loading="lazy"></a>
                @empty
                    <div style="width:104px;height:104px"><x-product-image :product="$product" /></div>
                @endforelse
            </div>
            <div>
                <h2 class="h5">{{ $product->name }}</h2>
                <span class="d-inline-flex align-items-center gap-2"><span class="rounded-circle {{ match($product->status) { 'active' => 'bg-success', 'blocked' => 'bg-danger', default => 'bg-secondary' } }}" style="width:7px;height:7px" aria-hidden="true"></span>{{ __('admin_gifts.'.($product->status === 'inactive' ? 'hidden' : $product->status)) }}</span>
                <p class="mt-2 text-break">{{ $product->description }}</p>
                <dl class="row mb-0">
                    <dt class="col-5">{{ __('admin_gifts.store') }}</dt><dd class="col-7"><a href="{{ route('admin.stores.show', $product->store) }}">{{ $product->store->name }}</a></dd>
                    <dt class="col-5">{{ __('admin_gifts.category') }}</dt><dd class="col-7">{{ $product->category->name }}</dd>
                    <dt class="col-5">{{ __('admin_gifts.price') }}</dt><dd class="col-7"><x-money :amount="$product->price" /></dd>
                </dl>
                @if($product->status === 'active' && !$product->isAvailable())
                    <p class="small text-body-secondary mt-2 mb-0">
                        @if($product->stock === 0) {{ __('admin_gifts.out') }}. @endif
                        @unless($product->store->canSell()) {{ __('admin_gifts.store_unavailable') }}. @endunless
                        @unless($product->category->is_active) {{ __('admin_gifts.category_unavailable') }}. @endunless
                    </p>
                @endif
            </div>
        </div>
    </div>
    <div class="border-top pt-3">
        <h2 class="h5">{{ __('admin_gifts.moderation') }}</h2>
        <form method="POST" onsubmit="return window.confirm(this.dataset.confirmMessage)" data-confirm-message="{{ __('admin_gifts.confirm_'.($product->status === 'blocked' ? 'unblock' : 'block')) }}" action="{{ route('admin.products.block', $product) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="action" value="{{ $product->status === 'blocked' ? 'unblock' : 'block' }}">
            @if($product->status !== 'blocked')
                <label for="reason" class="form-label">{{ __('admin_gifts.reason') }}</label>
                <textarea id="reason" name="reason" class="form-control mb-3" required maxlength="500" rows="3">{{ old('reason') }}</textarea>
            @else
                <div class="small fw-semibold">{{ __('admin_gifts.block_reason') }}</div>
                <p class="text-break mb-2">{{ $product->blocked_reason ?? __('admin_gifts.reason_unavailable') }}</p>
                <p class="small text-body-secondary">{{ __('admin_gifts.unblock_help') }}</p>
            @endif
            <button class="btn btn-sm {{ $product->status === 'blocked' ? 'btn-primary' : 'btn-danger' }}">{{ __('admin_gifts.'.($product->status === 'blocked' ? 'unblock' : 'block')) }}</button>
        </form>
    </div>
