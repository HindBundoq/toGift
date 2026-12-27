<x-layouts.owner :store="$store" :title="__('owner.store')">
    @php($logo = \App\Support\ImageStore::url($store->logo_path))
    <section class="owner-welcome owner-enter"><div><h1><i class="bi bi-shop" aria-hidden="true"></i> {{ __('owner.store') }}</h1><p>{{ __('owner.store_intro') }}</p></div></section>
    @if($store->status === 'rejected')
        <div class="alert alert-warning">{{ __('owner.rejected') }}: {{ $store->rejection_reason }}</div>
    @endif
    <form id="store-profile-form" method="POST" action="{{ route('vendor.store.update') }}" enctype="multipart/form-data"
          data-unsaved="{{ __('owner.unsaved') }}" data-invalid-file="{{ __('owner.invalid_file') }}" data-saving="{{ __('owner.saving') }}">
        @csrf @method('PUT')
        <div class="store-profile-grid owner-enter">
            <div class="store-profile-fields">
                <section class="owner-card store-info-card">
                    <h2><i class="bi bi-shop"></i> {{ __('owner.identity') }}</h2>
                    <x-field name="name" :label="__('merchant.store_name')" :value="$store->name" maxlength="100" required />
                    <x-field name="description" type="textarea" :label="__('merchant.description')" :value="$store->description" maxlength="2000" />
                    <div class="store-counter" aria-live="off"><span id="store-description-count">0</span> / 2000</div>
                </section>
                <section class="owner-card store-logo-card">
                    <h2><i class="bi bi-image"></i> {{ __('merchant.logo') }}</h2>
                    <div class="store-logo-frame"><img data-store-logo @if($logo) src="{{ $logo }}" @else hidden @endif alt=""><span data-store-logo-placeholder @if($logo) hidden @endif><i class="bi bi-gift"></i></span></div>
                    <div class="store-drop" data-drop-zone="f-logo">
                        <x-field name="logo" type="file" :label="__('owner.logo_change')" accept="image/jpeg,image/png,image/webp" :help="__('owner.logo_hint')" />
                        <small>{{ __('owner.drop') }}</small>
                        <div class="text-danger small" data-file-error="f-logo" role="alert"></div>
                    </div>
                </section>
                <section class="owner-card">
                    <h2><i class="bi bi-telephone"></i> {{ __('owner.contact') }}</h2>
                    <x-field name="phone" type="tel" :label="__('merchant.phone')" :value="$store->phone" maxlength="20" dir="ltr" required />
                    <x-field name="governorate" type="select" :label="__('merchant.governorate')" required>
                        @foreach($governorates as $g)
                            <option value="{{ $g }}" @selected(old('governorate', $store->governorate) === $g)>{{ app()->getLocale() === 'ar' ? __('merchant.governorates.'.$g) : $g }}</option>
                        @endforeach
                    </x-field>
                    <x-field name="address" :label="__('merchant.address')" :value="$store->address" maxlength="255" required />
                </section>
                <section class="owner-card">
                    <h2><i class="bi bi-file-earmark-check"></i> {{ __('owner.documents') }}</h2>
                    <p class="store-document-state"><i class="bi bi-{{ $store->document_path ? 'check-circle' : 'file-earmark' }}"></i> {{ __('owner.'.($store->document_path ? 'document_saved' : 'document_missing')) }}</p>
                    <div class="store-drop" data-drop-zone="f-document">
                        <x-field name="document" type="file" :label="__('owner.document_change')" accept=".pdf,image/jpeg,image/png" :help="__('owner.private_doc')" />
                        <small>{{ __('owner.drop') }}</small>
                        <div class="text-danger small" data-file-error="f-document" role="alert"></div>
                    </div>
                </section>
            </div>
            <aside class="store-profile-aside">
                <section class="owner-card">
                    <h2><i class="bi bi-eye"></i> {{ __('owner.preview') }}</h2>
                    <div class="store-preview">
                        <div class="store-logo-frame"><img data-store-logo @if($logo) src="{{ $logo }}" @else hidden @endif alt=""><span data-store-logo-placeholder @if($logo) hidden @endif><i class="bi bi-gift"></i></span></div>
                        <h3 id="store-preview-name">{{ old('name', $store->name) }}</h3>
                        <p id="store-preview-description" data-empty="{{ __('owner.no_description') }}">{{ old('description', $store->description) ?: __('owner.no_description') }}</p>
                        <p><i class="bi bi-geo-alt"></i> <span id="store-preview-governorate"></span>، {{ __('owner.jordan') }}</p>
                    </div>
                    @if($store->isApproved())
                        <a class="btn btn-outline-primary w-100 mt-3" href="{{ route('stores.show', $store) }}" target="_blank" rel="noopener">{{ __('owner.public_preview') }} <i class="bi bi-box-arrow-up-right"></i></a>
                    @endif
                </section>
                <section class="owner-card">
                    <div class="store-status-panel {{ $store->isApproved() ? 'store-status-good' : '' }}"><i class="bi bi-shield-check"></i><strong>{{ __('owner.'.$store->status) }}</strong></div>
                    <div class="store-status-panel {{ $store->hasActiveSubscription() ? 'store-status-good' : '' }}"><i class="bi bi-credit-card"></i><div><strong>{{ __('owner.'.($store->hasActiveSubscription() ? 'sub_active' : 'sub_inactive')) }}</strong><p class="mb-0">{{ __('owner.until') }}: {{ $store->subscription_ends_at?->format('Y-m-d') ?? '—' }}</p></div></div>
                </section>
            </aside>
        </div>
        <div class="store-save-actions">
            <a href="{{ route('vendor.store.edit') }}" class="btn btn-outline-primary">{{ __('owner.cancel') }}</a>
            <button type="submit" class="btn btn-primary" id="store-save-button"><i class="bi bi-check2"></i> {{ $store->status === 'rejected' ? __('merchant.resubmit') : __('owner.save') }}</button>
        </div>
    </form>

    <section class="owner-card mt-4" id="sustainability">
        <h2><i class="bi bi-tree" aria-hidden="true"></i> {{ __('Sustainability badges') }}</h2>
        <p class="text-secondary small">{{ __('Request badges that accurately describe your store. Supporting information is private and badges appear only after review.') }}</p>
        @foreach($store->sustainabilityClaims as $claim)
            <div class="border rounded-3 p-3 mb-2">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <strong>{{ __(\App\Models\StoreSustainabilityClaim::BADGES[$claim->badge]['label']) }}</strong>
                    <x-status-badge :status="$claim->status" />
                </div>
                <p class="small text-break mt-2 mb-2" dir="auto">{{ $claim->evidence }}</p>
                <form method="POST" action="{{ route('vendor.store.sustainability.destroy', $claim) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-secondary btn-sm" type="submit">{{ __('Withdraw request') }}</button>
                </form>
            </div>
        @endforeach
        @php($availableBadges = array_diff_key(\App\Models\StoreSustainabilityClaim::BADGES, array_flip($store->sustainabilityClaims->pluck('badge')->all())))
        @if($store->isApproved() && $availableBadges)
            <form method="POST" action="{{ route('vendor.store.sustainability.store') }}" class="mt-3">
                @csrf
                <x-field name="badge" type="select" :label="__('Sustainability badge')" required>
                    @foreach($availableBadges as $key => $badge)
                        <option value="{{ $key }}" @selected(old('badge') === $key)>{{ __($badge['label']) }}</option>
                    @endforeach
                </x-field>
                <x-field name="evidence" type="textarea" :label="__('Supporting information')" :help="__('Describe the practice and provide a supporting reference or certificate link if available. Do not include confidential personal data.')" maxlength="2000" rows="4" required />
                <button class="btn btn-primary" type="submit">{{ __('Submit for review') }}</button>
            </form>
        @endif
    </section>
    <script src="{{ asset('js/owner-store.js') }}" defer></script>
</x-layouts.owner>
