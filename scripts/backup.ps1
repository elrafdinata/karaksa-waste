# Backup KARAKSA WASTE: database (mysqldump) + berkas arsip + salinan .env + manifest.
# Jalankan dari folder proyek:
#   powershell -NoProfile -ExecutionPolicy Bypass -File scripts\backup.ps1
# Opsi: -NoFiles  (lewati berkas arsip, hanya database)
param([switch]$NoFiles)

$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot '_db.ps1')

$root = Split-Path -Parent $PSScriptRoot
$cfg = Read-EnvFile (Join-Path $root '.env')
$ctx = New-DbContext $root $cfg

$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupRoot = Join-Path $root 'storage\backups'
$dest = Join-Path $backupRoot $stamp
New-Item -ItemType Directory -Force -Path $dest | Out-Null

# Cegah backup ikut ter-commit ke git.
$ignoreFile = Join-Path $backupRoot '.gitignore'
if (-not (Test-Path -LiteralPath $ignoreFile)) {
    Set-Content -LiteralPath $ignoreFile -Value @('*', '!.gitignore') -Encoding ASCII
}

Write-Host "Backup ke: $dest"
Write-Host "Database : $($ctx.Database) @ $($ctx.DbHost):$($ctx.Port)"

# 1. Database
$sqlFile = Join-Path $dest 'database.sql'
$dumpArgs = @(Get-MySqlArgs $ctx) + @(
    '--single-transaction', '--routines', '--triggers', '--events', '--no-tablespaces',
    ("--result-file=" + $sqlFile),
    $ctx.Database
)
$timer = [Diagnostics.Stopwatch]::StartNew()
$dump = Invoke-Native $ctx.MysqlDump $dumpArgs
if ($dump.Code -ne 0) { throw ('mysqldump gagal: ' + ($dump.Lines -join ' ')) }
$tail = (Get-Content -LiteralPath $sqlFile -Tail 5) -join "`n"
if ($tail -notmatch 'Dump completed') { throw 'Berkas dump tidak lengkap (baris "Dump completed" tidak ada).' }
$timer.Stop()
Write-Host ('[OK] database.sql ({0:N1} MB, {1:N1} detik)' -f ((Get-Item -LiteralPath $sqlFile).Length / 1MB), $timer.Elapsed.TotalSeconds) -ForegroundColor Green

# 2. Berkas arsip (disk privat "archive")
$archiveDir = Join-Path $root 'storage\app\private\archive'
$archiveInfo = 'tidak ada berkas'
if ((-not $NoFiles) -and (Test-Path -LiteralPath $archiveDir)) {
    $files = @(Get-ChildItem -LiteralPath $archiveDir -Recurse -File)
    if ($files.Count -gt 0) {
        $zip = Join-Path $dest 'archive-files.zip'
        Compress-Archive -Path (Join-Path $archiveDir '*') -DestinationPath $zip -CompressionLevel Optimal
        $archiveInfo = "$($files.Count) berkas"
        Write-Host ('[OK] archive-files.zip ({0} berkas, {1:N1} MB)' -f $files.Count, ((Get-Item -LiteralPath $zip).Length / 1MB)) -ForegroundColor Green
    } else {
        Write-Host '[--] folder arsip kosong, dilewati'
    }
} elseif ($NoFiles) {
    $archiveInfo = 'dilewati (-NoFiles)'
    Write-Host '[--] berkas arsip dilewati (-NoFiles)'
} else {
    Write-Host '[--] folder arsip belum ada, dilewati'
}

# 3. Salinan .env (berisi APP_KEY yang dibutuhkan saat restore)
Copy-Item -LiteralPath (Join-Path $root '.env') -Destination (Join-Path $dest 'env.backup')
Write-Host '[OK] env.backup' -ForegroundColor Green

# 4. Manifest: ukuran, SHA256, jumlah baris per tabel
$counts = Get-TableCounts $ctx $ctx.Database
$fileList = @()
foreach ($f in (Get-ChildItem -LiteralPath $dest -File | Where-Object { $_.Name -ne 'manifest.json' })) {
    $fileList += [pscustomobject]@{
        name   = $f.Name
        bytes  = $f.Length
        sha256 = (Get-FileHash -LiteralPath $f.FullName -Algorithm SHA256).Hash
    }
}
$tableList = @()
foreach ($name in ($counts.Keys | Sort-Object)) {
    $tableList += [pscustomobject]@{ table = $name; rows = $counts[$name] }
}
$manifest = [pscustomobject]@{
    created_at    = (Get-Date).ToString('s')
    database      = $ctx.Database
    archive_files = $archiveInfo
    files         = $fileList
    tables        = $tableList
}
$manifest | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath (Join-Path $dest 'manifest.json') -Encoding UTF8
Write-Host ('[OK] manifest.json ({0} tabel)' -f $counts.Count) -ForegroundColor Green

Write-Host ''
Write-Host "Selesai. Folder backup: $dest" -ForegroundColor Green
Write-Host 'PENTING: salin folder ini ke tempat lain (flashdisk/Drive pribadi). Isinya data sensitif dan APP_KEY, jangan dibagikan.' -ForegroundColor Yellow
Write-Host 'Lanjut uji pemulihan: powershell -NoProfile -ExecutionPolicy Bypass -File scripts\restore-test.ps1'
