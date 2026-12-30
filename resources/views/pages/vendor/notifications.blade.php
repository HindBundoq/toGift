<x-layouts.owner :store="$store" :title="__('owner.notifications')">
    <section class="owner-card m-3">
        <h1>{{ __('owner.notifications') }}</h1>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-outline-primary" href="{{ route('vendor.notifications.index') }}">{{ __('vendor_activity.all') }}</a>
            <a class="btn btn-outline-primary" href="{{ route('vendor.notifications.index', ['filter'=>'unread']) }}">{{ __('vendor_activity.unread') }}</a>
            <form method="POST" action="{{ route('vendor.notifications.readAll') }}">@csrf<button class="btn btn-light">{{ __('vendor_activity.read_all') }}</button></form>
        </div>
        @forelse($notifications as $notification)
            <article class="border-top py-3">
                <strong>{{ __('vendor_activity.'.($notification->data['title'] ?? ''), [], app()->getLocale()) === 'vendor_activity.'.($notification->data['title'] ?? '') ? __($notification->data['title'] ?? 'Update') : __('vendor_activity.'.$notification->data['title']) }}</strong>
                @if(!$notification->read_at)<span class="badge bg-primary">{{ __('vendor_activity.unread') }}</span>@endif
                <p>{{ \Illuminate\Support\Facades\Lang::has('vendor_activity.'.($notification->data['body'] ?? '')) ? __('vendor_activity.'.$notification->data['body']) : __($notification->data['body'] ?? '') }}</p>
                <small>{{ $notification->created_at->diffForHumans() }}</small>
                <form method="POST" action="{{ route('vendor.notifications.open', $notification->id) }}">@csrf<button class="btn btn-link">{{ __('vendor_activity.open') }}</button></form>
            </article>
        @empty
            <p>{{ __('vendor_activity.empty') }}</p>
        @endforelse
        {{ $notifications->links() }}
    </section>
</x-layouts.owner>
