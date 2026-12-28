<x-layouts.owner :store="$store" :title="__('owner.store')">
    @php
        $logo = \App\Support\StoreMedia::logo($store);
        $cover = \App\Support\StoreMedia::cover($store);
        $badges = \App\Models\StoreSustainabilityClaim::BADGES;
        $claims = $store->sustainabilityClaims->keyBy('badge');
        $availableBadges = array_diff_key($badges, $claims->all());
    @endphp
    <div class="store-studio owner-enter">
        <header class="store-studio-header">
            <div>
                <h1>{{ __('owner.store') }}</h1>
                <div class="store-studio-status">
                    <x-status-badge :status="$store->status" />
                    <span class="store-publish-state {{ $store->canSell() ? 'is-live' : '' }}"><i class="bi bi-{{ $store->isApproved() ? 'globe' : 'lock' }}" aria-hidden="true"></i> {{ __('owner.'.($store->canSell() ? 'store_live' : ($store->isApproved() ? 'store_paused' : 'store_not_public'))) }}</span>
                </div>
            </div>
            @if($store->isApproved())
                <a class="btn btn-outline-primary" href="{{ route('stores.show', $store) }}" target="_blank" rel="noopener">{{ __('owner.public_preview') }} <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
            @endif
        </header>
        @if($store->status === 'rejected')
            <div class="alert alert-warning">{{ __('owner.rejected') }}: {{ $store->rejection_reason }}</div>
        @endif

        <div class="store-studio-overview">
            <div class="owner-card store-overview-item">
                <span class="store-overview-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
                <div><span>{{ __('owner.followers') }}</span><strong>{{ number_format($store->followers_count) }}</strong></div>
            </div>
            @if($store->isApproved())
                <a href="{{ route('vendor.inbox') }}" class="owner-card store-overview-item">
                    <span class="store-overview-icon"><i class="bi bi-chat-dots" aria-hidden="true"></i></span>
                    <div><span>{{ __('owner.unread_messages') }}</span><strong>{{ number_format($unreadMessages) }}</strong></div>
                    <i class="bi bi-chevron-{{ app()->isLocale('ar') ? 'left' : 'right' }} ms-auto" aria-hidden="true"></i>
                </a>
            @endif
            <a href="{{ route('vendor.subscription') }}" class="owner-card store-overview-item">
                <span class="store-overview-icon"><i class="bi bi-credit-card" aria-hidden="true"></i></span>
                <div><span>{{ __('owner.subscription') }}</span><strong class="store-sub-status">{{ __('owner.'.($store->hasActiveSubscription() ? 'sub_active' : 'sub_inactive')) }}</strong></div>
            </a>
        </div>

        <form id="store-profile-form" method="POST" action="{{ route('vendor.store.update') }}" enctype="multipart/form-data"
              data-unsaved="{{ __('owner.unsaved') }}" data-invalid-file="{{ __('owner.invalid_file') }}" data-saving="{{ __('owner.saving') }}">
            @csrf @method('PUT')
            <div class="store-studio-grid">
                <section class="owner-card store-studio-editor" aria-labelledby="store-identity-title">
                    <h2 id="store-identity-title">{{ __('owner.identity') }}</h2>
                    <x-field name="name" :label="__('merchant.store_name')" :value="$store->name" maxlength="100" required />
                    <x-field name="description" type="textarea" :label="__('merchant.description')" :value="$store->description" maxlength="2000" rows="4" />
                    <div class="store-counter" aria-live="off"><span id="store-description-count">{{ mb_strlen(old('description', $store->description) ?? '') }}</span> / 2000</div>

                    <div class="store-studio-rule"></div>
                    <h2>{{ __('owner.contact') }}</h2>
                    <div class="store-contact-fields">
                        <x-field name="phone" type="tel" :label="__('merchant.phone')" :value="$store->phone" maxlength="20" dir="ltr" required />
                        <x-field name="governorate" type="select" :label="__('merchant.governorate')" required>
                            @foreach($governorates as $g)
                                <option value="{{ $g }}" @selected(old('governorate', $store->governorate) === $g)>{{ app()->getLocale() === 'ar' ? __('merchant.governorates.'.$g) : $g }}</option>
                            @endforeach
                        </x-field>
                    </div>
                    <x-field name="address" :label="__('merchant.address')" :value="$store->address" maxlength="255" required />

                    <details class="store-documents" @if($errors->has('document') || $store->status === 'rejected') open @endif>
                        <summary>
                            <span><i class="bi bi-file-earmark-lock" aria-hidden="true"></i> {{ __('owner.documents') }}</span>
                            <small class="{{ $store->document_path ? 'text-success' : 'text-secondary' }}">{{ __('owner.'.($store->document_path ? 'document_saved' : 'document_missing')) }}</small>
                        </summary>
                        <div class="store-documents-body" data-drop-zone="f-document">
                            <x-field name="document" type="file" :label="__('owner.document_change')" accept=".pdf,image/jpeg,image/png" :help="__('owner.private_doc')" />
                            <div class="text-danger small" data-file-error="f-document" role="alert"></div>
                        </div>
                    </details>
                </section>

                <section class="owner-card store-studio-brand" aria-labelledby="store-preview-title">
                    <div class="store-studio-brand-heading"><h2 id="store-preview-title">{{ __('owner.preview') }}</h2><span><i class="bi bi-eye" aria-hidden="true"></i> {{ __('owner.preview_draft') }}</span></div>
                    <div class="store-studio-preview">
                        <div class="store-studio-cover" data-drop-zone="f-cover">
                            <img data-store-cover @if($cover) src="{{ $cover }}" @else hidden @endif alt="">
                            <span data-store-cover-placeholder @if($cover) hidden @endif><i class="bi bi-shop" aria-hidden="true"></i></span>
                            <label class="store-media-edit" for="f-cover"><i class="bi bi-camera" aria-hidden="true"></i> {{ __('owner.cover_change') }}</label>
                        </div>
                        <div class="store-studio-preview-body">
                            <div class="store-studio-logo" data-drop-zone="f-logo">
                                <img data-store-logo @if($logo) src="{{ $logo }}" @else hidden @endif alt="">
                                <span data-store-logo-placeholder @if($logo) hidden @endif aria-hidden="true">{{ mb_substr(old('name', $store->name), 0, 1) }}</span>
                                <label class="store-logo-edit" for="f-logo" title="{{ __('owner.logo_change') }}"><i class="bi bi-camera" aria-hidden="true"></i><span class="visually-hidden">{{ __('owner.logo_change') }}</span></label>
                            </div>
                            <div class="store-preview-name-row">
                                <h3 id="store-preview-name" dir="auto">{{ old('name', $store->name) }}</h3>
                                @if($store->isApproved())
                                    <i class="bi bi-patch-check-fill" title="{{ __('Verified by toGift') }}" role="img" aria-label="{{ __('Verified by toGift') }}"></i>
                                    @if($store->approvedSustainabilityClaims->isNotEmpty())
                                        <span class="store-preview-green" title="{{ __('Sustainability badges') }}" role="img" aria-label="{{ __('Sustainability badges') }}"><i class="bi bi-tree-fill" aria-hidden="true"></i></span>
                                    @endif
                                @endif
                            </div>
                            <small>{{ number_format($store->followers_count) }} {{ $store->followers_count == 1 ? __('Follower') : __('Followers') }}</small>
                            <p id="store-preview-description" dir="auto" data-empty="{{ __('owner.no_description') }}">{{ old('description', $store->description) ?: __('owner.no_description') }}</p>
                        </div>
                    </div>
                    <div class="store-media-controls">
                        @foreach(['cover' => ['owner.cover_change', 'owner.cover_hint'], 'logo' => ['owner.logo_change', 'owner.logo_hint']] as $field => [$label, $hint])
                            <div class="store-media-field">
                                <label for="f-{{ $field }}" class="store-file-label"><i class="bi bi-upload" aria-hidden="true"></i> {{ __($label) }}</label>
                                <input class="visually-hidden" type="file" name="{{ $field }}" id="f-{{ $field }}" accept="image/jpeg,image/png,image/webp" aria-describedby="hint-{{ $field }}">
                                <small id="hint-{{ $field }}">{{ __($hint) }}</small>
                                <small class="store-file-name" data-file-name="f-{{ $field }}" aria-live="polite"></small>
                                <div class="text-danger small" data-file-error="f-{{ $field }}" role="alert">@error($field){{ $message }}@enderror</div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
            <div class="store-studio-save">
                <span data-store-dirty hidden>{{ __('owner.unsaved_short') }}</span>
                <a href="{{ route('vendor.store.edit') }}" class="btn btn-outline-secondary">{{ __('owner.cancel') }}</a>
                <button type="submit" class="btn btn-primary" id="store-save-button"><i class="bi bi-check2" aria-hidden="true"></i> {{ $store->status === 'rejected' ? __('merchant.resubmit') : __('owner.save') }}</button>
            </div>
        </form>

        <section class="owner-card store-studio-sustainability" id="sustainability" aria-labelledby="store-badges-title">
            <div class="store-sustain-heading">
                <h2 id="store-badges-title"><i class="bi bi-tree-fill" aria-hidden="true"></i> {{ __('Sustainability badges') }}</h2>
                <span>{{ __('owner.badge_public_hint') }}</span>
            </div>
            <div class="store-badge-grid">
                @foreach($badges as $key => $badge)
                    @php($claim = $claims->get($key))
                    <article class="store-badge-tile {{ $claim?->status === 'approved' ? 'is-approved' : '' }}">
                        <span class="store-badge-icon"><i class="bi bi-{{ $badge['icon'] }}" aria-hidden="true"></i></span>
                        <strong>{{ __($badge['label']) }}</strong>
                        @if($claim)
                            <x-status-badge :status="$claim->status" />
                            <details>
                                <summary>{{ __('Supporting information') }}</summary>
                                <p dir="auto">{{ $claim->evidence }}</p>
                                <form method="POST" action="{{ route('vendor.store.sustainability.destroy', $claim) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">{{ $claim->status === 'approved' ? __('owner.remove_badge') : __('Withdraw request') }}</button>
                                </form>
                            </details>
                        @else
                            <small>{{ __('owner.badge_not_requested') }}</small>
                        @endif
                    </article>
                @endforeach
            </div>
            @if($store->isApproved() && $availableBadges)
                <details class="store-badge-request" @if($errors->has('badge') || $errors->has('evidence')) open @endif>
                    <summary><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('owner.request_badge') }}</summary>
                    <form method="POST" action="{{ route('vendor.store.sustainability.store') }}">
                        @csrf
                        <x-field name="badge" type="select" :label="__('Sustainability badge')" required>
                            @foreach($availableBadges as $key => $badge)
                                <option value="{{ $key }}" @selected(old('badge') === $key)>{{ __($badge['label']) }}</option>
                            @endforeach
                        </x-field>
                        <x-field name="evidence" type="textarea" :label="__('Supporting information')" :help="__('Describe the practice and provide a supporting reference or certificate link if available. Do not include confidential personal data.')" maxlength="2000" rows="3" required />
                        <button class="btn btn-primary" type="submit">{{ __('Submit for review') }}</button>
                    </form>
                </details>
            @endif
        </section>
    </div>
    <script src="{{ asset('js/owner-store.js') }}" defer></script>
</x-layouts.owner>
