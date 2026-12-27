@props(['user' => null])
@php($thread = (string) \Illuminate\Support\Str::uuid())
@php($canChat = $user?->isPersonal() === true)

<div class="wish-assistant" data-wish-assistant data-authenticated="{{ $canChat ? 'true' : 'false' }}"
     data-thread="{{ $thread }}" data-history-url="{{ route('chat.widget') }}"
     data-send-url="{{ route('chat.store') }}" data-full-url="{{ route('chat.index', ['thread' => $thread]) }}"
     data-login-url="{{ route('login') }}" data-view-label="{{ __('View gift') }}"
     data-add-label="{{ __('Add to wishlist') }}" data-added-label="{{ __('Added to wishlist') }}"
     data-wishlist-label="{{ __('On your wishlist') }}" data-jod-label="{{ __('JOD') }}"
     data-wishlist-url-page="{{ route('wishlist.index') }}" data-restore-label="{{ __('Restore chat') }}"
     data-minimize-label="{{ __('Minimize chat') }}"
     data-history-error="{{ __('Could not load this conversation. Please try again.') }}"
     data-send-error="{{ __('Wish Assistant could not reply. Please try again.') }}"
     data-add-error="{{ __('Could not add this gift to your wishlist.') }}"
     data-image-prompt="{{ __('Find a gift from a photo') }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <button class="wish-assistant__launcher" type="button" data-wish-open aria-controls="wish-assistant-panel" aria-expanded="false" aria-label="{{ __('Open Wish Assistant') }}">
        <i class="bi bi-stars" aria-hidden="true"></i>
        <span class="wish-assistant__tooltip" aria-hidden="true">{{ __('Need help finding a gift?') }}</span>
    </button>

    <section class="wish-assistant__panel" id="wish-assistant-panel" data-wish-panel role="dialog" aria-labelledby="wish-assistant-title" aria-modal="false" hidden>
        <header class="wish-assistant__header">
            <span class="wish-assistant__header-icon" aria-hidden="true"><i class="bi bi-stars"></i></span>
            <div class="wish-assistant__heading">
                <h2 id="wish-assistant-title">{{ __('Wish Assistant') }}</h2>
                <p>{{ __('Your AI gifting companion') }}</p>
            </div>
            <div class="wish-assistant__header-actions">
                <button type="button" data-wish-new aria-label="{{ __('New conversation') }}" title="{{ __('New conversation') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                <a data-wish-full href="{{ route('chat.index', ['thread' => $thread]) }}" aria-label="{{ __('Expand to full assistant') }}" title="{{ __('Expand to full assistant') }}"><i class="bi bi-arrows-angle-expand" aria-hidden="true"></i></a>
                <button type="button" data-wish-minimize aria-label="{{ __('Minimize chat') }}" title="{{ __('Minimize chat') }}" aria-expanded="true"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                <button type="button" data-wish-close aria-label="{{ __('Close chat') }}" title="{{ __('Close chat') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
        </header>

        <div class="wish-assistant__body" data-wish-body>
            <div class="wish-assistant__welcome" data-wish-welcome>
                <div class="wish-assistant__welcome-mark" aria-hidden="true"><i class="bi bi-stars"></i></div>
                <p>{{ __('Hey there! Finding the perfect gift can be tricky. Tell me who you\'re shopping for, and I\'ll help you make their day.') }}</p>
            </div>
            <div class="wish-assistant__messages" data-wish-messages role="log" aria-live="polite" aria-relevant="additions text" aria-label="{{ __('Conversation') }}"></div>
            <div class="wish-assistant__prompts" data-wish-prompts aria-label="{{ __('Quick prompts') }}">
                <button type="button" data-wish-prompt="birthday" data-prompt-text="{{ __('Find a birthday gift') }}">{{ __('Find a birthday gift') }}</button>
                <button type="button" data-wish-prompt="budget" data-prompt-text="{{ __('Find gifts under 30 JOD') }}">{{ __('Gifts under 30 JOD') }}</button>
                <button type="button" data-wish-prompt="photo" data-prompt-text="{{ __('Find a gift from a photo') }}">{{ __('Find a gift from a photo') }}</button>
            </div>
            <div class="wish-assistant__guest" data-wish-guest @if($canChat) hidden @endif>
                <p>{{ __('Sign in to start a conversation with Wish Assistant.') }}</p>
                <a class="btn btn-primary" href="{{ route('login') }}">{{ __('Log in') }}</a>
            </div>
        </div>

        @if($canChat)
            <form class="wish-assistant__composer" data-wish-form enctype="multipart/form-data">
                @csrf
                <div class="wish-assistant__options">
                    <label class="wish-assistant__upload" for="wish-assistant-image">
                        <i class="bi bi-image" aria-hidden="true"></i><span>{{ __('Add a photo') }}</span>
                    </label>
                    <input class="visually-hidden" id="wish-assistant-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-wish-image>
                    <label class="wish-assistant__budget" for="wish-assistant-budget">
                        <span>{{ __('Budget (JOD)') }}</span>
                        <input id="wish-assistant-budget" name="budget" type="number" min="0" max="100000" step="0.001" inputmode="decimal" placeholder="{{ __('Any budget') }}">
                    </label>
                    <label class="wish-assistant__personalize"><input type="checkbox" name="personalize" value="1"> <span>{{ __('Use my occasions and wishlist preferences') }}</span></label>
                </div>
                <p class="wish-assistant__file" data-wish-file hidden></p>
                <div class="wish-assistant__input-row">
                    <label class="visually-hidden" for="wish-assistant-message">{{ __('Your message') }}</label>
                    <textarea id="wish-assistant-message" name="message" rows="1" maxlength="1000" dir="auto" placeholder="{{ __('Tell me who the gift is for...') }}"></textarea>
                    <button class="wish-assistant__send" type="submit" data-wish-send aria-label="{{ __('Send') }}"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
                </div>
                <p class="wish-assistant__status" data-wish-loading role="status" hidden><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> {{ __('Finding thoughtful gifts...') }}</p>
                <div class="wish-assistant__error" data-wish-error role="alert" hidden><span data-wish-error-text></span><button type="button" data-wish-retry>{{ __('Retry') }}</button></div>
            </form>
        @endif
    </section>
</div>
