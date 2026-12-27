@props(['store', 'size' => 40])
@php($logo = \App\Support\ImageStore::url($store->logo_path))
@if($logo)
    <img src="{{ $logo }}" alt="" width="{{ $size }}" height="{{ $size }}" class="avatar" style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span class="avatar" style="width:{{ $size }}px;height:{{ $size }}px" aria-hidden="true"><i class="bi bi-shop"></i></span>
@endif
