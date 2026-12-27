<x-layouts.app :title="__('Compare gifts')">
    <section class="container container-wide discover-page comparison-page">
        <header class="discover-page__header">
            <h1>{{ __('Compare gifts') }}</h1>
            <a class="btn discover-clear" href="{{ route('products.index') }}">{{ __('Discover gifts') }}</a>
        </header>
        @if($errors->any())
            <div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
        @if($missing > 0)
            <p class="alert alert-warning">{{ __('Some selected gifts are no longer available.') }}</p>
        @endif
        @if($products->count() >= 2)
            <div class="table-responsive mb-4 border rounded-3" tabindex="0" role="region" aria-label="{{ __('Gift comparison') }}">
                <table class="table table-bordered align-middle text-center mb-0">
                    <caption>{{ __('Gift comparison') }}</caption>
                    <thead><tr><th scope="col">{{ __('Gift') }}</th>
                        @foreach($products as $product)
                            <th scope="col" class="comparison-product">
                                <div class="comparison-image"><x-product-image :product="$product" /></div>
                                <a href="{{ route('products.show', $product) }}">{{ __($product->name) }}</a>
                            </th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        <tr><th scope="row">{{ __('Price') }}</th>@foreach($products as $product)<td><x-money :amount="$product->price" /> @if($products->count() > 1 && $product->price == $products->first()->price)<span class="d-block text-success small">{{ __('Lowest price') }}</span>@endif</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('Store') }}</th>@foreach($products as $product)<td>{{ $product->store->name }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('Category') }}</th>@foreach($products as $product)<td>{{ __($product->category->name) }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('Rating') }}</th>@foreach($products as $product)<td>{{ $product->rating === null ? __('Not rated yet') : number_format($product->rating, 1).' / 5' }} ({{ $product->approved_reviews_count }})</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('Availability') }}</th>@foreach($products as $product)<td>{{ __('In stock') }}</td>@endforeach</tr>
                        <tr><th scope="row">{{ __('Description') }}</th>@foreach($products as $product)<td class="text-break">{{ Str::limit($product->description, 200) }}</td>@endforeach</tr>
                        <tr><th scope="row"><span class="visually-hidden">{{ __('View gift') }}</span></th>@foreach($products as $product)<td><a class="btn discover-apply" href="{{ route('products.show', $product) }}">{{ __('View gift') }}</a></td>@endforeach</tr>
                    </tbody>
                </table>
            </div>
        @else
            <x-empty icon="columns-gap" :title="__('Select two or three gifts to compare')">
                <a class="btn discover-apply" href="{{ route('products.index') }}">{{ __('Discover gifts') }}</a>
            </x-empty>
        @endif
    </section>
</x-layouts.app>
