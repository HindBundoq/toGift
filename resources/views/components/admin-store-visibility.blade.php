@props(['store'])
<span class="admin-store-visibility {{ $store->canSell() ? 'is-visible' : '' }}">
    <i class="bi bi-{{ $store->canSell() ? 'eye' : 'eye-slash' }}" aria-hidden="true"></i>
    {{ __('admin_stores.visibility.'.($store->canSell() ? 'visible' : ($store->isApproved() ? 'subscription' : $store->status))) }}
</span>
