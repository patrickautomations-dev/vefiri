<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ProvidesStorefrontData;
use App\Services\ProductCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    use ProvidesStorefrontData;

    private const TODAYS_DEALS_LIMIT = 12;

    private const SUPER_DEALS_LIMIT = 12;

    public function __construct(private readonly ProductCatalog $catalog) {}

    public function __invoke(): View
    {
        $products = array_values($this->catalog->all());
        $todaysDeals = array_slice($products, 0, self::TODAYS_DEALS_LIMIT);
        $superDeals = array_slice($products, self::TODAYS_DEALS_LIMIT, self::SUPER_DEALS_LIMIT);
        $moreToLove = array_slice($products, self::TODAYS_DEALS_LIMIT + self::SUPER_DEALS_LIMIT);

        return view('home', [
            ...$this->sharedData(),
            'heroSlides' => $this->heroSlides(),
            'quickCategories' => $this->quickCategories(),
            'dealTabs' => $this->dealTabs($todaysDeals),
            'superDeals' => $superDeals,
            'recommendationTabs' => $this->recommendationTabs($moreToLove),
            'promoBanners' => $this->promoBanners(),
            'businessUrl' => $this->businessUrl(),
            'businessStats' => [
                ['value' => '3K+', 'label' => 'Factory-direct products'],
                ['value' => '2K+', 'label' => 'Items ready to ship'],
                ['value' => '20', 'label' => 'Local warehouses'],
                ['value' => '24H', 'label' => 'Sourcing support'],
            ],
        ]);
    }

    public function search(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('category', ''));
        $choiceOnly = $request->boolean('choice');
        $terms = preg_split('/\s+/', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $products = collect($this->catalog->all())
            ->map(fn (array $product): array => [
                ...$product,
                'category' => $this->catalog->category($product['id']),
            ])
            ->filter(function (array $product) use ($choiceOnly, $terms, $selectedCategory): bool {
                $categoryMatches = $selectedCategory === ''
                    || $selectedCategory === 'All categories'
                    || $product['category'] === $selectedCategory;

                if (! $categoryMatches) {
                    return false;
                }

                if ($choiceOnly && empty($product['choice'])) {
                    return false;
                }

                if ($terms === []) {
                    return true;
                }

                $haystack = mb_strtolower(implode(' ', [
                    $product['title'],
                    $product['store'],
                    $product['category'],
                    $product['id'],
                ]));

                foreach ($terms as $term) {
                    if (! str_contains($haystack, $term)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();

        return view('search', [
            ...$this->sharedData(),
            'products' => $products,
            'query' => $query,
            'selectedCategory' => $selectedCategory,
            'choiceOnly' => $choiceOnly,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function heroSlides(): array
    {
        $cards = [
            'smartphone' => [
                'image' => 'images/products/smartphone.jpg',
                'title' => '5G Unlocked Smartphone with 6.7-inch AMOLED Display, 256GB Storage and 50MP Triple Camera',
                'price' => 139500,
                'discount' => 44,
            ],
            'headphones' => [
                'image' => 'images/products/headphones.webp',
                'title' => 'Earphone Clip Wireless Bluetooth Headphone Bone Conduction Headset TWS Sports with Noise Canceling',
                'price' => 6400,
                'discount' => 55,
            ],
            'watch' => [
                'image' => 'images/products/watch.jpg',
                'title' => 'Classic Minimalist Quartz Watch, Stainless Steel Mesh Strap Waterproof Wristwatch for Men and Women',
                'price' => 27900,
                'discount' => 60,
            ],
            'skincare' => [
                'image' => 'images/products/skincare.jpg',
                'title' => 'Hydrating Skincare Set with Hyaluronic Acid, Gentle Cleanser, Serum and Moisturizer for Daily Care',
                'price' => 19200,
                'discount' => 64,
            ],
            'sneakers' => [
                'image' => 'images/products/sneakers.jpg',
                'title' => 'Lightweight Breathable Running Sneakers, Non-Slip Cushioned Sports Shoes for Men and Women',
                'price' => 31000,
                'discount' => 60,
            ],
            'chair' => [
                'image' => 'images/products/chair.jpg',
                'title' => 'Modern Ergonomic Accent Chair with Solid Wood Legs, Soft Upholstered Lounge Chair for Living Room',
                'price' => 138000,
                'discount' => 55,
            ],
            'camera' => [
                'image' => 'images/products/camera.jpg',
                'title' => 'Mirrorless Digital Camera with 24MP Sensor, 4K Video, Vlog Kit and 16-50mm Zoom Lens',
                'price' => 93000,
                'discount' => 50,
            ],
            'led-strip' => [
                'image' => 'images/products/led-strip.webp',
                'title' => 'RGB LED Strip Lights 5m-30m with App Control, Flexible Ribbon Tape for Bedroom Decoration',
                'price' => 2400,
                'discount' => 63,
            ],
            'bag' => [
                'image' => 'images/products/bag.jpg',
                'title' => 'Minimalist Leather Crossbody Bag, Adjustable Strap with Multiple Compartments for Everyday Use',
                'price' => 26000,
                'discount' => 60,
            ],
        ];

        $slides = [
            [
                'eyebrow' => 'The biggest sale of the year',
                'title' => '11.11 Big Sale',
                'description' => 'Up to 70% off top picks, plus free shipping on all Choice items.',
                'cta' => 'Shop the sale',
                'url' => route('search'),
                'code' => 'Code: BIG11',
                'theme' => 'from-[#ff1744] via-[#ff4d24] to-[#ff9f00]',
                'accent' => 'bg-[#2b1200] text-white',
                'product_keys' => ['smartphone', 'headphones', 'watch'],
            ],
            [
                'eyebrow' => 'Top-rated, always',
                'title' => 'Choice Day',
                'description' => 'Millions of quality finds with free shipping and buyer protection.',
                'cta' => 'Discover Choice',
                'url' => route('search', ['choice' => 1]),
                'code' => 'Free shipping',
                'theme' => 'from-[#003c2f] via-[#006f54] to-[#35c99b]',
                'accent' => 'bg-white text-[#005c45]',
                'product_keys' => ['skincare', 'sneakers', 'chair'],
            ],
            [
                'eyebrow' => 'New deals every day',
                'title' => 'Super Deals',
                'description' => 'Save up to 80% on trending tech, home and lifestyle picks.',
                'cta' => 'Shop SuperDeals',
                'url' => route('home', ['#' => 'super-deals']),
                'code' => 'While stocks last',
                'theme' => 'from-[#24114d] via-[#5b21b6] to-[#db2777]',
                'accent' => 'bg-[#ffd60a] text-[#2c1358]',
                'product_keys' => ['camera', 'led-strip', 'bag'],
            ],
        ];

        foreach ($slides as $index => $slide) {
            $slides[$index]['products'] = array_map(
                fn (string $key): array => $cards[$key],
                $slide['product_keys']
            );
            unset($slides[$index]['product_keys']);
        }

        return $slides;
    }

    /**
     * @return array<int, array{label: string, icon: string, image: string, url: string}>
     */
    private function quickCategories(): array
    {
        return [
            ['label' => 'Women', 'icon' => 'hanger', 'image' => 'images/products/women-fashion.jpg', 'url' => $this->categoryUrl("Women's Fashion")],
            ['label' => 'Men', 'icon' => 'shirt', 'image' => 'images/products/men-fashion.jpg', 'url' => $this->categoryUrl("Men's Fashion")],
            ['label' => 'Phones', 'icon' => 'smartphone', 'image' => 'images/products/smartphone.jpg', 'url' => $this->categoryUrl('Phones & Accessories')],
            ['label' => 'Electronics', 'icon' => 'headphones', 'image' => 'images/products/headphones.webp', 'url' => $this->categoryUrl('Consumer Electronics')],
            ['label' => 'Home', 'icon' => 'home', 'image' => 'images/products/chair.jpg', 'url' => $this->categoryUrl('Home & Garden')],
            ['label' => 'Beauty', 'icon' => 'sparkles', 'image' => 'images/products/cosmetics.jpg', 'url' => $this->categoryUrl('Beauty & Health')],
            ['label' => 'Sports', 'icon' => 'trophy', 'image' => 'images/products/sneakers.jpg', 'url' => $this->categoryUrl('Sports & Outdoors')],
            ['label' => 'Toys', 'icon' => 'puzzle', 'image' => 'images/products/toys.jpg', 'url' => $this->categoryUrl('Toys & Games')],
            ['label' => 'Pets', 'icon' => 'paw', 'image' => 'images/products/pets.jpg', 'url' => $this->categoryUrl('Home & Garden')],
            ['label' => 'Watches', 'icon' => 'watch', 'image' => 'images/products/watch.jpg', 'url' => $this->categoryUrl("Men's Fashion")],
            ['label' => 'Bags', 'icon' => 'bag', 'image' => 'images/products/bag.jpg', 'url' => $this->categoryUrl("Women's Fashion")],
            ['label' => 'Tools', 'icon' => 'wrench', 'image' => 'images/products/tools.jpg', 'url' => $this->categoryUrl('Tools')],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $todaysDeals
     * @return array<int, array{id: string, label: string, products: array<int, array<string, mixed>>}>
     */
    private function dealTabs(array $todaysDeals): array
    {
        return [
            [
                'id' => 'todays-deals',
                'label' => "Today's deals",
                'products' => $todaysDeals,
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $moreToLove
     * @return array<int, array{id: string, label: string, products: array<int, array<string, mixed>>}>
     */
    private function recommendationTabs(array $moreToLove): array
    {
        return [
            [
                'id' => 'recommended',
                'label' => 'Recommended',
                'products' => $moreToLove,
            ],
        ];
    }

    /**
     * @return array<int, array{eyebrow: string, title: string, description: string, cta: string, url: string, theme: string, icon: string}>
     */
    private function promoBanners(): array
    {
        return [
            [
                'eyebrow' => 'New here?',
                'title' => 'Get ₦5,000 off your order',
                'description' => 'Use code NEW5 at checkout.',
                'cta' => 'Claim coupon',
                'url' => route('checkout.show', ['coupon' => 'NEW5']),
                'theme' => 'from-[#fff1e8] via-[#ffe4d1] to-[#ffd0ad]',
                'icon' => 'gift',
            ],
            [
                'eyebrow' => 'Vefiri Choice',
                'title' => 'Free shipping, every day',
                'description' => 'Top-rated products with free delivery and easy returns.',
                'cta' => 'Shop Choice',
                'url' => route('search', ['choice' => 1]),
                'theme' => 'from-[#e9fbf5] via-[#d2f7e9] to-[#a9eed8]',
                'icon' => 'truck',
            ],
            [
                'eyebrow' => 'Vefiri Business',
                'title' => 'Buy more, save more',
                'description' => 'Volume pricing, dedicated support and tax exemptions.',
                'cta' => 'Explore business',
                'url' => $this->businessUrl(),
                'theme' => 'from-[#eef2ff] via-[#dbe4ff] to-[#c7d2fe]',
                'icon' => 'briefcase',
            ],
        ];
    }

    private function businessUrl(): string
    {
        return match (true) {
            auth()->user()?->isVendor() => route('vendor.dashboard'),
            auth()->check() => route('vendors.apply'),
            default => route('register', ['type' => 'vendor']),
        };
    }
}
