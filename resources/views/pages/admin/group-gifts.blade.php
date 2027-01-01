<x-layouts.dashboard :title="__('Group gifts')" area="admin">
    @php
        $ar = app()->getLocale() === 'ar';
    @endphp
    <nav class="nav nav-tabs mb-3" aria-label="{{ __('Group gifts') }}">
        <a class="nav-link {{ !$archive ? 'active' : '' }}" href="{{ route('admin.group-gifts.index') }}" @if(!$archive) aria-current="page" @endif>{{ $ar ? 'الحالية' : 'Current' }} ({{ $currentCount }})</a>
        <a class="nav-link {{ $archive ? 'active' : '' }}" href="{{ route('admin.group-gifts.index', ['view' => 'archive']) }}" @if($archive) aria-current="page" @endif>{{ $ar ? 'الأرشيف' : 'Archive' }} ({{ $archiveCount }})</a>
    </nav>
    @if($archive)<p class="small text-secondary">{{ $ar ? 'الهدايا المكتملة والملغاة منذ 90 يوماً أو أكثر.' : 'Gifts completed or cancelled at least 90 days ago.' }}</p>@endif
    <form method="GET" action="{{ route('admin.group-gifts.index') }}" class="row g-2 align-items-end mb-3">
        @if($archive)<input type="hidden" name="view" value="archive">@endif
        <div class="col-12 col-md-6"><label class="visually-hidden" for="group-search">{{ __('Search') }}</label><div class="input-group"><span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span><input id="group-search" class="form-control" name="search" value="{{ $search }}" placeholder="{{ $ar ? 'ابحث بالهدية أو المنظم أو المستلم' : 'Search gift, organizer or recipient' }}"></div></div>
        <div class="col-8 col-md-3"><label class="visually-hidden" for="group-status">{{ __('Status') }}</label><select id="group-status" class="form-select" name="status" onchange="this.form.requestSubmit()"><option value="">{{ $ar ? 'كل الحالات' : 'All statuses' }}</option>@foreach(['funding'=>'Collecting','completed'=>'Completed','cancelled'=>'Cancelled'] as $value=>$label)<option value="{{ $value }}" @selected($status === $value)>{{ __($label) }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-primary">{{ __('Search') }}</button></div>
        @if($search !== '' || $status !== '')<div class="col-auto"><a class="btn btn-light" href="{{ route('admin.group-gifts.index', $archive ? ['view'=>'archive'] : []) }}">{{ __('Reset') }}</a></div>@endif
    </form>
    <div class="table-card"><div class="table-responsive"><table class="table table-wishly align-middle">
        <thead><tr><th>{{ __('Gift') }}</th><th>{{ $ar ? 'المستلم / المنظم' : 'Recipient / Organizer' }}</th><th>{{ $ar ? 'المبلغ المحصّل' : 'Collected' }}</th><th>{{ __('Deadline') }}</th><th>{{ __('Status') }}</th><th><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>@forelse($groupGifts as $g)
            @php
                $product = $g->wishlistItem?->product;
                $paid = \App\Support\Money::toFils($g->paid_amount);
                $target = $g->targetFils();
                $percent = $target > 0 ? min(100, (int) floor($paid * 100 / $target)) : 0;
            @endphp
            <tr>
                <td><div class="d-flex align-items-center gap-2">@if($photo = $product?->photoUrls()[0] ?? null)<img src="{{ $photo }}" alt="" width="36" height="36" class="rounded object-fit-cover" loading="lazy">@endif<span>{{ $product?->name ?? '—' }}</span></div></td>
                <td>{{ $g->wishlistItem?->user?->full_name ?? '—' }}<div class="small text-secondary">{{ $ar ? 'بواسطة' : 'By' }} {{ $g->creator?->full_name ?? '—' }}</div></td>
                <td class="text-nowrap"><span class="small">{{ \App\Support\Money::fromFils($paid) }} / {{ \App\Support\Money::fromFils($target) }} JOD</span><div class="progress-gift" style="height:6px" role="progressbar" aria-label="{{ $ar ? 'نسبة التحصيل' : 'Funding progress' }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $percent }}%"></span></div><span class="small text-secondary">{{ $percent }}%</span></td>
                <td class="small text-nowrap">{{ $g->deadline_at?->format('d M Y') }}@if($g->isFunding() && $g->deadline_at)<div class="{{ $g->deadline_at->isPast() ? 'text-danger' : 'text-secondary' }}">{{ $g->deadline_at->isPast() ? ($ar ? 'انتهت المهلة' : 'Deadline passed') : $g->deadline_at->diffForHumans() }}</div>@endif</td>
                <td><x-status-badge :status="$g->status" /></td>
                <td><a class="btn btn-sm btn-light" href="{{ route('admin.group-gifts.show', $g) }}" title="{{ $ar ? 'عرض التفاصيل' : 'View details' }}" aria-label="{{ $ar ? 'عرض التفاصيل' : 'View details' }}"><i class="bi bi-eye" aria-hidden="true"></i></a></td>
            </tr>
        @empty<tr><td colspan="6" class="text-center text-secondary py-4">{{ $ar ? 'لا توجد هدايا جماعية مطابقة.' : 'No matching group gifts.' }}</td></tr>@endforelse</tbody>
    </table></div></div>
    <x-admin.pagination :paginator="$groupGifts" summary="admin_pagination.group_gifts" />
</x-layouts.dashboard>
