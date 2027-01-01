@php
    $editing = $product->exists;
    $photos = $editing ? $product->photoUrls() : [];
    $currentImage = $photos[0] ?? null;
    $pageTitle = __('owner_add_product.'.($editing ? 'edit_title' : 'title'));
    $chosen = session()->hasOldInput()
        ? (array) old('occasions', [])
        : ($editing ? $product->occasions->pluck('id')->all() : []);
    $initialName = old('name', $product->name);
    $initialPrice = old('price', $product->price);
    $initialStock = old('stock', $product->stock);
@endphp
<x-layouts.owner :store="$store" :title="$pageTitle">
    <div class="product-studio">
        <header class="product-studio-header owner-enter">
            <div>
                <a href="{{ route('vendor.products.index') }}" class="product-studio-back">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('owner_products.heading') }}
                </a>
                <div class="product-studio-title">
                    <h1>{{ $pageTitle }}</h1>
                    @if($editing)
                        @include('pages.vendor.products._status')
                    @endif
                </div>
            </div>
            @if($editing && $product->status === 'active' && $product->stock > 0 && $store->canSell() && $product->category?->is_active)
                <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="btn btn-outline-primary">
                    {{ __('owner_products.view_public') }} <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                </a>
            @endif
        </header>

        @unless($store->hasActiveSubscription())
            <div class="alert alert-warning">{{ __('owner_add_product.subscription') }} <a href="{{ route('vendor.subscription') }}">{{ __('owner_products.renew') }}</a></div>
        @endunless
        @if($editing && $product->status === 'blocked')
            <div class="alert alert-warning">
                <p class="mb-1">{{ __('owner_add_product.blocked_notice') }}</p>
                <strong>{{ __('admin_gifts.block_reason') }}:</strong>
                <span class="text-break">{{ $product->blocked_reason ?? __('admin_gifts.reason_unavailable') }}</span>
            </div>
        @endif

        <form id="owner-add-product" method="POST"
              action="{{ $editing ? route('vendor.products.update', $product) : route('vendor.products.store') }}" enctype="multipart/form-data"
              data-current-image="{{ $currentImage }}"
              data-invalid="{{ __('owner_add_product.invalid_image') }}"
              data-saving="{{ __('owner_add_product.saving') }}"
              data-empty-stock="{{ __('owner_add_product.empty_stock') }}"
              data-available="{{ __('owner_add_product.available') }}"
              data-out="{{ __('owner_add_product.out') }}"
              data-selected-count="{{ __('owner_add_product.selected_count', ['count' => ':count']) }}"
              data-file-count="{{ __('owner_add_product.single_image_only') }}">
            @csrf
            @if($editing) @method('PUT') @endif

            <div class="product-studio-grid owner-enter">
                <div class="product-studio-fields">
                    <section class="owner-card product-studio-card" aria-labelledby="product-details-heading">
                        <div class="product-studio-section-heading">
                            <span class="product-studio-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                            <h2 id="product-details-heading">{{ __('owner_add_product.details') }}</h2>
                        </div>
                        <x-field name="name" :label="__('owner_add_product.name')" :value="$product->name" required maxlength="120" />
                        <div class="product-studio-counter" aria-hidden="true"><span data-count-for="f-name">{{ mb_strlen((string) $initialName) }}</span>/120</div>
                        <x-field name="category_id" type="select" :label="__('owner_add_product.category')" required>
                            <option value="">{{ __('owner_add_product.choose') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ __($category->name) }}</option>
                            @endforeach
                        </x-field>
                        <x-field name="description" type="textarea" :label="__('owner_add_product.description')" :value="$product->description" required rows="4" maxlength="5000" />
                        <div class="product-studio-counter" aria-hidden="true"><span data-count-for="f-description">{{ mb_strlen((string) old('description', $product->description)) }}</span>/5000</div>
                    </section>

                    <section class="owner-card product-studio-card" aria-labelledby="product-pricing-heading">
                        <div class="product-studio-section-heading">
                            <span class="product-studio-icon"><i class="bi bi-tags" aria-hidden="true"></i></span>
                            <h2 id="product-pricing-heading">{{ __('owner_add_product.pricing_stock') }}</h2>
                        </div>
                        <div class="product-studio-price-grid">
                            <x-field name="price" type="number" :label="__('owner_add_product.price')" :value="$product->price"
                                     required step="0.010" min="0.5" max="99999" :help="__('owner_add_product.price_hint')" dir="ltr" inputmode="decimal" />
                            <x-field name="stock" type="number" :label="__('owner_add_product.stock')" :value="$product->stock"
                                     required min="0" max="100000" step="1" dir="ltr" inputmode="numeric" />
                        </div>
                        <p class="product-studio-stock-note" id="product-stock-note" @if((string) $initialStock !== '0') hidden @endif>
                            <i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('owner_add_product.stock_notice') }}
                        </p>
                    </section>

                    <details class="owner-card product-studio-card product-studio-occasions" @if(count($chosen) || $errors->has('occasions') || $errors->has('occasions.*')) open @endif>
                        <summary>
                            <span class="product-studio-icon"><i class="bi bi-calendar-heart" aria-hidden="true"></i></span>
                            <span class="product-studio-occasion-title">{{ __('owner_add_product.occasions') }}</span>
                            <span class="product-studio-selection" data-occasion-count>{{ __('owner_add_product.selected_count', ['count' => count($chosen)]) }}</span>
                            <i class="bi bi-chevron-down product-studio-disclosure" aria-hidden="true"></i>
                        </summary>
                        <div class="product-studio-occasion-content">
                            <div class="product-studio-occasion-search" data-occasion-search-wrap hidden>
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <label class="visually-hidden" for="product-occasion-search">{{ __('owner_add_product.search_occasions') }}</label>
                                <input type="search" id="product-occasion-search" class="form-control" placeholder="{{ __('owner_add_product.search_occasions') }}" autocomplete="off">
                            </div>
                            <fieldset>
                                <legend class="visually-hidden">{{ __('owner_add_product.occasions') }}</legend>
                                <div class="product-studio-occasion-options" data-occasion-options>
                                    @forelse($occasions as $occasion)
                                        <div class="product-studio-occasion-option" data-occasion-option>
                                            <input type="checkbox" class="btn-check" name="occasions[]" value="{{ $occasion->id }}" id="occ-{{ $occasion->id }}" @checked(in_array($occasion->id, $chosen))>
                                            <label class="btn btn-outline-secondary" for="occ-{{ $occasion->id }}">{{ __($occasion->name) }}</label>
                                        </div>
                                    @empty
                                        <p class="owner-muted">{{ __('owner_add_product.no_occasions') }}</p>
                                    @endforelse
                                </div>
                                <p class="owner-muted" data-occasion-empty hidden>{{ __('owner_add_product.no_occasions') }}</p>
                            </fieldset>
                            @error('occasions')<div class="text-danger small">{{ $message }}</div>@enderror
                            @error('occasions.*')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </details>
                </div>

                <aside class="product-studio-preview-column">
                    <section class="owner-card product-studio-card product-studio-media" aria-labelledby="product-photo-heading">
                        <div class="product-studio-section-heading">
                            <span class="product-studio-icon"><i class="bi bi-image" aria-hidden="true"></i></span>
                            <h2 id="product-photo-heading">{{ __('owner_add_product.preview') }}</h2>
                        </div>
                        <div class="product-studio-preview">
                            <div class="product-studio-photo" id="product-drop">
                                <img data-add-product-image @if($currentImage) src="{{ $currentImage }}" @else hidden @endif alt="">
                                <div class="product-studio-photo-empty" data-add-product-placeholder @if($currentImage) hidden @endif>
                                    <i class="bi bi-image" aria-hidden="true"></i>
                                    <span>{{ __('owner_add_product.main_photo') }}</span>
                                </div>
                            </div>
                            <div class="product-studio-preview-body">
                                <span class="product-studio-store">{{ $store->name }}</span>
                                <h3 id="preview-product-name" data-empty="{{ __('owner_add_product.empty_name') }}">{{ $initialName ?: __('owner_add_product.empty_name') }}</h3>
                                <div class="product-studio-preview-meta">
                                    <strong><bdi id="preview-product-price">{{ is_numeric($initialPrice) ? number_format((float) $initialPrice, 3, '.', '') : '—' }}</bdi> <small>{{ __('owner.currency') }}</small></strong>
                                    <span id="preview-product-stock" class="product-studio-stock-label">
                                        {{ $initialStock === null || $initialStock === '' ? __('owner_add_product.empty_stock') : ((int) $initialStock > 0 ? __('owner_add_product.available') : __('owner_add_product.out')) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="product-studio-upload">
                            <x-field name="image" type="file" :label="__('owner_add_product.main_photo')" accept="image/jpeg,image/png,image/webp" :required="!$editing" :help="__('owner_add_product.hint')" />
                            <p class="product-studio-upload-hint">{{ __('owner_add_product.upload') }}</p>
                            @if(count($photos) > 1)
                                <p class="product-studio-upload-hint">{{ __('owner_add_product.demo_gallery_notice') }}</p>
                            @endif
                            <button type="button" id="product-remove-image" class="btn btn-sm btn-outline-primary" hidden>
                                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> {{ __('owner_add_product.'.($editing ? 'undo_image' : 'remove')) }}
                            </button>
                            <p id="product-image-error" class="text-danger small" role="alert" hidden></p>
                        </div>
                    </section>
                </aside>
            </div>

            <footer class="product-studio-save">
                <p class="product-studio-unsaved" data-product-unsaved role="status" hidden><i class="bi bi-circle-fill" aria-hidden="true"></i> {{ __('owner_add_product.unsaved') }}</p>
                <div class="product-studio-save-actions">
                    <a href="{{ route('vendor.products.index') }}" class="btn btn-outline-secondary">{{ __('owner_add_product.cancel') }}</a>
                    <button id="product-publish" type="submit" class="btn btn-primary">
                        <i class="bi bi-check2" aria-hidden="true"></i> {{ __('owner_add_product.'.($editing ? 'save_changes' : ($store->canSell() ? 'publish' : 'save_product'))) }}
                    </button>
                </div>
            </footer>
        </form>
    </div>
    <script src="{{ asset('js/owner-add-product.js') }}" defer></script>
</x-layouts.owner>
