<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeEditorialStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_displays_live_wish_totals_and_translated_labels(): void
    {
        $this->withoutVite();
        $person = User::factory()->create();
        $first = $person->wishlistItems()->create(['product_id' => $this->product()->id]);
        $person->wishlistItems()->create(['product_id' => $this->product()->id]);
        $first->forceFill(['gifted_at' => now()])->save();

        $this->withSession(['locale' => 'en'])->get(route('home'))
            ->assertOk()
            ->assertViewHas('homeStats', [
                'Wishlists created' => 1,
                'Wishes added' => 2,
                'Wishes fulfilled' => 1,
            ])
            ->assertSee('data-count="2"', false)
            ->assertSee('Wishes fulfilled');

        $this->withSession(['locale' => 'ar'])->get(route('home'))
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('الأمنيات المحققة');
    }
}
