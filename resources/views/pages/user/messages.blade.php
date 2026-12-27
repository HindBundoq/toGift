@php
    $activePeer ??= null;
    $activeStore ??= null;
    $active = $activePeer ?? $activeStore;
    // Keeps the selected tab and list page while moving between conversations.
    $listQuery = array_filter(['tab' => $tab === 'all' ? null : $tab, 'page' => $threads->currentPage() > 1 ? $threads->currentPage() : null]);
    $activeKind = $activeStore ? 'store' : 'person';
    $activeName = $activeStore?->name ?? $activePeer?->full_name;
@endphp

<x-layouts.app :title="__('Messages')">
    <div class="container messaging {{ $active ? 'messaging--open' : '' }}">
        <aside class="messaging__sidebar" aria-labelledby="messaging-title">
            <div class="messaging__head">
                <h1 id="messaging-title">{{ __('Messages') }}</h1>
                <nav class="messaging__tabs" aria-label="{{ __('Filter conversations') }}">
                    @foreach(['all' => 'All', 'people' => 'People', 'stores' => 'Stores'] as $key => $label)
                        <a href="{{ url()->current() }}{{ $key === 'all' ? '' : '?tab='.$key }}" @if($tab === $key) aria-current="true" @endif>{{ __($label) }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="messaging__list">
                @forelse($threads as $thread)
                    @php
                        $isStore = $thread->kind === 'store';
                        $peer = $isStore ? $stores->get($thread->peer_id) : $users->get($thread->peer_id);
                        $count = $isStore ? ($storeUnread[$thread->peer_id] ?? 0) : ($unread[$thread->peer_id] ?? 0);
                        $selected = $active && $thread->kind === $activeKind && (int) $thread->peer_id === $active->id;
                        $sentAt = \Illuminate\Support\Carbon::parse($thread->created_at);
                    @endphp
                    @continue(!$peer)
                    <a @class(['messaging__thread', 'is-unread' => $count]) @if($selected) aria-current="page" data-active-thread @endif
                        href="{{ route($isStore ? 'store-messages.show' : 'messages.show', [$peer, ...$listQuery]) }}">
                        @if($isStore)
                            <x-store-avatar :store="$peer" :size="46" />
                        @else
                            <x-avatar :user="$peer" :size="46" />
                        @endif
                        <span class="messaging__summary">
                            <span class="messaging__row">
                                <strong dir="auto">{{ $isStore ? $peer->name : $peer->full_name }}</strong>
                                <time datetime="{{ $sentAt->toIso8601String() }}" data-thread-time>{{ $sentAt->diffForHumans() }}</time>
                            </span>
                            <span class="messaging__row">
                                <span class="messaging__preview" dir="auto" data-thread-preview>{{ $thread->body }}</span>
                                @if($count)
                                    <span class="badge rounded-pill text-bg-primary" data-thread-unread="{{ $count }}">{{ $count }}<span class="visually-hidden"> {{ __('unread') }}</span></span>
                                @endif
                            </span>
                        </span>
                    </a>
                @empty
                    <div class="messaging__empty">
                        <i class="bi bi-chat-dots" aria-hidden="true"></i>
                        <h2>{{ __('No conversations yet') }}</h2>
                        <p>{{ __('Open a profile or store to start a conversation.') }}</p>
                    </div>
                @endforelse
            </div>
            @if($threads->hasPages())
                <div class="messaging__pages">{{ $threads->onEachSide(0)->links() }}</div>
            @endif
        </aside>

        @if($active)
            <section class="messaging__conversation" aria-labelledby="conversation-title">
                <header class="messaging__head messaging__peer">
                    <a class="messaging__back" href="{{ route('messages.index', $listQuery) }}" aria-label="{{ __('Back to messages') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
                    @if($activeStore)
                        <x-store-avatar :store="$activeStore" :size="40" />
                    @else
                        <x-avatar :user="$activePeer" :size="40" />
                    @endif
                    <h2 id="conversation-title" dir="auto">{{ $activeName }}</h2>
                </header>

                <div class="messaging__log" role="log" aria-live="polite" aria-labelledby="conversation-title" tabindex="0" data-message-log></div>

                <form class="messaging__composer" method="POST" data-message-form
                    action="{{ $activeStore ? route('store-messages.send', $activeStore) : route('messages.store', $activePeer) }}"
                    data-poll="{{ $activeStore ? route('store-messages.poll', $activeStore) : route('messages.poll', $activePeer) }}"
                    data-error="{{ __('Unable to load or send messages. Try again.') }}">
                    @csrf
                    <p class="messaging__error" role="status" data-message-status></p>
                    <div class="messaging__input">
                        <label for="message-body" class="visually-hidden">{{ __('Message') }}</label>
                        <textarea id="message-body" name="body" maxlength="2000" required rows="1" dir="auto" placeholder="{{ __('Message') }}"></textarea>
                        <button class="btn btn-primary" type="submit" aria-label="{{ __('Send message') }}"><i class="bi bi-send" aria-hidden="true"></i></button>
                    </div>
                </form>
            </section>
        @else
            <div class="messaging__conversation messaging__placeholder">
                <i class="bi bi-chat-heart" aria-hidden="true"></i>
                <p>{{ __('Select a conversation') }}</p>
            </div>
        @endif
    </div>
</x-layouts.app>
