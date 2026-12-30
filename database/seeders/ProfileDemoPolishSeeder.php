<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProfileDemoPolishSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);

        DB::transaction(function () {
            User::where('role', 'user')->where('email', 'like', 'demo.user.%@togift.test')
                ->where('username', 'like', 'demo_user_%')->each(function (User $user) {
                    if (! preg_match('/^demo_user_(\d+)$/', $user->username, $match)
                        || $user->email !== 'demo.user.'.$match[1].'@togift.test') {
                        return;
                    }
                    $base = Str::slug($user->first_name.'.'.$user->last_name, '.');
                    if ($base === '') return;
                    $name = $base;
                    $suffix = 2;
                    while (User::where('username', $name)->where('id', '!=', $user->id)->exists()) {
                        $name = $base.$suffix++;
                    }
                    $user->forceFill(['username' => $name])->save();
                });
        });
    }
}
