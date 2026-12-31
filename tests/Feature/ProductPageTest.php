<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_details_page_renders_product_and_related_items(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('vendor-products/headphones.jpg', 'image-bytes');

        $headphones = Product::factory()->create([
            'slug' => 'wireless-headphones',
            'category' => 'Consumer Electronics',
            'image_path' => 'vendor-products/headphones.jpg',
        ]);
        Product::factory()->create([
            'slug' => 'smart-speaker',
            'category' => 'Consumer Electronics',
        ]);

        $response = $this->get(route('products.show', $headphones->catalogKey()));

        $response->assertOk();
        $response->assertSee('data-product-purchase', false);
        $response->assertSee('data-quantity-select', false);
        $response->assertSee('More products for sale');
        $response->assertSee('data-more-item', false);
        $response->assertSee('vendor-products/headphones.jpg', false);
        $response->assertDontSee('data-load-more-controls', false);
        $response->assertDontSee('.avif', false);
    }

    public function test_related_products_only_include_products_from_the_same_category(): void
    {
        $shirt = Product::factory()->create(['slug' => 'mens-shirt', 'category' => "Men's Fashion"]);
        $watch = Product::factory()->create(['slug' => 'mens-watch', 'category' => "Men's Fashion"]);
        Product::factory()->create(['slug' => 'wireless-headphones', 'category' => 'Consumer Electronics']);

        $response = $this->get(route('products.show', $shirt->catalogKey()));

        $response->assertOk()
            ->assertViewHas('category', "Men's Fashion")
            ->assertViewHas('relatedProducts', fn (array $relatedProducts): bool => collect($relatedProducts)->pluck('id')->all() === [$watch->catalogKey()])
            ->assertSee("Browse all Men's Fashion")
            ->assertSee(route('categories.show', 'mens-fashion'), false);
    }

    public function test_related_products_section_is_hidden_when_no_other_products_share_the_category(): void
    {
        $sneakers = Product::factory()->create(['slug' => 'running-sneakers', 'category' => 'Sports & Outdoors']);
        Product::factory()->create(['slug' => 'wireless-headphones', 'category' => 'Consumer Electronics']);

        $response = $this->get(route('products.show', $sneakers->catalogKey()));

        $response->assertOk()
            ->assertViewHas('relatedProducts', []);

        $response->assertDontSee('More products for sale');
    }

    public function test_product_page_shows_main_price_and_slashed_compare_price(): void
    {
        $product = Product::factory()->create([
            'slug' => 'discounted-bag',
            'category' => "Women's Fashion",
            'price' => 45000,
            'compare_price' => 60000,
        ]);

        $response = $this->get(route('products.show', $product->catalogKey()));

        $response->assertOk()
            ->assertSee('&#8358;</span>45,000', false)
            ->assertSee('Was', true)
            ->assertSee('text-muted line-through', false)
            ->assertSee('&#8358;60,000', false)
            ->assertSeeText('-25%');
    }

    public function test_product_page_hides_slashed_price_when_no_compare_price_is_set(): void
    {
        $product = Product::factory()->create([
            'slug' => 'regular-bag',
            'category' => "Women's Fashion",
            'price' => 45000,
            'compare_price' => null,
        ]);

        $response = $this->get(route('products.show', $product->catalogKey()));

        $response->assertOk()
            ->assertSee('&#8358;</span>45,000', false)
            ->assertDontSee('line-through', false);
    }

    public function test_unknown_product_returns_not_found(): void
    {
        $this->get(route('products.show', 'missing-product'))->assertNotFound();
    }
}
