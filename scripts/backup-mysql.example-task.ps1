$ProjectRoot = Split-Path -Parent $PSScriptRoot
$BackupScript = Join-Path $ProjectRoot 'scripts\backup-mysql.ps1'

Write-Output 'Contoh registrasi Windows Task Scheduler'
Write-Output 'PowerShell harus dijalankan sebagai Administrator saat pendaftaran:'
Write-Output ''
Write-Output "schtasks /Create /TN `"PenggilinganPadi-BackupHarian`" /TR `"powershell.exe -NoProfile -ExecutionPolicy Bypass -File `"$BackupScript`"`" /SC DAILY /ST 02:00 /RL LIMITED /F"
