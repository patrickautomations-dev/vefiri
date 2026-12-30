<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_can_be_searched_by_keyword(): void
    {
        Product::factory()->create(['name' => 'Wireless Bluetooth Headphones']);
        Product::factory()->create(['name' => 'RGB LED Strip Lights']);

        $response = $this->get(route('search', ['q' => 'headphones']));

        $response->assertOk();
        $response->assertSeeText('Results for');
        $response->assertSeeText('Wireless Bluetooth Headphones');
        $response->assertDontSeeText('RGB LED Strip Lights');
    }

    public function test_search_results_can_be_filtered_by_category(): void
    {
        Product::factory()->create(['name' => 'Hydrating Skincare Set', 'category' => 'Beauty & Health']);
        Product::factory()->create(['name' => 'Wireless Bluetooth Headphones', 'category' => 'Consumer Electronics']);

        $response = $this->get(route('search', ['category' => 'Beauty & Health']));

        $response->assertOk();
        $response->assertSeeText('Hydrating Skincare Set');
        $response->assertSeeText('in Beauty & Health');
        $response->assertDontSeeText('Wireless Bluetooth Headphones');
    }

    public function test_search_results_can_be_filtered_to_vefiri_choice_products(): void
    {
        Product::factory()->create(['name' => 'Wireless Bluetooth Headphones']);

        $response = $this->get(route('search', ['choice' => 1]));

        $response->assertOk();
        $response->assertSeeText('Vefiri Choice');
        $response->assertSeeText('No products found');
        $response->assertDontSeeText('Wireless Bluetooth Headphones');
    }

    public function test_search_shows_an_empty_state_when_nothing_matches(): void
    {
        $response = $this->get(route('search', ['q' => 'zzzz-no-product']));

        $response->assertOk();
        $response->assertSeeText('No products found');
        $response->assertSeeText('Browse all products');
    }
}
