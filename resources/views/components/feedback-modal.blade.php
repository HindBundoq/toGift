@php($user = auth()->user())

<div class="modal fade feedback-modal" id="feedbackModal" tabindex="-1" aria-labelledby="feedback-title" aria-describedby="feedback-description" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-body">
                <button type="button" class="btn-close feedback-modal__close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                <h2 id="feedback-title">{{ __("We'd love to hear from you.") }}</h2>
                <p class="text-secondary" id="feedback-description">{{ __('Share an idea, suggestion, or anything on your mind.') }}</p>

                <form method="POST" action="{{ route('feedback.store') }}" novalidate data-feedback-form
                    data-error="{{ __('We could not send your feedback. Please try again later.') }}"
                    data-throttled="{{ __('Too many attempts. Please wait a few minutes and try again.') }}"
                    data-expired="{{ __('Your session expired. Reload the page and try again.') }}">
                    @csrf
                    <div class="d-none" aria-hidden="true">
                        <input type="text" name="contact_reference" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="feedback-name">{{ __('Name') }} <span class="text-secondary">({{ __('optional') }})</span></label>
                        <input class="form-control" id="feedback-name" name="name" value="{{ $user?->name }}" maxlength="100" autocomplete="name" dir="auto" aria-describedby="feedback-name-error">
                        <div class="invalid-feedback" id="feedback-name-error"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="feedback-email">{{ __('Email') }} <span class="text-secondary">({{ __('optional') }})</span></label>
                        <input class="form-control" type="email" id="feedback-email" name="email" value="{{ $user?->email }}" maxlength="254" autocomplete="email" dir="ltr" aria-describedby="feedback-email-error">
                        <div class="invalid-feedback" id="feedback-email-error"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="feedback-message">{{ __('Message') }}</label>
                        <textarea class="form-control" id="feedback-message" name="message" rows="4" minlength="5" maxlength="2000" required dir="auto" aria-describedby="feedback-privacy feedback-message-error"></textarea>
                        <div class="invalid-feedback" id="feedback-message-error"></div>
                        <div class="form-text" id="feedback-privacy">{{ __("Please don't include passwords or payment details.") }}</div>
                    </div>
                    <p class="feedback-modal__status" role="status" tabindex="-1" data-feedback-status></p>
                    <button type="submit" class="btn btn-primary w-100">
                        <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span>
                        {{ __('Send feedback') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
