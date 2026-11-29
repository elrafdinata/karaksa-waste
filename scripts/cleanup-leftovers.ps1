<#
 Merapikan berkas sisa sebelum commit. SECARA BAWAAN HANYA MENAMPILKAN daftar (tidak mengubah apa pun).
 Dengan -Apply, berkas DIPINDAHKAN (bukan dihapus) ke folder %TEMP%\karaksa-sisa-<waktu> supaya bisa dikembalikan.
 Berkas yang sudah dilacak Git tidak disentuh.

 Dry-run : powershell -NoProfile -ExecutionPolicy Bypass -File scripts\cleanup-leftovers.ps1
 Terapkan: powershell -NoProfile -ExecutionPolicy Bypass -File scripts\cleanup-leftovers.ps1 -Apply
#>
param([switch]$Apply)

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

# Paket zip kerja (baca5, f1, i3, s4a, d2, a1, v3b, ...) di akar proyek dan di mobile\
$zipPattern = '^(baca\d+|[fidsav]\d+[ab]?)\.zip$'
$candidates = @()
foreach ($dir in @($root, (Join-Path $root 'mobile'))) {
    if (Test-Path $dir) {
        $candidates += Get-ChildItem -Path $dir -File -Filter '*.zip' -ErrorAction SilentlyContinue |
            Where-Object { $_.Name -match $zipPattern }
    }
}
# Skrip contoh dan sisa lain yang disebut di checkpoint
foreach ($rel in @('scripts\seed-test-notifications.php')) {
    $p = Join-Path $root $rel
    if (Test-Path $p) { $candidates += Get-Item $p }
}

# Jangan sentuh berkas yang sudah dilacak Git
$tracked = @{}
$list = git ls-files 2>$null
if ($LASTEXITCODE -eq 0 -and $list) { foreach ($t in $list) { $tracked[($t -replace '/', '\')] = $true } }

$targets = @()
foreach ($f in $candidates) {
    $rel = $f.FullName.Substring($root.Length + 1)
    if ($tracked.ContainsKey($rel)) { Write-Host "[dilewati, dilacak Git] $rel"; continue }
    $targets += [pscustomobject]@{ Rel = $rel; Path = $f.FullName; SizeKB = [math]::Round($f.Length / 1KB) }
}

if ($targets.Count -eq 0) { Write-Host 'Tidak ada berkas sisa.'; exit 0 }

$targets | Sort-Object Rel | ForEach-Object { Write-Host ("{0,-45} {1,8} KB" -f $_.Rel, $_.SizeKB) }
Write-Host ("`nTotal: {0} berkas, {1} MB" -f $targets.Count, [math]::Round(($targets | Measure-Object SizeKB -Sum).Sum / 1024, 1))

if (-not $Apply) {
    Write-Host "`nIni hanya daftar. Tambahkan -Apply untuk memindahkan semuanya ke folder sementara."
    exit 0
}

$dest = Join-Path $env:TEMP ('karaksa-sisa-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
New-Item -ItemType Directory -Path $dest | Out-Null
foreach ($t in $targets) {
    $name = ($t.Rel -replace '\\', '__')
    Move-Item -LiteralPath $t.Path -Destination (Join-Path $dest $name)
}
Write-Host "`nSelesai. $($targets.Count) berkas dipindahkan ke: $dest"
