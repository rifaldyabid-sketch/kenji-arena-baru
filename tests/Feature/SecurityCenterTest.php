<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DatabaseBackup;
use App\Models\Lapangan;
use App\Models\LoginLog;
use App\Models\SecurityOtp;
use App\Models\User;
use App\Services\DatabaseBackupService;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SecurityCenterTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Security',
            'email' => 'sec.admin@kenjiarena.test',
            'phone' => '081200009999',
            'password' => 'AdminKuat123!',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function makeCustomer(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan.uji@example.com',
            'phone' => '081300009999',
            'password' => 'UserKuat123!',
            'role' => 'pelanggan',
            'is_active' => true,
        ], $overrides));
    }

    public function test_guest_and_customer_cannot_access_admin_or_security_center_and_passwords_are_hashed(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer();

        // 1 & 2. Tamu dan pelanggan tidak bisa mengakses URL Admin / Security Center
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.security.index'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertRedirect();
        $this->actingAs($customer)->get(route('admin.security.index'))->assertRedirect();
        $this->actingAs($customer)->getJson(route('admin.security.index'))->assertStatus(403);

        // 3. Password tidak tersimpan sebagai teks biasa
        $this->assertNotSame('AdminKuat123!', $admin->getRawOriginal('password'));
        $this->assertTrue(Hash::check('AdminKuat123!', $admin->getRawOriginal('password')));

        // 8. Pelanggan tidak dapat mengubah status pembayaran via endpoint verifikasi admin
        $lap = Lapangan::create(['nama' => 'Lap Uji', 'tarif_per_jam' => 100000, 'status' => 'aktif', 'segera_hadir' => false]);
        $bk = \App\Models\Booking::create([
            'kode' => 'KA-AUTH01',
            'lapangan_id' => $lap->id,
            'nama_pelanggan' => $customer->name,
            'no_hp' => $customer->phone,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 10,
            'jam_selesai' => 11,
            'total' => 100000,
            'status' => 'menunggu',
        ]);
        $pm = $bk->pembayaran()->create([
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'lunas',
            'jumlah' => 100000,
            'status' => 'menunggu',
        ]);
        $this->actingAs($customer)
            ->postJson(route('admin.pembayaran.verifikasi', $pm), ['jenis' => 'lunas', 'jumlah' => 100000])
            ->assertStatus(403);
    }

    public function test_failed_logins_are_logged_rate_limited_and_blocked_accounts_rejected(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer();

        // 4. Login gagal dicatat dan dibatasi setelah 5 percobaan
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.proses'), [
                'identitas' => $customer->email,
                'password' => 'PasswordSalah!',
            ])->assertSessionHasErrors('identitas');
        }

        // Percobaan ke-6 kena rate limit
        $this->post(route('login.proses'), [
            'identitas' => $customer->email,
            'password' => 'UserKuat123!',
        ])->assertSessionHasErrors('identitas');

        $this->assertGreaterThanOrEqual(5, LoginLog::where('status', 'gagal')->count());
        $this->assertTrue(LoginLog::where('is_suspicious', true)->exists());

        // Blokir akun oleh Admin -> user diblokir tidak bisa login & tercatat di Audit Log
        $this->actingAs($admin)
            ->post(route('admin.security.users.toggle', $customer))
            ->assertRedirect();

        $this->assertFalse($customer->fresh()->isActive());
        $this->assertDatabaseHas('audit_logs', [
            'activity_type' => 'akun_diblokir',
            'is_alert' => true,
        ]);

        auth()->logout();
        $this->post(route('login.proses'), [
            'identitas' => $customer->phone,
            'password' => 'UserKuat123!',
        ])->assertSessionHasErrors('identitas');
    }

    public function test_two_factor_otp_enforces_expiry_and_completes_login(): void
    {
        Notification::fake();

        $customer = $this->makeCustomer(['two_factor_enabled' => true]);

        // 5. Login user dengan 2FA aktif -> diarahkan ke form OTP, belum terautentikasi
        $this->post(route('login.proses'), [
            'identitas' => $customer->email,
            'password' => 'UserKuat123!',
        ])->assertRedirect(route('otp.form'));

        $this->assertGuest();
        $this->assertDatabaseCount('security_otps', 1);

        // OTP kedaluwarsa ditolak
        SecurityOtp::query()->update(['expires_at' => now()->subMinute()]);
        $expiredCheck = OtpService::verify($customer, '123456', 'login_2fa');
        $this->assertFalse($expiredCheck['ok']);

        // Buat OTP baru yang valid dan verifikasi via endpoint
        $freshCode = OtpService::issue($customer, request(), 'login_2fa');
        $this->withSession([
            'pending_2fa_user_id' => $customer->id,
            'pending_2fa_identitas' => $customer->email,
        ])->post(route('otp.verify'), [
            'code' => $freshCode,
        ])->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticatedAs($customer);
        // Pastikan kode OTP tidak pernah tersimpan plaintext di audit_logs
        $this->assertFalse(AuditLog::where('description', 'like', "%{$freshCode}%")->exists());
    }

    public function test_security_center_tabs_security_headers_and_encrypted_backup_restore(): void
    {
        $admin = $this->makeAdmin();

        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Backup Test',
            'tarif_per_jam' => 150000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);

        // 10. Security Headers & semua 8 tab Security Center berjalan lancar
        foreach (['overview', 'access', 'login', 'activity', 'transaction', 'sessions', 'notifications', 'settings'] as $tab) {
            $res = $this->actingAs($admin)->get(route('admin.security.index', ['tab' => $tab]));
            $res->assertOk();
            $res->assertHeader('X-Frame-Options');
            $res->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        // 12. Backup terenkripsi AES-256, verifikasi integritas, dan uji restore database
        $backup = DatabaseBackupService::createBackup($admin, 'manual', 'Uji backup otomatis');
        $this->assertInstanceOf(DatabaseBackup::class, $backup);
        $this->assertTrue($backup->is_encrypted);

        $fullPath = storage_path('app/'.$backup->disk_path);
        $this->assertFileExists($fullPath);
        // Pastikan isi file terenkripsi (bukan plaintext nama lapangan)
        $this->assertStringNotContainsString('Lapangan Backup Test', File::get($fullPath));

        $verify = DatabaseBackupService::verifyBackup($backup);
        $this->assertTrue($verify['ok']);

        // Ubah data lapangan lalu pulihkan dari backup -> nama kembali seperti semula
        $lapangan->update(['nama' => 'Nama Sementara Diubah']);
        $this->assertSame('Nama Sementara Diubah', $lapangan->fresh()->nama);

        $restore = DatabaseBackupService::restoreBackup($backup, $admin);
        $this->assertTrue($restore['ok']);
        $this->assertSame('Lapangan Backup Test', Lapangan::find($lapangan->id)?->nama);

        // 11. Audit log mencatat backup & restore
        $this->assertDatabaseHas('audit_logs', ['activity_type' => 'database_backup']);
        $this->assertDatabaseHas('audit_logs', ['activity_type' => 'database_restore']);

        // Bersihkan file backup uji coba
        DatabaseBackupService::deleteBackup($backup, $admin);
        $this->assertFileDoesNotExist($fullPath);
    }
}
