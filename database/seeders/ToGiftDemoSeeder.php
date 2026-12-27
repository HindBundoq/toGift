<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Builds the complete Task 08 demonstration dataset. Run explicitly with
 * `php artisan db:seed --class=Database\\Seeders\\ToGiftDemoSeeder`.
 * Demo rows use stable keys and are only added or refreshed by their natural key.
 */
class ToGiftDemoSeeder extends Seeder
{
    private const GOVS = ['Amman', 'Irbid', 'Zarqa', 'Balqa', 'Madaba', 'Mafraq', 'Jerash', 'Ajloun', 'Karak', 'Tafilah', 'Maan', 'Aqaba'];

    private const CATEGORIES = [
        ['flowers-plants', 'Flowers & Plants'], ['jewelry-watches', 'Jewelry & Watches'],
        ['perfumes-fragrances', 'Perfumes & Fragrances'], ['beauty-self-care', 'Beauty & Personal Care'],
        ['fashion-accessories', 'Fashion & Accessories'], ['chocolate-sweets', 'Chocolate & Sweets'],
        ['electronics', 'Electronics & Gadgets'], ['home-decor', 'Home & Living'],
        ['books-stationery', 'Books & Stationery'], ['toys-games', 'Toys & Games'],
        ['handmade-personalized', 'Handmade & Personalized'], ['gift-sets-boxes', 'Gift Sets & Boxes'],
    ];

    private const STORES = [
        ['Petal & Bloom', 'flowers-plants', 'Amman'], ['Olive Roots', 'flowers-plants', 'Irbid'],
        ['Luna Jewelry', 'jewelry-watches', 'Amman'], ['Timeless', 'jewelry-watches', 'Zarqa'],
        ['Maison Scent', 'perfumes-fragrances', 'Amman'], ['Glow Studio', 'beauty-personal-care', 'Irbid'],
        ['Blush Beauty', 'beauty-personal-care', 'Amman'], ['The Little Closet', 'fashion-accessories', 'Balqa'],
        ['Thread & Co.', 'fashion-accessories', 'Madaba'], ['Cocoa House', 'chocolate-sweets', 'Amman'],
        ['Sugar Cloud', 'chocolate-sweets', 'Zarqa'], ['Pixel Gifts', 'electronics-gadgets', 'Amman'],
        ['Little Tech', 'electronics-gadgets', 'Irbid'], ['Cozy Corner', 'home-living', 'Madaba'],
        ['Clay & Soul', 'handmade-personalized', 'Karak'], ['Paper Tales', 'books-stationery', 'Amman'],
        ['Chapter One', 'books-stationery', 'Irbid'], ['Happy Little Things', 'toys-games', 'Aqaba'],
        ['Made in Jordan', 'handmade-personalized', 'Jerash'], ['Wrapped with Love', 'gift-sets-boxes', 'Amman'],
    ];

    private const PRODUCT_COUNTS = [26, 24, 22, 20, 24, 22, 18, 20, 18, 18, 14, 14];

    private const PRODUCT_SEEDS = [
        ['Blush Roses', 'Sunrise Tulip Bouquet', 'Olive Grove Planter', 'White Orchid in Ceramic Pot', 'Wildflower Thank You Bunch', 'Peony Celebration Bouquet', 'Mini Succulent Trio', 'Jasmine Window Plant', 'Dried Meadow Bouquet', 'Garden Party Hydrangeas', 'Rose & Eucalyptus Bundle', 'Terracotta Herb Garden', 'Spring Tulip Jar'],
        ['Golden Heart Necklace', 'Olive Branch Pendant', 'Pearl Drop Earrings', 'Dainty Birthstone Bracelet', 'Classic Silver Hoops', 'Layered Crescent Necklace', 'Petite Signet Ring', 'Rose Gold Cuff Bracelet', 'Heritage Coin Pendant', 'Everyday Pearl Studs', 'Minimalist Chain Bracelet', 'Midnight Dial Watch'],
        ['Amman Rose Eau de Parfum', 'Desert Oud Discovery Set', 'Jasmine Evening Fragrance', 'Cedar & Amber Cologne', 'Soft Musk Gift Duo', 'Citrus Morning Perfume', 'Rosewater Body Mist', 'Oud Travel Spray Set', 'Vanilla Cloud Fragrance', 'Sandalwood Home Scent', 'Neroli Pocket Perfume'],
        ['Glow Ritual Skincare Set', 'Rose & Aloe Hydration Kit', 'Gentle Cleanse Duo', 'Olive Oil Hand Care Set', 'Everyday Lip Care Trio', 'Calm Night Body Butter', 'Radiance Face Mask Set', 'Botanical Bath Ritual', 'Soft Touch Makeup Brushes', 'Daily Sunscreen Pair'],
        ['Tatreez Tote Bag', 'Rose Leather Crossbody', 'Olive Canvas Weekend Bag', 'Woven Jordan Scarf', 'Everyday Leather Wallet', 'Linen Hair Ribbon Set', 'Handwoven Market Basket', 'Classic Silk Neckerchief', 'Compact Card Holder', 'Soft Knit Winter Wrap', 'Evening Clutch in Cherry', 'Embroidered Coin Purse'],
        ['Chocolate Moments', 'Pistachio Kunafa Bites', 'Jordan Dates & Truffles Box', 'Salted Caramel Bonbons', 'Rose Turkish Delight', 'Dark Chocolate Olive Branches', 'Mini Maamoul Selection', 'Hazelnut Cocoa Jar', 'Celebration Sweets Tray', 'Orange Blossom Marshmallows', 'Coffee & Chocolate Pairing'],
        ['Instant Camera', 'Aura Wireless Headphones', 'Pebble Bluetooth Speaker', 'Pocket Photo Printer', 'Smart Reading Light', 'Portable Travel Charger', 'Studio Earbuds Case', 'Retro Digital Alarm Clock', 'Compact Projector for Movie Night'],
        ['Vanilla Cloud Candle', 'Hand-Painted Mug Set', 'Ceramic Bud Vase', 'Olive Wood Serving Board', 'Linen Table Lamp', 'Memory Photo Frame', 'Soft Cotton Throw', 'Terracotta Table Planter', 'Handmade Incense Holder', 'Cozy Home Gift Box'],
        ['Olive Grove Notebook', 'Amman Sketchbook', 'Daily Pages Planner', 'Arabic Calligraphy Journal', 'Canvas Pencil Case', 'Brass Page Marker Set', 'Watercolor Postcard Kit', 'Reading Notes Journal', 'Desk Calendar in Sand', 'Letter Writing Set'],
        ['Cedar Bear Plush', 'Family Game Night Box', 'Olive Branch Puzzle', 'Little Astronaut Building Set', 'Wooden Memory Game', 'Storytime Puppet Pair', 'Mini Garden Science Kit', 'Soft Bunny Comfort Toy', 'Jordan Landmarks Puzzle'],
        ['Handmade Olive Wood Bowl', 'Tatreez Keepsake Pouch', 'Salt Ceramic Coffee Cups', 'Personalized Name Bookmark', 'Mosaic Coaster Set', 'Woven Wall Hanging', 'Engraved Memory Box'],
        ['Chocolate & Candle Duo', 'New Home Welcome Box', 'Jordanian Coffee Gift Set', 'Self-Care Sunday Hamper', 'Little Celebration Gift Box', 'Book Lover Bundle', 'Olive & Rose Care Set'],
    ];

    private array $users = [];
    private array $stores = [];
    private array $products = [];
    private array $availableProductIds = [];
    private array $occasions = [];
    private array $orderIds = [];
    private array $userCreatedAt = [];
    private array $storeCreatedAt = [];
    private array $productCreatedAt = [];
    private string $demoPassword;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The Task 08 demo seeder is disabled in production.');
        }

        DB::transaction(function (): void {
            $this->demoPassword = Hash::make('password');
            $this->seedReferences();
            $this->seedUsersAndStores();
            $this->seedProducts();
            $this->seedSocialAndWishlists();
            $this->seedOrdersPaymentsAndReviews();
            $this->seedGroupGifts();
            $this->seedMessagesPlansAiAndNotifications();
            app(MvpCategorySeeder::class)->run();
            app(MvpOccasionSeeder::class)->run();
        }, 3);
    }

    private function seedReferences(): void
    {
        foreach (self::CATEGORIES as [$slug, $name]) {
            $category = DB::table('categories')->where('slug', $slug)->first();
            if ($category) {
                $changes = [];
                if ($category->name !== $name) { $changes['name'] = $name; }
                if (! $category->is_active) { $changes['is_active'] = true; }
                if ($changes !== []) { DB::table('categories')->where('id', $category->id)->update($changes + ['updated_at' => now()]); }
            } else {
                DB::table('categories')->insert(['slug' => $slug, 'name' => $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        $public = [
            ["Mother's Day", 'mothers-day', '2000-03-21', true], ["Father's Day", 'fathers-day', '2000-06-21', true],
            ["Valentine's Day", 'valentines-day', '2000-02-14', true], ['Christmas', 'christmas', '2000-12-25', true],
            ['New Year', 'new-year', '2000-01-01', true], ['International Women\'s Day', 'womens-day', '2000-03-08', true],
            ['Jordan Independence Day', 'independence-day', '2000-05-25', true],
            // The MVP seeder supplies a provisional Ramadan date if none is configured.
            ['Eid al-Fitr', 'eid-al-fitr', '2027-03-09', false],
            ['Eid al-Adha', 'eid-al-adha', '2027-05-15', false], ['Islamic New Year', 'islamic-new-year', '2027-06-06', false],
            ['Prophet\'s Birthday (Mawlid)', 'mawlid', '2027-08-14', false],
            ['Orthodox Easter', 'orthodox-easter', '2027-05-02', false],
            ['Orthodox Christmas', 'orthodox-christmas', '2027-01-07', false], ['Labour Day', 'labour-day', '2000-05-01', true],
            ['Arab Renaissance Day', 'arab-renaissance-day', '2000-06-10', true], ['Jordanian Flag Day', 'jordanian-flag-day', '2000-04-16', true],
            ['Teachers\' Day', 'teachers-day', '2000-10-05', true], ['Christmas Eve', 'christmas-eve', '2000-12-24', true],
        ];

        foreach ($public as [$name, $slug, $date, $recurring]) {
            $this->occasion($name, $slug, false, $recurring, $date);
        }

        $personal = [
            'Birthday', 'Graduation', 'Wedding', 'Engagement', 'Anniversary', 'New Baby', 'New Home', 'New Job', 'Promotion',
            'Wedding Anniversary', 'Housewarming', 'Henna Night', 'Tawjihi Success', 'Academic Achievement', 'Baby Shower',
            'Aqiqah', 'Retirement', 'New Business', 'Get Well Soon', 'Hajj Return', 'Umrah Return', 'Thank You', 'Just Because',
            'Farewell', 'Welcome Back',
        ];
        foreach ($personal as $name) {
            $slug = Str::slug($name);
            $this->occasion($name, $slug, true, in_array($slug, ['birthday', 'anniversary', 'wedding-anniversary'], true), null);
        }
    }

    private function occasion(string $name, string $slug, bool $personal, bool $recurring, ?string $date): void
    {
        $values = [
            'name' => $name, 'is_personal' => $personal, 'is_recurring' => $recurring,
            'date' => $date, 'is_active' => true,
            'image_path' => ! $personal && is_file(public_path("images/demo/occasions/{$slug}.svg")) ? "demo/occasions/{$slug}.svg" : null,
        ];
        $existing = DB::table('occasions')->where('slug', $slug)->first();
        if ($existing) {
            $changes = [];
            foreach ($values as $column => $value) {
                if ($existing->{$column} != $value) { $changes[$column] = $value; }
            }
            if ($changes !== []) { DB::table('occasions')->where('id', $existing->id)->update($changes + ['updated_at' => now()]); }
        } else {
            DB::table('occasions')->insert($values + ['slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->occasions[$slug] = (int) DB::table('occasions')->where('slug', $slug)->value('id');
    }

    private function seedUsersAndStores(): void
    {
        foreach (['hind_user', 'hind_vendor', 'hind_admin'] as $username) {
            if (! User::where('username', $username)->exists()) {
                throw new RuntimeException("Required preserved demonstration account {$username} was not found.");
            }
        }

        $hind = User::where('username', 'hind_user')->firstOrFail();
        $this->users[] = $hind->id;
        if (! $hind->is_active) { $hind->forceFill(['is_active' => true])->save(); }
        $this->completeDemoProfile($hind, 0);

        $firstNames = ['Lina', 'Omar', 'Sara', 'Yazan', 'Rania', 'Kareem', 'Huda', 'Laith', 'Dana', 'Tareq', 'Nour', 'Fadi', 'Maya', 'Sami', 'Dima', 'Zaid', 'Reem', 'Bilal', 'Aya', 'Hassan', 'Jana', 'Mahmoud', 'Salma', 'Nasser', 'Ruba', 'Ali', 'Mariam', 'Bashar', 'Farah', 'Anas'];
        $lastNames = ['Haddad', 'Khalil', 'Nasser', 'Amin', 'Saleh', 'Odeh', 'Fares', 'Masri', 'Qasem', 'Shami', 'Hussein', 'Khatib', 'Awad', 'Mansour', 'Jaber'];
        for ($i = 1; $i < 150; $i++) {
            $number = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $first = $firstNames[$i % count($firstNames)];
            $last = $lastNames[intdiv($i, 2) % count($lastNames)];
            $user = $this->findOrCreateUser("demo_user_{$number}", [
                'first_name' => $first, 'last_name' => $last, 'email' => "demo.user.{$number}@togift.test",
                'password' => $this->demoPassword, 'role' => 'user', 'email_verified_at' => now()->subDays($i % 280),
                'bio' => $this->userBio($i), 'phone' => '+962 79 555 '.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'governorate' => self::GOVS[$i % count(self::GOVS)], 'address' => self::GOVS[$i % count(self::GOVS)].' neighbourhood, building '.(10 + $i % 90),
                'wishlist_visibility' => $i % 4 === 0 ? 'followers' : 'public', 'occasion_reminders' => $i % 7 !== 0,
                'is_active' => $i % 40 !== 0, 'created_at' => now()->subDays(30 + ($i * 7) % 450), 'updated_at' => now(),
            ]);
            $this->completeDemoProfile($user, $i);
            if ($i % 40 === 0 && $user->is_active) { $user->forceFill(['is_active' => false])->save(); }
            $this->users[] = $user->id;
        }

        $vendor = User::where('username', 'hind_vendor')->firstOrFail();
        $vendorOwners = [];
        for ($i = 1; $i < 20; $i++) {
            $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $owner = $this->findOrCreateUser("demo_vendor_{$number}", [
                'first_name' => $firstNames[($i + 7) % count($firstNames)], 'last_name' => $lastNames[$i % count($lastNames)],
                'email' => "demo.vendor.{$number}@togift.test", 'password' => $this->demoPassword, 'role' => 'vendor',
                'email_verified_at' => now()->subMonths($i % 10), 'phone' => '+962 79 444 '.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'governorate' => self::GOVS[$i % count(self::GOVS)], 'address' => self::GOVS[$i % count(self::GOVS)].' commercial district',
                'created_at' => now()->subMonths(2 + $i), 'updated_at' => now(),
            ]);
            if ($owner->role !== 'vendor' || ! $owner->is_active) { $owner->forceFill(['role' => 'vendor', 'is_active' => true])->save(); }
            $vendorOwners[] = $owner;
        }

        $names = array_column(self::STORES, 0);
        $hindStore = $vendor->store;
        if ($hindStore) {
            $this->stores[] = (int) $hindStore->id;
            $changes = [];
            if ($hindStore->status !== 'approved') { $changes['status'] = 'approved'; }
            if ($hindStore->approved_at === null) { $changes['approved_at'] = now()->subMonths(10); }
            if ($hindStore->subscription_ends_at === null || $hindStore->subscription_ends_at->lt(now()->addDays(3))) { $changes['subscription_ends_at'] = now()->addDays(20); }
            if ($changes !== []) { $hindStore->forceFill($changes)->save(); }
        } else {
            $hindStore = $this->upsertStore($vendor, self::STORES[19], 19);
        }

        foreach (self::STORES as $i => $definition) {
            if ($i < 19) {
                $this->upsertStore($vendorOwners[$i], $definition, $i);
            } else {
                $this->upsertStore($vendor, $definition, $i);
            }
        }

        // Fifteen distinct vendor applications represented by the existing Store lifecycle statuses.
        $states = ['pending', 'pending', 'pending', 'pending', 'pending', 'pending', 'rejected', 'rejected', 'rejected', 'rejected', 'suspended', 'suspended', 'suspended', 'suspended', 'suspended'];
        for ($i = 0; $i < 15; $i++) {
            $number = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $owner = $this->findOrCreateUser("demo_applicant_{$number}", [
                'first_name' => $firstNames[($i + 12) % count($firstNames)], 'last_name' => $lastNames[($i + 4) % count($lastNames)],
                'email' => "demo.applicant.{$number}@togift.test", 'password' => $this->demoPassword, 'role' => 'vendor',
                'email_verified_at' => now()->subDays(20 + $i), 'phone' => '+962 79 333 '.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'governorate' => self::GOVS[($i + 4) % count(self::GOVS)], 'address' => 'Fictional shop address, '.self::GOVS[($i + 4) % count(self::GOVS)],
                'created_at' => now()->subDays(15 + $i * 3), 'updated_at' => now(),
            ]);
            if ($owner->role !== 'vendor' || ! $owner->is_active) { $owner->forceFill(['role' => 'vendor', 'is_active' => true])->save(); }
            $slug = "demo-application-{$number}";
            $exists = DB::table('stores')->where('owner_id', $owner->id)->first();
            if ($exists) {
                $this->stores[] = (int) $exists->id;
                continue;
            }
            $storeId = DB::table('stores')->insertGetId([
                'owner_id' => $owner->id, 'name' => $firstNames[($i + 12) % count($firstNames)].' Gift Studio', 'slug' => $slug,
                'description' => 'A fictional Jordanian demo store for presenting the seller review workflow.',
                'phone' => '+962 6 555 '.str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'governorate' => self::GOVS[($i + 4) % count(self::GOVS)],
                'address' => 'Demo commercial district, '.self::GOVS[($i + 4) % count(self::GOVS)], 'status' => $states[$i],
                'rejection_reason' => $states[$i] === 'rejected' ? 'Demo application requires clearer business documentation.' : null,
                'approved_at' => $states[$i] === 'suspended' ? now()->subMonths(2) : null,
                'subscription_ends_at' => $states[$i] === 'suspended' ? now()->subDay() : null,
                'created_at' => now()->subDays(15 + $i * 3), 'updated_at' => now(),
            ]);
            $this->stores[] = (int) $storeId;
        }

        $this->userCreatedAt = DB::table('users')->pluck('created_at', 'id')->all();
        $this->storeCreatedAt = DB::table('stores')->whereIn('id', array_values(array_unique($this->stores)))->pluck('created_at', 'id')->all();
    }

    private function completeDemoProfile(User $user, int $index): void
    {
        // Identity, credentials, username, email and role are intentionally untouched.
        $user->forceFill([
            'bio' => $user->bio ?: $this->userBio($index), 'phone' => $user->phone ?: '+962 79 555 '.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
            'governorate' => $user->governorate ?: self::GOVS[$index % count(self::GOVS)],
            'address' => $user->address ?: self::GOVS[$index % count(self::GOVS)].' neighbourhood, building '.(10 + $index % 90),
        ]);
        if ($user->isDirty()) { $user->save(); }
    }

    private function findOrCreateUser(string $username, array $attributes): User
    {
        $existing = User::where('username', $username)->first();
        if ($existing) { return $existing; }

        $user = new User;
        $user->forceFill(['username' => $username] + $attributes)->save();
        return $user;
    }

    private function userBio(int $i): string
    {
        return ['A thoughtful gift giver who loves local makers.', 'Books, coffee and little surprises.', 'Collecting memories across Jordan.', 'Here for meaningful gifts and good stories.'][$i % 4];
    }

    private function upsertStore(User $owner, array $definition, int $index): int
    {
        [$name, $category, $governorate] = $definition;
        $category = $this->categoryName($category);
        $slug = Str::slug($name);
        $existing = DB::table('stores')->where('owner_id', $owner->id)->first();
        if ($existing) {
            $this->stores[] = (int) $existing->id;
            return (int) $existing->id;
        }
        $stageCreated = match (true) {
            $index < 5 => now()->subDays(14 + $index * 10),
            $index < 11 => now()->subMonths(4 + ($index % 3)),
            $index < 16 => now()->subMonths(10 + ($index % 5)),
            default => now()->subMonths(18 + ($index % 4)),
        };
        $createdAt = Carbon::parse($owner->created_at)->gt($stageCreated) ? Carbon::parse($owner->created_at) : $stageCreated;
        $trialEndsAt = $createdAt->copy()->addDays(config('wishly.subscription.trial_days', 90));
        $stageEnd = $createdAt->gt($stageCreated) || $index < 5
            ? $trialEndsAt
            : match (true) { $index < 11 => now()->addDays(80 + $index), $index < 16 => now()->addDays(2 + $index % 4), default => now()->subDays(15 + $index) };
        $id = DB::table('stores')->insertGetId([
            'owner_id' => $owner->id, 'name' => $name, 'slug' => $slug,
            'description' => "{$name} brings thoughtfully selected {$category} gifts to celebrations across Jordan. Each order is wrapped with care and includes an optional personal note.",
            'phone' => '+962 6 555 '.str_pad((string) $index, 4, '0', STR_PAD_LEFT), 'governorate' => $governorate,
            'address' => "Fictional {$governorate} retail district, shop ".(3 + $index), 'status' => 'approved',
            'approved_at' => $createdAt, 'subscription_ends_at' => $stageEnd,
            'created_at' => $createdAt, 'updated_at' => now(),
        ]);
        $this->stores[] = (int) $id;
        return (int) $id;
    }

    private function seedProducts(): void
    {
        $categoryIds = DB::table('categories')->pluck('id', 'slug')->all();
        $storeIds = array_values(array_unique($this->stores));
        $storeGovernorates = DB::table('stores')->whereIn('id', $storeIds)->pluck('governorate', 'id')->all();
        foreach (self::PRODUCT_COUNTS as $categoryIndex => $count) {
            [$categorySlug] = self::CATEGORIES[$categoryIndex];
            $bases = self::PRODUCT_SEEDS[$categoryIndex];
            for ($i = 0; $i < $count; $i++) {
                $base = $bases[$i % count($bases)];
                $variant = intdiv($i, count($bases));
                $name = $variant === 0 ? $base : $base.' — '.['Signature Edition', 'Celebration Set', 'Jordanian Maker Edition'][$variant % 3];
                if ($variant === 0 && $base === 'Blush Roses') { $name = 'Blush Roses'; }
                if ($variant === 0 && $base === 'Golden Heart Necklace') { $name = 'Golden Heart Necklace'; }
                if ($variant === 0 && $base === 'Instant Camera') { $name = 'Instant Camera'; }
                if ($variant === 0 && $base === 'Vanilla Cloud Candle') { $name = 'Vanilla Cloud Candle'; }
                if ($variant === 0 && $base === 'Tatreez Tote Bag') { $name = 'Tatreez Tote Bag'; }
                if ($variant === 0 && $base === 'Chocolate Moments') { $name = 'Chocolate Moments'; }
                $slug = Str::slug($name).'-'.str_pad((string) ($categoryIndex * 100 + $i + 1), 3, '0', STR_PAD_LEFT);
                $price = $this->productPrice($name, $categoryIndex, $i);
                $image = $this->placeholderForProduct($name);
                $storeId = $storeIds[($categoryIndex * 7 + $i * 3) % count($storeIds)];
                $created = Carbon::parse($this->storeCreatedAt[$storeId])->addDays(($categoryIndex + $i) % 28)->min(now());
                $status = $i === $count - 1 && $categoryIndex % 3 === 0 ? 'inactive' : ($i === $count - 2 && $categoryIndex % 4 === 0 ? 'blocked' : 'active');
                $stock = $i === $count - 3 ? 0 : ($i < 2 ? 2 + $i : 8 + (($i * 13 + $categoryIndex) % 70));
                DB::table('products')->updateOrInsert(['slug' => $slug], [
                    'store_id' => $storeId, 'category_id' => $categoryIds[$categorySlug],
                    'name' => $name, 'description' => $this->productDescription($name, $categorySlug, $storeGovernorates[$storeId]),
                    'price' => number_format($price, 3, '.', ''), 'stock' => $stock, 'image_path' => $image, 'status' => $status,
                    'created_at' => $created, 'updated_at' => now(),
                ]);
                $id = (int) DB::table('products')->where('slug', $slug)->value('id');
                $this->products[] = $id;
                $this->productCreatedAt[$id] = $created;
                $occasionSlugs = $this->occasionSlugsFor($categoryIndex, $i);
                foreach ($occasionSlugs as $occasionSlug) {
                    if (isset($this->occasions[$occasionSlug])) {
                        DB::table('occasion_product')->insertOrIgnore(['occasion_id' => $this->occasions[$occasionSlug], 'product_id' => $id]);
                    }
                }
            }
        }
        $this->products = array_values(array_unique($this->products));
        $this->availableProductIds = DB::table('products as p')->join('stores as s', 's.id', '=', 'p.store_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')->where('p.status', 'active')->where('p.stock', '>', 0)
            ->where('s.status', 'approved')->where('s.subscription_ends_at', '>', now())->where('c.is_active', true)->pluck('p.id')->all();
        if ($this->availableProductIds === []) { throw new RuntimeException('At least one currently available local product is required.'); }
    }

    private function productPrice(string $name, int $category, int $index): float
    {
        return match ($name) {
            'Blush Roses' => 22.000, 'Golden Heart Necklace' => 35.000, 'Instant Camera' => 85.000,
            'Vanilla Cloud Candle' => 12.000, 'Tatreez Tote Bag' => 18.000, 'Chocolate Moments' => 16.000,
            default => min(250, 3 + (($category * 23 + $index * 17) % 115)) + (($index % 3) * 0.250),
        };
    }

    private function placeholderForProduct(string $name): string
    {
        $files = array_values(array_map('basename', glob(public_path('images/demo/products/*.svg')) ?: []));
        if ($files === []) {
            throw new RuntimeException('Local demo product SVG assets are required before seeding.');
        }
        $name = Str::lower($name);
        $file = match (true) {
            str_contains($name, 'olive grove planter'), str_contains($name, 'olive tree in pot') => 'olive-tree-in-pot.svg',
            str_contains($name, 'golden heart necklace') => 'gold-mini-necklace.svg',
            str_contains($name, 'pearl drop earrings') => 'pearl-drop-earrings.svg',
            str_contains($name, 'oud') => 'oud-and-amber-perfume.svg',
            str_contains($name, 'rose eau de parfum') => 'velvet-rose-perfume.svg',
            str_contains($name, 'glow ritual skincare'), str_contains($name, 'glow skincare') => 'glow-skincare-set.svg',
            str_contains($name, 'calm night body butter') => 'calm-night-body-butter.svg',
            str_contains($name, 'tatreez tote'), str_contains($name, 'rose leather crossbody') => 'rose-leather-tote.svg',
            str_contains($name, 'scarf'), str_contains($name, 'winter wrap') => 'cashmere-blend-scarf.svg',
            str_contains($name, 'instant camera') => 'instant-film-camera.svg',
            str_contains($name, 'headphones') => 'aura-wireless-headphones.svg',
            str_contains($name, 'bluetooth speaker') => 'pebble-bluetooth-speaker.svg',
            str_contains($name, 'earbuds case') => 'studio-earbuds-case.svg',
            str_contains($name, 'vanilla cloud candle') => 'spa-day-candle.svg',
            str_contains($name, 'mug set'), str_contains($name, 'coffee cups') => 'hand-painted-mug-set.svg',
            str_contains($name, 'bud vase') => 'ceramic-bud-vase.svg',
            str_contains($name, 'table lamp') => 'linen-table-lamp.svg',
            str_contains($name, 'photo frame') => 'memory-photo-frame.svg',
            str_contains($name, 'cozy home gift box'), str_contains($name, 'welcome box'), str_contains($name, 'celebration gift box') => 'cozy-home-gift-box.svg',
            default => 'gift-placeholder.svg',
        };
        if (! in_array($file, $files, true)) { throw new RuntimeException("Missing local demo product image: {$file}"); }
        return 'demo/products/'.$file;
    }

    private function productDescription(string $name, string $category, string $governorate): string
    {
        return "{$name} is a carefully selected {$this->categoryName($category)} gift from a fictional Jordanian maker. Prepared for birthdays, family celebrations and thoughtful everyday surprises, with gift wrapping available. Ships from {$governorate}.";
    }

    private function categoryName(string $slug): string
    {
        foreach (self::CATEGORIES as [$categorySlug, $name]) {
            if ($categorySlug === $slug) { return $name; }
        }

        return match ($slug) {
            'beauty-personal-care' => 'Beauty & Personal Care', 'electronics-gadgets' => 'Electronics & Gadgets',
            'home-living' => 'Home & Living', default => Str::headline($slug),
        };
    }

    private function occasionSlugsFor(int $category, int $i): array
    {
        $groups = [
            ['mothers-day', 'birthday', 'new-home'], ['valentines-day', 'anniversary', 'engagement'],
            ['birthday', 'fathers-day', 'christmas'], ['mothers-day', 'birthday', 'thank-you'],
            ['birthday', 'graduation', 'engagement'], ['ramadan', 'eid-al-fitr', 'christmas'],
            ['graduation', 'new-job', 'fathers-day'], ['new-home', 'wedding', 'christmas'],
            ['graduation', 'birthday', 'thank-you'], ['birthday', 'new-baby', 'graduation'],
            ['new-home', 'wedding', 'independence-day'], ['birthday', 'eid-al-fitr', 'christmas'],
        ];
        return [$groups[$category][$i % count($groups[$category])], $groups[$category][($i + 1) % count($groups[$category])]];
    }

    private function seedSocialAndWishlists(): void
    {
        $count = count($this->users);
        for ($from = 0; $from < $count; $from++) {
            for ($offset = 0; $offset < 8; $offset++) {
                $to = ($from + 1 + ($offset * 17)) % $count;
                DB::table('follows')->insertOrIgnore(['follower_id' => $this->users[$from], 'following_id' => $this->users[$to]]);
            }
        }

        $personalOccasionIds = array_values(array_intersect_key($this->occasions, array_flip(['birthday', 'graduation', 'wedding', 'engagement', 'anniversary', 'new-baby', 'new-home', 'new-job', 'promotion'])));
        for ($i = 0; $i < count($this->users); $i++) {
            $userId = $this->users[$i];
            $occasionsForUser = $i < 130 ? 2 : 1;
            for ($j = 0; $j < $occasionsForUser; $j++) {
                $date = $i === 0 ? now()->addDays(12 + $j * 28)->toDateString()
                    : ($i % 3 === 0 && $j === 1 ? now()->subDays(10 + $i % 50)->toDateString() : now()->addDays(20 + (($i * 11 + $j * 13) % 330))->toDateString());
                $occasionId = $personalOccasionIds[($i + $j) % count($personalOccasionIds)];
                if (DB::table('user_occasions')->where('user_id', $userId)->where('occasion_id', $occasionId)->exists()) { continue; }
                $occasionCreatedAt = $this->latestDate(now()->subDays(($i + $j) % 90), Carbon::parse($this->userCreatedAt[$userId]));
                DB::table('user_occasions')->insertOrIgnore([
                    'user_id' => $userId, 'occasion_id' => $occasionId, 'date' => $date,
                    'remind_followers' => $i % 3 !== 0, 'visibility' => $i % 5 === 0 ? 'followers' : 'public',
                    'reminder_days' => [1, 3, 7][($i + $j) % 3], 'created_at' => $occasionCreatedAt, 'updated_at' => now(),
                ]);
            }
        }

        $collectionIds = [];
        foreach ($this->users as $i => $userId) {
            $default = $this->collection($userId, 'My Wishlist', $i % 4 === 0 ? 'followers' : 'public');
            $collectionIds[$i] = [$default];
            if ($i > 0 && $i < 70) {
                $collectionIds[$i][] = $this->collection($userId, ['For birthdays', 'Little luxuries', 'Home ideas', 'Books to read'][$i % 4], $i % 2 === 0 ? 'public' : 'followers');
            }
            if ($i === 0) {
                $collectionIds[$i][] = $this->collection($userId, 'Things I truly love', 'followers');
            }
        }

        $counts = array_fill(0, count($this->users), 9);
        $counts[0] = 24;
        for ($i = 1; $i <= 13; $i++) { $counts[$i] = 30; }
        for ($i = 14; $i < 54; $i++) { $counts[$i] = 18; }
        for ($i = 54; $i < 114; $i++) { $counts[$i] = 9; }
        for ($i = 114; $i < 134; $i++) { $counts[$i] = 4; }
        for ($i = 134; $i < 150; $i++) { $counts[$i] = 0; }
        $counts[14] = 21; $counts[15] = 20; $counts[16] = 20;
        $counts[17] = 30; $counts[18] = 30; $counts[19] = 30; $counts[20] = 19;
        foreach ($counts as $i => $howMany) {
            for ($j = 0; $j < $howMany; $j++) {
                $productId = $this->availableProductIds[($i * 37 + $j * 17) % count($this->availableProductIds)];
                $existing = DB::table('wishlist_items')->where('user_id', $this->users[$i])->where('product_id', $productId)->whereNull('deleted_at')->first();
                if ($existing) { continue; }
                $created = $this->latestDate(
                    now()->subDays(1 + (($i * 5 + $j * 3) % 240)),
                    Carbon::parse($this->userCreatedAt[$this->users[$i]]),
                    Carbon::parse($this->productCreatedAt[$productId]),
                );
                DB::table('wishlist_items')->insert([
                    'user_id' => $this->users[$i], 'product_id' => $productId,
                    'wishlist_collection_id' => $collectionIds[$i][$j % count($collectionIds[$i])], 'quantity' => 1 + (($i + $j) % 2),
                    'gifted_at' => ($i + $j) % 53 === 0 ? $created->copy()->addDays(10) : null,
                    'reserved_by' => ($i + $j) % 71 === 0 ? $this->users[($i + 1) % count($this->users)] : null,
                    'reserved_until' => ($i + $j) % 71 === 0 ? now()->addDays(2) : null,
                    'created_at' => $created, 'updated_at' => now(), 'deleted_at' => null,
                ]);
            }
        }
    }

    private function collection(int $userId, string $name, string $visibility): int
    {
        $id = DB::table('wishlist_collections')->where('user_id', $userId)->where('name', $name)->value('id');
        if ($id) { return (int) $id; }
        return (int) DB::table('wishlist_collections')->insertGetId(['user_id' => $userId, 'name' => $name, 'visibility' => $visibility, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function seedOrdersPaymentsAndReviews(): void
    {
        $availableProducts = DB::table('products')->whereIn('id', $this->products)->where('status', 'active')->where('stock', '>', 0)->get()->groupBy('store_id');
        $productStoreIds = array_values(array_unique(DB::table('products')->whereIn('id', $this->products)->where('status', 'active')->where('stock', '>', 0)->pluck('store_id')->all()));
        $storeRecords = DB::table('stores')->whereIn('id', $productStoreIds)->get()->keyBy('id');
        for ($i = 1; $i <= 835; $i++) {
            $key = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $session = "tg08-order-{$key}";
            $existingPayment = DB::table('payments')->where('stripe_session_id', $session)->first();
            if ($existingPayment) {
                $this->orderIds[] = (int) $existingPayment->order_id;
                continue;
            }
            $created = $i === 1 ? now()->subMinutes(8) : ($i === 2 ? now()->subHours(3) : $this->historicalOrderDate($i));
            $eligibleUserIndexes = [];
            foreach ($this->users as $userIndex => $userId) {
                if (Carbon::parse($this->userCreatedAt[$userId])->lte($created)) { $eligibleUserIndexes[] = $userIndex; }
            }
            if (count($eligibleUserIndexes) < 2) { throw new RuntimeException('Not enough users predate a generated order.'); }
            $senderIndex = $eligibleUserIndexes[($i * 7) % count($eligibleUserIndexes)];
            $senderPosition = array_search($senderIndex, $eligibleUserIndexes, true);
            $recipientIndex = $eligibleUserIndexes[($senderPosition + 1 + ($i % (count($eligibleUserIndexes) - 1))) % count($eligibleUserIndexes)];
            if ($recipientIndex === $senderIndex) { $recipientIndex = $eligibleUserIndexes[($senderPosition + 1) % count($eligibleUserIndexes)]; }

            $eligibleStoreIds = array_values(array_filter($productStoreIds, function ($storeId) use ($created, $storeRecords): bool {
                $store = $storeRecords[$storeId] ?? null;
                return $store && $store->status === 'approved'
                    && Carbon::parse($this->storeCreatedAt[$storeId])->lte($created)
                    && ($store->subscription_ends_at === null || Carbon::parse($store->subscription_ends_at)->gte($created));
            }));
            $weightedEligibleStores = [];
            foreach ($eligibleStoreIds as $storeId) {
                $storeIndex = array_search($storeId, $productStoreIds, true);
                if (! isset($availableProducts[$storeId])) { continue; }
                $hasExistingProduct = $availableProducts[$storeId]->contains(fn ($product) => Carbon::parse($this->productCreatedAt[$product->id])->lte($created));
                if (! $hasExistingProduct) { continue; }
                for ($weight = 0; $weight < max(1, 20 - (int) $storeIndex); $weight++) { $weightedEligibleStores[] = $storeId; }
            }
            if ($weightedEligibleStores === []) { throw new RuntimeException('No catalog product predates a generated order.'); }
            $storeId = $weightedEligibleStores[($i * 31) % count($weightedEligibleStores)];
            $storeProducts = $availableProducts[$storeId]->filter(fn ($product) => Carbon::parse($this->productCreatedAt[$product->id])->lte($created))->values();
            $product = $storeProducts[($i * 13) % $storeProducts->count()];
            $status = $this->orderStatus($i, $created);
            $price = (float) $product->price;
            $fee = (float) config('wishly.delivery_fee', 3.000);
            $recipientId = $this->users[$recipientIndex];
            $recipient = User::findOrFail($recipientId);
            $orderId = (int) DB::table('orders')->insertGetId([
                'sender_id' => $this->users[$senderIndex], 'recipient_id' => $recipientId, 'product_id' => $product->id,
                'product_price' => number_format($price, 3, '.', ''), 'delivery_fee' => number_format($fee, 3, '.', ''),
                'gift_message' => ['Thinking of you today.', 'A little something for a big day.', 'Hope this makes you smile.', 'With love from your friend.'][$i % 4],
                'delivery_phone' => $recipient->phone ?: '+962 79 555 0000', 'delivery_governorate' => $recipient->governorate ?: self::GOVS[$recipientIndex % count(self::GOVS)],
                'delivery_address' => $recipient->address ?: 'Fictional delivery address, '.self::GOVS[$recipientIndex % count(self::GOVS)],
                'status' => $status, 'paid_at' => $status === 'pending_payment' ? null : $created,
                'delivered_at' => $status === 'delivered' ? $created->copy()->addDays(2 + $i % 3) : null,
                'cancelled_at' => in_array($status, ['cancelled', 'refunded'], true) ? $created->copy()->addDay() : null,
                'created_at' => $created, 'updated_at' => $created,
            ]);
            $paymentStatus = match (true) { $status === 'pending_payment' && $i === 3 => 'expired', $status === 'pending_payment' => 'pending', in_array($status, ['cancelled', 'refunded'], true) => 'refunded', default => 'paid' };
            DB::table('payments')->insert([
                'user_id' => $this->users[$senderIndex], 'type' => 'gift', 'order_id' => $orderId,
                'amount' => Money::fromFils(Money::toFils($price) + Money::toFils($fee)), 'status' => $paymentStatus, 'stripe_session_id' => $session,
                'expires_at' => $paymentStatus === 'pending' ? now()->addMinutes(20) : $created->copy()->addMinutes(30),
                'paid_at' => $paymentStatus === 'paid' ? $created : null,
                'refunded_at' => $paymentStatus === 'refunded' ? $created->copy()->addDay() : null,
                'created_at' => $created, 'updated_at' => $created,
            ]);
            $this->orderIds[] = $orderId;
        }

        $approvedStoreIds = DB::table('stores')->whereIn('id', array_values(array_unique($this->stores)))->where('status', 'approved')->pluck('id')->all();
        $owners = DB::table('stores')->whereIn('id', $approvedStoreIds)->pluck('owner_id', 'id');
        foreach ($approvedStoreIds as $storeIndex => $storeId) {
            $ownerId = (int) $owners[$storeId];
            $store = DB::table('stores')->where('id', $storeId)->first();
            $firstPayment = Carbon::parse($store->approved_at ?: now()->subMonths(4))->addDays(config('wishly.subscription.trial_days', 90));
            $ownerCreated = Carbon::parse($this->userCreatedAt[$ownerId]);
            $subscriptionEnds = $store->subscription_ends_at ? Carbon::parse($store->subscription_ends_at) : now()->addDays(30);
            for ($month = 0; $month < 36; $month++) {
                $paidAt = $this->latestDate($firstPayment->copy()->addMonths($month), $ownerCreated);
                if ($paidAt->gte(now()) || $paidAt->gt($subscriptionEnds)) { break; }
                $session = 'tg08-sub-'.$storeId.'-'.$paidAt->format('Ym');
                DB::table('payments')->insertOrIgnore([
                    'user_id' => $ownerId, 'type' => 'subscription', 'store_id' => $storeId,
                    'amount' => Money::fromFils(Money::toFils(config('wishly.subscription.price', 10))), 'status' => 'paid',
                    'stripe_session_id' => $session, 'expires_at' => $paidAt->copy()->addMinutes(30), 'paid_at' => $paidAt,
                    'created_at' => $paidAt, 'updated_at' => $paidAt,
                ]);
            }
        }

        $delivered = DB::table('orders')->whereIn('id', $this->orderIds)->where('status', 'delivered')->orderBy('id')->limit(350)->get();
        foreach ($delivered as $i => $order) {
            DB::table('reviews')->insertOrIgnore([
                'order_id' => $order->id, 'user_id' => $order->recipient_id, 'product_id' => $order->product_id,
                'rating' => 3 + ($i % 3),
                'comment' => ['Beautiful quality and thoughtful packaging.', 'Arrived in time for the celebration.', 'A lovely gift from a local shop.', 'The recipient was delighted.'][$i % 4],
                'moderation_status' => 'approved', 'created_at' => Carbon::parse($order->delivered_at)->addDay(), 'updated_at' => Carbon::parse($order->delivered_at)->addDay(),
            ]);
        }
    }

    private function orderStatus(int $index, Carbon $created): string
    {
        if ($index === 1 || $index === 3) { return 'pending_payment'; }
        if ($created->diffInDays(now()) < 5) { return ['paid', 'preparing', 'ready', 'out_for_delivery'][$index % 4]; }
        return match ($index % 12) {
            0 => 'cancelled', 1 => 'refunded', 2 => 'paid', 3 => 'preparing', 4 => 'ready',
            5 => 'out_for_delivery', default => 'delivered',
        };
    }

    private function historicalOrderDate(int $index): Carbon
    {
        $monthsBack = [];
        for ($back = 0; $back < 12; $back++) {
            $month = now()->startOfMonth()->subMonths($back)->month;
            $weight = in_array($month, [2, 3, 5, 12], true) ? 3 : 1;
            for ($i = 0; $i < $weight; $i++) { $monthsBack[] = $back; }
        }

        $back = $monthsBack[($index * 7) % count($monthsBack)];
        $period = now()->startOfMonth()->subMonths($back);
        $lastDay = $back === 0 ? max(1, now()->day - 1) : $period->daysInMonth;
        $day = 1 + (($index * 11) % max(1, $lastDay));
        return $period->copy()->day($day)->setTime(9 + ($index % 11), $index % 60);
    }

    private function seedGroupGifts(): void
    {
        $items = DB::table('wishlist_items')->whereIn('user_id', $this->users)->whereIn('product_id', $this->products)
            ->whereNull('deleted_at')->whereNull('gifted_at')->whereNull('reserved_by')->where('created_at', '<=', now()->subDays(120))
            ->orderBy('created_at')->limit(45)->get();
        if ($items->count() < 45) { throw new RuntimeException('The demo wishlist did not provide enough items for group gifting.'); }
        $groupIds = [];
        foreach ($items as $i => $item) {
            $key = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $anchorSession = "tg08-contribution-{$key}-01";
            $anchor = DB::table('payments')->where('stripe_session_id', $anchorSession)->first();
            if ($anchor) {
                $groupId = (int) $anchor->group_gift_id;
            } else {
                $product = DB::table('products')->where('id', $item->product_id)->first();
                $status = $i < 15 ? 'completed' : ($i < 25 ? 'funding' : 'cancelled');
                $cancelReason = match ($i % 4) { 0 => 'expired', 1 => 'out_of_stock', 2 => 'creator', default => 'admin' };
                $creatorId = $this->users[($i + 1) % count($this->users)];
                $start = $this->latestDate(
                    now()->subDays(6 + $i * 7), Carbon::parse($item->created_at), Carbon::parse($this->userCreatedAt[$creatorId]),
                );
                $groupId = (int) DB::table('group_gifts')->insertGetId([
                    'wishlist_item_id' => $item->id, 'creator_id' => $creatorId,
                    'product_price' => $product->price, 'delivery_fee' => number_format((float) config('wishly.delivery_fee', 3), 3, '.', ''),
                    'status' => $status, 'cancel_reason' => $status === 'cancelled' ? $cancelReason : null,
                    'deadline_at' => $status === 'funding' ? now()->addDays(2 + $i % 9) : $start->copy()->addDays(14),
                    'completed_at' => $status === 'completed' ? $start->copy()->addDays(8) : null,
                    'cancelled_at' => $status === 'cancelled' ? $start->copy()->addDays(14) : null,
                    'created_at' => $start, 'updated_at' => now(),
                ]);
            }
            $groupIds[] = $groupId;
            $gift = DB::table('group_gifts')->where('id', $groupId)->first();
            $targetFils = Money::toFils($gift->product_price) + Money::toFils($gift->delivery_fee);
            for ($contributor = 0; $contributor < 4; $contributor++) {
                $session = "tg08-contribution-{$key}-".str_pad((string) ($contributor + 1), 2, '0', STR_PAD_LEFT);
                if (DB::table('payments')->where('stripe_session_id', $session)->exists()) { continue; }
                $isCancelled = $gift->status === 'cancelled';
                $paidContributionCount = 1 + (($i - 15) % 3);
                $isPending = $gift->status === 'funding' && $contributor >= $paidContributionCount;
                $paidAt = Carbon::parse($gift->created_at)->addHours($contributor * 3);
                $shareFils = intdiv($targetFils, 4);
                $amountFils = $contributor === 3 ? $targetFils - ($shareFils * 3) : $shareFils;
                DB::table('payments')->insert([
                    'user_id' => $this->users[($i + $contributor + 2) % count($this->users)], 'type' => 'contribution', 'group_gift_id' => $groupId,
                    'amount' => Money::fromFils($amountFils), 'status' => $isCancelled ? 'refunded' : ($isPending ? 'pending' : 'paid'),
                    'stripe_session_id' => $session, 'expires_at' => $isPending ? now()->addMinutes(20) : $paidAt->copy()->addMinutes(30),
                    'paid_at' => ! $isPending && ! $isCancelled ? $paidAt : null, 'refunded_at' => $isCancelled ? $paidAt->copy()->addDay() : null,
                    'created_at' => $paidAt, 'updated_at' => $paidAt,
                ]);
            }

            if ($gift->status === 'completed' && ! DB::table('orders')->where('group_gift_id', $groupId)->exists()) {
                $recipient = User::findOrFail((int) DB::table('wishlist_items')->where('id', $item->id)->value('user_id'));
                $product = DB::table('products')->where('id', $item->product_id)->first();
                $delivered = Carbon::parse($gift->completed_at);
                $orderId = (int) DB::table('orders')->insertGetId([
                    'group_gift_id' => $groupId, 'recipient_id' => $recipient->id, 'product_id' => $product->id, 'wishlist_item_id' => $item->id,
                    'product_price' => $product->price, 'delivery_fee' => $gift->delivery_fee, 'gift_message' => 'A little joy from all of us.',
                    'delivery_phone' => $recipient->phone ?: '+962 79 555 0000', 'delivery_governorate' => $recipient->governorate ?: 'Amman',
                    'delivery_address' => $recipient->address ?: 'Fictional address, Amman', 'status' => 'delivered', 'paid_at' => $delivered->copy()->subDays(2),
                    'delivered_at' => $delivered, 'created_at' => $delivered->copy()->subDays(2), 'updated_at' => $delivered,
                ]);
                DB::table('wishlist_items')->where('id', $item->id)->update(['gifted_at' => $delivered, 'updated_at' => now()]);
                $this->orderIds[] = $orderId;
            }
        }
    }

    private function seedMessagesPlansAiAndNotifications(): void
    {
        $personalBodies = [
            'Would they prefer the rose bouquet or the little planter?', 'The handmade ceramic set sounds perfect.',
            'I saved a few birthday ideas for next week.', 'That book bundle feels just right for her.',
            'Thank you for helping make the surprise special.', 'Let us split the gift and add a note together.',
        ];
        for ($i = 0; $i < 600; $i++) {
            $sender = $this->users[$i % count($this->users)];
            $recipient = $this->users[($i + 1 + ($i % 19)) % count($this->users)];
            $created = $this->latestDate(
                now()->subDays(1 + (($i * 13) % 340))->subMinutes($i % 55),
                Carbon::parse($this->userCreatedAt[$sender]), Carbon::parse($this->userCreatedAt[$recipient]),
            );
            $body = $personalBodies[$i % count($personalBodies)];
            if (DB::table('personal_messages')->where('sender_id', $sender)->where('recipient_id', $recipient)->where('body', $body)->exists()) { continue; }
            DB::table('personal_messages')->insert([
                'sender_id' => $sender, 'recipient_id' => $recipient, 'body' => $body,
                'read_at' => $i % 4 === 0 ? null : $created->copy()->addHours(2), 'created_at' => $created, 'updated_at' => $created,
            ]);
        }

        $approvedStoreIds = DB::table('stores')->whereIn('id', array_values(array_unique($this->stores)))->where('status', 'approved')->pluck('id')->all();
        foreach ($approvedStoreIds as $i => $storeId) {
            for ($j = 0; $j < ($i < 10 ? 13 : 12); $j++) {
                $customer = $this->users[($i * 11 + $j * 3) % count($this->users)];
                $created = $this->latestDate(
                    now()->subDays(1 + (($i * 7 + $j * 11) % 300)),
                    Carbon::parse($this->userCreatedAt[$customer]), Carbon::parse($this->storeCreatedAt[$storeId]),
                );
                $body = ($j % 2 === 0) ? 'Could you help me choose a gift within my budget?' : 'We can wrap this as a gift and include your message.';
                if (DB::table('store_messages')->where('store_id', $storeId)->where('customer_id', $customer)->where('from_store', $j % 2 === 1)->where('body', $body)->exists()) { continue; }
                DB::table('store_messages')->insert([
                    'store_id' => $storeId, 'customer_id' => $customer, 'from_store' => $j % 2 === 1,
                    'body' => $body,
                    'read_at' => $j % 3 === 0 ? null : $created->copy()->addHours(1), 'created_at' => $created, 'updated_at' => $created,
                ]);
            }
        }

        $userOccasions = DB::table('user_occasions')->whereIn('user_id', $this->users)->orderBy('id')->get();
        for ($i = 0; $i < 80; $i++) {
            $userId = $this->users[$i % count($this->users)];
            $occasion = $userOccasions->firstWhere('user_id', $userId);
            $status = ['planned', 'planned', 'purchased', 'presented'][$i % 4];
            $date = $status === 'planned'
                ? now()->addDays(10 + ($i % 180))->toDateString()
                : $this->latestDate(now()->subDays(4 + ($i % 120)), Carbon::parse($this->userCreatedAt[$userId]))->toDateString();
            $productId = $this->availableProductIds[($i * 13) % count($this->availableProductIds)];
            $product = DB::table('products')->where('id', $productId)->first();
            $exists = DB::table('gift_plans')->where('user_id', $userId)->where('recipient', 'Demo recipient '.($i + 1))->exists();
            if (! $exists) {
                DB::table('gift_plans')->insert([
                    'user_id' => $userId, 'user_occasion_id' => $occasion?->id, 'product_id' => $productId,
                    'recipient' => 'Demo recipient '.($i + 1), 'gift_date' => $date,
                    'budget' => number_format(max((float) $product->price, (float) $product->price + 10), 3, '.', ''),
                    'cost' => $status === 'planned' ? '0.000' : $product->price, 'status' => $status,
                    'created_at' => $this->latestDate(now()->subDays($i % 90), Carbon::parse($this->userCreatedAt[$userId])), 'updated_at' => now(),
                ]);
            }
        }

        $prompts = [
            ['I need a birthday gift for my sister, around 25 JOD.', 'A small rose bouquet or a self-care set could fit that budget. Would she enjoy flowers or a relaxing evening at home?', 'She loves flowers and prefers something cheerful.', 'Blush Roses could be a good match; there are also locally available tulip bouquets in the catalog.'],
            ['What can I send to a friend who just moved?', 'A ceramic mug set or a warm home gift box would make a thoughtful housewarming gift.', 'They enjoy hosting friends.', 'A hand-painted mug set paired with a small home gift box could work well.'],
            ['I want something made in Jordan.', 'You could explore the handmade ceramics, tatreez accessories and olive wood pieces in the local catalog.', 'Could you suggest something useful?', 'The Tatreez Tote Bag or a handmade olive wood bowl are practical local options.'],
            ['Can you suggest something for a book lover?', 'A reading journal paired with a locally available book or a brass page marker set could be a lovely choice.', 'They like to write notes while reading.', 'An Olive Grove Notebook with a brass page marker set is a thoughtful pair.'],
        ];
        for ($thread = 0; $thread < 40; $thread++) {
            $key = $this->stableUuid('togift-demo-thread-'.$thread);
            $title = ['Birthday ideas', 'A gift for a new home', 'Local Jordanian gifts', 'Something for a reader'][$thread % 4];
            $products = array_slice($this->availableProductIds, ($thread * 3) % max(1, count($this->availableProductIds)), 3);
            for ($turn = 0; $turn < 4; $turn++) {
                $role = $turn % 2 === 0 ? 'user' : 'assistant';
                $content = $prompts[$thread % count($prompts)][$turn];
                $created = $this->latestDate(now()->subDays(1 + $thread * 3)->addMinutes($turn * 2), Carbon::parse($this->userCreatedAt[$this->users[$thread]]));
                $exists = DB::table('ai_messages')->where('user_id', $this->users[$thread])->where('thread_key', $key)->where('role', $role)->where('content', $content)->exists();
                if (! $exists) {
                    DB::table('ai_messages')->insert([
                        'user_id' => $this->users[$thread], 'role' => $role, 'content' => $content,
                        'product_ids' => $role === 'assistant' ? json_encode($products) : null,
                        'thread_key' => $key, 'thread_title' => $title, 'created_at' => $created,
                    ]);
                }
            }
        }

        $types = [
            \App\Notifications\GiftReceived::class, \App\Notifications\GiftSent::class,
            \App\Notifications\OrderStatusChanged::class, \App\Notifications\GroupGiftCompleted::class,
            \App\Notifications\GroupGiftDeadlineSoon::class, \App\Notifications\OccasionReminder::class,
            \App\Notifications\MonthlyDigest::class, \App\Notifications\SubscriptionRenewed::class,
            \App\Notifications\SubscriptionExpiring::class, \App\Notifications\StoreStatusChanged::class,
        ];
        for ($i = 0; $i < 1500; $i++) {
            $uuid = $this->stableUuid('togift-demo-notification-'.$i);
            $notifiableId = $this->users[$i % count($this->users)];
            $created = $this->latestDate(now()->subDays(($i * 5) % 360), Carbon::parse($this->userCreatedAt[$notifiableId]));
            DB::table('notifications')->insertOrIgnore([
                'id' => $uuid, 'type' => $types[$i % count($types)], 'notifiable_type' => User::class,
                'notifiable_id' => $notifiableId,
                'data' => json_encode(['title' => ['A gift is on its way', 'Your group gift is growing', 'A new occasion is coming up', 'Your store has a customer update'][$i % 4],
                    'body' => 'Open toGift to see the latest update on your gifting activity.', 'url' => '/', 'icon' => 'gift']),
                'read_at' => $i % 5 === 0 ? null : $created->copy()->addDay(), 'created_at' => $created, 'updated_at' => $created,
            ]);
        }
    }

    private function stableUuid(string $value): string
    {
        $hex = substr(hash('sha256', $value), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);
        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
    }

    private function latestDate(Carbon ...$dates): Carbon
    {
        $latest = $dates[0]->copy();
        foreach (array_slice($dates, 1) as $date) {
            if ($date->gt($latest)) { $latest = $date->copy(); }
        }
        return $latest;
    }
}
