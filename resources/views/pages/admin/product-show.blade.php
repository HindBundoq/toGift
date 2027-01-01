<x-layouts.dashboard :title="__('admin_gifts.details')" area="admin">
    <a class="small d-inline-flex align-items-center gap-2 mb-3 text-decoration-none" href="{{ route('admin.products.index') }}"><i class="bi bi-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}" aria-hidden="true"></i>{{ __('admin_gifts.back') }}</a>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @include('pages.admin._product-details')
</x-layouts.dashboard>
