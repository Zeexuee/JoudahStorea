<?php

namespace Tests\Feature;

use App\Models\PromoPopup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PromoPopupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate');
    }

    public function test_homepage_does_not_render_promo_popup_when_none_active(): void
    {
        PromoPopup::create([
            'title' => 'Promo Nonaktif',
            'image' => 'promos/inactive.jpg',
            'is_active' => false,
        ]);

        PromoPopup::create([
            'title' => 'Promo Masa Depan',
            'image' => 'promos/future.jpg',
            'is_active' => true,
            'starts_at' => now()->addHour(),
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('id="promo-popup-modal"', false);
    }

    public function test_active_promo_popup_renders_highest_priority_and_respects_only_on_homepage(): void
    {
        PromoPopup::create([
            'title' => 'Brosur Kedua',
            'image' => 'promos/second.jpg',
            'sort_order' => 20,
            'is_active' => true,
        ]);

        $primary = PromoPopup::create([
            'title' => 'Brosur Utama Lebaran',
            'description' => 'Diskon 20% semua koleksi Oud.',
            'image' => 'promos/lebaran.jpg',
            'link_url' => '/category/oud',
            'cta_text' => 'Belanja Oud',
            'show_text_content' => true,
            'display_frequency' => PromoPopup::FREQUENCY_ONCE_EVER,
            'delay_seconds' => 2,
            'only_on_homepage' => false,
            'sort_order' => 5,
            'is_active' => true,
        ]);

        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('id="promo-popup-modal"', false);
        $homeResponse->assertSee('storage/promos/lebaran.jpg', false);
        $homeResponse->assertSee('Brosur Utama Lebaran');
        $homeResponse->assertSee('Diskon 20% semua koleksi Oud.');
        $homeResponse->assertSee('Belanja Oud');
        $homeResponse->assertSee('/category/oud', false);
        $homeResponse->assertDontSee('storage/promos/second.jpg', false);

        // Also visible on another public page when only_on_homepage is false
        $distributorsResponse = $this->get('/distributors');
        $distributorsResponse->assertStatus(200);
        $distributorsResponse->assertSee('id="promo-popup-modal"', false);

        // Excluded on cart page even if active
        $user = User::factory()->create();
        $cartResponse = $this->actingAs($user)->get('/cart');
        $cartResponse->assertStatus(200);
        $cartResponse->assertDontSee('id="promo-popup-modal"', false);

        // When restricted to homepage only, hidden on /distributors
        $primary->update(['only_on_homepage' => true]);
        $distributorsRestricted = $this->get('/distributors');
        $distributorsRestricted->assertStatus(200);
        $distributorsRestricted->assertDontSee('id="promo-popup-modal"', false);

        // Full-image mode (no footer block) renders transparent shrink-wrapped card
        $primary->update([
            'show_text_content' => false,
            'cta_text' => null,
        ]);
        $fullImageHome = $this->get('/');
        $fullImageHome->assertStatus(200);
        $fullImageHome->assertSee('w-fit', false);
        $fullImageHome->assertSee('bg-transparent', false);
    }

    public function test_promo_popup_cleans_up_replaced_and_deleted_images(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('promos/old.jpg', 'old');
        Storage::disk('public')->put('promos/new.jpg', 'new');

        $popup = PromoPopup::create([
            'title' => 'Promo Storage Test',
            'image' => 'promos/old.jpg',
            'is_active' => true,
        ]);

        $initialVersion = $popup->version_key;
        $this->travel(2)->seconds();

        $popup->update(['image' => 'promos/new.jpg']);
        Storage::disk('public')->assertMissing('promos/old.jpg');
        Storage::disk('public')->assertExists('promos/new.jpg');
        $this->assertNotSame($initialVersion, $popup->fresh()->version_key);

        $popup->delete();
        Storage::disk('public')->assertMissing('promos/new.jpg');
    }

    public function test_admin_can_access_promo_popups_filament_resource_while_others_cannot(): void
    {
        $guestResponse = $this->get('/admin/promo-popups');
        $guestResponse->assertStatus(302);

        $nonAdmin = User::factory()->create(['is_admin' => 0]);
        $nonAdminResponse = $this->actingAs($nonAdmin)->get('/admin/promo-popups');
        $nonAdminResponse->assertStatus(403);

        $admin = User::factory()->create(['is_admin' => 1]);
        $adminResponse = $this->actingAs($admin)->get('/admin/promo-popups');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Pop-Up Brosur Promo');
    }
}
