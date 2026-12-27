<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PeopleRecommendations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeopleRecommendationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommendations_rank_each_mutual_follow_with_ten_points_and_limit_to_four(): void
    {
        $viewer = $this->person();
        $friendOne = $this->person(['first_name' => 'Mina']);
        $friendTwo = $this->person(['first_name' => 'Nour']);
        $mostRelevant = $this->person(['first_name' => 'Zain']);
        $alsoRelevant = $this->person(['first_name' => 'Yara']);
        $fallbackOne = $this->person(['first_name' => 'Alaa']);
        $fallbackTwo = $this->person(['first_name' => 'Basma']);
        $fallbackThree = $this->person(['first_name' => 'Dima']);

        $viewer->following()->attach([$friendOne->id, $friendTwo->id]);
        $friendOne->following()->attach([$mostRelevant->id, $alsoRelevant->id]);
        $friendTwo->following()->attach($mostRelevant->id);

        $suggestions = app(PeopleRecommendations::class)->for($viewer);

        $this->assertSame([
            $mostRelevant->id,
            $alsoRelevant->id,
            $fallbackOne->id,
            $fallbackTwo->id,
        ], $suggestions->pluck('id')->all());
        $this->assertSame(2, $suggestions->first()->mutual_followers_count);
        $this->assertTrue($suggestions->first()->relationLoaded('followers'));
        $this->assertSame(['id', 'first_name', 'last_name'], array_keys($suggestions->first()->followers->first()->getAttributes()));
        $this->assertArrayNotHasKey('governorate', $suggestions->first()->getAttributes());
        $this->assertArrayNotHasKey('address', $suggestions->first()->getAttributes());
    }

    public function test_recommendations_exclude_followed_inactive_privileged_and_private_accounts(): void
    {
        $viewer = $this->person();
        $friend = $this->person();
        $alreadyFollowed = $this->person();
        $inactive = $this->person(['is_active' => false]);
        $admin = User::factory()->admin()->create(['wishlist_visibility' => 'public']);
        $vendor = User::factory()->vendor()->create(['wishlist_visibility' => 'public']);
        $private = $this->person(['wishlist_visibility' => 'followers']);
        $differentGovernorate = $this->person(['first_name' => 'Aqaba', 'governorate' => 'Aqaba']);
        $sameGovernorate = $this->person(['first_name' => 'Zain', 'governorate' => 'Amman']);

        $viewer->following()->attach([$friend->id, $alreadyFollowed->id]);
        $friend->following()->attach($private->id);

        $suggestions = app(PeopleRecommendations::class)->for($viewer);

        $this->assertSame([$differentGovernorate->id, $sameGovernorate->id], $suggestions->pluck('id')->all());
        $this->assertNotContains($viewer->id, $suggestions->pluck('id'));
        $this->assertNotContains($alreadyFollowed->id, $suggestions->pluck('id'));
        $this->assertNotContains($inactive->id, $suggestions->pluck('id'));
        $this->assertNotContains($admin->id, $suggestions->pluck('id'));
        $this->assertNotContains($vendor->id, $suggestions->pluck('id'));
        $this->assertNotContains($private->id, $suggestions->pluck('id'));
        $this->assertSame(0, $suggestions->first()->mutual_followers_count);
    }

    public function test_suggested_people_are_only_rendered_for_personal_users(): void
    {
        $this->withoutVite();
        $this->get(route('home'))->assertOk()->assertDontSee('data-suggested-people', false);

        $viewer = $this->person();
        $suggested = $this->person(['first_name' => 'Suggested']);

        $this->actingAs($viewer)->get(route('home'))
            ->assertOk()
            ->assertSee('data-suggested-people', false)
            ->assertSee($suggested->full_name)
            ->assertSee('@'.$suggested->username)
            ->assertSee(route('people.index'), false)
            ->assertSee('Discover people')
            ->assertSee(route('profiles.show', $suggested), false);

        $this->withSession(['locale' => 'ar'])->get(route('home'))
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('اكتشف أشخاصًا');

        $this->actingAs(User::factory()->vendor()->create())->get(route('home'))
            ->assertOk()->assertDontSee('data-suggested-people', false);
    }

    public function test_empty_recommendations_show_only_the_compact_people_search_entry(): void
    {
        $this->withoutVite();
        $viewer = $this->person();

        $this->actingAs($viewer)->get(route('home'))
            ->assertOk()
            ->assertSee('suggested-people--empty', false)
            ->assertSee('Find people')
            ->assertDontSee('Suggested people');
    }

    public function test_follow_button_can_follow_without_a_redirect_response(): void
    {
        $viewer = $this->person();
        $suggested = $this->person();

        $this->actingAs($viewer)->postJson(route('follows.store', $suggested))
            ->assertOk()->assertJsonPath('following', true);

        $this->assertTrue($viewer->following()->whereKey($suggested->id)->exists());
    }
}
