<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HomeBanner;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\HomeBannerSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeBannerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate');
    }

    public function test_homepage_renders_default_fallback_banners_when_table_is_empty(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('data-hero-carousel', false);
        $response->assertSee('images/pc.png', false);
        $response->assertSee('images/phone.png', false);
    }

    public function test_homepage_renders_only_active_scheduled_banners_in_sort_order(): void
    {
        HomeBanner::create([
            'title' => 'Banner Kedua',
            'subtitle' => 'Sub Kedua',
            'desktop_image' => 'banners/desktop/second.jpg',
            'mobile_image' => null,
            'link_url' => '/category/oud',
            'cta_text' => 'Belanja Oud',
            'show_overlay_text' => true,
            'sort_order' => 20,
            'is_active' => true,
        ]);

        HomeBanner::create([
            'title' => 'Banner Pertama',
            'subtitle' => 'Sub Pertama',
            'desktop_image' => 'banners/desktop/first.jpg',
            'mobile_image' => 'banners/mobile/first-mobile.jpg',
            'show_overlay_text' => false,
            'sort_order' => 10,
            'is_active' => true,
        ]);

        HomeBanner::create([
            'title' => 'Banner Nonaktif',
            'desktop_image' => 'banners/desktop/inactive.jpg',
            'sort_order' => 1,
            'is_active' => false,
        ]);

        HomeBanner::create([
            'title' => 'Banner Belum Tayang',
            'desktop_image' => 'banners/desktop/future.jpg',
            'sort_order' => 2,
            'is_active' => true,
            'starts_at' => now()->addDay(),
        ]);

        HomeBanner::create([
            'title' => 'Banner Kadaluarsa',
            'desktop_image' => 'banners/desktop/expired.jpg',
            'sort_order' => 3,
            'is_active' => true,
            'ends_at' => now()->subMinute(),
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('storage/banners/desktop/first.jpg', false);
        $response->assertSee('storage/banners/mobile/first-mobile.jpg', false);
        $response->assertSee('storage/banners/desktop/second.jpg', false);
        $response->assertSee('Belanja Oud');
        $response->assertSee('/category/oud', false);

        // Inactive, future, and expired banners must not appear
        $response->assertDontSee('banners/desktop/inactive.jpg', false);
        $response->assertDontSee('banners/desktop/future.jpg', false);
        $response->assertDontSee('banners/desktop/expired.jpg', false);

        // First banner appears before second banner
        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'banners/desktop/second.jpg'),
            strpos($content, 'banners/desktop/first.jpg')
        );
    }

    public function test_home_banner_model_resolves_urls_and_cleans_up_deleted_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('banners/desktop/test-banner.jpg', 'img-bytes');
        Storage::disk('public')->put('banners/mobile/test-mobile.jpg', 'img-bytes');

        $banner = HomeBanner::create([
            'title' => 'Cleanup Test',
            'desktop_image' => 'banners/desktop/test-banner.jpg',
            'mobile_image' => 'banners/mobile/test-mobile.jpg',
            'is_active' => true,
        ]);

        $this->assertStringEndsWith('/storage/banners/desktop/test-banner.jpg', $banner->desktop_image_url);
        $this->assertStringEndsWith('/storage/banners/mobile/test-mobile.jpg', $banner->mobile_image_url);

        $banner->delete();

        Storage::disk('public')->assertMissing('banners/desktop/test-banner.jpg');
        Storage::disk('public')->assertMissing('banners/mobile/test-mobile.jpg');
    }

    public function test_home_banner_seeder_seeds_once_and_does_not_overwrite_admin_changes(): void
    {
        Storage::fake('public');

        $this->seed(HomeBannerSeeder::class);
        $initialCount = HomeBanner::count();
        $this->assertSame(5, $initialCount);

        $first = HomeBanner::ordered()->first();
        $first->update(['title' => 'Custom Admin Banner']);

        $this->seed(HomeBannerSeeder::class);
        $this->assertSame(5, HomeBanner::count());
        $this->assertSame('Custom Admin Banner', $first->fresh()->title);
    }

    public function test_admin_can_access_home_banners_filament_resource_while_others_cannot(): void
    {
        $guestResponse = $this->get('/admin/home-banners');
        $guestResponse->assertStatus(302);

        $nonAdmin = User::factory()->create(['is_admin' => 0]);
        $nonAdminResponse = $this->actingAs($nonAdmin)->get('/admin/home-banners');
        $nonAdminResponse->assertStatus(403);

        $admin = User::factory()->create(['is_admin' => 1]);
        $adminResponse = $this->actingAs($admin)->get('/admin/home-banners');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Banner Halaman Utama');
    }

    public function test_homepage_catalog_fixes_per_category_product_limit_discounts_and_js_bug(): void
    {
        $jScent = Category::create(['name' => 'J Scent', 'slug' => 'j-scent', 'is_active' => true]);
        $jSkin = Category::create(['name' => 'J Skin', 'slug' => 'j-skin', 'is_active' => true]);
        $oud = Category::create(['name' => 'Oud', 'slug' => 'oud', 'is_active' => true]);

        for ($i = 1; $i <= 5; $i++) {
            Product::create([
                'category_id' => $jScent->id,
                'name' => "Parfum Scent {$i}",
                'slug' => "parfum-scent-{$i}",
                'price' => 200000,
                'discount_percent' => $i === 1 ? 25 : null,
                'is_featured' => $i === 1,
            ]);

            Product::create([
                'category_id' => $jSkin->id,
                'name' => "Skin Care {$i}",
                'slug' => "skin-care-{$i}",
                'price' => 100000,
            ]);

            Product::create([
                'category_id' => $oud->id,
                'name' => "Oud Kayu {$i}",
                'slug' => "oud-kayu-{$i}",
                'price' => 300000,
                'price_unit' => 'gram',
            ]);
        }

        $response = $this->get('/');

        $response->assertStatus(200);
        // Products from all 3 categories must render (previously global limit(6) cut off later categories)
        $response->assertSee('Parfum Scent 1');
        $response->assertSee('Skin Care 1');
        $response->assertSee('Oud Kayu 1');
        // Discount badge & discounted price rendered
        $response->assertSee('-25%');
        $response->assertSee(\Illuminate\Support\Number::currency(150000, 'IDR'));
        $response->assertSee(\Illuminate\Support\Number::currency(200000, 'IDR'));
        $response->assertSee('/ gram');
        // Broken inline JS referencing undefined `slider` and `isDragging` must be gone
        $response->assertDontSee('slider.querySelectorAll', false);
    }
}
