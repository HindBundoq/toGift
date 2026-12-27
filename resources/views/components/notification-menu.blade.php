@props(['unread' => 0])

<div class="dropdown notification-menu" data-notification-menu
    data-url="{{ route('notifications.index') }}" data-label="{{ __('Notifications') }}">
    <a href="{{ route('notifications.index') }}" class="btn btn-glass btn-icon position-relative" role="button"
        data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
        aria-label="{{ __('Notifications') }}{{ $unread ? ' ('.$unread.')' : '' }}">
        <i class="bi bi-bell" aria-hidden="true"></i>
        <span class="nav-badge" data-notification-badge @if(!$unread) hidden @endif>{{ $unread > 9 ? '9+' : $unread }}</span>
    </a>

    <div class="dropdown-menu dropdown-menu-end notification-panel">
        <div class="notification-panel__head">
            <h2>{{ __('Notifications') }}</h2>
            <form method="POST" action="{{ route('notifications.read-all') }}" data-read-all>
                @csrf
                <button type="submit" class="btn btn-link btn-sm" @disabled(!$unread)>{{ __('Mark all as read') }}</button>
            </form>
        </div>
        <div class="notification-tabs" role="group" aria-label="{{ __('Filter notifications') }}">
            <button type="button" data-filter="all" aria-pressed="true">{{ __('All') }}</button>
            <button type="button" data-filter="unread" aria-pressed="false">{{ __('Unread') }}</button>
        </div>

        <p class="notification-state" role="status" data-state="loading" hidden>{{ __('Loading…') }}</p>
        <p class="notification-state" role="status" data-state="empty" data-empty-all="{{ __('You\'re all caught up') }}" data-empty-unread="{{ __('No unread notifications') }}" hidden></p>
        <div class="notification-state" role="alert" data-state="error" hidden>
            <p>{{ __('Something went wrong with your notifications.') }}</p>
            <button type="button" class="btn btn-outline-primary btn-sm" data-retry>{{ __('Try again') }}</button>
        </div>
        <div class="notification-list" data-list></div>
        <template><x-notification-item /></template>

        <a class="notification-panel__all" href="{{ route('notifications.index') }}">{{ __('View all notifications') }}</a>
    </div>
</div>
