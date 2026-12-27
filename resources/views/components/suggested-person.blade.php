@props(['person', 'following' => false])
@php($avatarUrl = \App\Support\ImageStore::url($person->avatar_path))
<article class="suggested-person">
    <a class="suggested-person__avatar" href="{{ route('profiles.show', $person) }}" aria-label="{{ __('View :name profile', ['name' => $person->full_name]) }}">
        @if($avatarUrl)
            <img src="{{ $avatarUrl }}" alt="" width="64" height="64" loading="lazy" decoding="async">
        @else
            <span aria-hidden="true">{{ mb_substr($person->first_name, 0, 1) }}{{ mb_substr($person->last_name, 0, 1) }}</span>
        @endif
    </a>
    <a class="suggested-person__name" href="{{ route('profiles.show', $person) }}" dir="auto">{{ $person->full_name }}</a>
    <span class="suggested-person__username" dir="ltr">{{ '@'.$person->username }}</span>
    @if(($person->mutual_followers_count ?? 0) > 0)
        <p class="suggested-person__reason">{{ __('Followed by people you follow') }} · {{ $person->mutual_followers_count }}</p>
    @endif
    <form class="suggested-person__follow" method="POST" action="{{ route('follows.store', $person) }}" data-suggested-follow>
        @csrf
        <button class="btn btn-sm {{ $following ? 'btn-glass' : 'btn-outline-primary' }}" type="submit" data-follow-label="{{ __('Follow') }}" data-following-label="{{ __('Following') }}" @disabled($following)>
            <i class="bi {{ $following ? 'bi-check2' : 'bi-plus-lg' }}" aria-hidden="true"></i><span>{{ $following ? __('Following') : __('Follow') }}</span>
        </button>
        <span class="suggested-person__error" data-follow-error data-fallback="{{ __('Could not follow this person.') }}" role="status" hidden></span>
    </form>
</article>
