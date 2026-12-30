@props(['user', 'size' => 40, 'initials' => false])
@php
    $url = \App\Support\ImageStore::url($user->avatar_path);
    $portraits = ['005' => 'Kareem Nasser', '019' => 'Hassan Shami', '022' => 'Salma Khatib', '039' => 'Tareq Saleh', '053' => 'Nasser Khatib', '070' => 'Nour Odeh', '121' => 'Omar Haddad', '138' => 'Aya Shami'];
    if (!$url && preg_match('/^demo\.user\.(\d+)@togift\.test$/', $user->email, $match) && ($portraits[$match[1]] ?? null) === $user->full_name) {
        $photo = 'images/home-v2/people/demo_user_'.$match[1].'.webp';
        if (is_file(public_path($photo))) $url = asset($photo);
    }
@endphp
@if($url)
    <img src="{{ $url }}" alt="" width="{{ $size }}" height="{{ $size }}" {{ $attributes->merge(['class' => 'avatar']) }} style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span {{ $attributes->merge(['class' => 'avatar']) }} style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * .4) }}px" aria-hidden="true">@if($user->isPersonal() && ! $initials)<svg width="58%" height="58%" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2z"/></svg>@else{{ mb_substr($user->first_name, 0, 1) }}{{ mb_substr($user->last_name, 0, 1) }}@endif</span>
@endif
