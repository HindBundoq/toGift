<?php

namespace Tests;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\StripeGateway;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Fakes\FakeStripeGateway;

abstract class TestCase extends BaseTestCase
{
    protected FakeStripeGateway $stripe;

    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app->make('db')->connection();

        if (! $app->environment('testing') || $connection->getDriverName() !== 'mysql'
            || $connection->getDatabaseName() !== 'togift_test'
            || $connection->selectOne('SELECT DATABASE() AS db')->db !== 'togift_test') {
            throw new \RuntimeException('Tests must use the isolated togift_test database.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->stripe = new FakeStripeGateway;
        $this->app->instance(StripeGateway::class, $this->stripe);
        config(['services.anthropic.key' => null, 'services.gemini.key' => null]);
    }

    protected function person(array $attributes = []): User
    {
        return User::factory()->withDelivery()->create($attributes);
    }

    protected function product(array $attributes = []): Product
    {
        $owner = User::factory()->vendor()->create();
        $store = (new Store([
            'name' => 'Shop '.$owner->id, 'slug' => 'shop-'.$owner->id,
            'phone' => '+962 6 555 0000', 'governorate' => 'Amman', 'address' => 'Amman',
        ]))->forceFill(['owner_id' => $owner->id, 'status' => 'approved', 'approved_at' => now(), 'subscription_ends_at' => now()->addMonth()]);
        $store->save();
        $category = Category::firstOrCreate(['slug' => 'gifts'], ['name' => 'Gifts', 'is_active' => true]);

        $product = new Product($attributes + [
            'name' => 'Gift '.$store->id, 'description' => 'A gift', 'price' => '20.000', 'stock' => 5,
            'category_id' => $category->id, 'image_path' => 'demo/products/x.svg',
        ]);
        $product->store_id = $store->id;
        $product->slug = 'gift-'.$store->id;
        $product->status = 'active';
        $product->save();

        return $product;
    }
}
