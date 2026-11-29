# Uji pemulihan: memuat database.sql dari backup ke database SEMENTARA (<nama>_restore_test),
# membandingkan jumlah baris tiap tabel dengan database asli, lalu menghapus database sementara.
# Database asli TIDAK diubah.
#   powershell -NoProfile -ExecutionPolicy Bypass -File scripts\restore-test.ps1
# Opsi: -Backup <nama folder atau jalur>  (bawaan: backup terbaru)   -Keep  (jangan hapus database sementara)
param(
    [string]$Backup = '',
    [switch]$Keep
)

$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot '_db.ps1')

$root = Split-Path -Parent $PSScriptRoot
$cfg = Read-EnvFile (Join-Path $root '.env')
$ctx = New-DbContext $root $cfg
$backupRoot = Join-Path $root 'storage\backups'

if ($Backup -eq '') {
    $latest = Get-ChildItem -LiteralPath $backupRoot -Directory -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -match '^\d{8}-\d{6}$' } | Sort-Object Name -Descending | Select-Object -First 1
    if (-not $latest) { throw 'Belum ada backup. Jalankan scripts\backup.ps1 dulu.' }
    $Backup = $latest.FullName
} elseif (-not [IO.Path]::IsPathRooted($Backup)) {
    $Backup = Join-Path $backupRoot $Backup
}

$sqlFile = Join-Path $Backup 'database.sql'
if (-not (Test-Path -LiteralPath $sqlFile)) { throw "database.sql tidak ada di: $Backup" }

$tempDb = $ctx.Database + '_restore_test'
if ($tempDb -eq $ctx.Database) { throw 'Nama database sementara sama dengan database asli. Dibatalkan.' }

Write-Host "Backup   : $Backup"
Write-Host "Database : $($ctx.Database)  ->  uji ke: $tempDb"

# Periksa SHA256 terhadap manifest bila ada.
$manifestFile = Join-Path $Backup 'manifest.json'
$failures = 0
if (Test-Path -LiteralPath $manifestFile) {
    $manifest = Get-Content -LiteralPath $manifestFile -Raw -Encoding UTF8 | ConvertFrom-Json
    foreach ($entry in $manifest.files) {
        $path = Join-Path $Backup $entry.name
        if (-not (Test-Path -LiteralPath $path)) {
            Write-Host "[GAGAL] berkas hilang: $($entry.name)" -ForegroundColor Red
            $failures++
            continue
        }
        $hash = (Get-FileHash -LiteralPath $path -Algorithm SHA256).Hash
        if ($hash -eq $entry.sha256) {
            Write-Host "[OK]    checksum $($entry.name)" -ForegroundColor Green
        } else {
            Write-Host "[GAGAL] checksum berbeda: $($entry.name)" -ForegroundColor Red
            $failures++
        }
    }
}

$createSql = 'DROP DATABASE IF EXISTS `' + $tempDb + '`; CREATE DATABASE `' + $tempDb + '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
Invoke-MySqlScript $ctx $createSql | Out-Null

try {
    $timer = [Diagnostics.Stopwatch]::StartNew()
    Invoke-MySqlScript $ctx ('source ' + ($sqlFile -replace '\\', '/')) $tempDb | Out-Null
    $timer.Stop()
    Write-Host ('[OK]    dump dimuat ke {0} ({1:N1} detik)' -f $tempDb, $timer.Elapsed.TotalSeconds) -ForegroundColor Green

    $original = Get-TableCounts $ctx $ctx.Database
    $restored = Get-TableCounts $ctx $tempDb

    # Tabel yang wajar berubah-ubah saat aplikasi dipakai tidak dihitung sebagai beda.
    $volatile = @('sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'personal_access_tokens')
    $diffs = 0
    $totalRows = [int64]0
    foreach ($name in ($original.Keys | Sort-Object)) {
        $a = $original[$name]
        $b = 0
        $has = $restored.ContainsKey($name)
        if ($has) { $b = $restored[$name] }
        $totalRows += $b
        if ((-not $has) -or ($a -ne $b)) {
            if ($volatile -contains $name) {
                Write-Host ("[abaikan] {0}: asli={1} pulih={2} (tabel yang sering berubah)" -f $name, $a, $b)
            } else {
                Write-Host ("[BEDA]  {0}: asli={1} pulih={2}" -f $name, $a, $b) -ForegroundColor Red
                $diffs++
            }
        }
    }
    foreach ($name in $restored.Keys) {
        if (-not $original.ContainsKey($name)) {
            Write-Host "[BEDA]  tabel tambahan di hasil pulih: $name" -ForegroundColor Red
            $diffs++
        }
    }
    Write-Host ('Tabel: {0} asli, {1} pulih. Total baris pulih: {2}' -f $original.Count, $restored.Count, $totalRows)
    $failures += $diffs
} finally {
    if ($Keep) {
        Write-Host "Database sementara dipertahankan: $tempDb"
    } else {
        $dropSql = 'DROP DATABASE IF EXISTS `' + $tempDb + '`;'
        Invoke-MySqlScript $ctx $dropSql | Out-Null
        Write-Host "Database sementara $tempDb dihapus."
    }
}

Write-Host ''
if ($failures -eq 0) {
    Write-Host 'HASIL: LOLOS. Backup bisa dipulihkan dan jumlah barisnya sama dengan database asli.' -ForegroundColor Green
    exit 0
}
Write-Host "HASIL: GAGAL ($failures masalah). Jangan andalkan backup ini; kirim keluaran ini ke Claude." -ForegroundColor Red
exit 1
