@props(['user', 'size' => 40, 'cover' => false])
@php
    $path = $user->avatar_path;
    $url = $path && (str_starts_with($path, 'demo/') ? is_file(public_path('images/'.$path)) : is_file(public_path('storage/'.$path)))
        ? \App\Support\ImageStore::url($path) : null;
    // Fictional portraits are limited to the exact known demonstration accounts.
    $demoNames = [
        'demo_user_121' => 'Omar Haddad',
        'demo_user_138' => 'Aya Shami',
        'demo_user_005' => 'Kareem Nasser',
        'demo_user_070' => 'Nour Odeh',
        'demo_user_053' => 'Nasser Khatib',
        'demo_user_022' => 'Salma Khatib',
        'demo_user_039' => 'Tareq Saleh',
        'demo_user_019' => 'Hassan Shami',
    ];
    $demoKey = preg_match('/^demo\.user\.(\d+)@togift\.test$/', $user->email, $match) ? 'demo_user_'.$match[1] : $user->username;
    $demoPhoto = 'images/home-v2/people/'.$demoKey.'.webp';
    if (!$url && ($demoNames[$demoKey] ?? null) === $user->full_name && is_file(public_path($demoPhoto))) {
        $url = asset($demoPhoto);
    }
@endphp
@if($url)
    <img src="{{ $url }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="lazy" decoding="async" class="{{ $cover ? 'home-avatar-cover' : 'avatar' }}" @unless($cover) style="width:{{ $size }}px;height:{{ $size }}px" @endunless>
@else
    <span class="{{ $cover ? 'home-avatar-cover home-avatar-cover--initials' : 'avatar' }}" @unless($cover) style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * .4) }}px" @endunless aria-hidden="true">{{ mb_substr($user->first_name, 0, 1) }}{{ mb_substr($user->last_name, 0, 1) }}</span>
@endif
