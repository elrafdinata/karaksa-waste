# Fungsi bersama untuk backup.ps1 dan restore-test.ps1. Jangan dijalankan langsung.

function Read-EnvFile([string]$Path) {
    if (-not (Test-Path -LiteralPath $Path)) { throw "File .env tidak ditemukan: $Path" }
    $map = @{}
    foreach ($line in (Get-Content -LiteralPath $Path -Encoding UTF8)) {
        if ($line -match '^\s*([A-Za-z0-9_]+)\s*=\s*(.*)$') {
            $value = $Matches[2].Trim()
            if ($value.Length -ge 2) {
                $first = $value.Substring(0, 1)
                $last = $value.Substring($value.Length - 1, 1)
                if ((($first -eq '"') -and ($last -eq '"')) -or (($first -eq "'") -and ($last -eq "'"))) {
                    $value = $value.Substring(1, $value.Length - 2)
                }
            }
            $map[$Matches[1]] = $value
        }
    }
    return $map
}

function Find-MySqlTool([string]$Name) {
    $found = Get-Command $Name -ErrorAction SilentlyContinue
    if ($found) { return $found.Source }
    foreach ($base in @('C:\laragon\bin\mysql', 'D:\laragon\bin\mysql')) {
        if (Test-Path -LiteralPath $base) {
            foreach ($dir in (Get-ChildItem -LiteralPath $base -Directory | Sort-Object Name -Descending)) {
                $candidate = Join-Path $dir.FullName ("bin\" + $Name + ".exe")
                if (Test-Path -LiteralPath $candidate) { return $candidate }
            }
        }
    }
    throw "$Name tidak ditemukan. Tambahkan folder bin MySQL (mis. C:\laragon\bin\mysql\...\bin) ke PATH."
}

function New-DbContext([string]$Root, $Cfg) {
    $conn = $Cfg['DB_CONNECTION']
    if ($conn -and ($conn -ne 'mysql') -and ($conn -ne 'mariadb')) {
        throw "DB_CONNECTION=$conn belum didukung skrip ini (hanya mysql)."
    }
    $database = $Cfg['DB_DATABASE']
    if (-not $database) { throw 'DB_DATABASE kosong di .env' }
    $dbHost = '127.0.0.1'
    if ($Cfg['DB_HOST']) { $dbHost = $Cfg['DB_HOST'] }
    $port = '3306'
    if ($Cfg['DB_PORT']) { $port = $Cfg['DB_PORT'] }
    $user = 'root'
    if ($Cfg['DB_USERNAME']) { $user = $Cfg['DB_USERNAME'] }
    $dbPassword = ''
    if ($Cfg['DB_PASSWORD']) { $dbPassword = $Cfg['DB_PASSWORD'] }
    # Kata sandi lewat variabel lingkungan agar tidak tampil di daftar proses.
    $env:MYSQL_PWD = $dbPassword
    return [pscustomobject]@{
        Root      = $Root
        DbHost    = $dbHost
        Port      = $port
        User      = $user
        Database  = $database
        Mysql     = (Find-MySqlTool 'mysql')
        MysqlDump = (Find-MySqlTool 'mysqldump')
    }
}

function Get-MySqlArgs($Ctx) {
    return @(
        ("--host=" + $Ctx.DbHost),
        ("--port=" + $Ctx.Port),
        ("--user=" + $Ctx.User),
        '--default-character-set=utf8mb4'
    )
}

function Invoke-Native([string]$Exe, [string[]]$ArgList) {
    $previous = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        $out = & $Exe @ArgList 2>&1
        $code = $LASTEXITCODE
    } finally {
        $ErrorActionPreference = $previous
    }
    $lines = @()
    foreach ($item in $out) {
        $text = "$item"
        if (($text -ne '') -and ($text -notmatch '^mysql(dump)?: \[Warning\]')) { $lines += $text }
    }
    return @{ Code = $code; Lines = $lines }
}

# Menjalankan skrip SQL lewat berkas sementara (perintah "source"), mengembalikan baris hasil.
function Invoke-MySqlScript($Ctx, [string]$Sql, [string]$Database = '') {
    $tmpDir = Join-Path $Ctx.Root 'storage\backups\.tmp'
    New-Item -ItemType Directory -Force -Path $tmpDir | Out-Null
    $tmp = Join-Path $tmpDir ([guid]::NewGuid().ToString('N') + '.sql')
    [IO.File]::WriteAllText($tmp, $Sql, (New-Object System.Text.UTF8Encoding($false)))
    try {
        $mysqlArgs = @(Get-MySqlArgs $Ctx) + @('-N', '-B')
        if ($Database -ne '') { $mysqlArgs += $Database }
        $mysqlArgs += @('-e', ('source ' + ($tmp -replace '\\', '/')))
        $result = Invoke-Native $Ctx.Mysql $mysqlArgs
        if ($result.Code -ne 0) { throw ('MySQL gagal: ' + ($result.Lines -join ' ')) }
        return $result.Lines
    } finally {
        Remove-Item -LiteralPath $tmp -ErrorAction SilentlyContinue
    }
}

# Jumlah baris tiap tabel di sebuah database: hashtable nama tabel -> jumlah.
function Get-TableCounts($Ctx, [string]$Schema) {
    $generator = @'
SET SESSION group_concat_max_len = 100000000;
SELECT GROUP_CONCAT(CONCAT('SELECT ''', table_name, ''' AS t, COUNT(*) AS c FROM `__SCHEMA__`.`', table_name, '`') SEPARATOR ' UNION ALL ')
FROM information_schema.tables WHERE table_schema = '__SCHEMA__' AND table_type = 'BASE TABLE';
'@
    $generator = $generator.Replace('__SCHEMA__', $Schema)
    $generated = (Invoke-MySqlScript $Ctx $generator) -join ''
    $counts = @{}
    if (([string]::IsNullOrWhiteSpace($generated)) -or ($generated -eq 'NULL')) { return $counts }
    foreach ($row in (Invoke-MySqlScript $Ctx $generated)) {
        $parts = $row -split "`t"
        if ($parts.Count -ge 2) { $counts[$parts[0]] = [int64]$parts[1] }
    }
    return $counts
}
