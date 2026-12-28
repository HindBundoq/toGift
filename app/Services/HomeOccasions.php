<?php

namespace App\Services;

use App\Models\Occasion;
use App\Support\OccasionDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Show the approved seasonal occasions, with timely ones first.
class HomeOccasions
{
    public function forToday(): Collection
    {
        $priority = array_flip(config('occasions.featured'));
        $dated = Occasion::active()->public()->whereIn('slug', array_keys($priority))->get();

        $inSeason = $this->inSeason($dated);

        $remaining = $dated->whereNotIn('id', $inSeason->pluck('id'))->sortBy(fn (Occasion $occasion) => $priority[$occasion->slug]);

        return $inSeason->concat($remaining)->take(6)->values();
    }

    // Shared by the home and occasions pages. Excludes events outside their shopping window.
    public function inSeason(Collection $occasions): Collection
    {
        $today = Carbon::parse(now(config('occasions.timezone'))->toDateString());

        return $occasions
            ->map(fn (Occasion $occasion) => [$occasion, $this->seasonDate($occasion, $today)])
            ->filter(fn (array $season) => $season[1] !== null)
            ->sortBy(fn (array $season) => $season[1]->timestamp)
            ->map(fn (array $season) => $season[0])
            ->values();
    }

    // The occasion date whose shopping window includes today, or null.
    private function seasonDate(Occasion $occasion, Carbon $today): ?Carbon
    {
        $window = config('occasions.season_windows.'.$occasion->slug, config('occasions.season_windows.default'));
        $date = OccasionDate::next($occasion->date, $occasion->is_recurring, $today->copy()->subDays($window['after']));

        return $date && $today->gte($date->copy()->subDays($window['before'])) ? $date : null;
    }
}
