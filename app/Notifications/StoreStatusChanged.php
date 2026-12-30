<?php

namespace App\Notifications;

use App\Models\Store;

class StoreStatusChanged extends AppNotification
{
    public function __construct(public Store $store) {}

    protected function title(): string
    {
        return in_array($this->store->status, ['approved', 'rejected', 'suspended', 'pending'], true)
            ? __('store_feedback.title.'.$this->store->status)
            : __('store_feedback.updated');
    }

    protected function body(): string
    {
        $reason = trim((string) $this->store->rejection_reason);

        return match ($this->store->status) {
            'approved' => $this->store->hasActiveSubscription()
                ? __('store_feedback.approved_active')
                : __('store_feedback.approved_inactive'),
            'rejected' => __('store_feedback.rejected_notice').' '
                .($reason !== '' ? __('store_feedback.reason_value', ['reason' => $reason]).' ' : '')
                .__('store_feedback.rejected_next'),
            'suspended' => __('store_feedback.suspended_notice').' '
                .($reason !== '' ? __('store_feedback.reason_value', ['reason' => $reason]).' ' : '')
                .__('store_feedback.suspended_next'),
            default => __('store_feedback.updated'),
        };
    }

    protected function url(): ?string
    {
        return $this->store->owner->isPersonal() && ! $this->store->isApproved()
            ? route('vendor.application')
            : route('vendor.dashboard');
    }

    protected function icon(): string
    {
        return 'shop';
    }
}
