# Uji cepat API KARAKSA WASTE v1 (login, 2FA, profil, dashboard, notifikasi, keluar).
# Contoh: powershell -NoProfile -ExecutionPolicy Bypass -File scripts\api-smoke.ps1 -Login uji.pemilahan -Password "PASSWORD"
param(
    [string]$BaseUrl = 'http://karaksa-waste.test',
    [Parameter(Mandatory = $true)][string]$Login,
    [Parameter(Mandatory = $true)][string]$Password
)

$ErrorActionPreference = 'Stop'
$api = "$BaseUrl/api/v1"
$script:ok = 0
$script:fail = 0

function Call($method, $path, $token, $body) {
    $headers = @{ Accept = 'application/json'; 'Accept-Language' = 'id' }
    if ($token) { $headers.Authorization = "Bearer $token" }
    $req = @{ Uri = "$api$path"; Method = $method; Headers = $headers }
    if ($body) { $req.Body = ($body | ConvertTo-Json -Depth 6); $req.ContentType = 'application/json' }
    Invoke-RestMethod @req
}

function Step($name, [scriptblock]$body) {
    try {
        $r = & $body
        Write-Host "[OK]    $name" -ForegroundColor Green
        $script:ok++
        return $r
    } catch {
        $detail = $_.ErrorDetails.Message
        Write-Host "[GAGAL] $name -> $($_.Exception.Message) $detail" -ForegroundColor Red
        $script:fail++
        return $null
    }
}

function Need($cond, $msg) { if (-not $cond) { throw $msg } }

$ping = Step 'Ping server' { $r = Call 'GET' '/ping' $null $null; Need $r.success 'success=false'; $r }

$auth = Step 'Login' {
    $r = Call 'POST' '/auth/login' $null @{ login = $Login; password = $Password; device_name = 'uji-skrip' }
    Need $r.success 'success=false'
    $r
}

if (-not $auth) { Write-Host 'Login gagal, uji dihentikan.' -ForegroundColor Red; exit 1 }

$token = $auth.data.token

if ($auth.data.two_factor_required) {
    Write-Host "Kode verifikasi dikirim ke $($auth.data.email). Ambil kodenya dari storage\logs\laravel.log." -ForegroundColor Yellow
    $code = Read-Host 'Masukkan kode 6 digit'
    $verify = Step 'Verifikasi 2FA' {
        $r = Call 'POST' '/auth/two-factor' $token @{ code = $code }
        Need $r.success 'success=false'
        $r
    }
    if (-not $verify) { Write-Host 'Verifikasi gagal, uji dihentikan.' -ForegroundColor Red; exit 1 }
    $token = $verify.data.token
}

Step 'Profil (/me)' {
    $r = Call 'GET' '/me' $token $null
    Need $r.success 'success=false'
    Need ($r.data.permissions.Count -gt 0) 'izin kosong'
    Write-Host "        pengguna: $($r.data.username), role utama: $($r.data.primary_role)"
}

Step 'Dashboard' {
    $r = Call 'GET' '/dashboard' $token $null
    Need $r.success 'success=false'
    Write-Host "        kartu: $(@($r.data.stats).Count), tugas: $(@($r.data.tasks).Count), grafik: $(@($r.data.charts).Count), belum dibaca: $($r.data.unread_notifications)"
}

Step 'Dashboard bahasa Inggris' {
    $h = @{ Accept = 'application/json'; 'Accept-Language' = 'en'; Authorization = "Bearer $token" }
    $r = Invoke-RestMethod -Uri "$api/dashboard" -Headers $h
    Need $r.success 'success=false'
}

Step 'Notifikasi: jumlah belum dibaca' {
    $r = Call 'GET' '/notifications/unread-count' $token $null
    Need $r.success 'success=false'
    Write-Host "        belum dibaca: $($r.data.unread)"
}

$list = Step 'Notifikasi: daftar' {
    $r = Call 'GET' '/notifications?per_page=10' $token $null
    Need $r.success 'success=false'
    Write-Host "        total: $($r.data.meta.total), halaman: $($r.data.meta.page)/$($r.data.meta.last_page)"
    $r
}

if ($list -and @($list.data.items).Count -gt 0) {
    $first = @($list.data.items)[0].id
    Step "Notifikasi: tandai dibaca (#$first)" {
        $r = Call 'POST' "/notifications/$first/read" $token $null
        Need $r.success 'success=false'
    }
}

Step 'Notifikasi: preferensi (ambil)' {
    $r = Call 'GET' '/notifications/preferences' $token $null
    Need $r.success 'success=false'
    Need (@($r.data).Count -ge 5) 'daftar kategori kurang'
}

Step 'Notifikasi: tandai semua dibaca' {
    $r = Call 'POST' '/notifications/read-all' $token $null
    Need $r.success 'success=false'
    Need ($r.data.unread -eq 0) 'masih ada yang belum dibaca'
}

Step 'Token palsu ditolak (401)' {
    try {
        Call 'GET' '/me' 'token-palsu' $null | Out-Null
        throw 'seharusnya ditolak'
    } catch {
        Need ($_.Exception.Response.StatusCode.value__ -eq 401) "status bukan 401: $($_.Exception.Message)"
    }
}

Step 'Keluar (logout)' {
    $r = Call 'POST' '/auth/logout' $token $null
    Need $r.success 'success=false'
}

Step 'Token sesudah logout ditolak (401)' {
    try {
        Call 'GET' '/me' $token $null | Out-Null
        throw 'seharusnya ditolak'
    } catch {
        Need ($_.Exception.Response.StatusCode.value__ -eq 401) "status bukan 401: $($_.Exception.Message)"
    }
}

Write-Host ''
Write-Host "Ringkasan: $script:ok lolos, $script:fail gagal." -ForegroundColor $(if ($script:fail -eq 0) { 'Green' } else { 'Red' })
