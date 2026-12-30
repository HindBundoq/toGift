<x-layouts.dashboard :title="__('admin_users.details')" area="admin">
    <a class="btn btn-light mb-3" href="{{ route('admin.users.index', $filters) }}"><i class="bi bi-arrow-return-left" aria-hidden="true"></i> {{ __('admin_users.all_users') }}</a>
    <div class="surface p-4 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <x-avatar :user="$u" :size="64" :initials="true" />
            <div class="flex-grow-1 text-break">
                <h2 class="h4 mb-1">{{ $u->full_name }}</h2>
                <div class="text-secondary">{{ $u->email }} · {{ '@'.$u->username }}</div>
            </div>
            <x-status-badge :status="$u->is_active ? 'active' : 'suspended'" />
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a class="btn btn-light" href="{{ route('admin.reviews.index', ['user_id' => $u->id, 'status' => 'all']) }}">{{ __('admin_users.reviews') }} ({{ $u->reviews_count }})</a>
            <a class="btn btn-light" href="{{ route('admin.orders.index', ['sender_id' => $u->id]) }}">{{ __('admin_users.history') }}</a>
            @if($u->is_active)
                <a class="btn btn-light" href="{{ route('profiles.show', $u->username) }}" target="_blank" rel="noopener">{{ __('admin_users.public_profile') }} <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
            @endif
        </div>
    </div>
    <div class="row g-3 mb-3">
        @foreach(['spent' => number_format($u->total_spent ?? 0, 3).' JOD', 'orders' => $u->orders_count, 'followers' => $u->followers_count, 'following' => $u->following_count, 'wishlist' => $u->wishlist_items_count, 'groups' => $u->group_gifts_count, 'joined' => $u->created_at->format('j M Y')] as $key => $value)
            <div class="col-6 col-lg-3"><div class="surface p-3 h-100"><div class="small text-secondary">{{ __('admin_users.'.$key) }}</div><div class="fs-5 fw-semibold" @if($key === 'spent') dir="ltr" @endif>{{ $value }}</div></div></div>
        @endforeach
    </div>
    <section class="surface p-4">
        <h2 class="h5">{{ $u->is_active ? __('admin_users.suspend') : __('admin_users.restore') }}</h2>
        <p class="text-secondary">{{ $u->is_active ? __('admin_users.suspend_help') : __('admin_users.restore_help') }}</p>
        @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="action" value="{{ $u->is_active ? 'suspend' : 'restore' }}">
            @if($u->is_active)
                <label class="form-label" for="reason">{{ __('admin_users.reason') }}</label>
                <textarea class="form-control mb-3" id="reason" name="reason" required maxlength="500" rows="3">{{ old('reason') }}</textarea>
            @endif
            <button class="btn {{ $u->is_active ? 'btn-danger' : 'btn-primary' }}">{{ $u->is_active ? __('admin_users.suspend') : __('admin_users.restore') }}</button>
        </form>
    </section>
</x-layouts.dashboard>
