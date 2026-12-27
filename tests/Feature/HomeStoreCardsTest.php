<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeStoreCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_store_cards_are_compact_links_with_local_images(): void
    {
        $this->withoutVite();
        $store = $this->product()->store;
        $store->forceFill(['slug' => 'petal-bloom', 'description' => 'A very long store story'])->save();

        $this->withSession(['locale' => 'en'])->get(route('home'))->assertOk()
            ->assertSee('class="home-store"', false)
            ->assertSee(route('stores.show', $store), false)
            ->assertSee('images/stores/covers/petal-bloom.webp', false)
            ->assertSee('images/stores/logos/petal-bloom.webp', false)
            ->assertSee('Amman · 1 gift')
            ->assertDontSee('1 gifts')
            ->assertDontSee('A very long store story')
            ->assertDontSee('Made close to home');
    }
}
