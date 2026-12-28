<?php

namespace App\Models;

use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'name', 'slug', 'description', 'price', 'stock', 'image_path'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:3',
            'stock' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function occasions(): BelongsToMany
    {
        return $this->belongsToMany(Occasion::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('moderation_status', 'approved');
    }

    // Visible in discovery: active, in an active category, from a store that can sell.
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where('stock', '>', 0)
            ->whereHas('store', fn (Builder $q) => $q->selling())
            ->whereHas('category', fn (Builder $q) => $q->where('is_active', true));
    }

    public function scopeListed(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereHas('store', fn (Builder $q) => $q->selling());
    }

    // Extra photos for demo products live in public/images/products/{name}/.
    // A seller's own upload is never replaced.
    public function demoPhotoUrls(): array
    {
        if (! str_starts_with((string) $this->image_path, 'demo/')) {
            return [];
        }

        // Editions of the same gift share one folder, each starting with a different photo.
        $editions = ['Signature Edition', 'Celebration Set', 'Jordanian Maker Edition'];
        [$baseName, $edition] = array_pad(explode(' — ', $this->name, 2), 2, null);
        $folder = 'images/products/'.Str::slug($baseName);
        $files = glob(public_path($folder.'/*.webp')) ?: [];

        if ($files === []) {
            return [];
        }

        $position = array_search($edition, $editions, true);
        $start = $position === false ? 0 : ($position + 1) % count($files);
        $files = array_merge(array_slice($files, $start), array_slice($files, 0, $start));

        return array_map(fn (string $file) => asset($folder.'/'.basename($file)), $files);
    }

    // The first URL is the main photo.
    public function photoUrls(): array
    {
        // An explicit seller upload must take priority over a legacy slug-based image.
        if ($this->image_path && ! str_starts_with($this->image_path, 'demo/')
            && Storage::disk('public')->exists($this->image_path)) {
            return [ImageStore::url($this->image_path)];
        }

        $uploaded = 'products/'.$this->slug.'.webp';

        if (Storage::disk('public')->exists($uploaded)) {
            return [ImageStore::url($uploaded)];
        }

        return $this->demoPhotoUrls() ?: array_filter([ImageStore::url($this->image_path)]);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'active' && $this->stock > 0
            && $this->store->canSell() && $this->category->is_active;
    }
}
