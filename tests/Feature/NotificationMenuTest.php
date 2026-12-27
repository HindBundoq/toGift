<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dropdown_gets_the_latest_six_without_marking_them_read(): void
    {
        $me = $this->person();
        foreach (range(1, 8) as $minute) {
            $this->notification($me, "Update {$minute}", read: $minute > 2, minutesAgo: $minute);
        }
        $this->notification($this->person(), 'Someone else');

        $this->actingAs($me)->getJson(route('notifications.index'))->assertOk()
            ->assertJsonCount(6, 'items')->assertJsonPath('unread', 2)
            ->assertJsonPath('items.0.title', 'Update 1')->assertJsonPath('items.0.read', false)
            ->assertDontSee('Someone else');
        $this->getJson(route('notifications.index', ['filter' => 'unread']))->assertJsonCount(2, 'items');
        $this->assertSame(2, $me->unreadNotifications()->count());
    }

    public function test_opening_and_marking_all_only_change_the_owners_notifications(): void
    {
        [$me, $other] = [$this->person(), $this->person()];
        $mine = $this->notification($me, 'Mine', url: '/occasions');
        $this->notification($me, 'Also mine');
        $theirs = $this->notification($other, 'Theirs');

        $this->actingAs($me)->get(route('notifications.open', $theirs))->assertNotFound();
        $this->get(route('notifications.open', $mine))->assertRedirect('/occasions');
        $this->assertSame(1, $me->unreadNotifications()->count());

        $this->postJson(route('notifications.read-all'))->assertExactJson(['unread' => 0]);
        $this->assertSame(0, $me->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_the_navbar_and_full_page_render_and_guests_are_rejected(): void
    {
        $this->getJson(route('notifications.index'))->assertUnauthorized();

        $me = $this->person();
        $this->notification($me, 'Your gift is on its way');

        $this->actingAs($me)->withSession(['locale' => 'en'])->get(route('notifications.index'))->assertOk()
            ->assertSee('data-notification-menu', false)->assertSee('notification-page', false)
            ->assertSee('Your gift is on its way');
    }

    private function notification(User $user, string $title, bool $read = false, int $minutesAgo = 1, ?string $url = null): string
    {
        $id = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id, 'type' => 'test', 'notifiable_type' => User::class, 'notifiable_id' => $user->id,
            'data' => json_encode(['title' => $title, 'body' => 'Details', 'url' => $url, 'icon' => 'gift']),
            'read_at' => $read ? now() : null,
            'created_at' => now()->subMinutes($minutesAgo), 'updated_at' => now(),
        ]);

        return $id;
    }
}
