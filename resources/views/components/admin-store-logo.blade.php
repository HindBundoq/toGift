@props(['store', 'large' => false])
@php($logo = \App\Support\StoreMedia::logo($store))
<span class="admin-store-logo {{ $large ? 'admin-store-logo--large' : '' }}">
    @if($logo)
        <img src="{{ $logo }}" alt="" loading="lazy" decoding="async">
    @else
        <i class="bi bi-shop" aria-hidden="true"></i>
    @endif
</span>
