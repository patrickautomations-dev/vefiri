<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class ProductCatalog
{
    private const CATEGORIES = [
        "Women's Fashion",
        "Men's Fashion",
        'Phones & Accessories',
        'Consumer Electronics',
        'Home & Garden',
        'Beauty & Health',
        'Sports & Outdoors',
        'Toys & Games',
        'Tools',
        'Automobiles',
    ];

    /** @var array<string, array<string, mixed>>|null */
    private ?array $products = null;

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->products ??= $this->vendorProducts();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function vendorProducts(?int $limit = null): array
    {
        return Product::query()
            ->with('vendor.user')
            ->whereHas('vendor.user', fn (Builder $query) => $query->notSuspended())
            ->active()
            ->latest()
            ->when($limit !== null, fn ($query) => $query->limit($limit))
            ->get()
            ->mapWithKeys(fn (Product $product): array => [
                $product->catalogKey() => [
                    'id' => $product->catalogKey(),
                    'title' => $product->name,
                    'description' => $product->description,
                    'image' => $product->imageUrl(),
                    'price' => $product->price,
                    'old_price' => $product->compare_price,
                    'discount' => $product->discountPercentage(),
                    'rating' => $product->rating === null ? 0 : (float) $product->rating,
                    'sold' => null,
                    'choice' => false,
                    'free_shipping' => false,
                    'store' => $product->vendor->store_name,
                    'badge' => 'New',
                    'category' => $product->category,
                    'is_vendor_product' => true,
                    'vendor_id' => $product->vendor_id,
                ],
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    /**
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_keys($this->all());
    }

    public function category(string $key): string
    {
        $product = $this->all()[$key] ?? null;

        if (is_array($product) && isset($product['category'])) {
            return $product['category'];
        }

        return 'All categories';
    }

    public function categoryBySlug(string $slug): ?string
    {
        return collect($this->categories())
            ->first(fn (string $category): bool => Str::slug($category) === $slug);
    }

    /**
     * @return array<int, string>
     */
    public function categories(): array
    {
        return self::CATEGORIES;
    }
}
