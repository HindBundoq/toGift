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
        $this->assertSame(['christmas', 'ramadan'], app(HomeOccasions::class)->forToday()->pluck('slug')->all());

        $this->travelTo(Carbon::parse('2027-02-15 09:00:00', 'Asia/Amman'));
        $this->assertSame(['ramadan', 'christmas'], app(HomeOccasions::class)->forToday()->pluck('slug')->all());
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
            ->assertSee('data-occasion-track', false)
            ->assertSee('data-occasion-prev', false)
            ->assertSee('data-occasion-next', false)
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

