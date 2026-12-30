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

    public function test_home_prioritizes_seasonal_public_occasions_and_hides_personal_events(): void
    {
        $this->occasion('Christmas', 'christmas', date: '2000-12-25', recurring: true);
        $this->occasion('Ramadan', 'ramadan', date: '2027-02-08');
        $this->occasion('Birthday', 'birthday', personal: true);
        $this->occasion('New Year', 'new-year', date: '2000-01-01', recurring: true);

        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Amman'));
        $this->assertSame(['christmas', 'new-year', 'ramadan'], app(HomeOccasions::class)->forToday()->pluck('slug')->all());

        $this->travelTo(Carbon::parse('2027-02-15 09:00:00', 'Asia/Amman'));
        $this->assertSame(['ramadan', 'christmas', 'new-year'], app(HomeOccasions::class)->forToday()->pluck('slug')->all());
    }

    public function test_mvp_occasions_are_consistent_and_preserve_personal_events_and_links(): void
    {
        $this->withoutVite();
        $legacy = $this->occasion('New Year', 'new-year', date: '2000-01-01', recurring: true);
        $personal = $this->occasion('Graduation', 'graduation', personal: true);
        $product = $this->product();
        $product->occasions()->attach([$legacy->id, $personal->id]);

        $this->seed(\Database\Seeders\MvpOccasionSeeder::class);
        $this->seed(\Database\Seeders\MvpOccasionSeeder::class);

        $expected = config('occasions.featured');
        $this->assertCount(8, $expected);
        $this->assertEqualsCanonicalizing($expected, Occasion::active()->public()->pluck('slug')->all());
        $this->assertTrue($personal->fresh()->is_active);
        $this->assertFalse($legacy->fresh()->is_active);
        $this->assertTrue($product->occasions()->where('slug', 'graduation-season')->exists());
        $this->assertTrue($product->occasions()->where('slug', 'graduation')->exists());
        $this->assertTrue($product->occasions()->where('slug', 'new-year')->exists());

        $this->get(route('occasions.index', ['season' => 'graduation-season']))->assertOk()
            ->assertViewHas('public', fn ($occasions) => $occasions->pluck('slug')->all() === $expected)
            ->assertViewHas('gifts', fn ($gifts) => $gifts->contains('id', $product->id))
            ->assertSee('aria-current="true"', false)
            ->assertSee('occasion-grid', false)
            ->assertDontSee('data-occasion-search', false);

        $this->get(route('products.index'))->assertOk()
            ->assertViewHas('occasions', fn ($occasions) => $occasions->pluck('slug')->all() === $expected);

        $this->get(route('products.index', ['occasion' => 'graduation']))->assertOk()
            ->assertViewHas('selectedPersonalOccasion', fn ($occasion) => $occasion->id === $personal->id)
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->contains($product->id));

        $this->get(route('products.index', ['occasion' => 'new-year']))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->isEmpty());

        $this->getJson(route('search.index', ['q' => 'New Year', 'type' => 'occasions']))->assertOk()->assertJsonPath('results', []);

        $this->get(route('home'))->assertOk()
            ->assertSee('home-v2-occasions', false)
            ->assertDontSee(route('products.index', ['occasion' => 'new-year']), false);
    }

    public function test_occasion_picks_only_appear_in_season_or_after_an_explicit_choice(): void
    {
        $this->withoutVite();
        $christmas = $this->occasion('Christmas', 'christmas', date: '2000-12-25', recurring: true);

        $this->travelTo(Carbon::parse('2026-10-01 09:00:00', 'Asia/Amman'));
        $this->get(route('occasions.index'))->assertOk()
            ->assertViewHas('selected', fn ($selected) => $selected === null)
            ->assertDontSee('id="occasion-gifts"', false);

        $this->get(route('occasions.index', ['season' => 'christmas']))->assertOk()
            ->assertViewHas('selected', fn ($selected) => $selected->id === $christmas->id)
            ->assertSee('id="occasion-gifts"', false)
            ->assertSee('Explore gifts')
            ->assertDontSee('View all gifts')
            ->assertDontSee('Shop by budget');

        $this->travelTo(Carbon::parse('2026-12-01 09:00:00', 'Asia/Amman'));
        $this->get(route('occasions.index'))->assertViewHas('selected', fn ($selected) => $selected === null);
        $this->product()->occasions()->attach($christmas->id);
        $this->get(route('occasions.index'))->assertOk()
            ->assertViewHas('selected', fn ($selected) => $selected->id === $christmas->id)
            ->assertSee('id="occasion-gifts"', false);

        $this->travelTo(Carbon::parse('2026-12-26 09:00:00', 'Asia/Amman'));
        $this->get(route('occasions.index'))->assertOk()
            ->assertViewHas('selected', fn ($selected) => $selected === null)
            ->assertDontSee('id="occasion-gifts"', false);
    }

    public function test_ramadan_is_featured_before_and_during_the_season(): void
    {
        $this->withoutVite();
        $ramadan = $this->occasion('Ramadan', 'ramadan', date: '2027-02-08');
        $this->travelTo(Carbon::parse('2026-12-28 09:00:00', 'Asia/Amman'));
        $product = $this->product();
        $product->occasions()->attach($ramadan->id);
        $product->store()->update(['subscription_ends_at' => now()->addMonths(3)]);

        foreach (['2026-12-28', '2027-02-15'] as $date) {
            $this->travelTo(Carbon::parse($date.' 09:00:00', 'Asia/Amman'));
            $this->assertTrue(app(HomeOccasions::class)->inSeason(collect([$ramadan]))->contains('id', $ramadan->id));
            $this->get(route('occasions.index'))->assertOk()
                ->assertViewHas('selected', fn ($selected) => $selected->id === $ramadan->id);
        }
    }

    public function test_seasonal_promotion_requires_available_gifts(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Amman'));
        $christmas = $this->occasion('New public occasion', 'new-public-occasion', date: '2000-12-25', recurring: true);
        $service = app(HomeOccasions::class);
        $this->assertNull($service->promotion());

        $product = $this->product();
        $product->occasions()->attach($christmas->id);
        $this->assertSame($christmas->id, $service->promotion()?->id);

        $product->update(['stock' => 0]);
        $this->assertNull($service->promotion());
    }

    public function test_auth_password_fields_have_visibility_controls(): void
    {
        $this->withoutVite();

        $this->get(route('register'))->assertOk()
            ->assertSee('aria-controls="f-password"', false)
            ->assertSee('name="full_name"', false)
            ->assertSee('data-password-rule="length"', false)
            ->assertSee('data-password-rule="symbol"', false)
            ->assertDontSee('name="password_confirmation"', false);
        $this->get(route('login'))->assertOk()
            ->assertSee('aria-controls="f-password"', false);
    }
}

