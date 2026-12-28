<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Occasion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnifiedHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_personal_user_have_distinct_home_experiences(): void
    {
        $this->withoutVite();
        $product = $this->product();
        Occasion::create(['name' => 'Christmas', 'slug' => 'christmas', 'is_personal' => false, 'is_active' => true, 'date' => '2000-12-25', 'is_recurring' => true]);

        $this->withSession(['locale' => 'en'])->get(route('home'))
            ->assertOk()
            ->assertViewIs('pages.public.home')
            ->assertSee('data-nav-hero', false)
            ->assertSee('Less guessing.')
            ->assertSee('home-v2-story', false)
            ->assertSee('home-v2-story__number', false)
            ->assertSee('home-v2-story__path', false)
            ->assertDontSee('home-v2-story__feature', false)
            ->assertDontSee('images/home-v2/wish.jpg', false)
            ->assertSee('home-v2-stats', false)
            ->assertSee('home-v2-occasions', false)
            ->assertSee('home-v2-stores__gallery', false)
            ->assertSee('home-v2-gifts__layout', false)
            ->assertDontSee('id="my-activity"', false);

        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertOk()
            ->assertViewIs('pages.public.home')
            ->assertDontSee('data-nav-hero', false)
            ->assertDontSee('Less guessing.')
            ->assertSee('data-personal-news', false)
            ->assertSee('Add your first wish')
            ->assertSee('id="my-activity"', false)
            ->assertSee('home-v2--personal', false)
            ->assertSee('Discover gifts')
            ->assertDontSee('home-v2-stores__gallery', false)
            ->assertDontSee('home-v2-gifts__layout', false)
            ->assertDontSee('home-v2-occasions', false)
            ->assertSee(route('stores.show', $product->store), false)
            ->assertDontSee('home-v2-story', false)
            ->assertDontSee('home-v2-stats', false)
            ->assertSee('nav-profile', false)
            ->assertSee('nav-language', false)
            ->assertSee('My wishlist');

        $this->get(route('feed'))->assertRedirect(route('home'));
    }

    public function test_vendor_does_not_receive_personal_activity(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->vendor()->create())->get(route('home'))
            ->assertOk()
            ->assertViewIs('pages.public.home')
            ->assertSee('data-nav-hero', false)
            ->assertDontSee('id="my-activity"', false);
    }
}

