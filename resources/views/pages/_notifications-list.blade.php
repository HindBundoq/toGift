@if($notifications->isEmpty())
    <x-empty icon="bell" :title="__('You\'re all caught up')" :text="__('We\'ll let you know about gifts, occasions and orders here.')" />
@else
    @if(auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}" class="text-end mb-2">@csrf<button class="btn btn-link btn-sm">{{ __('Mark all as read') }}</button></form>
    @endif
    <div class="notification-page">
        @foreach($notifications as $notification)
            <x-notification-item :item="$notification" />
        @endforeach
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
@endif
