<x-layouts.dashboard :title="__('admin_occasions.'.($occasion->exists ? 'edit' : 'add'))" area="admin">
    <link rel="stylesheet" href="{{ asset('css/admin-occasions.css') }}">
    <div class="admin-workspace admin-occasions">
        <a class="admin-back-link" href="{{ route('admin.occasions.index') }}"><i class="bi bi-chevron-left ao-back" aria-hidden="true"></i> {{ __('admin_occasions.title') }}</a>
        <form method="POST" action="{{ $occasion->exists ? route('admin.occasions.update', $occasion) : route('admin.occasions.store') }}" enctype="multipart/form-data" class="ao-form">
            @csrf @if($occasion->exists) @method('PUT') @endif
            <div class="ao-form-grid">
                <section class="admin-panel ao-card">
                    <h2>{{ __('admin_occasions.details') }}</h2>
                    <x-field name="name" :label="__('admin_occasions.name')" :value="$occasion->name" required maxlength="60" />
                    <x-field name="date" type="date" :label="__('admin_occasions.date')" :value="($occasion->is_recurring ? $occasion->nextDate() : $occasion->date)?->format('Y-m-d')" required />
                    <fieldset><legend>{{ __('admin_occasions.type') }}</legend>
                        @foreach([0 => 'once', 1 => 'yearly'] as $value => $key)
                            <label class="ao-choice"><input type="radio" name="is_recurring" value="{{ $value }}" @checked((int) old('is_recurring', $occasion->is_recurring) === $value)><span><strong>{{ __('admin_occasions.'.$key) }}</strong><small>{{ __('admin_occasions.'.$key.'_hint') }}</small></span></label>
                        @endforeach
                    </fieldset>
                </section>
                <div class="ao-side">
                    <section class="admin-panel ao-card">
                        <h2>{{ __('admin_occasions.banner') }}</h2>
                        <div class="ao-preview" data-occasion-preview><i class="bi bi-image" aria-hidden="true" @if($occasion->exists) hidden @endif></i>@if($occasion->exists)<x-occasion-art :occasion="$occasion" :eager="true" />@else<img alt="" hidden>@endif</div>
                        <x-field name="image" type="file" :label="__('admin_occasions.upload')" accept="image/jpeg,image/png,image/webp" :help="__('admin_occasions.image_hint')" />
                        @if($occasion->image_path)<p class="admin-section-note">{{ __('admin_occasions.keep_image') }}</p>@endif
                    </section>

                </div>
            </div>
            <div class="ao-actions"><a class="btn ao-secondary" href="{{ route('admin.occasions.index') }}">{{ __('admin_occasions.cancel') }}</a><button class="btn btn-primary ao-primary"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('admin_occasions.save') }}</button></div>
        </form>
        @if($occasion->exists)
            <form method="POST" action="{{ route('admin.occasions.visibility', $occasion) }}" class="admin-panel ao-card mt-3" data-archive-form>
                @csrf @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $occasion->is_active ? 0 : 1 }}">
                <h2>{{ __('admin_occasions.'.($occasion->is_active ? 'hide' : 'restore')) }}</h2>
                <p class="admin-section-note">{{ __('admin_occasions.archive_hint') }}</p>
                <button class="btn ao-secondary justify-self-start" type="submit" data-confirm="{{ __('admin_occasions.'.($occasion->is_active ? 'confirm_hide' : 'confirm_restore')) }}">{{ __('admin_occasions.'.($occasion->is_active ? 'hide' : 'restore')) }}</button>
            </form>
        @endif
    </div>
    <script src="{{ asset('js/admin-occasions.js') }}" defer></script>
</x-layouts.dashboard>
