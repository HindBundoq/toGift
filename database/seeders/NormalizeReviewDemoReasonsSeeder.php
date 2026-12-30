<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NormalizeReviewDemoReasonsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Only available locally or in tests.');
        }

        foreach (['Demo: personal insults' => 'Personal insults', 'Demo: promotional spam' => 'Promotional spam'] as $old => $new) {
            DB::table('reviews')->where('ai_flag_reason', $old)
                ->whereIn('order_id', DB::table('payments')->where('stripe_session_id', 'like', 'tg-admin-review-demo-v1-%')->select('order_id'))
                ->update(['ai_flag_reason' => $new]);
        }
    }
}
