<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    // Categories the storefront looks up by name (landing pages, "Coming soon" panels, product
    // pages). The admin may still edit them; the Categories page warns that renaming one can
    // empty the shop page that shows it.
    public const STOREFRONT_NAMES = [
        'Gift Boxes',
        'BTS Gift Boxes',
        'Ceramic Items',
        'BTS Merch',
        'Mystery Balls',
        'Mystery Scoops',
    ];

    // Temporary hardcoded photos for these categories: shown in place of their products'
    // uploaded images on the home cards, the shop grid and the product page.
    public const HARDCODED_IMAGES = [
        'Mystery Scoops' => 'images/mystery-scoops.webp',
        'Mystery Balls'  => 'images/mystery-balls.webp',
    ];

    /** The hardcoded photo URL for a category name, or null when it has none. */
    public static function hardcodedImage(?string $name): ?string
    {
        foreach (self::HARDCODED_IMAGES as $category => $path) {
            if (self::sameName($category, $name)) {
                return asset($path);
            }
        }

        return null;
    }

    protected $fillable = [
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        // products.category_id cascades, so deleting a category that still has products would
        // delete those products (and with them their variants, order lines, reviews and carts).
        // The admin screen checks first and explains; this stops any other caller from doing it.
        static::deleting(fn (Category $category) => ! $category->hasProducts());
    }

    /** Categories shown on the storefront (the admin hasn't disabled them). */
    public function scopeActive($query)
    {
        return $query->where('categories.is_active', true);
    }

    /**
     * The enabled categories with what the storefront shows of them: their enabled
     * sub-categories, and only the products neither the category nor their sub-category hides.
     */
    public function scopeForStorefront($query)
    {
        return $query->active()->with([
            // constrain the parent relation before naming its nested ones, or Laravel loads it unconstrained
            'subCategories' => fn ($q) => $q->active(),
            'subCategories.products.variants',
            'subCategories.products.images',
            'products' => fn ($q) => $q->visible(),
            'products.variants',
            'products.images',
        ]);
    }

    /**
     * Whether the storefront has a category of this name that the admin has disabled. A name
     * the database doesn't have at all is not disabled (the storefront keeps its fallbacks).
     */
    public static function isDisabledName(string $name): bool
    {
        // Read once per request: the home page asks about several names
        $disabled = once(fn () => static::where('is_active', false)->pluck('name'));

        return $disabled->contains(fn (string $disabledName) => self::sameName($disabledName, $name));
    }

    /** Whether two names are the same as the database (and the storefront's lookups) see them. */
    public static function sameName(?string $a, ?string $b): bool
    {
        return mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));
    }

    public function isStorefrontLinked(): bool
    {
        return collect(self::STOREFRONT_NAMES)->contains(fn (string $name) => self::sameName($name, $this->name));
    }

    /** Products filed under this category, or under one of its sub-categories. */
    private function productsInTree()
    {
        return Product::where(fn ($query) => $query
            ->where('category_id', $this->id)
            ->orWhereIn('sub_category_id', $this->subCategories()->select('id')));
    }

    public function hasProducts(): bool
    {
        return $this->productsInTree()->exists();
    }

    public function productCount(): int
    {
        return $this->productsInTree()->count();
    }

    /**
     * A category with no products yet: the storefront shows "Coming soon" in place of an
     * empty page. Any product counts, whatever its stock status, so a category whose
     * products are all out of stock lists them as usual instead.
     */
    public function isComingSoon(): bool
    {
        return $this->relationLoaded('products')
            ? $this->products->isEmpty()
            : ! $this->products()->exists();
    }

    /**
     * The product a storefront card for this category opens (Mystery Scoops, Mystery Balls):
     * the category's first product, i.e. the same page the shop lists.
     */
    public function firstProduct(): ?Product
    {
        $products = $this->relationLoaded('products') ? $this->products : $this->products()->get();

        return $products->sortBy('id')->first();
    }

    public function subCategories()
    {
        return $this->hasMany(SubCategory::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
