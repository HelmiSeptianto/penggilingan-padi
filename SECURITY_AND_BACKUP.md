# Pemeriksaan keamanan dan backup

## Keamanan aplikasi

- `.env` tidak boleh dicommit; `.gitignore` sudah mengecualikannya.
- Login dibatasi lima percobaan per IP/email.
- Route admin, kasir, dan operator memakai middleware role/Gate.
- Tampilan Admin tidak boleh diberikan kepada Operator.
- Respons menambahkan header `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy`, dan `Cross-Origin-Opener-Policy`.
- Semua perubahan stok harus melewati `StockMovementService`.
- Transaksi pembelian, produksi, penjualan, dan pesanan memakai `DB::transaction`.

## Backup database

Script: `scripts/backup-mysql.ps1`

Script membaca `DB_DATABASE`, `DB_HOST`, `DB_PORT`, `DB_USERNAME`, dan
`DB_PASSWORD` dari `.env`. Password hanya ditulis ke file opsi MySQL sementara
dan dihapus setelah `mysqldump` selesai.

Jalankan manual:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\backup-mysql.ps1
```

Syarat:

- MySQL service aktif.
- `DB_USERNAME` dan `DB_PASSWORD` terisi di `.env`.
- Akun MySQL memiliki hak `SELECT`, `SHOW VIEW`, `LOCK TABLES`, `TRIGGER`,
  dan `EVENT` jika ingin mencadangkan routine/view/trigger/event.
- Backup disimpan di `%LOCALAPPDATA%\PenggilinganPadi\backups`.
- Backup lebih tua dari 30 hari dihapus otomatis.

## Jadwal harian

Pendaftaran memerlukan PowerShell Administrator:

```powershell
.\scripts\backup-mysql.example-task.ps1
$backupScript = (Resolve-Path .\scripts\backup-mysql.ps1).Path
$taskAction = "powershell.exe -NoProfile -ExecutionPolicy Bypass -File `"$backupScript`""
schtasks /Create /TN "PenggilinganPadi-BackupHarian" /TR $taskAction /SC DAILY /ST 02:00 /RL LIMITED /F
```

Sesuaikan path proyek jika dipindahkan.

## Pemulihan

1. Pastikan MySQL aktif.
2. Buat atau pilih database `db_penggilingan_padi`.
3. Jalankan:

```powershell
& "C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u NAMA_USER -p db_penggilingan_padi
```

Di prompt MySQL:

```sql
SOURCE C:/Users/NAMA_USER/AppData/Local/PenggilinganPadi/backups/NAMA_BACKUP.sql;
```

`SOURCE` harus menggunakan path yang dapat dibaca MySQL dan garis miring `/`.

## Uji berkala

- Uji login dan hak role setiap modul aktif.
- Uji satu restore ke database sementara setiap bulan.
- Simpan copy backup terenkripsi di lokasi lain dari server aplikasi.
- Jangan mengandalkan satu backup lokal sebagai satu-satunya salinan.
