<?php

namespace App\Services;

use App\Models\Occasion;
use App\Support\OccasionDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Which occasions the homepage offers today: seasons in their shopping window, then year-round ones.
class HomeOccasions
{
    public function forToday(): Collection
    {
        // A plain date, so it compares cleanly with the stored occasion dates.
        $today = Carbon::parse(now(config('occasions.timezone'))->toDateString());
        [$evergreen, $dated] = Occasion::active()->get()->partition->is_personal;

        $inSeason = $dated
            ->map(fn (Occasion $occasion) => [$occasion, $this->seasonDate($occasion, $today)])
            ->filter(fn (array $season) => $season[1] !== null)
            ->sortBy(fn (array $season) => $season[1]->timestamp)
            ->map(fn (array $season) => $season[0]);

        $priority = array_flip(config('occasions.evergreen_priority'));
        $evergreen = $evergreen->sortBy(fn (Occasion $occasion) => [$priority[$occasion->slug] ?? count($priority), $occasion->name]);

        return $inSeason->concat($evergreen)->take(6)->values();
    }

    // The occasion date whose shopping window includes today, or null.
    private function seasonDate(Occasion $occasion, Carbon $today): ?Carbon
    {
        $window = config('occasions.season_windows.'.$occasion->slug, config('occasions.season_windows.default'));
        $date = OccasionDate::next($occasion->date, $occasion->is_recurring, $today->copy()->subDays($window['after']));

        return $date && $today->gte($date->copy()->subDays($window['before'])) ? $date : null;
    }
}
