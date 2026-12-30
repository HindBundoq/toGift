<x-layouts.dashboard :title="__('Reviews')" area="admin">
    <nav class="nav nav-tabs mb-3" aria-label="{{ __('Filter by status') }}">
        @foreach(['all' => __('All reviews'), 'flagged' => __('Needs review'), 'approved' => __('Published'), 'rejected' => __('Rejected')] as $key => $label)
            <a href="{{ route('admin.reviews.index', ['status' => $key, 'user_id' => $userId ?: null]) }}" class="nav-link {{ $status === $key ? 'active' : '' }}" @if($status === $key) aria-current="page" @endif>{{ $label }} ({{ $key === 'all' ? $counts->sum() : (($counts[$key] ?? 0) + ($key === 'flagged' ? ($counts['pending'] ?? 0) : 0)) }})</a>
        @endforeach
    </nav>
    @if($status === 'flagged')
        <p class="small text-secondary">{{ __('admin_reviews.attention') }}</p>
    @endif
    <form method="GET" action="{{ route('admin.reviews.index') }}" class="d-flex flex-wrap align-items-end gap-2 mb-3">
        @if($userId)
            <input type="hidden" name="user_id" value="{{ $userId }}">
            <a href="{{ route('admin.reviews.index') }}" class="btn btn-light">{{ __('admin_users.all_users') }}</a>
        @endif
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="flex-grow-1">
            <label for="review-search" class="form-label">{{ __('Search reviews') }}</label>
            <input id="review-search" class="form-control" name="q" type="search" value="{{ $search }}" placeholder="{{ __('Gift, reviewer or comment') }}">
        </div>
        <div>
            <label for="review-rating" class="form-label">{{ __('Rating') }}</label>
            <select id="review-rating" name="rating" class="form-select" onchange="this.form.requestSubmit()">
                <option value="0">{{ __('All ratings') }}</option>
                @for($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" @selected($rating === $i)>{{ $i }} / 5</option>
                @endfor
            </select>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>
        @if($search !== '' || $rating)
            <a class="btn btn-light" href="{{ route('admin.reviews.index', ['status' => $status, 'user_id' => $userId ?: null]) }}">{{ __('Clear filters') }}</a>
        @endif
    </form>
    @forelse($reviews as $r)
        <article class="surface p-3 mb-2 d-flex flex-wrap gap-3">
            <div class="flex-grow-1" style="min-width:0">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <a href="{{ route('admin.users.index', ['account' => $r->user->id]) }}" class="text-decoration-none flex-shrink-0" title="{{ __('admin_users.details') }}">
                        <x-avatar :user="$r->user" :size="40" :initials="true" />
                    </a>
                    <div class="flex-grow-1">
                        <a class="fw-semibold text-decoration-none" href="{{ route('admin.users.index', ['account' => $r->user->id]) }}">{{ $r->user->full_name }}</a>
                        <div class="small text-secondary">{{ '@'.$r->user->username }} · {{ $r->created_at->format('d M Y') }}</div>
                    </div>
                    <span class="text-nowrap" aria-label="{{ $r->rating }} / 5">@for($i = 1; $i <= 5; $i++)<i class="bi bi-star{{ $i <= $r->rating ? '-fill' : '' }} text-warning small" aria-hidden="true"></i>@endfor</span>
                </div>
                <a href="{{ route('products.show', $r->product) }}" class="d-inline-flex align-items-center gap-2 text-decoration-none mb-2">
                    <span class="rounded overflow-hidden flex-shrink-0" style="width:44px;height:44px"><x-product-image :product="$r->product" class="w-100 h-100 object-fit-cover" /></span>
                    <span class="fw-medium">{{ $r->product->name }}</span>
                </a>
                <p class="mb-2 text-break" dir="auto">{{ $r->comment ?: __('No comment.') }}</p>
                @if($r->ai_flag_reason || $r->moderation_status === 'pending')
                    <div class="bg-light rounded p-2 small">
                        <div class="fw-semibold mb-1"><i class="bi bi-flag me-1" aria-hidden="true"></i>{{ __('admin_reviews.reason') }}</div>
                        <div dir="auto">{{ $r->ai_flag_reason ?: __('admin_reviews.pending') }}</div>
                    </div>
                @endif
            </div>
            <div class="d-flex gap-2 align-items-start">
                @unless($r->moderation_status === 'approved')
                    <form method="POST" action="{{ route('admin.reviews.approve', $r) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-primary">{{ __('Publish') }}</button></form>
                @endunless
                @unless($r->moderation_status === 'rejected')
                    <form method="POST" action="{{ route('admin.reviews.reject', $r) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-light text-danger">{{ __('Reject') }}</button></form>
                @endunless
            </div>
        </article>
    @empty
        <x-empty icon="chat-square-heart" :title="$search !== '' || $rating ? __('No matching reviews') : ($status === 'flagged' ? __('No reviews need attention') : __('No reviews in this section'))" />
    @endforelse
    <div class="mt-3">{{ $reviews->links() }}</div>
</x-layouts.dashboard>
