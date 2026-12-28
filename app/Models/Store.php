<?php

namespace App\Models;

use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Store extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'logo_path', 'cover_path', 'description', 'phone', 'governorate', 'address', 'document_path'];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'store_followers')->withTimestamps();
    }

    public function sustainabilityClaims(): HasMany
    {
        return $this->hasMany(StoreSustainabilityClaim::class);
    }

    public function approvedSustainabilityClaims(): HasMany
    {
        return $this->sustainabilityClaims()->where('status', 'approved');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function approvedReviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Product::class)
            ->where('reviews.moderation_status', 'approved');
    }

    public function scopeWithPublicRating(Builder $query): Builder
    {
        return $query->withAvg('approvedReviews as store_rating', 'rating')
            ->withCount('approvedReviews as store_review_count');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // An uploaded logo wins over the bundled demo logo.
    public function logoUrl(): ?string
    {
        $demoLogo = 'images/stores/logos/'.$this->slug.'.webp';

        return ImageStore::url($this->logo_path)
            ?? (is_file(public_path($demoLogo)) ? asset($demoLogo) : null);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function acceptsCustomerMessages(): bool
    {
        return $this->isApproved() && $this->owner?->is_active
            && ($this->owner->isVendor() || $this->owner->isPersonal());
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscription_ends_at !== null && $this->subscription_ends_at->isFuture();
    }

    // Approval and subscription stay independent; selling needs both.
    public function canSell(): bool
    {
        return $this->isApproved() && $this->hasActiveSubscription();
    }

    public function isOnTrial(): bool
    {
        return ! $this->payments()->where('type', 'subscription')->where('status', 'paid')->exists();
    }

    public function scopeSelling(Builder $query): Builder
    {
        return $query->where('status', 'approved')->where('subscription_ends_at', '>', now());
    }
}
