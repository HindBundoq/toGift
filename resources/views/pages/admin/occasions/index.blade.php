<x-layouts.dashboard :title="__('admin_occasions.title')" area="admin">
    <link rel="stylesheet" href="{{ asset('css/admin-occasions.css') }}">
    <div class="admin-workspace admin-occasions">
        <div class="ao-heading mb-3">
            <h2 class="h5 mb-0">{{ __('admin_occasions.title') }}</h2>
            <a class="btn btn-primary ao-primary" href="{{ route('admin.occasions.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('admin_occasions.add') }}</a>
        </div>
        <div class="ao-heading">
            <div class="ao-metrics">
                @foreach(['upcoming' => $upcoming, 'total' => $total, 'no_gifts' => $no_gifts] as $key => $count)
                    <a class="ao-metric" href="{{ route('admin.occasions.index', $key === 'total' ? [] : ['attention' => $key]) }}"><span>{{ $key === 'no_gifts' ? (app()->isLocale('ar') ? 'قريبة بلا هدايا متاحة' : 'Upcoming without available gifts') : __('admin_occasions.'.$key) }}</span><strong>{{ $count }}</strong></a>
                @endforeach
            </div>
        </div>
        <section class="admin-panel p-3 mb-3" aria-label="{{ app()->isLocale('ar') ? 'الترويج الموسمي' : 'Seasonal promotion' }}">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-calendar-event fs-4" aria-hidden="true"></i>
                <div>
                    <strong>{{ app()->isLocale('ar') ? 'الترويج الموسمي التلقائي' : 'Automatic seasonal promotion' }}</strong>
                    <div>{{ $promotion ? __($promotion->name) : (app()->isLocale('ar') ? 'لا توجد مناسبة مؤهلة حالياً' : 'No eligible occasion right now') }}</div>
                </div>
            </div>
            @if($nextOccasion)
                <div class="mt-3 border-top pt-2"><small>{{ __('admin_occasions.next_calendar') }}</small><div>{{ __($nextOccasion->name) }} · {{ $nextOccasion->nextDate()->translatedFormat('j M Y') }} @if(!$nextOccasion->products_count)<span class="text-warning">· {{ __('admin_occasions.no_available') }}</span>@endif</div></div>
            @endif
        </section>
        <section class="admin-panel ao-directory">
            <form method="GET" action="{{ route('admin.occasions.index') }}" class="ao-filters">
                <div><label for="ao-q">{{ __('Search') }}</label><div class="admin-search-field"><i class="bi bi-search" aria-hidden="true"></i><input class="form-control" id="ao-q" name="q" type="search" maxlength="100" value="{{ request('q') }}" placeholder="{{ __('admin_occasions.search') }}"></div></div>
                @foreach(['status' => ['visible' => 'visible', 'hidden' => 'hidden'], 'sort' => ['upcoming' => 'upcoming_first', 'name' => 'name']] as $field => $options)
                    <div><label for="ao-{{ $field }}">{{ __('admin_occasions.'.$field) }}</label><select class="form-select" id="ao-{{ $field }}" name="{{ $field }}">@foreach($options as $value => $label)<option value="{{ $value }}" @selected(request($field) === $value)>{{ __('admin_occasions.'.$label) }}</option>@endforeach</select></div>
                @endforeach
                @if(request('attention'))<input type="hidden" name="attention" value="{{ request('attention') }}">@endif
                <button class="btn ao-secondary" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> {{ __('admin_occasions.apply') }}</button>
                @if(request('q') || request('status') || request('attention') || request('sort') === 'name')
                    <a class="btn ao-secondary" href="{{ route('admin.occasions.index') }}">{{ __('admin_occasions.reset') }}</a>
                @endif
            </form>
            <div class="admin-directory-table" tabindex="0" role="region" aria-label="{{ __('admin_occasions.title') }}">
                <table class="table mb-0">
                    <thead><tr>@foreach(['name','date','gifts'] as $key)<th scope="col">{{ $key === 'gifts' ? (app()->isLocale('ar') ? 'الهدايا المتاحة' : 'Available gifts') : __('admin_occasions.'.($key === 'date' ? 'next_date' : $key)) }}</th>@endforeach<th scope="col">{{ __('admin_occasions.actions') }}</th></tr></thead>
                    <tbody>
                    @forelse($occasions as $o)
                        <tr>
                            <th scope="row"><div class="ao-identity"><x-admin-occasion-image :occasion="$o"/><span>{{ __($o->name) }}</span></div></th>
                            @php($next = $o->nextDate())
                            <td class="text-nowrap">{{ $next?->translatedFormat('j M Y') ?? __('admin_occasions.passed') }}
                                @if(!$next && !$o->is_recurring)<small class="d-block text-warning">{{ __('admin_occasions.once_hint') }}</small>@endif
                                @if($next)<small class="d-block text-secondary">{{ __('admin_occasions.days_left', ['days' => (int) today()->diffInDays($next)]) }}</small>@endif
                            </td>
                            <td @class(['text-warning' => !$o->products_count && $next?->betweenIncluded(today(), today()->addDays(30))])>{{ $o->products_count }}</td>
                            <td><div class="ao-row-actions">
                                <a class="ao-icon" href="{{ route('admin.occasions.edit', $o) }}" title="{{ __('admin_occasions.edit') }}" aria-label="{{ __('admin_occasions.edit') }}: {{ $o->name }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            </div></td>
                        </tr>
                    @empty<tr><td colspan="4"><div class="admin-empty">{{ __('admin_occasions.empty') }}</div></td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <p class="admin-section-note mb-0">{{ __('admin_occasions.results', ['count' => $occasions->count()]) }}</p>
        </section>
    </div>
</x-layouts.dashboard>
