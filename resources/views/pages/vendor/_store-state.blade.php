{{-- Banner for stores that cannot sell yet. --}}
@if($store->status === 'pending')
    <div class="aurora p-4 mb-4 rounded-4">
        <h2 class="h5"><i class="bi bi-hourglass-split text-cherry" aria-hidden="true"></i> {{ __('store_feedback.pending_heading') }}</h2>
        <p class="mb-2">{{ __('store_feedback.pending_next') }}</p>
        <a href="{{ route('vendor.store.edit') }}">{{ __('store_feedback.edit_profile') }}</a>
    </div>
@elseif($store->status === 'rejected')
    <div class="alert alert-danger">
        <strong>{{ __('store_feedback.title.rejected') }}</strong>
        <p class="mt-2 mb-2 text-break" dir="auto" style="white-space:pre-wrap">{{ $store->rejection_reason ?: __('store_feedback.no_feedback') }}</p>
        <p class="mb-2">{{ __('store_feedback.rejected_next') }}</p>
        <a href="{{ route('vendor.store.edit') }}" class="alert-link">{{ __('store_feedback.edit_resubmit') }}</a>
    </div>
@elseif($store->status === 'suspended')
    <div class="alert alert-danger">
        <strong>{{ __('store_feedback.title.suspended') }}</strong>
        <p class="mt-2 mb-2">{{ __('store_feedback.suspended_notice') }}</p>
        @if($store->rejection_reason)
            <p class="mb-2 text-break" dir="auto" style="white-space:pre-wrap">{{ $store->rejection_reason }}</p>
        @endif
        <p class="mb-0">{{ __('store_feedback.suspended_next') }}</p>
    </div>
@elseif(! $store->hasActiveSubscription())
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
        <span class="me-auto"><strong>{{ __('store_feedback.subscription_ended') }}</strong> {{ __('store_feedback.subscription_next') }}</span>
        <a href="{{ route('vendor.subscription') }}" class="btn btn-sm btn-primary">{{ __('store_feedback.renew') }}</a>
    </div>
@endif
