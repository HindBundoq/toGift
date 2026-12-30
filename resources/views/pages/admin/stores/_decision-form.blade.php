@php($suspending = $store->isApproved())
@php($codes = $suspending ? ['policy', 'fulfilment', 'verification', 'other'] : ['missing_document', 'invalid_document', 'incorrect_details', 'activity_mismatch', 'other'])
<details class="admin-reject-disclosure" @if($errors->has('reason_code') || $errors->has('rejection_reason')) open @endif>
    <summary>{{ __('admin_stores.'.($suspending ? 'suspend' : 'reject')) }}</summary>
    <form method="POST" action="{{ route($suspending ? 'admin.stores.suspend' : 'admin.stores.reject', $store) }}" class="admin-decision-form mt-3">
        @csrf @method('PATCH')
        <p class="admin-section-note">{{ __('admin_stores.feedback_help') }}</p>
        <label for="decision-reason" class="form-label">{{ __('admin_stores.reason_category') }}</label>
        <select class="form-select" id="decision-reason" name="reason_code" required>
            <option value="">{{ __('admin_stores.select_reason') }}</option>
            @foreach($codes as $code)
                <option value="{{ $code }}" @selected(old('reason_code') === $code)>{{ __('admin_stores.reason_codes.'.$code) }}</option>
            @endforeach
        </select>
        @error('reason_code')<p class="text-danger small mb-0">{{ $message }}</p>@enderror
        <label for="decision-notes" class="form-label">{{ __('admin_stores.feedback_notes') }}</label>
        <textarea id="decision-notes" name="rejection_reason" class="form-control" rows="3" maxlength="350" placeholder="{{ __('admin_stores.feedback_placeholder') }}">{{ old('rejection_reason') }}</textarea>
        @error('rejection_reason')<p class="text-danger small mb-0">{{ $message }}</p>@enderror
        <p class="admin-section-note">{{ __('admin_stores.feedback_recipient') }}</p>
        <button type="submit" class="btn btn-outline-danger w-100">{{ __('admin_stores.'.($suspending ? 'confirm_suspend_action' : 'confirm_reject_action')) }}</button>
    </form>
</details>
