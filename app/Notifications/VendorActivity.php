<?php
namespace App\Notifications;

class VendorActivity extends AppNotification
{
    public function __construct(public string $event, public int $reference) {}
    protected function title(): string { return $this->event === 'order' ? 'New paid order' : 'New customer message'; }
    protected function body(): string { return $this->event === 'order' ? 'An order is ready for preparation.' : 'Open your inbox to reply.'; }
    protected function icon(): string { return $this->event === 'order' ? 'clipboard-check' : 'chat-dots'; }
    protected function url(): string { return $this->event === 'order' ? route('vendor.orders.index') : route('vendor.inbox', ['customer' => $this->reference]); }
}
