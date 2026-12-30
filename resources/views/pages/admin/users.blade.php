<x-layouts.dashboard :title="__('admin_users.title')" area="admin">
    <form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3" role="search">
        <label for="q" class="visually-hidden">{{ __('admin_users.search') }}</label>
        <input id="q" type="search" name="q" value="{{ $search }}" class="form-control flex-grow-1 w-auto" placeholder="{{ __('admin_users.search') }}">
        <label for="status" class="visually-hidden">{{ __('admin_users.status') }}</label>
        <select id="status" name="status" class="form-select w-auto" onchange="this.form.requestSubmit()">
            <option value="">{{ __('admin_users.all') }}</option>
            <option value="active" @selected($status === 'active')>{{ __('admin_users.active') }}</option>
            <option value="suspended" @selected($status === 'suspended')>{{ __('admin_users.suspended_label') }}</option>
        </select>
        <select name="segment" class="form-select w-auto" aria-label="{{ __('admin_users.segment') }}" onchange="this.form.requestSubmit()">
            @foreach(['' => 'all_users', 'repeat' => 'repeat', 'never' => 'never', 'new' => 'new'] as $key => $label)
                <option value="{{ $key }}" @selected($segment === $key)>{{ __('admin_users.'.$label) }}</option>
            @endforeach
        </select>
        <select name="sort" class="form-select w-auto" aria-label="{{ __('admin_users.sort') }}" onchange="this.form.requestSubmit()">
            @foreach(['' => 'newest', 'spent' => 'highest', 'orders' => 'most_orders', 'followers' => 'most_followers'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>{{ __('admin_users.'.$label) }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary">{{ __('admin_users.search_button') }}</button>
        @if($accountId || $search || $status || $segment || $sort)
            <a class="btn btn-light" href="{{ route('admin.users.index') }}">{{ __('admin_users.clear') }}</a>
        @endif
    </form>
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-wishly align-middle">
                <thead><tr>
                    <th scope="col">{{ __('admin_users.user') }}</th>
                    <th scope="col">{{ __('admin_users.followers') }}</th>
                    <th scope="col">{{ __('admin_users.orders') }}</th>
                    <th scope="col" class="text-end">{{ __('admin_users.spent') }}</th>
                    <th scope="col">{{ __('admin_users.status') }}</th>
                    <th scope="col"><span class="visually-hidden">{{ __('admin_users.actions') }}</span></th>
                </tr></thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            <td><div class="d-flex align-items-center gap-2"><x-avatar :user="$u" :size="32" :initials="true" /><span><span class="d-block fw-semibold">{{ $u->full_name }}</span><span class="d-block small text-secondary">{{ $u->email }}</span></span></div></td>
                            <td>{{ $u->followers_count }}</td>
                            <td>{{ $u->orders_count }}</td>
                            <td class="text-end text-nowrap fw-semibold" dir="ltr">{{ number_format($u->total_spent ?? 0, 3) }} JOD</td>
                            <td><x-status-badge :status="$u->is_active ? 'active' : 'suspended'" /></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#account-{{ $u->id }}" title="{{ __('admin_users.manage') }}" aria-label="{{ __('admin_users.manage') }}: {{ $u->full_name }}"><i class="bi bi-eye" aria-hidden="true"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">{{ __('admin_users.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $users->links() }}</div>
    @foreach($users as $u)
        <div class="modal fade" id="account-{{ $u->id }}" tabindex="-1" aria-labelledby="account-title-{{ $u->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="{{ $u->is_active ? 'suspend' : 'restore' }}">
                    <div class="modal-header"><h2 class="modal-title fs-5" id="account-title-{{ $u->id }}">{{ __('admin_users.details') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('admin_users.cancel') }}"></button></div>
                    <div class="modal-body">
                        <p class="fw-semibold mb-1">{{ $u->full_name }}</p><p class="text-secondary">{{ $u->email }} · {{ '@'.$u->username }}</p>
                        <div class="row g-3 mb-3">
                            @foreach(['spent' => number_format($u->total_spent ?? 0, 3).' JOD', 'orders' => $u->orders_count, 'followers' => $u->followers_count, 'following' => $u->following_count, 'wishlist' => $u->wishlist_items_count, 'groups' => $u->group_gifts_count, 'joined' => $u->created_at->format('j M Y')] as $key => $value)
                                <div class="col-6"><div class="small text-secondary">{{ __('admin_users.'.$key) }}</div><div class="fw-semibold text-nowrap">{{ $value }}</div></div>
                            @endforeach
                        </div>
                        <div class="d-flex flex-wrap gap-3 mb-3">
                            <a href="{{ route('admin.reviews.index', ['user_id' => $u->id, 'status' => 'all']) }}">{{ __('admin_users.reviews') }} ({{ $u->reviews_count }})</a>
                            <a href="{{ route('admin.orders.index', ['sender_id' => $u->id]) }}">{{ __('admin_users.history') }}</a>
                        </div>
                        @if($u->is_active)
                            <a href="{{ route('profiles.show', $u->username) }}" target="_blank" rel="noopener">{{ __('admin_users.public_profile') }}</a>
                        @endif
                        <hr>
                        <p>{{ $u->is_active ? __('admin_users.suspend_help') : __('admin_users.restore_help') }}</p>
                        @if($u->is_active)
                            <label class="form-label" for="reason-{{ $u->id }}">{{ __('admin_users.reason') }}</label>
                            <textarea class="form-control" id="reason-{{ $u->id }}" name="reason" required maxlength="500" rows="3"></textarea>
                        @endif
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('admin_users.cancel') }}</button><button class="btn {{ $u->is_active ? 'btn-danger' : 'btn-primary' }}">{{ $u->is_active ? __('admin_users.suspend') : __('admin_users.restore') }}</button></div>
                </form>
            </div></div>
        </div>
    @endforeach
    @if($accountId && $users->isNotEmpty())
        <script>
            window.addEventListener('load', function () {
                document.querySelector('[data-bs-target="#account-{{ $users->first()->id }}"]')?.click();
            });
        </script>
    @endif
</x-layouts.dashboard>
