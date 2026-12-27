<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

class AccountIdentity
{
    public static function nameParts(string $name): array
    {
        $parts = preg_split('/\s+/u', trim($name), 2);

        return [$parts[0] ?? '', $parts[1] ?? ''];
    }

    public static function username(string $name): string
    {
        $base = Str::slug($name, '_');
        $base = substr($base ?: 'member', 0, 16);

        do {
            $username = $base.'_'.Str::lower(Str::random(8));
        } while (User::where('username', $username)->exists());

        return $username;
    }
}
