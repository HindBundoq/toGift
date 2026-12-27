<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MvpOccasionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            // Existing lunar dates are retained; missing dates use the project's demo calendar.
            $fitr = DB::table('occasions')->where('slug', 'eid-al-fitr')->value('date') ?? '2027-03-10';
            $ramadan = Carbon::parse($fitr)->subDays(30)->toDateString();
            $definitions = [
                'ramadan' => ['Ramadan', $ramadan, false],
                'eid-al-fitr' => ['Eid al-Fitr', $fitr, false],
                'eid-al-adha' => ['Eid al-Adha', '2027-05-16', false],
                'christmas' => ['Christmas', '2000-12-25', true],
                'valentines-day' => ["Valentine's Day", '2000-02-14', true],
                'mothers-day' => ["Mother's Day", '2000-03-21', true],
                'independence-day' => ['Jordan Independence Day', '2000-05-25', true],
                // Internal scheduling anchor; the UI labels graduation as a season, not a day.
                'graduation-season' => ['Graduation Season', '2000-06-01', true],
            ];
            $ids = [];
            foreach ($definitions as $slug => [$name, $date, $recurring]) {
                $existing = DB::table('occasions')->where('slug', $slug)->first();
                if ($existing && $existing->is_personal) {
                    throw new RuntimeException("Public occasion conflicts with a personal occasion: {$slug}.");
                }
                if ($existing) {
                    $ids[$slug] = $existing->id;
                    $values = [
                        'name' => $name, 'date' => $existing->date ?? $date,
                        'is_recurring' => $recurring, 'is_active' => true,
                    ];
                    if ($existing->name !== $name || !$existing->date || (bool) $existing->is_recurring !== $recurring || !$existing->is_active) {
                        DB::table('occasions')->where('id', $existing->id)->update($values + ['updated_at' => now()]);
                    }
                } else {
                    $ids[$slug] = DB::table('occasions')->insertGetId([
                        'slug' => $slug, 'name' => $name, 'date' => $date,
                        'is_personal' => false, 'is_recurring' => $recurring, 'is_active' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            // Reuse explicitly graduation-tagged gifts, without changing the original personal tags.
            $graduation = DB::table('occasions')->where('slug', 'graduation')->where('is_personal', true)->value('id');
            if ($graduation) {
                DB::table('occasion_product')->where('occasion_id', $graduation)
                    ->select('product_id')->orderBy('product_id')->chunk(200, function ($rows) use ($ids): void {
                        DB::table('occasion_product')->insertOrIgnore($rows->map(fn ($row) => [
                            'occasion_id' => $ids['graduation-season'], 'product_id' => $row->product_id,
                        ])->all());
                    });
            }

            // Keep legacy records, gift associations and all personal occasions.
            DB::table('occasions')->where('is_personal', false)->where('is_active', true)
                ->whereNotIn('id', array_values($ids))->update(['is_active' => false, 'updated_at' => now()]);
        });
    }
}
