@php
    $user = auth()->user();
    // Wishlist and assistant routes are limited to personal accounts; guests are sent to log in.
    $personalFeatures = $user === null || $user->isPersonal();
    $ownsStore = $user?->isPersonal() && $user->store?->isApproved();
@endphp

<footer class="storefront-footer">
    <div class="container">
        <div class="footer-columns">
            <div class="footer-brand">
                <a href="{{ route('home') }}"><x-logo light /></a>
                <p>{{ __('Give them what they truly wish for.') }}</p>
            </div>

            <nav aria-labelledby="footer-explore">
                <h2 id="footer-explore">{{ __('Explore') }}</h2>
                <ul>
                    <li><a href="{{ route('products.index') }}">{{ __('Discover gifts') }}</a></li>
                    <li><a href="{{ route('occasions.index') }}">{{ __('Occasions') }}</a></li>
                    <li><a href="{{ route('stores.index') }}">{{ __('Local stores') }}</a></li>
                </ul>
            </nav>

            <nav aria-labelledby="footer-community">
                <h2 id="footer-community">{{ __('Community') }}</h2>
                <ul>
                    @if($personalFeatures)
                        <li><a href="{{ route('wishlist.index') }}">{{ __('My wishlist') }}</a></li>
                    @endif
                    <li><a href="{{ route('home') }}#together-title">{{ __('Group gifting') }}</a></li>
                    @if($personalFeatures)
                        <li><a href="{{ route('chat.index') }}">{{ __('Wish Assistant') }}</a></li>
                    @endif
                </ul>
            </nav>

            <nav aria-labelledby="footer-business">
                <h2 id="footer-business">{{ __('For businesses') }}</h2>
                <ul>
                    <li>
                        <a href="{{ $ownsStore ? route('vendor.dashboard') : route('vendor.apply') }}">{{ $ownsStore ? __('merchant.dashboard') : __('Become a partner') }}</a>
                    </li>
                </ul>
            </nav>

            <div class="footer-contact">
                <h2>{{ __('Contact us') }}</h2>
                <ul>
                    <li>
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <a href="mailto:togift.support@gmail.com" dir="ltr">togift.support@gmail.com</a>
                    </li>
                    <li>
                        <i class="bi bi-telephone" aria-hidden="true"></i>
                        <a href="tel:+962775768258" dir="ltr">+962 77 576 8258</a>
                    </li>
                    <li>
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <span>{{ __('Amman, Jordan') }}</span>
                    </li>
                    <li>
                        <i class="bi bi-chat-heart" aria-hidden="true"></i>
                        <button type="button" class="footer-feedback" data-bs-toggle="modal" data-bs-target="#feedbackModal">{{ __('Share your feedback') }}</button>
                    </li>
                </ul>
            </div>
        </div>

        <p class="footer-bottom">&copy; {{ now()->year }} toGift. {{ __('All rights reserved.') }}</p>
    </div>
</footer>

<x-feedback-modal />
