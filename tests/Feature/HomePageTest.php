<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_storefront_home_page_renders_with_vefiri_branding(): void
    {
        Product::factory()->create();

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeText("Today's deals");
        $response->assertSeeText('More to love');
        $response->assertSeeText('Vefiri');
        $response->assertSeeText('Nationwide');
        $response->assertSeeText('Become a verified vendor');
        $response->assertDontSeeText('United States');
        $response->assertDontSeeText('AliExpress');
        $response->assertSee('data-carousel-track', false);
        $response->assertSee('data-add-to-cart', false);
        $response->assertSee('data-cart-item-template', false);
        $response->assertSee('data-auth-modal', false);
        $response->assertSee('data-auth-open', false);
        $response->assertSee('favicon.ico', false);
        $response->assertSee('images/vefiri-logo.jpeg', false);
        $response->assertSee('property="og:image" content="'.asset('images/vefiri-logo.jpeg').'"', false);
        $response->assertSee('name="twitter:image" content="'.asset('images/vefiri-logo.jpeg').'"', false);
        $response->assertSee('data-load-more', false);
        $response->assertDontSee('.avif', false);
        $response->assertSee('code.jivosite.com/widget/c8ze2HijnI', false);
    }

    public function test_promo_banner_calls_to_action_link_to_working_pages(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee(route('checkout.show', ['coupon' => 'NEW5']), false);
        $response->assertSee(route('search', ['choice' => 1]), false);
        $response->assertSee(route('register', ['type' => 'vendor']), false);
    }

    public function test_hero_buttons_link_to_working_pages(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $hero = Str::between($response->getContent(), 'aria-label="Featured promotions"', '</section>');

        $this->assertStringContainsString(route('search'), $hero);
        $this->assertStringContainsString(route('search', ['choice' => 1]), $hero);
        $this->assertStringContainsString(route('home', ['#' => 'super-deals']), $hero);
        $this->assertStringContainsString(route('checkout.show', ['coupon' => 'NEW5']), $hero);
    }

    public function test_the_welcome_coupon_email_field_is_prefilled_for_signed_in_users(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('value="ada@example.com"', false);
    }

    public function test_verified_vendors_do_not_see_vendor_application_calls_to_action(): void
    {
        $vendor = Vendor::factory()->create();

        $this->actingAs($vendor->user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Become a verified vendor')
            ->assertDontSeeText('Sell on Vefiri')
            ->assertSeeText('Vendor dashboard');
    }

    public function test_explore_business_links_verified_vendors_to_the_vendor_dashboard(): void
    {
        $vendor = Vendor::factory()->create();

        $this->actingAs($vendor->user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('vendor.dashboard'), false)
            ->assertDontSee(route('register', ['type' => 'vendor']), false);
    }

    public function test_explore_business_links_signed_in_buyers_to_the_vendor_application(): void
    {
        $buyer = User::factory()->create();

        $this->actingAs($buyer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('vendors.apply'), false);
    }

    public function test_footer_links_to_the_vefiri_social_profiles(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('https://www.instagram.com/vefiritech/', false);
        $response->assertSee('https://www.facebook.com/share/19v6QbrRjL/', false);
        $response->assertSee('https://x.com/vefiritech', false);
        $response->assertSee('https://youtube.com/@vefiritech?si=6rx6uc7yhAe69LCt', false);
    }

    public function test_stay_connected_section_links_to_the_vefiri_social_profiles(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $stayConnected = Str::between($response->getContent(), 'aria-label="Stay connected"', '</nav>');

        foreach ([
            'https://www.instagram.com/vefiritech/',
            'https://www.facebook.com/share/19v6QbrRjL/',
            'https://x.com/vefiritech',
            'https://youtube.com/@vefiritech?si=6rx6uc7yhAe69LCt',
        ] as $href) {
            $this->assertStringContainsString('href="'.$href.'"', $stayConnected);
        }

        $this->assertStringContainsString('target="_blank"', $stayConnected);
        $this->assertStringContainsString('rel="noopener noreferrer"', $stayConnected);
    }

    public function test_homepage_distributes_vendor_products_across_sections_by_cap(): void
    {
        $products = collect();

        for ($index = 0; $index < 26; $index++) {
            $products->push(Product::factory()->create([
                'name' => 'Vendor Deal '.($index + 1),
                'created_at' => now()->subMinutes($index),
            ]));
        }

        $expectedKeys = fn (int $offset, ?int $length = null): array => $products
            ->slice($offset, $length)
            ->map(fn (Product $product): string => $product->catalogKey())
            ->values()
            ->all();

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('dealTabs', function (array $tabs) use ($expectedKeys): bool {
                return count($tabs) === 1
                    && $tabs[0]['label'] === "Today's deals"
                    && collect($tabs[0]['products'])->pluck('id')->all() === $expectedKeys(0, 12);
            })
            ->assertViewHas('superDeals', fn (array $deals): bool => collect($deals)->pluck('id')->all() === $expectedKeys(12, 12))
            ->assertViewHas('recommendationTabs', function (array $tabs) use ($expectedKeys): bool {
                return count($tabs) === 1
                    && collect($tabs[0]['products'])->pluck('id')->all() === $expectedKeys(24);
            });
    }

    public function test_storefront_displays_vendor_ratings_and_hides_empty_stars_for_unrated_products(): void
    {
        Product::factory()->withRating(4.5)->create(['name' => 'Half Star Rated Product']);
        Product::factory()->create(['name' => 'Unrated Product']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Half Star Rated Product')
            ->assertSeeText('Unrated Product')
            ->assertSee('aria-label="4.5 out of 5 stars"', false)
            ->assertSee('style="width: 50%"', false)
            ->assertDontSee('aria-label="0 out of 5 stars"', false);
    }

    public function test_homepage_only_shows_products_from_approved_non_suspended_vendors(): void
    {
        Product::factory()->create(['name' => 'Approved Vendor Item']);

        $suspendedVendor = Vendor::factory()->create();
        $suspendedVendor->user->forceFill(['suspended_at' => now()])->save();
        Product::factory()->for($suspendedVendor)->create(['name' => 'Suspended Vendor Item']);
        Product::factory()->inactive()->create(['name' => 'Inactive Vendor Item']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Approved Vendor Item')
            ->assertDontSeeText('Suspended Vendor Item')
            ->assertDontSeeText('Inactive Vendor Item');
    }
}
