@props(['item' => null])
{{-- Without an item this is the empty template the dropdown fills in. --}}
<a {{ $attributes->class(['notification-item', 'is-unread' => $item && ! $item['read']]) }} href="{{ $item['url'] ?? '#' }}">
    <span class="notification-item__icon"><i class="bi bi-{{ $item['icon'] ?? 'bell' }}" aria-hidden="true" data-icon></i></span>
    <span class="notification-item__text">
        <span class="visually-hidden" data-unread-label @if(!$item || $item['read']) hidden @endif>{{ __('Unread:') }} </span>
        <span class="notification-item__title" dir="auto" data-title>{{ $item['title'] ?? '' }}</span>
        <span class="notification-item__body" dir="auto" data-body>{{ $item['body'] ?? '' }}</span>
        <time datetime="{{ $item['datetime'] ?? '' }}" data-time>{{ $item['time'] ?? '' }}</time>
    </span>
    <span class="notification-item__dot" aria-hidden="true"></span>
</a>
