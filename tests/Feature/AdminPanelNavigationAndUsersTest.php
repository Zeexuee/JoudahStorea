<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminPanelNavigationAndUsersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate');
    }

    public function test_both_admin_panels_have_bidirectional_switch_buttons(): void
    {
        $admin = User::factory()->create(['is_admin' => 1]);

        // Filament panel -> Purchase Panel button + sidebar nav items
        $filamentResponse = $this->actingAs($admin)->get('/admin/products');
        $filamentResponse->assertStatus(200);
        $filamentResponse->assertSee('Panel Pembelian');
        $filamentResponse->assertSee(route('admin.dashboard'), false);
        $filamentResponse->assertSee('Dashboard Pembelian');
        $filamentResponse->assertSee('Kelola Pesanan');
        $filamentResponse->assertSee('Semua User');

        // Purchase panel dashboard -> Filament Product & Content Panel button + Total User KPI link
        $dashboardResponse = $this->actingAs($admin)->get('/admin/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Panel Produk &amp; Konten', false);
        $dashboardResponse->assertSee(route('filament.admin.resources.products.index'), false);
        $dashboardResponse->assertSee(route('admin.users.index'), false);
        $dashboardResponse->assertSee('Lihat Semua User');
    }

    public function test_non_admin_and_guests_cannot_access_admin_users_pages(): void
    {
        $customer = User::factory()->create(['is_admin' => 0]);

        $this->get('/admin/users')->assertStatus(302);
        $this->get("/admin/users/{$customer->id}")->assertStatus(302);

        $this->actingAs($customer)->get('/admin/users')->assertStatus(403);
        $this->actingAs($customer)->get("/admin/users/{$customer->id}")->assertStatus(403);
    }

    public function test_admin_can_view_all_users_search_filter_and_view_user_detail(): void
    {
        $admin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'admin@joudah.test',
            'is_admin' => 1,
            'email_verified_at' => now(),
        ]);

        $verifiedCustomer = User::factory()->create([
            'name' => 'Ahmad Customer',
            'email' => 'ahmad@example.com',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'is_admin' => 0,
            'email_verified_at' => now(),
        ]);

        $unverifiedCustomer = User::factory()->create([
            'name' => 'Budi Pending',
            'email' => 'budi@example.com',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'is_admin' => 0,
            'email_verified_at' => null,
        ]);

        $order = Order::create([
            'user_id' => $verifiedCustomer->id,
            'order_number' => 'ORD-USER-1001',
            'status' => 'delivered',
            'total_price' => 350000,
            'shipping_name' => 'Ahmad Customer',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jl. Merdeka 1',
            'shipping_city' => 'Bandung',
            'shipping_province' => 'Jawa Barat',
            'shipping_postal_code' => '40111',
        ]);

        // List all users
        $indexResponse = $this->actingAs($admin)->get('/admin/users');
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Daftar Semua User');
        $indexResponse->assertSee('Ahmad Customer');
        $indexResponse->assertSee('Budi Pending');
        $indexResponse->assertSee('350.000');

        // Search filter
        $searchResponse = $this->actingAs($admin)->get('/admin/users?search=Bandung');
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Ahmad Customer');
        $searchResponse->assertDontSee('Budi Pending');

        // Verified filter
        $unverifiedResponse = $this->actingAs($admin)->get('/admin/users?verified=unverified');
        $unverifiedResponse->assertStatus(200);
        $unverifiedResponse->assertSee('Budi Pending');
        $unverifiedResponse->assertDontSee('Ahmad Customer');

        // Role filter
        $adminFilterResponse = $this->actingAs($admin)->get('/admin/users?role=admin');
        $adminFilterResponse->assertStatus(200);
        $adminFilterResponse->assertSee('Super Admin');
        $adminFilterResponse->assertDontSee('Ahmad Customer');

        // User detail page
        $detailResponse = $this->actingAs($admin)->get("/admin/users/{$verifiedCustomer->id}");
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Ahmad Customer');
        $detailResponse->assertSee('ORD-USER-1001');
        $detailResponse->assertSee(route('admin.orders.show', $order), false);
    }

    public function test_purchase_admin_panel_renders_without_icons_and_keeps_badges_unbroken(): void
    {
        $admin = User::factory()->create(['is_admin' => 1]);
        $customer = User::factory()->create(['is_admin' => 0]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-BADGE-9001',
            'status' => 'pending',
            'total_price' => 275000,
            'shipping_name' => 'Siti Pelanggan',
            'shipping_phone' => '081234567890',
            'shipping_address' => 'Jl. Kebon Jeruk No. 9',
            'shipping_city' => 'Jakarta Barat',
            'shipping_province' => 'DKI Jakarta',
            'shipping_postal_code' => '11530',
        ]);

        Payment::create([
            'order_id' => $order->id,
            'amount' => 275000,
            'currency' => 'IDR',
            'payment_gateway' => 'doku',
            'status' => 'pending',
            'reference_number' => 'PAY-BADGE-9001',
        ]);

        $routes = [
            '/admin/dashboard',
            '/admin/orders',
            "/admin/orders/{$order->id}",
            '/admin/users',
            "/admin/users/{$customer->id}",
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($admin)->get($uri);
            $response->assertStatus(200);
            $response->assertDontSee('font-awesome', false);
            $response->assertDontSee('fa-solid', false);
            $response->assertDontSee('fa-regular', false);
            $response->assertDontSee('<i class=', false);
        }

        // Verify pending badges do not split across wrapped lines and use shared non-wrapping badge classes
        foreach (['/admin/dashboard', '/admin/orders', "/admin/orders/{$order->id}", "/admin/users/{$customer->id}"] as $badgeUri) {
            $page = $this->actingAs($admin)->get($badgeUri);
            $page->assertSee('inline-flex items-center justify-center whitespace-nowrap rounded-full', false);
            $page->assertSee('Menunggu Pembayaran');
        }
    }
}
