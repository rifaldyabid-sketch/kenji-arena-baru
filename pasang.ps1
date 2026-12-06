# ==========================================================
#  PASANG KENJI ARENA (K3NJI FUTSAL)
#  Cara pakai: ekstrak kenji-arena.zip, lalu klik kanan file
#  ini dan pilih "Run with PowerShell".
# ==========================================================

$src = Split-Path -Parent $MyInvocation.MyCommand.Path
$dst = "E:\herd\kenji-arena-baru"

Write-Host ""
Write-Host "=== Pasang Kenji Arena ===" -ForegroundColor Yellow

# 1. Pastikan folder tujuan adalah project Laravel
if (-not (Test-Path "$dst\artisan")) {
    Write-Host "GAGAL: project Laravel tidak ditemukan di $dst" -ForegroundColor Red
    Write-Host "Pastikan folder itu berisi file 'artisan' (hasil composer create-project)."
    Read-Host "Tekan Enter untuk keluar"
    exit 1
}

# 2. Salin semua file dari zip ke project
Write-Host "[1/3] Menyalin file dari $src ..." -ForegroundColor Cyan
Copy-Item -Path "$src\*" -Destination $dst -Recurse -Force
Write-Host "      Selesai." -ForegroundColor Green

# 3. Jalankan migrasi (data yang sudah ada tetap aman)
Set-Location $dst
Write-Host "[2/3] Menjalankan migrasi database ..." -ForegroundColor Cyan
php artisan migrate --force
if ($LASTEXITCODE -ne 0) {
    Write-Host "GAGAL migrasi. Lihat pesan error di atas, lalu kirim ke admin." -ForegroundColor Red
    Read-Host "Tekan Enter untuk keluar"
    exit 1
}

# 4. Siapkan link storage (aman jika sudah ada) dan bersihkan cache
Write-Host "[3/3] Menyiapkan storage dan cache ..." -ForegroundColor Cyan
php artisan storage:link 2>$null
php artisan optimize:clear | Out-Null

# 5. Buka server di jendela baru
Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$dst'; php artisan serve"

Write-Host ""
Write-Host "SELESAI. Buka di browser:" -ForegroundColor Green
Write-Host "  Website   : http://127.0.0.1:8000"
Write-Host "  Admin     : http://127.0.0.1:8000/admin/login"
Write-Host "  Login admin: nama 'Admin Kenji', password 'admin12345'"
Write-Host ""
Read-Host "Tekan Enter untuk menutup jendela ini"
