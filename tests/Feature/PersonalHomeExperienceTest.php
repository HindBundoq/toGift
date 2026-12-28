<?php

namespace Tests\Feature;

use App\Models\GroupGift;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\PersonalHomeFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalHomeExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_uses_real_open_gifts_and_available_wishes_without_duplicates(): void
    {
        $this->withoutVite();
        $this->withSession(['locale' => 'en']);
        $viewer = $this->person();
        $friend = $this->person();
        $viewer->following()->attach($friend->id);
        $ordinary = $this->product(['name' => 'Available wish']);
        $soldOut = $this->product(['name' => 'Unavailable wish', 'stock' => 0]);
        $groupProduct = $this->product(['name' => 'Almost funded wish', 'price' => '20.000']);
        $friend->wishlistItems()->create(['product_id' => $ordinary->id]);
        $friend->wishlistItems()->create(['product_id' => $soldOut->id]);
        $groupItem = $friend->wishlistItems()->create(['product_id' => $groupProduct->id]);

        $this->actingAs($viewer)->post(route('group-gifts.store', $groupItem))->assertSessionHasNoErrors();
        $gift = GroupGift::sole();
        $this->post(route('group-gifts.contribute', $gift), ['amount' => '20.000'])->assertSessionHasNoErrors();
        app(PaymentService::class)->markPaid(Payment::sole(), 'pi_demo_home');

        $followed = $this->product(['name' => 'Followed shop gift']);
        $viewer->followedStores()->attach($followed->store_id);

        $feed = app(PersonalHomeFeed::class)->for($viewer);
        $this->assertSame([$ordinary->id], $feed['wishes']->pluck('product_id')->all());
        $this->assertSame($gift->id, $feed['groupGifts']->first()['gift']->id);
        $this->assertGreaterThanOrEqual(80, $feed['groupGifts']->first()['percent']);
        $this->assertSame([$followed->id], $feed['followingProducts']->pluck('id')->all());

        $this->get(route('home'))->assertOk()
            ->assertSee('Almost there!')
            ->assertSee('New from stores you follow')
            ->assertSee("Friends' new wishes")
            ->assertDontSee('Reserve quietly')
            ->assertDontSee('Unavailable wish');

        $gift->forceFill(['deadline_at' => now()->subMinute()])->save();
        $this->assertTrue(app(PersonalHomeFeed::class)->for($viewer)['groupGifts']->isEmpty());
    }
}
