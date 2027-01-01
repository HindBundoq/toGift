<?php
namespace App\Notifications;

class VendorActivity extends AppNotification
{
    public function __construct(public string $event, public int $reference, public ?string $productName = null, public ?string $reason = null) {}
    public function toArray(object $notifiable): array
    {
        $data = parent::toArray($notifiable);
        if (in_array($this->event, ['product_blocked', 'product_unblocked'], true)) {
            $data['product_id'] = $this->reference;
        }
        return $data;
    }

    protected function title(): string { return match ($this->event) { 'order' => 'New paid order', 'product_blocked' => 'Gift blocked', 'product_unblocked' => 'Gift unblocked', default => 'New customer message' }; }
    protected function body(): string { return match ($this->event) { 'order' => 'An order is ready for preparation.', 'product_blocked' => $this->productName.': '.$this->reason, 'product_unblocked' => $this->productName, default => 'Open your inbox to reply.' }; }
    protected function icon(): string { return match ($this->event) { 'order' => 'clipboard-check', 'product_blocked', 'product_unblocked' => 'gift', default => 'chat-dots' }; }
    protected function url(): string { return match ($this->event) { 'order' => route('vendor.orders.index'), 'product_blocked', 'product_unblocked' => route('vendor.products.index'), default => route('vendor.inbox', ['customer' => $this->reference]) }; }
}
