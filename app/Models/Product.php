<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    // Mystery Balls pricing: the product sells one "Pack of N" variant per
    // quantity option (5, 10, 15 …). Automatic derives every pack's price from
    // the 5-ball price; custom lets the admin price each pack on its own.
    // A null pricing_mode is a standard product priced per variant.
    public const PRICING_AUTOMATIC = 'automatic';
    public const PRICING_CUSTOM    = 'custom';
    public const PACK_STEP         = 5;

    protected $fillable = [
        'category_id',
        'sub_category_id',
        'name',
        'slug',
        'description',
        'pricing_mode',
    ];

    protected static function booted()
    {
        static::creating(function (Product $product) {
            if ($product->slug) {
                return;
            }

            $base = Str::slug($product->name) ?: 'product';
            $slug = $base;
            $suffix = 2;

            while (static::where('slug', $slug)->exists()) {
                $slug = "{$base}-{$suffix}";
                $suffix++;
            }

            $product->slug = $slug;
        });
    }

    /**
     * Products the storefront shows: their category is enabled, and so is their sub-category
     * when they have one. Products under a disabled category or sub-category stay in the
     * database (and in past orders) but are hidden from shoppers.
     */
    public function scopeVisible($query)
    {
        return $query
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->where(fn ($q) => $q->whereNull('products.sub_category_id')
                ->orWhereHas('subCategory', fn ($sub) => $sub->where('is_active', true)));
    }

    /** Whether shoppers can see (and buy) this product: see scopeVisible(). */
    public function isVisible(): bool
    {
        if ($this->category && ! $this->category->is_active) {
            return false;
        }

        return ! ($this->sub_category_id && $this->subCategory && ! $this->subCategory->is_active);
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory()
    {
        return $this->belongsTo(SubCategory::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** First photo's URL — photos only, since a media row may hold a video instead. */
    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->images->map(fn ($media) => $media->image_url)->filter()->first();
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function reviews()
    {
        return $this->hasManyThrough(Review::class, ProductVariant::class, 'product_id', 'product_variant_id', 'id', 'id');
    }

    public function wishLists()
    {
        return $this->hasMany(WishList::class);
    }

    public function usesPackPricing(): bool
    {
        return in_array($this->pricing_mode, [self::PRICING_AUTOMATIC, self::PRICING_CUSTOM], true);
    }

    public function cheapestVariant(): ?ProductVariant
    {
        return ProductVariant::cheapestOf($this->variants);
    }

    /** The variants shoppers are still offered: everything the admin hasn't marked discontinued. */
    public function offeredVariants()
    {
        return $this->variants
            ->reject(fn (ProductVariant $variant) => $variant->status === ProductVariant::STATUS_DISCONTINUED)
            ->values();
    }

    /**
     * Why the whole product can't be bought right now ("Out of stock", "Restocking", "Unavailable"),
     * null while any offered variant can be — the badge on listing cards. A product with no
     * variants at all has no status yet.
     */
    public function stockLabel(): ?string
    {
        if ($this->variants->isEmpty()) {
            return null;
        }

        $offered = $this->offeredVariants();

        if ($offered->contains(fn (ProductVariant $variant) => $variant->isPurchasable())) {
            return null;
        }

        $labels = $offered->map(fn (ProductVariant $variant) => $variant->unavailableLabel());

        return $labels->contains('Out of stock') ? 'Out of stock' : ($labels->first() ?? 'Unavailable');
    }

    /** Units shoppers can still order across all variants (pre-orders and unavailable variants add none). */
    public function stockTotal(): int
    {
        return (int) $this->variants->sum(fn (ProductVariant $variant) => $variant->remainingStock() ?? 0);
    }

    /** Fingerprint of every variant's stock and status — the admin's live stock cells re-draw when it changes. */
    public function stockSignature(): string
    {
        return md5(json_encode($this->variants->sortBy('id')->map(fn (ProductVariant $variant) => [$variant->id, (int) $variant->stock, $variant->status])->values()));
    }

    /**
     * Discount badge text for product images: "-15%" when every variant on
     * offer is discounted by the same amount, "Up to -20%" when the discount
     * differs between variants (or some aren't on sale), null with no sale.
     */
    public function discountLabel(): ?string
    {
        $offered  = $this->variants->reject(fn (ProductVariant $variant) => $variant->status === ProductVariant::STATUS_DISCONTINUED);
        $percents = $offered->map(fn (ProductVariant $variant) => $variant->discountPercent());

        if ($percents->filter()->isEmpty()) {
            return null;
        }

        $uniform = $percents->unique()->count() === 1;

        return ($uniform ? '' : 'Up to ') . '-' . $percents->max() . '%';
    }

    /**
     * The pack variants currently offered as quantity options, smallest
     * first. Discontinued packs are quantities the admin has removed.
     *
     * @return \Illuminate\Support\Collection<int, ProductVariant>
     */
    public function packVariants()
    {
        return $this->variants
            ->filter(fn (ProductVariant $variant) => $variant->packSize() !== null
                && $variant->status !== ProductVariant::STATUS_DISCONTINUED)
            ->sortBy(fn (ProductVariant $variant) => $variant->packSize())
            ->values();
    }

    /** Pack options in the shape the product page's quantity stepper reads. */
    public function packOptions(): array
    {
        return $this->packVariants()->map(fn (ProductVariant $variant) => [
            'qty'       => $variant->packSize(),
            'id'        => $variant->id,
            'price'     => $variant->effectivePrice(),
            'original'  => $variant->hasDiscount() ? (float) $variant->price : null,
            'percent'   => $variant->discountPercent(),
            'preorder'  => $variant->isPreOrder(),
            'available' => $variant->isPurchasable(),
            'unavailable' => $variant->unavailableLabel(),
        ])->all();
    }
}
