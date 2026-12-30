<x-layouts.merchant :locale="$locale" :title="__('merchant.status')">
    <section class="merchant-container merchant-form-wrap">
        <a class="merchant-back" href="{{ route('home') }}">{{ __('merchant.home') }}</a>
        <ol class="merchant-progress" aria-label="{{ __('vendor_activity.review') }}">
            @foreach(['account','details','review'] as $step)
                <li @if($step === 'review') aria-current="step" @endif>{{ __('vendor_activity.'.$step) }}</li>
            @endforeach
        </ol>
        <div class="merchant-card merchant-form merchant-status">
            @if(session('success'))<p role="status" class="alert alert-success">{{ session('success') }}</p>@endif
            <span class="merchant-card-icon"><i class="bi bi-{{ $store->isApproved() ? 'check-circle' : ($store->status === 'pending' ? 'hourglass-split' : 'info-circle') }}" aria-hidden="true"></i></span>
            <h1>{{ __('merchant.'.$store->status) }}</h1>
            <strong>{{ $store->name }}</strong>
            <p>{{ __('merchant.'.$store->status.'_desc') }}</p>
            @if($store->status === 'rejected')
                <div class="alert alert-warning text-start">
                    <h2 class="h6 mb-2"><i class="bi bi-chat-left-text me-1" aria-hidden="true"></i>{{ __('store_feedback.feedback_heading') }}</h2>
                    <p class="mb-2 text-break" dir="auto" style="white-space:pre-wrap">{{ $store->rejection_reason ?: __('store_feedback.no_feedback') }}</p>
                    <hr>
                    <p class="mb-0 small">{{ __('store_feedback.rejected_next') }}</p>
                </div>
                <a class="merchant-button merchant-button--primary" href="{{ route('vendor.application', ['lang' => $locale, 'edit' => 1]) }}">{{ __('store_feedback.edit_resubmit') }}</a>
            @elseif($store->status === 'suspended')
                <div class="alert alert-danger text-start">
                    <h2 class="h6 mb-2">{{ __('store_feedback.feedback_heading') }}</h2>
                    <p class="mb-2 text-break" dir="auto" style="white-space:pre-wrap">{{ $store->rejection_reason ?: __('store_feedback.no_feedback') }}</p>
                    <p class="mb-0 small">{{ __('store_feedback.suspended_next') }}</p>
                </div>
            @elseif($store->status === 'pending')
                <div class="alert alert-light text-start border">
                    <strong>{{ __('store_feedback.pending_heading') }}</strong>
                    <p class="mb-0 small mt-1">{{ __('store_feedback.pending_next') }}</p>
                </div>
            @elseif($store->isApproved())
                <a class="merchant-button merchant-button--primary" href="{{ route('vendor.dashboard') }}">{{ __('merchant.dashboard') }}</a>
            @endif
            <a class="merchant-button merchant-button--outline" href="{{ route('home') }}">{{ __('merchant.home') }}</a>
        </div>
    </section>
</x-layouts.merchant>
