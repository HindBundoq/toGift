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
                                <a class="btn btn-sm btn-light" href="{{ route('admin.users.show', ['user' => $u->id] + request()->only(['q', 'status', 'segment', 'sort', 'page'])) }}" title="{{ __('admin_users.manage') }}" aria-label="{{ __('admin_users.manage') }}: {{ $u->full_name }}"><i class="bi bi-eye" aria-hidden="true"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">{{ __('admin_users.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <x-admin.pagination :paginator="$users" summary="admin_pagination.users" />
</x-layouts.dashboard>
