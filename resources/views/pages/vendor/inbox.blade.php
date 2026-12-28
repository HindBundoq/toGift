<x-layouts.owner :store="$store" :title="__('owner.inbox')">
    <div class="store-studio owner-enter owner-inbox" data-owner-inbox
         data-poll-url="{{ request()->fullUrlWithQuery(['inbox_fragment' => 1]) }}"
         data-live="{{ $threads->currentPage() === 1 && (!$history || $history->currentPage() === 1) ? '1' : '0' }}">
        <div class="owner-inbox-grid {{ $customer ? 'has-thread' : '' }}">
            <section class="owner-card owner-inbox-list" aria-label="{{ __('owner.inbox') }}">
                <div class="inbox-list-heading">
                    <h1>{{ __('owner.inbox') }}</h1>
                    <form method="GET" action="{{ route('vendor.inbox', $customer ? ['customer' => $customer->id] : []) }}" class="inbox-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" name="q" class="form-control" maxlength="100" value="{{ $search }}" placeholder="{{ __('owner.inbox_search') }}" aria-label="{{ __('owner.inbox_search') }}">
                        <button type="submit" class="btn btn-light btn-sm" aria-label="{{ __('owner.inbox_search') }}"><i class="bi bi-arrow-return-left" aria-hidden="true"></i></button>
                    </form>
                    @if($search !== '')
                        <a class="inbox-clear" href="{{ route('vendor.inbox', $customer ? ['customer' => $customer->id] : []) }}">{{ __('owner.inbox_clear') }}</a>
                    @endif
                </div>
                <div class="inbox-thread-scroll" data-inbox-list>
                    @include('pages.vendor._inbox-thread-list')
                </div>
            </section>
            <section class="owner-card owner-inbox-conversation" aria-label="{{ __('owner.inbox') }}">
                @if($customer)
                    <header>
                        <a class="btn btn-light inbox-back" href="{{ route('vendor.inbox', ['q' => $search ?: null, 'page' => $threads->currentPage() > 1 ? $threads->currentPage() : null]) }}" aria-label="{{ __('owner.inbox_back') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
                        <x-avatar :user="$customer" :size="42" />
                        <strong>{{ $customer->full_name }}</strong>
                        <a href="{{ request()->url() }}" class="btn btn-light btn-sm ms-auto" title="{{ __('owner.refresh_inbox') }}" aria-label="{{ __('owner.refresh_inbox') }}"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></a>
                    </header>
                    <div class="owner-inbox-messages" data-inbox-messages tabindex="0" aria-label="{{ __('owner.inbox_history') }}">
                        @include('pages.vendor._inbox-messages')
                    </div>
                    <form method="POST" action="{{ route('vendor.inbox.send', $customer) }}" class="owner-inbox-send">
                        @csrf
                        <label for="vendor-message" class="visually-hidden">{{ __('owner.message_reply') }}</label>
                        <textarea id="vendor-message" name="body" class="form-control @error('body') is-invalid @enderror" rows="2" maxlength="2000" placeholder="{{ __('owner.message_reply') }}" required>{{ old('body') }}</textarea>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-send" aria-hidden="true"></i> {{ __('owner.message_send') }}</button>
                        @error('body')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </form>
                @else
                    <div class="owner-inbox-empty inbox-placeholder">
                        <span class="inbox-placeholder-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
                        <strong>{{ __('owner.select_message') }}</strong>
                    </div>
                @endif
            </section>
        </div>
    </div>
    <script src="{{ asset('js/owner-inbox.js') }}" defer></script>
</x-layouts.owner>
