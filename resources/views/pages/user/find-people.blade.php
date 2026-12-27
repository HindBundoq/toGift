<x-layouts.app :title="__('Find people')">
    <section class="container people-directory py-4 py-lg-5" aria-labelledby="people-title">
        <h1 class="h2 mb-3" id="people-title">{{ __('Find people') }}</h1>
        <form method="GET" action="{{ route('people.index') }}" class="people-directory__search d-flex flex-wrap gap-2 align-items-center">
            <div class="search-input-wrap">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control" type="search" name="q" maxlength="80" value="{{ $term }}"
                       placeholder="{{ __('Search by name or username') }}" aria-label="{{ __('Search by name or username') }}">
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
            @if($term !== '')
                <a href="{{ route('people.index') }}" class="btn btn-link">{{ __('Clear') }}</a>
            @endif
        </form>
        @error('q')<p class="text-danger mt-2" role="alert">{{ $message }}</p>@enderror
        <div class="people-directory__panel">
            @if($term === '' && $people->isNotEmpty())
                <h2>{{ __($people->contains(fn ($person) => $person->mutual_followers_count > 0) ? 'People you may know' : 'Discover people') }}</h2>
            @endif
            @if($people->isEmpty())
                <x-empty icon="people" :title="$term === '' ? __('No suggestions yet') : __('No people found')" />
            @else
                <div class="suggested-people__track">
                    @foreach($people as $person)
                        <x-suggested-person :person="$person" :following="$followingIds->contains($person->id)" />
                    @endforeach
                </div>
                @if($term !== '')<div class="mt-4">{{ $people->links() }}</div>@endif
            @endif
        </div>
    </section>
</x-layouts.app>
