<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeStoreCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_store_feature_links_to_the_real_store_with_approved_demo_art(): void
    {
        $this->withoutVite();
        $store = $this->product()->store;
        $store->forceFill(['slug' => 'petal-bloom', 'description' => 'A very long store story'])->save();

        $this->withSession(['locale' => 'en'])->get(route('home'))->assertOk()
            ->assertSee('home-v2-stores__gallery', false)
            ->assertSee(route('stores.show', $store), false)
            ->assertSee('images/home-v2/tiles/store-petal-bloom.webp', false)
            ->assertSee('home-v2-store-card__identity', false)
            ->assertSee('bi-geo-alt', false)
            ->assertSee('Amman')
            ->assertSee('Visit store')
            ->assertDontSee('1 gifts')
            ->assertDontSee('A very long store story')
            ->assertDontSee('Made close to home');
    }
}

