<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FindPeopleTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_directory_searches_names_and_respects_visibility(): void
    {
        $this->withoutVite();
        $viewer = $this->person();
        $public = $this->person(['first_name' => 'Lina', 'last_name' => 'SearchName', 'username' => 'lina_search']);
        $private = $this->person(['first_name' => 'Lina', 'last_name' => 'SearchName', 'wishlist_visibility' => 'followers']);
        $inactive = $this->person(['first_name' => 'Lina', 'last_name' => 'SearchName', 'is_active' => false]);

        $this->get(route('people.index'))->assertRedirect(route('login'));
        $this->actingAs($viewer)->get(route('people.index', ['q' => 'Lina SearchName']))
            ->assertOk()->assertSee('@'.$public->username)->assertDontSee('@'.$private->username)->assertDontSee('@'.$inactive->username);

        $this->get(route('people.index', ['q' => '@lina_search']))
            ->assertOk()->assertSee('@'.$public->username);

        $viewer->following()->attach($private->id);
        $this->get(route('people.index', ['q' => 'Lina SearchName']))
            ->assertOk()->assertSee('@'.$private->username)->assertSee('Following');

        $this->withSession(['locale' => 'ar'])->get(route('people.index'))
            ->assertOk()->assertSee('dir="rtl"', false);
    }
}
