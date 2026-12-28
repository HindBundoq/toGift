@forelse($threads as $thread)
    <a href="{{ route('vendor.inbox', ['customer' => $thread->id, 'q' => $search ?: null, 'page' => $threads->currentPage() > 1 ? $threads->currentPage() : null]) }}"
       class="owner-inbox-thread {{ $customer?->id == $thread->id ? 'is-active' : '' }}"
       @if($customer?->id == $thread->id) aria-current="page" @endif>
        <span class="owner-inbox-avatar" aria-hidden="true">{{ mb_substr($thread->first_name, 0, 1) }}{{ mb_substr($thread->last_name ?? '', 0, 1) }}</span>
        <div>
            <strong>{{ $thread->first_name }} {{ $thread->last_name }}</strong>
            <small dir="auto">{{ \Illuminate\Support\Str::limit($thread->body, 65) }}</small>
        </div>
        <span class="inbox-thread-meta">
            <time datetime="{{ $thread->created_at }}">{{ \Illuminate\Support\Carbon::parse($thread->created_at)->translatedFormat('d M') }}</time>
            @if($unread->get($thread->id))
                <span class="owner-inbox-unread" aria-label="{{ __('owner.inbox_unread', ['count' => $unread->get($thread->id)]) }}">{{ $unread->get($thread->id) }}</span>
            @endif
        </span>
    </a>
@empty
    <div class="owner-inbox-empty">
        <i class="bi {{ $search !== '' ? 'bi-search' : 'bi-chat-dots' }}" aria-hidden="true"></i>
        <strong>{{ $search !== '' ? __('owner.inbox_no_results') : __('owner.no_messages') }}</strong>
    </div>
@endforelse
{{ $threads->links() }}
