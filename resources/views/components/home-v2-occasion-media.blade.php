@props(['occasion'])
@php
    $approved = in_array($occasion->slug, ['birthday', 'graduation', 'wedding', 'engagement', 'new-year', 'orthodox-christmas'], true);
    $custom = $occasion->image_path && !str_starts_with($occasion->image_path, 'demo/');
    $loops = array_filter(['webm', 'mp4'], fn ($type) => is_file(public_path('videos/occasions/'.$occasion->slug.'.'.$type)));
@endphp
<span class="home-v2-occasion-media">
    @if($approved && !$custom)
        <span class="home-v2-sprite home-v2-sprite--occasion home-v2-photo--{{ $occasion->slug }}" aria-hidden="true"></span>
    @else
        <x-occasion-art :occasion="$occasion" />
    @endif
    @if($loops)
        <video muted loop playsinline preload="none" aria-hidden="true" data-occasion-video>
            @foreach($loops as $type)
                <source src="{{ asset('videos/occasions/'.$occasion->slug.'.'.$type) }}" type="video/{{ $type }}">
            @endforeach
        </video>
    @endif
</span>
