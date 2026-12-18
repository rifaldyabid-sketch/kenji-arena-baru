<?php

use App\Http\Controllers\Admin\ArsipLaporanController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\GaleriController as AdminGaleriController;
use App\Http\Controllers\Admin\HargaController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\LapanganController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\RekapanController;
use App\Http\Controllers\Admin\SecurityCenterController;
use App\Http\Controllers\Admin\SliderController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AdminPasswordResetController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer\ChatController as CustomerChatController;
use App\Http\Controllers\Customer\EventController as CustomerEventController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\MemberController;
use App\Http\Controllers\Customer\NotificationController as CustomerNotificationController;
use App\Http\Controllers\Customer\UserDashboardController;
use Illuminate\Support\Facades\Route;

/* ---------- Halaman pelanggan ---------- */
Route::get('/', [HomeController::class, 'beranda'])->name('beranda');
Route::get('/jadwal-lapangan', [HomeController::class, 'jadwalLapangan'])->name('jadwal.publik');
Route::middleware('booking.auth')->group(function () {
    Route::get('/jadwal', [HomeController::class, 'jadwal'])->name('jadwal');
    Route::post('/booking', [HomeController::class, 'simpanBooking'])->middleware('throttle:20,1')->name('booking.simpan');
});
Route::get('/status', [HomeController::class, 'status'])->middleware('throttle:30,1')->name('status');
Route::post('/status/bukti', [HomeController::class, 'uploadBukti'])->middleware('throttle:15,1')->name('status.bukti');

Route::get('/event', [CustomerEventController::class, 'index'])->name('event.index');
Route::get('/galeri', [HomeController::class, 'galeri'])->name('galeri.index');
Route::get('/galeri/{album:slug}', [HomeController::class, 'galeriAlbum'])->name('galeri.show');
Route::get('/peraturan', [HomeController::class, 'peraturan'])->name('peraturan.index');
Route::get('/media/{folder}/{filename}', [HomeController::class, 'media'])
    ->where('folder', 'lapangan|galeri|qris|background|event|events|slider')
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('media.show');

/* ---------- Panel pengguna (wajib login role pelanggan) ---------- */
Route::middleware('pelanggan')->group(function () {
    Route::get('/panel/event', [CustomerEventController::class, 'panelIndex'])->name('user.event.index');
    Route::get('/event/{event}', [CustomerEventController::class, 'show'])->name('event.show');
    Route::post('/event/{event}/daftar', [CustomerEventController::class, 'register'])
        ->middleware('throttle:30,1')
        ->name('event.register');
    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard');
    Route::get('/notifikasi', [CustomerNotificationController::class, 'index'])->name('user.notifikasi.index');
    Route::post('/notifikasi/baca', [CustomerNotificationController::class, 'markRead'])->name('user.notifikasi.read');
    Route::get('/bookingan', [UserDashboardController::class, 'bookingan'])->name('user.bookingan');
    Route::get('/profil', [UserDashboardController::class, 'profil'])->name('user.profil');
    Route::put('/profil', [UserDashboardController::class, 'updateProfil'])->name('user.profil.update');

    Route::get('/chat', [CustomerChatController::class, 'index'])->name('user.chat');
    Route::get('/chat/pesan', [CustomerChatController::class, 'messages'])->name('user.chat.messages');
    Route::get('/chat/unread', [CustomerChatController::class, 'unread'])->name('user.chat.unread');
    Route::post('/chat/pesan', [CustomerChatController::class, 'store'])->middleware('throttle:60,1')->name('user.chat.store');
    Route::patch('/chat/pesan/{message}', [CustomerChatController::class, 'update'])
        ->whereNumber('message')
        ->name('user.chat.update');
    Route::delete('/chat/pesan/{message}', [CustomerChatController::class, 'destroy'])
        ->whereNumber('message')
        ->name('user.chat.destroy');
    Route::get('/chat/lampiran/{message}', [CustomerChatController::class, 'attachment'])
        ->whereNumber('message')
        ->name('user.chat.attachment');
});

/* ---------- Autentikasi umum (pelanggan & admin) ---------- */
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.proses');
Route::get('/verifikasi-otp', [AuthController::class, 'showOtpForm'])->name('otp.form');
Route::post('/verifikasi-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('otp.verify');
Route::post('/verifikasi-otp/kirim-ulang', [AuthController::class, 'resendOtp'])->middleware('throttle:3,1')->name('otp.resend');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/daftar', [AuthController::class, 'showRegister'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('daftar.proses');

Route::get('/lupa-password', [AdminPasswordResetController::class, 'requestForm'])->name('admin.password.request');
Route::post('/lupa-password', [AdminPasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('admin.password.email');
Route::get('/reset-password/{token}', [AdminPasswordResetController::class, 'resetForm'])->name('admin.password.reset');
Route::post('/reset-password', [AdminPasswordResetController::class, 'resetPassword'])->middleware('throttle:5,1')->name('admin.password.update');

/* ---------- Dashboard admin (wajib login) ---------- */
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::post('notifikasi/baca', [NotificationController::class, 'markAsRead'])->name('notifikasi.read');

    Route::get('pemesanan', [BookingController::class, 'index'])->name('pemesanan.index');
    Route::post('pemesanan/{booking}/konfirmasi', [BookingController::class, 'konfirmasi'])->name('pemesanan.konfirmasi');
    Route::post('pemesanan/{booking}/tolak', [BookingController::class, 'tolak'])->name('pemesanan.tolak');
    Route::post('pemesanan/{booking}/batalkan', [BookingController::class, 'batalkan'])->name('pemesanan.batalkan');
    Route::post('pemesanan/{booking}/selesai', [BookingController::class, 'selesai'])->name('pemesanan.selesai');

    Route::get('rekapan', [RekapanController::class, 'index'])->name('rekapan.index');
    Route::get('rekapan/cetak', [RekapanController::class, 'cetak'])->name('rekapan.cetak');
    Route::get('rekapan/export-pdf', [RekapanController::class, 'exportPdf'])->name('rekapan.pdf');
    Route::get('rekapan/export-excel', [RekapanController::class, 'exportExcel'])->name('rekapan.excel');

    Route::get('arsip-laporan', [ArsipLaporanController::class, 'index'])->name('arsip.index');
    Route::post('arsip-laporan', [ArsipLaporanController::class, 'store'])->name('arsip.store');
    Route::get('arsip-laporan/unduh-periode', [ArsipLaporanController::class, 'downloadPeriod'])->name('arsip.download-period');
    Route::get('arsip-laporan/{arsip}', [ArsipLaporanController::class, 'show'])->whereNumber('arsip')->name('arsip.show');
    Route::post('arsip-laporan/{arsip}/perbarui', [ArsipLaporanController::class, 'refresh'])->whereNumber('arsip')->name('arsip.refresh');
    Route::post('arsip-laporan/{arsip}/sahkan', [ArsipLaporanController::class, 'finalize'])->whereNumber('arsip')->name('arsip.finalize');
    Route::get('arsip-laporan/{arsip}/cetak', [ArsipLaporanController::class, 'cetak'])->whereNumber('arsip')->name('arsip.cetak');
    Route::get('arsip-laporan/{arsip}/pdf', [ArsipLaporanController::class, 'exportPdf'])->whereNumber('arsip')->name('arsip.pdf');
    Route::get('arsip-laporan/{arsip}/excel', [ArsipLaporanController::class, 'exportExcel'])->whereNumber('arsip')->name('arsip.excel');

    Route::get('pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
    Route::put('pembayaran/pengaturan', [PembayaranController::class, 'updatePengaturan'])->name('pembayaran.pengaturan');
    Route::get('pembayaran/{pembayaran}/bukti', [PembayaranController::class, 'bukti'])->name('pembayaran.bukti');
    Route::put('pembayaran/{pembayaran}', [PembayaranController::class, 'update'])->name('pembayaran.update');
    Route::post('pembayaran/{pembayaran}/verifikasi', [PembayaranController::class, 'verifikasi'])->name('pembayaran.verifikasi');
    Route::post('pembayaran/{pembayaran}/tolak', [PembayaranController::class, 'tolak'])->name('pembayaran.tolak');

    Route::get('harga', [HargaController::class, 'index'])->name('harga.index');

    /* ---------- Route Khusus Super Admin (Admin Utama) ---------- */
    Route::middleware('super_admin')->group(function () {
        Route::put('harga', [HargaController::class, 'update'])->name('harga.update');
        Route::resource('lapangan', LapanganController::class)->except('show');

        Route::get('event/bukti/{registration}', [AdminEventController::class, 'proof'])
            ->whereNumber('registration')
            ->name('event.registration.proof');
        Route::post('event/{event}/pendaftar/{registration}/terima', [AdminEventController::class, 'approveRegistration'])
            ->whereNumber('registration')
            ->name('event.registration.approve');
        Route::post('event/{event}/pendaftar/{registration}/tolak', [AdminEventController::class, 'rejectRegistration'])
            ->whereNumber('registration')
            ->name('event.registration.reject');
        Route::resource('event', AdminEventController::class);

        Route::get('jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
        Route::post('jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
        Route::post('jadwal/toggle', [JadwalController::class, 'toggle'])->name('jadwal.toggle');
        Route::post('jadwal/reset', [JadwalController::class, 'reset'])->name('jadwal.reset');
        Route::delete('jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');

        Route::get('rekapan/reset', [RekapanController::class, 'resetForm'])->name('rekapan.reset.form');
        Route::post('rekapan/reset', [RekapanController::class, 'resetExecute'])->middleware('throttle:10,1')->name('rekapan.reset.execute');

        Route::get('chat', [AdminChatController::class, 'index'])->name('chat.index');
        Route::put('chat/whatsapp', [AdminChatController::class, 'updateWhatsapp'])->name('chat.whatsapp.update');
        Route::get('chat/threads', [AdminChatController::class, 'threads'])->name('chat.threads');
        Route::get('chat/unread', [AdminChatController::class, 'unread'])->name('chat.unread');
        Route::post('chat/mulai', [AdminChatController::class, 'start'])->name('chat.start');
        Route::get('chat/lampiran/{message}', [AdminChatController::class, 'attachment'])
            ->whereNumber('message')
            ->name('chat.attachment');
        Route::get('chat/{thread}/pesan', [AdminChatController::class, 'messages'])
            ->whereNumber('thread')
            ->name('chat.messages');
        Route::post('chat/{thread}/pesan', [AdminChatController::class, 'store'])
            ->whereNumber('thread')
            ->middleware('throttle:60,1')
            ->name('chat.store');
        Route::patch('chat/{thread}/pesan/{message}', [AdminChatController::class, 'update'])
            ->whereNumber(['thread', 'message'])
            ->name('chat.update');
        Route::delete('chat/{thread}/pesan/{message}', [AdminChatController::class, 'destroy'])
            ->whereNumber(['thread', 'message'])
            ->name('chat.destroy');

        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');

        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle');

        Route::get('peraturan', [PengaturanController::class, 'peraturan'])->name('peraturan.index');
        Route::put('peraturan', [PengaturanController::class, 'updatePeraturan'])->name('peraturan.update');

        Route::post('galeri/album', [AdminGaleriController::class, 'storeAlbum'])->name('galeri.album.store');
        Route::put('galeri/album/{album:id}', [AdminGaleriController::class, 'updateAlbum'])->name('galeri.album.update');
        Route::post('galeri/album/{album:id}/toggle', [AdminGaleriController::class, 'toggleAlbum'])->name('galeri.album.toggle');
        Route::delete('galeri/album/{album:id}', [AdminGaleriController::class, 'destroyAlbum'])->name('galeri.album.destroy');
        Route::post('galeri/photos', [AdminGaleriController::class, 'storePhotos'])->name('galeri.photos.store');
        Route::post('galeri/{galeri}/cover', [AdminGaleriController::class, 'setCover'])->name('galeri.photo.cover');
        Route::resource('galeri', AdminGaleriController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('slider', [SliderController::class, 'index'])->name('slider.index');
        Route::put('slider/{slide}', [SliderController::class, 'update'])->name('slider.update');

        Route::get('security', [SecurityCenterController::class, 'index'])->name('security.index');
        Route::post('security/users/{user}/toggle-status', [SecurityCenterController::class, 'toggleUserStatus'])->name('security.users.toggle');
        Route::put('security/users/{user}/access', [SecurityCenterController::class, 'updateUserAccess'])->name('security.users.access');
        Route::delete('security/sessions/{sessionId}', [SecurityCenterController::class, 'terminateSession'])->name('security.sessions.destroy');
        Route::post('security/sessions/logout-all', [SecurityCenterController::class, 'terminateAllSessions'])->name('security.sessions.logout-all');
        Route::put('security/settings', [SecurityCenterController::class, 'updateSettings'])->name('security.settings.update');
        Route::post('security/backups', [SecurityCenterController::class, 'createBackup'])->name('security.backups.store');
        Route::post('security/backups/{backup}/verify', [SecurityCenterController::class, 'verifyBackup'])->name('security.backups.verify');
        Route::post('security/backups/{backup}/restore', [SecurityCenterController::class, 'restoreBackup'])->name('security.backups.restore');
        Route::delete('security/backups/{backup}', [SecurityCenterController::class, 'deleteBackup'])->name('security.backups.destroy');

        Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });
});
