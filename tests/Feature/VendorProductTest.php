<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesCloudinary;
use Tests\TestCase;

class VendorProductTest extends TestCase
{
    use RefreshDatabase;
    use UsesCloudinary;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureCloudinary();
    }

    public function test_verified_vendors_can_access_the_vendor_dashboard(): void
    {
        $vendor = Vendor::factory()->create();

        $this->actingAs($vendor->user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSeeText('Vendor dashboard')
            ->assertSeeText($vendor->store_name);
    }

    public function test_customers_and_admins_cannot_access_the_vendor_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('vendor.dashboard'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('vendor.dashboard'))
            ->assertForbidden();
    }

    public function test_verified_vendors_can_upload_a_product_and_it_appears_on_the_storefront(): void
    {
        $vendor = Vendor::factory()->create();

        $response = $this->actingAs($vendor->user)->post(route('vendor.products.store'), [
            'name' => 'Handwoven Leather Tote',
            'category' => "Women's Fashion",
            'description' => 'A handwoven leather tote bag made by artisans in Aba with a durable lined interior.',
            'price' => 45000,
            'compare_price' => 60000,
            'stock' => 12,
            'rating' => '4.5',
            ...$this->cloudinaryImagePayload($vendor),
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('vendor.products.index'))
            ->assertSessionHas('toast', 'Handwoven Leather Tote has been added to your storefront.')
            ->assertSessionMissing('status');

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('favourites', 0);

        $product = Product::query()->where('name', 'Handwoven Leather Tote')->firstOrFail();

        $this->assertSame($vendor->id, $product->vendor_id);
        $this->assertSame('handwoven-leather-tote', $product->slug);
        $this->assertTrue($product->is_active);
        $this->assertSame('4.5', $product->rating);
        $this->assertStringStartsWith('cloudinary/vendor-products/'.$vendor->id.'/', $product->image_path);
        $this->assertStringContainsString('res.cloudinary.com/test-cloud/image/upload/f_auto,q_auto,c_limit,w_1200/', $product->imageUrl());

        $this->get(route('vendor.products.index'))
            ->assertOk()
            ->assertSee('data-server-toast="Handwoven Leather Tote has been added to your storefront."', false)
            ->assertDontSeeText('Handwoven Leather Tote has been added to your storefront.');

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText("Today's deals")
            ->assertSeeText('Handwoven Leather Tote')
            ->assertSee('aria-label="4.5 out of 5 stars"', false)
            ->assertSee('style="width: 50%"', false);

        $this->get(route('products.show', $product->catalogKey()))
            ->assertOk()
            ->assertSeeText('Handwoven Leather Tote')
            ->assertSee('&#8358;</span>45,000', false)
            ->assertSee('text-muted line-through', false)
            ->assertSee('&#8358;</span>60,000', false)
            ->assertSeeText('-25%')
            ->assertSeeText($vendor->store_name)
            ->assertSeeText('Verified vendor');
    }

    public function test_vendors_can_view_their_forms_and_update_their_own_product(): void
    {
        $vendor = Vendor::factory()->create();
        $product = Product::factory()->for($vendor)->withRating(5)->create();

        $this->actingAs($vendor->user)
            ->get(route('vendor.products.create'))
            ->assertOk()
            ->assertSeeText('Upload a new product')
            ->assertSee('name="rating"', false);

        $this->actingAs($vendor->user)
            ->get(route('vendor.products.edit', $product))
            ->assertOk()
            ->assertSeeText('Edit product')
            ->assertSee('value="5" selected', false);

        $this->actingAs($vendor->user)
            ->patch(route('vendor.products.update', $product), [
                'name' => 'Updated Vendor Product',
                'category' => $product->category,
                'description' => 'An updated product description that is long enough to pass validation checks.',
                'price' => 25000,
                'stock' => 4,
                'rating' => '3.5',
                'is_active' => '0',
            ])
            ->assertRedirect(route('vendor.products.index'));

        $product->refresh();

        $this->assertSame('Updated Vendor Product', $product->name);
        $this->assertSame(25000, $product->price);
        $this->assertSame(4, $product->stock);
        $this->assertSame('3.5', $product->rating);
        $this->assertFalse($product->is_active);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidProductRatings(): array
    {
        return [
            'zero stars' => ['0'],
            'above five stars' => ['5.5'],
            'not a half star' => ['4.3'],
        ];
    }

    #[DataProvider('invalidProductRatings')]
    public function test_vendor_product_rating_must_be_a_half_star_between_0_5_and_5(string $rating): void
    {
        $vendor = Vendor::factory()->create();

        $this->actingAs($vendor->user)
            ->post(route('vendor.products.store'), [
                'name' => 'Rated Tote Bag',
                'category' => "Women's Fashion",
                'description' => 'A handwoven leather tote bag made by artisans in Aba with a durable lined interior.',
                'price' => 45000,
                'stock' => 12,
                'rating' => $rating,
                ...$this->cloudinaryImagePayload($vendor),
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('rating');
    }

    public function test_vendors_cannot_update_another_vendors_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(Vendor::factory()->create()->user)
            ->patch(route('vendor.products.update', $product), [
                'name' => 'Hijacked product',
                'category' => $product->category,
                'description' => $product->description,
                'price' => $product->price,
                'stock' => $product->stock,
            ])
            ->assertForbidden();

        $this->assertNotSame('Hijacked product', $product->fresh()->name);
    }

    public function test_legacy_product_images_use_the_configured_storage_disk_url(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('vendor-products/tote.jpg', 'image-bytes');

        $product = Product::factory()->create([
            'image_path' => 'vendor-products/tote.jpg',
        ]);

        $this->assertStringContainsString('vendor-products/tote.jpg', $product->imageUrl());
    }

    public function test_missing_product_images_fall_back_to_a_placeholder(): void
    {
        Storage::fake('public');

        $product = Product::factory()->create([
            'image_path' => 'vendor-products/missing.jpg',
        ]);

        $this->assertSame(asset('images/product-placeholder.svg'), $product->imageUrl());
    }

    public function test_hidden_products_are_not_shown_on_the_storefront(): void
    {
        $product = Product::factory()->inactive()->create([
            'name' => 'Hidden Vendor Product',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Hidden Vendor Product');

        $this->get(route('products.show', $product->catalogKey()))->assertNotFound();
    }
}
