$ErrorActionPreference = 'Stop'

$ProjectRoot = Split-Path -Parent $PSScriptRoot
$EnvFile = Join-Path $ProjectRoot '.env'
$MySqlDump = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqldump.exe'
$BackupRoot = Join-Path $env:LOCALAPPDATA 'PenggilinganPadi\backups'
$RetentionDays = 30

function Get-EnvValue([string]$Key) {
    if (-not (Test-Path $EnvFile)) {
        throw ".env tidak ditemukan: $EnvFile"
    }

    foreach ($line in Get-Content $EnvFile) {
        if ($line -match "^$([regex]::Escape($Key))=(.*)$") {
            $value = $Matches[1].Trim().Trim('"').Trim("'")
            return $value
        }
    }

    return $null
}

if (-not (Test-Path $MySqlDump)) {
    throw "mysqldump tidak ditemukan: $MySqlDump"
}

$database = Get-EnvValue 'DB_DATABASE'
$hostName = Get-EnvValue 'DB_HOST'
$port = Get-EnvValue 'DB_PORT'
$username = Get-EnvValue 'DB_USERNAME'
$password = Get-EnvValue 'DB_PASSWORD'

if (-not $database -or -not $username) {
    throw 'Isi DB_DATABASE dan DB_USERNAME di .env sebelum menjalankan backup.'
}

if ([string]::IsNullOrWhiteSpace($password)) {
    throw 'DB_PASSWORD masih kosong di .env.'
}

New-Item -ItemType Directory -Force -Path $BackupRoot | Out-Null

$dateStamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupFile = Join-Path $BackupRoot "db_penggilingan_padi-$dateStamp.sql"
$optionFile = Join-Path $env:TEMP ("mysqldump-{0}.cnf" -f (Get-Random))

try {
    @"
[client]
host=$hostName
port=$port
user=$username
password=$password
"@ | Set-Content -Path $optionFile -Encoding ASCII

    & $MySqlDump --defaults-extra-file=$optionFile --single-transaction --routines --events --triggers $database |
        Set-Content -Path $backupFile -Encoding UTF8

    if ($LASTEXITCODE -ne 0) {
        throw "mysqldump gagal dengan exit code $LASTEXITCODE."
    }

    $cutoff = (Get-Date).AddDays(-$RetentionDays)
    Get-ChildItem -Path $BackupRoot -Filter 'db_penggilingan_padi-*.sql' -File |
        Where-Object LastWriteTime -LT $cutoff |
        Remove-Item -Force

    Write-Output "Backup berhasil dibuat:"
    Write-Output $backupFile
}
finally {
    if (Test-Path $optionFile) {
        Remove-Item -Force $optionFile
    }
}
