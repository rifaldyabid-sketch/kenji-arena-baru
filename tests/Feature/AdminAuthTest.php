<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordAdminNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_unified_form_and_register_link(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200)
            ->assertSee('LOGIN')
            ->assertSee('KENJI ARENA')
            ->assertSee('Nama Lengkap atau No. WhatsApp')
            ->assertSee('Lupa password?')
            ->assertSee('Daftar sekarang')
            ->assertSee(route('daftar'));
    }

    public function test_admin_login_with_email_redirects_to_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin Kenji',
            'email' => 'kenji@kenjiarena.test',
            'phone' => '0812-3456-7890',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $response = $this->post(route('login.proses'), [
            'identitas' => 'kenji@kenjiarena.test',
            'password' => 'admin12345',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_pelanggan_login_with_whatsapp_redirects_to_home(): void
    {
        $pelanggan = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'role' => 'pelanggan',
        ]);

        $response = $this->post(route('login.proses'), [
            'identitas' => '081234567890',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($pelanggan);
    }

    public function test_login_rate_limits_after_five_failed_attempts(): void
    {
        User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'role' => 'pelanggan',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.proses'), [
                'identitas' => 'budi@example.com',
                'password' => 'password-salah',
            ])->assertSessionHasErrors('identitas');
        }

        $blocked = $this->post(route('login.proses'), [
            'identitas' => 'budi@example.com',
            'password' => 'rahasia123',
        ]);

        $blocked->assertSessionHasErrors('identitas');
        $this->assertStringContainsString('menit', session('errors')->first('identitas'));
        $this->assertGuest();
    }

    public function test_register_creates_pelanggan_logs_in_and_redirects_home(): void
    {
        $this->get(route('daftar'))
            ->assertOk()
            ->assertDontSee('name="email"', false)
            ->assertSee('No. HP / WhatsApp');

        $response = $this->post(route('daftar.proses'), [
            'name' => 'Andi Wijaya',
            'phone' => '085211223344',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'syarat' => '1',
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('pelanggan', auth()->user()->role);
        $this->assertDatabaseHas('users', [
            'phone' => '085211223344',
            'email' => null,
            'role' => 'pelanggan',
        ]);

        // Logout lalu coba daftar nomor HP yang sama (harus ditolak), dan login kembali pakai No. HP
        $this->post(route('logout'))->assertRedirect(route('beranda'));
        $this->post(route('daftar.proses'), [
            'name' => 'Duplikat HP',
            'phone' => '+6285211223344',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'syarat' => '1',
        ])->assertSessionHasErrors('phone');

        $this->post(route('login.proses'), [
            'identitas' => '085211223344',
            'password' => 'Password123!',
        ])->assertRedirect(route('user.dashboard'));

        // Login juga bisa memakai Nama Lengkap
        $this->post(route('logout'))->assertRedirect(route('beranda'));
        $this->post(route('login.proses'), [
            'identitas' => 'Andi Wijaya',
            'password' => 'Password123!',
        ])->assertRedirect(route('user.dashboard'));
    }

    public function test_pelanggan_cannot_access_admin_routes_and_authenticated_users_redirect_from_login(): void
    {
        $pelanggan = User::create([
            'name' => 'Pelanggan Test',
            'email' => 'pelanggan@example.com',
            'phone' => '081111222233',
            'password' => 'rahasia123',
            'role' => 'pelanggan',
        ]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->actingAs($pelanggan)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('user.dashboard'));

        $this->actingAs($pelanggan)
            ->get(route('login'))
            ->assertRedirect(route('user.dashboard'));

        $this->actingAs($pelanggan)
            ->get(route('daftar'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_pelanggan_can_view_dashboard_bookingan_and_update_profil(): void
    {
        $pelanggan = User::create([
            'name' => 'Pelanggan Panel',
            'email' => 'panel@example.com',
            'phone' => '081299998888',
            'password' => 'rahasia123',
            'role' => 'pelanggan',
        ]);

        $this->actingAs($pelanggan)
            ->get(route('user.dashboard'))
            ->assertStatus(200)
            ->assertSee('Dashboard Pengguna')
            ->assertSee('Lapangan')
            ->assertSee('Bookingan')
            ->assertSee('Profil');

        $this->actingAs($pelanggan)
            ->get(route('user.bookingan'))
            ->assertStatus(200)
            ->assertSee('Bookingan Saya');

        $this->actingAs($pelanggan)
            ->put(route('user.profil.update'), [
                'name' => 'Pelanggan Panel Baru',
                'email' => 'panel@example.com',
                'phone' => '081299998888',
            ])
            ->assertRedirect();

        $this->assertSame('Pelanggan Panel Baru', $pelanggan->fresh()->name);
    }

    public function test_forgot_and_reset_password_work_and_redirect_to_login(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Admin Rizky',
            'email' => 'rizky@kenjiarena.test',
            'phone' => '081200000001',
            'password' => 'rizky12345',
            'role' => 'admin',
        ]);

        $this->post(route('admin.password.email'), [
            'email' => 'rizky@kenjiarena.test',
        ])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordAdminNotification::class);

        $token = Password::broker()->createToken($user);

        $this->post(route('admin.password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('PasswordBaru123!', $user->fresh()->password));
    }

    public function test_guest_is_directed_to_register_before_booking_and_entering_user_dashboard(): void
    {
        \App\Models\Lapangan::create([
            'nama' => 'Lapangan Utama Uji',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);

        // Tamu pada halaman beranda diarahkan ke halaman daftar untuk tombol pesan/booking
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('href="'.route('daftar').'"', false);

        // Tamu yang mencoba membuka /jadwal atau POST /booking diarahkan ke /daftar
        $this->get(route('jadwal'))
            ->assertRedirect(route('daftar'))
            ->assertSessionHas('info');

        $this->post(route('booking.simpan'), [])->assertRedirect(route('daftar'));

        // Setelah mendaftar akun hanya dengan No. HP, pengguna langsung masuk ke Dashboard Pengguna dan bisa membuka jadwal booking
        $this->post(route('daftar.proses'), [
            'name' => 'Pengguna Baru Booking',
            'phone' => '081377776666',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'syarat' => '1',
        ])->assertRedirect(route('user.dashboard'));

        $this->get(route('jadwal'))->assertOk();
    }

    public function test_logout_and_ten_minute_timeout_reset_session_for_user_and_admin(): void
    {
        $pelanggan = User::create([
            'name' => 'Pelanggan Logout',
            'email' => 'logout@example.com',
            'phone' => '081366665555',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        // Login 1x tidak membuat remember_token persisten
        $this->post(route('login.proses'), [
            'identitas' => $pelanggan->email,
            'password' => 'Password123!',
            'ingat' => '1',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticatedAs($pelanggan);
        $this->assertNull($pelanggan->fresh()->remember_token);

        // Logout mengembalikan ke beranda tanpa status login
        $this->post(route('logout'))
            ->assertRedirect(route('beranda'))
            ->assertSessionHas('sukses');

        $this->assertGuest();

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Login')
            ->assertDontSee('Halo, Pelanggan Logout');

        // Setelah 10 menit tidak aktif, sesi otomatis direset dan harus login kembali
        $this->actingAs($pelanggan)
            ->withSession(['auth_last_activity' => now()->subMinutes(10)->timestamp])
            ->get(route('user.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();

        // Berlaku juga untuk admin
        $admin = User::create([
            'name' => 'Admin Timeout',
            'email' => 'admin.timeout@kenjiarena.test',
            'phone' => '081200009999',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->withSession(['auth_last_activity' => now()->subMinutes(10)->timestamp])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_strict_role_separation_between_admin_and_pelanggan_urls(): void
    {
        $admin = User::create([
            'name' => 'Admin RBAC',
            'email' => 'admin.rbac@kenjiarena.test',
            'phone' => '081200001111',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $pelanggan = User::create([
            'name' => 'Pelanggan RBAC',
            'email' => 'pelanggan.rbac@example.com',
            'phone' => '081200002222',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        // 1. Tamu tidak dapat mengakses halaman admin maupun panel pengguna secara langsung
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/users')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/bookingan')->assertRedirect(route('login'));
        $this->get('/profil')->assertRedirect(route('login'));
        $this->get('/panel/event')->assertRedirect(route('login'));
        $this->get('/chat')->assertRedirect(route('login'));

        // 2. Pelanggan tidak dapat membuka halaman admin via URL langsung maupun JSON
        foreach ([
            '/admin',
            '/admin/lapangan',
            '/admin/event',
            '/admin/jadwal',
            '/admin/pemesanan',
            '/admin/pembayaran',
            '/admin/chat',
            '/admin/laporan',
            '/admin/users',
            '/admin/pengaturan',
        ] as $adminUrl) {
            $this->actingAs($pelanggan)
                ->get($adminUrl)
                ->assertRedirect(route('user.dashboard'))
                ->assertSessionHas('error');
        }

        $this->actingAs($pelanggan)
            ->getJson('/admin/chat/unread')
            ->assertStatus(403);

        // 3. Admin tidak dapat membuka halaman khusus pengguna via URL langsung maupun JSON
        foreach ([
            '/dashboard',
            '/bookingan',
            '/profil',
            '/jadwal',
            '/panel/event',
            '/status',
        ] as $customerUrl) {
            $this->actingAs($admin)
                ->get($customerUrl)
                ->assertRedirect(route('admin.dashboard'))
                ->assertSessionHas('error');
        }

        $this->actingAs($admin)
            ->get('/chat')
            ->assertRedirect(route('admin.chat.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->getJson('/chat/unread')
            ->assertStatus(403);

        $this->actingAs($admin)
            ->postJson(route('booking.simpan'), [])
            ->assertStatus(403);
    }

    public function test_security_headers_and_user_agent_session_binding(): void
    {
        $response = $this->get(route('beranda'));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

        $pelanggan = User::create([
            'name' => 'Pelanggan Hijack Test',
            'email' => 'hijack@example.com',
            'phone' => '081355554444',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        // Sesi dengan User-Agent yang berubah langsung ditolak dan dipaksa login ulang
        $this->actingAs($pelanggan)
            ->withSession([
                'auth_last_activity' => now()->timestamp,
                'auth_user_agent' => hash('sha256', 'BrowserAsli/1.0'),
            ])
            ->withHeader('User-Agent', 'BrowserPenyerang/9.9')
            ->get(route('user.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_registered_customer_can_login_with_name_or_phone_and_appears_in_admin_users(): void
    {
        $admin = User::create([
            'name' => 'Super Admin Utama',
            'email' => 'super.utama@kenjiarena.test',
            'phone' => '081200001111',
            'password' => 'Admin12345!',
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        // 1. Daftar akun baru hanya dengan Nama Lengkap + No. HP (tanpa email)
        $this->post(route('daftar.proses'), [
            'name' => 'pengguna',
            'phone' => '081299998888',
            'password' => 'pengguna123',
            'password_confirmation' => 'pengguna123',
            'syarat' => '1',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertDatabaseHas('users', [
            'name' => 'pengguna',
            'phone' => '081299998888',
            'role' => 'pelanggan',
            'is_active' => 1,
        ]);

        // 2. Logout lalu login ulang menggunakan Nama Lengkap
        $this->post(route('logout'))->assertRedirect(route('beranda'));
        $this->assertGuest();

        $this->post(route('login.proses'), [
            'identitas' => 'pengguna',
            'password' => 'pengguna123',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticated();

        // 3. Logout lalu login ulang menggunakan No. WhatsApp
        $this->post(route('logout'))->assertRedirect(route('beranda'));
        $this->assertGuest();

        $this->post(route('login.proses'), [
            'identitas' => '081299998888',
            'password' => 'pengguna123',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticated();
        $this->post(route('logout'));

        // 4. Pastikan akun baru langsung tampil di Admin -> Kelola Pengguna
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('pengguna')
            ->assertSee('081299998888');
    }
}
