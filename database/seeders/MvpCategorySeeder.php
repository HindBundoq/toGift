<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Narrow the active storefront catalog without deleting products or history.
 * Safe to run again; unmatched products retain their original category.
 */
class MvpCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        'chocolates' => 'Chocolates',
        'flowers' => 'Flowers',
        'jewelry' => 'Jewelry',
        'watches' => 'Watches',
        'skin-body-care' => 'Skin & Body Care',
        'perfumes' => 'Perfumes',
        'accessories-small-gifts' => 'Accessories & Small Gifts',
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $ids = [];
            foreach (self::CATEGORIES as $slug => $name) {
                $bySlug = DB::table('categories')->where('slug', $slug)->first();
                $byName = DB::table('categories')->where('name', $name)->first();
                if ($bySlug && $byName && $bySlug->id !== $byName->id) {
                    throw new RuntimeException("Conflicting category name and slug: {$name}. Resolve them before seeding.");
                }

                $existing = $bySlug ?? $byName;
                if ($existing) {
                    $ids[$slug] = $existing->id;
                    if ($existing->name !== $name || $existing->slug !== $slug || !$existing->is_active) {
                        DB::table('categories')->where('id', $existing->id)->update([
                            'name' => $name, 'slug' => $slug, 'is_active' => true, 'updated_at' => now(),
                        ]);
                    }
                } else {
                    $ids[$slug] = DB::table('categories')->insertGetId([
                        'name' => $name, 'slug' => $slug, 'is_active' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            $legacy = DB::table('categories')->whereNotIn('id', array_values($ids))->pluck('slug', 'id');

            DB::table('products')->whereIn('category_id', $legacy->keys())
                ->select('id', 'name', 'category_id')->chunkById(200, function ($products) use ($ids, $legacy): void {
                    foreach ($products as $product) {
                        $target = $this->classify($product->name, $legacy[$product->category_id]);
                        if ($target !== null) {
                            DB::table('products')->where('id', $product->id)->update([
                                'category_id' => $ids[$target], 'updated_at' => now(),
                            ]);
                        }
                    }
                });

            // Unmatched items stay in their original categories and retain all relations.
            DB::table('categories')->whereNotIn('id', array_values($ids))->where('is_active', true)
                ->update(['is_active' => false, 'updated_at' => now()]);
        });
    }

    private function classify(string $name, string $legacy): ?string
    {
        $matches = static fn (string $pattern): bool => preg_match('~'.$pattern.'~iu', $name) === 1;

        // Use explicit product types to split the old combined categories.
        if ($matches('\b(watch|watches|wristwatch)\b|ساعة|ساعات')) {
            return 'watches';
        }
        if ($matches('\b(key ring|keyring)\b')) {
            return 'accessories-small-gifts';
        }
        if ($matches('\b(necklace|pendant|bracelet|bangle|cuff bracelet|ring|rings|signet)\b|سوار|أساور|اساور|خاتم|خواتم|سنسال|سلسال|قلادة')) {
            return 'jewelry';
        }
        if ($matches('\b(chocolate|chocolates|cocoa|truffles?|bonbons?)\b|شوكولات|شوكلاط|شوكليت')) {
            return 'chocolates';
        }
        if ($matches('\b(skincare|skin care|body butter|body lotion|hand care|hydration kit|cleanse|lip care|face mask|sunscreen|bath ritual|self-care|care set|body scrub|body wash|moisturizer)\b|عناية بالبشرة|عناية بالجسم|مرطب|غسول')) {
            return 'skin-body-care';
        }
        if ($matches('\b(candle|home scent|incense holder|planter|succulent|herb garden|window plant|tree in pot)\b|شمعة|مبخرة')) {
            return 'accessories-small-gifts';
        }
        if ($matches('\b(perfume|parfum|cologne|fragrance|body mist|oud|musk|travel spray)\b|عطر|عطور')) {
            return 'perfumes';
        }
        if ($matches('\b(flowers?|wildflower|bouquet|roses|tulips?|orchids?|peonies|peony|hydrangeas|eucalyptus bundle|jasmine bunch)\b|باقة|زهور|ورد')) {
            return 'flowers';
        }
        if ($matches('\b(tote|bag|crossbody|scarf|wallet|purse|clutch|keychain|bookmark|notebook|journal|mug|vase|coaster|keepsake|photo frame|gift box)\b|محفظة|حقيبة|ميدالية|دفتر|كوب|تحفة')) {
            return 'accessories-small-gifts';
        }

        // These existing groups consist of accessories, stationery and small home gifts.
        return in_array($legacy, [
            'fashion-accessories', 'home-decor', 'home-living', 'books-stationery',
            'handmade-personalized', 'gift-sets-boxes',
        ], true) ? 'accessories-small-gifts' : null;
    }
}
