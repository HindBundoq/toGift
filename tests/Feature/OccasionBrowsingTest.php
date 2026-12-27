<?php

namespace Tests\Feature;

use App\Models\Occasion;
use App\Services\HomeOccasions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OccasionBrowsingTest extends TestCase
{
    use RefreshDatabase;

    private function occasion(string $name, string $slug, bool $personal = false, bool $active = true, ?string $date = '2026-12-25', bool $recurring = false): Occasion
    {
        return Occasion::create([
            'name' => $name,
            'slug' => $slug,
            'is_personal' => $personal,
            'date' => $personal ? null : $date,
            'is_recurring' => $recurring,
            'is_active' => $active,
        ]);
    }

    public function test_evergreen_occasions_show_all_year_with_the_priority_ones_first(): void
    {
        foreach (['Thank You' => 'thank-you', 'New Baby' => 'new-baby', 'Graduation' => 'graduation', 'Birthday' => 'birthday'] as $name => $slug) {
            $this->occasion($name, $slug, personal: true);
        }
        $this->occasion('Wedding', 'wedding', personal: true, active: false);

        foreach (['2026-02-10', '2026-07-15', '2026-12-31'] as $date) {
            $this->assertSame(['birthday', 'graduation', 'new-baby', 'thank-you'], $this->homeSlugs($date), $date);
        }
    }

    public function test_at_most_six_show_with_seasons_first_then_priority_evergreens(): void
    {
        foreach (['thank-you', 'new-baby', 'wedding-anniversary', 'engagement', 'wedding', 'graduation', 'birthday'] as $slug) {
            $this->occasion($slug, $slug, personal: true);
        }
        $this->occasion('Labour Day', 'labour-day', date: '2000-05-01', recurring: true);

        $this->assertSame(['birthday', 'graduation', 'wedding', 'engagement', 'wedding-anniversary', 'new-baby'], $this->homeSlugs('2026-07-15'));
        $this->assertSame(['labour-day', 'birthday', 'graduation', 'wedding', 'engagement', 'wedding-anniversary'], $this->homeSlugs('2026-04-15'));
        $this->assertSame(8, Occasion::count());
    }

    public function test_a_season_shows_only_inside_its_window_and_comes_first(): void
    {
        $this->occasion('Birthday', 'birthday', personal: true);
        $this->occasion('Labour Day', 'labour-day', date: '2000-05-01', recurring: true);

        $this->assertSame(['birthday'], $this->homeSlugs('2026-03-31'));
        $this->assertSame(['labour-day', 'birthday'], $this->homeSlugs('2026-04-01'));
        $this->assertSame(['labour-day', 'birthday'], $this->homeSlugs('2026-05-01'));
        $this->assertSame(['birthday'], $this->homeSlugs('2026-05-02'));
    }

    public function test_windows_cross_the_new_year_and_continue_after_the_date(): void
    {
        $this->occasion('New Year', 'new-year', date: '2000-01-01', recurring: true);
        $this->occasion('Ramadan', 'ramadan', date: '2027-02-08');

        $this->assertSame(['new-year'], $this->homeSlugs('2026-12-15'));
        $this->assertSame([], $this->homeSlugs('2027-01-17'));
        $this->assertSame(['ramadan'], $this->homeSlugs('2027-01-18'));
        $this->assertSame(['ramadan'], $this->homeSlugs('2027-03-09'));
        $this->assertSame([], $this->homeSlugs('2027-03-10'));
        // A one-off date is not repeated the following year.
        $this->assertNotContains('ramadan', $this->homeSlugs('2028-02-08'));
    }

    public function test_today_follows_amman_time_and_undated_seasons_are_never_shown(): void
    {
        $this->occasion('Labour Day', 'labour-day', date: '2000-05-01', recurring: true);
        $this->occasion('Easter', 'easter', date: null);

        // 22:00 UTC on 31 March is already 1 April in Amman.
        $this->travelTo(Carbon::parse('2026-03-31 22:00:00', 'UTC'));

        $this->assertSame(['labour-day'], app(HomeOccasions::class)->forToday()->pluck('slug')->all());
    }

    public function test_home_shows_an_editorial_index_linking_to_gift_listings(): void
    {
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-07-15'));
        $this->occasion('Birthday', 'birthday', personal: true);

        $this->withSession(['locale' => 'en'])->get(route('home'))->assertOk()
            ->assertSee('home-v2-occasions', false)
            ->assertSee('home-v2-occasions__feature', false)
            ->assertDontSee('data-occasion-next', false)
            ->assertSee(route('products.index', ['occasion' => 'birthday']), false)
            ->assertSee('All occasions')
            ->assertDontSee('data-occasion-picker', false)
            ->assertDontSee('Make it memorable');
    }

    private function homeSlugs(string $date): array
    {
        $this->travelTo(Carbon::parse($date.' 09:00:00', 'Asia/Amman'));

        return app(HomeOccasions::class)->forToday()->pluck('slug')->all();
    }

    public function test_occasions_directory_contains_all_active_public_occasions_and_search(): void
    {
        $this->withoutVite();

        $this->occasion('Christmas', 'christmas');
        $this->occasion('Labour Day', 'labour-day');
        $this->occasion('New Year', 'new-year');
        $this->occasion('Birthday', 'birthday', personal: true);
        $this->occasion('Inactive occasion', 'inactive-occasion', active: false);

        $this->get(route('occasions.index', ['season' => 'new-year']))->assertOk()
            ->assertViewHas('public', fn ($occasions) => $occasions->pluck('slug')->all() === ['christmas', 'new-year'])
            ->assertViewHas('selected', fn ($occasion) => $occasion->slug === 'new-year')
            ->assertSee('occasion-grid', false)
            ->assertSee('data-occasion-search', false)
            ->assertDontSee('data-occasion-carousel', false);
    }

    public function test_auth_password_fields_have_independent_visibility_controls(): void
    {
        $this->withoutVite();

        $this->get(route('register'))->assertOk()
            ->assertSee('aria-controls="f-password"', false)
            ->assertSee('aria-controls="f-password_confirmation"', false);
        $this->get(route('login'))->assertOk()
            ->assertSee('aria-controls="f-password"', false);
    }
}

