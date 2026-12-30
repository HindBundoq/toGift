<x-layouts.dashboard :title="__('Group gifts')" area="admin">
    @php
        $ar = app()->getLocale() === 'ar';
    @endphp
    <a class="btn btn-light mb-3" href="{{ route('admin.group-gifts.index') }}">{{ $ar ? 'العودة للهدايا الجماعية' : 'Back to group gifts' }}</a>
    <div class="surface p-3 mb-3">
        <h2 class="h5">{{ $groupGift->wishlistItem?->product?->name ?? '—' }}</h2>
        <x-status-badge :status="$groupGift->status" />
        <dl class="row mt-3 mb-0">
            <dt class="col-sm-4">{{ $ar ? 'المستلم' : 'Recipient' }}</dt><dd class="col-sm-8">{{ $groupGift->wishlistItem?->user?->full_name ?? '—' }}</dd>
            <dt class="col-sm-4">{{ $ar ? 'المنظم' : 'Organizer' }}</dt><dd class="col-sm-8">{{ $groupGift->creator?->full_name ?? '—' }}</dd>
            <dt class="col-sm-4">{{ $ar ? 'المبلغ المحصّل' : 'Collected' }}</dt><dd class="col-sm-8">{{ \App\Support\Money::fromFils($groupGift->collectedFils()) }} / {{ \App\Support\Money::fromFils($groupGift->targetFils()) }} JOD</dd>
            <dt class="col-sm-4">{{ __('Deadline') }}</dt><dd class="col-sm-8">{{ $groupGift->deadline_at?->format('d M Y') }}</dd>
        </dl>
        @if($groupGift->order)<a class="btn btn-light" href="{{ route('admin.orders.show', $groupGift->order) }}">{{ $ar ? 'عرض الطلب' : 'View order' }}</a>@endif
    </div>
    <h2 class="h5">{{ $ar ? 'المساهمات' : 'Contributions' }}</h2>
    <div class="table-card mb-3"><table class="table table-wishly"><thead><tr><th>{{ $ar ? 'المبلغ' : 'Amount' }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th></tr></thead><tbody>@forelse($groupGift->contributions as $payment)<tr><td><x-money :amount="$payment->amount" /></td><td><x-status-badge :status="$payment->status" /></td><td>{{ $payment->created_at->format('d M Y') }}</td></tr>@empty<tr><td colspan="3">{{ $ar ? 'لا توجد مساهمات' : 'No contributions' }}</td></tr>@endforelse</tbody></table></div>
    @if($groupGift->isFunding())<form method="POST" action="{{ route('admin.group-gifts.cancel', $groupGift) }}" data-confirm="{{ $ar ? 'إلغاء الهدية واسترداد المساهمات؟' : 'Cancel this group gift? All contributors will be refunded.' }}">@csrf @method('PATCH')<button class="btn btn-outline-danger">{{ $ar ? 'إلغاء الهدية الجماعية' : 'Cancel group gift' }}</button></form>@endif
</x-layouts.dashboard>
