<x-layouts.merchant :locale="$locale" :title="__('merchant.apply_title')">
    <section class="merchant-container merchant-form-wrap">
        <a href="{{ route('home') }}" class="merchant-back">{{ __('merchant.home') }}</a>
        <ol class="merchant-progress" aria-label="{{ __('vendor_activity.review') }}">
            @foreach(['account','details','review'] as $step)
                <li @if($step === 'details') aria-current="step" @endif>{{ __('vendor_activity.'.$step) }}</li>
            @endforeach
        </ol>
        <div class="merchant-card merchant-form">
            <h1>{{ __('merchant.apply_title') }}</h1>
            <p>{{ __('merchant.apply_desc') }}</p>
            <div class="merchant-account"><i class="bi bi-person-circle" aria-hidden="true"></i><div><strong>{{ __('merchant.account') }}</strong><br><span dir="ltr">{{ auth()->user()->email }}</span></div></div>
            <form method="POST" action="{{ route('vendor.apply.store', ['lang' => $locale]) }}" enctype="multipart/form-data">
                @csrf
                <h2 class="h5">{{ __('vendor_activity.details') }}</h2>
                <x-field name="store_name" :label="__('merchant.store_name')" :value="$store?->name" required maxlength="100" />
                <x-field name="description" type="textarea" :label="__('merchant.description')" :value="$store?->description" rows="3" maxlength="2000" />
                <h2 class="h5 mt-3">{{ __('vendor_activity.contact') }}</h2>
                <div class="row g-3">
                    <div class="col-sm-6"><x-field name="phone" type="tel" :label="__('merchant.phone')" :value="$store?->phone ?? auth()->user()->phone" dir="ltr" required placeholder="+962 7X XXX XXXX" /></div>
                    <div class="col-sm-6"><x-field name="governorate" type="select" :label="__('merchant.governorate')" required>
                        <option value="">{{ __('merchant.choose') }}</option>
                        @foreach($governorates as $g)<option value="{{ $g }}" @selected(old('governorate', $store?->governorate ?? auth()->user()->governorate) === $g)>{{ __('merchant.governorates.'.$g) }}</option>@endforeach
                    </x-field></div>
                </div>
                <x-field name="address" :label="__('merchant.address')" :value="$store?->address ?? auth()->user()->address" required maxlength="255" />
                <h2 class="h5 mt-3">{{ __('vendor_activity.files') }}</h2>
                <x-field name="logo" type="file" :label="__('merchant.logo')" :help="__('merchant.logo_help')" accept="image/jpeg,image/png,image/webp" />
                <x-field name="document" type="file" :label="__('merchant.document')" :help="__('merchant.document_help')" accept=".pdf,image/jpeg,image/png" />
                <button type="submit" class="merchant-button merchant-button--primary w-100">{{ __('merchant.'.($store ? 'resubmit' : 'submit')) }}</button>
            </form>
        </div>
    </section>
</x-layouts.merchant>
