@if($friendCount || $wishes->isNotEmpty())
<section class="home-v2-inner home-personal-section" aria-labelledby="wishes-title">
    <div class="home-v2-heading">
        <h2 id="wishes-title">{{ __("Friends' new wishes") }}</h2>
    </div>
    @if($wishes->isEmpty())
        <div class="home-personal-notice">
            <i class="bi bi-heart" aria-hidden="true"></i>
            <div>
                <p>{{ $friendCount ? __('No new wishes yet') : __('Follow friends to see their wishes') }}</p>
            </div>
            @if(!$friendCount)
                <a href="{{ route('people.index') }}" class="btn btn-outline-primary">{{ __('Find people') }}</a>
            @endif
        </div>
    @else
        <div class="home-wishes-grid">
            @foreach($wishes as $item)
                @include('pages.user._home-friend-wish', ['item' => $item])
            @endforeach
        </div>
    @endif
</section>
@endif
