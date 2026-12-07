<#
.SYNOPSIS
    Menyiapkan lingkungan pengembangan lalu menjalankan aplikasi atau tes (S-11.1, M22).

.DESCRIPTION
    1. Menyalakan Docker Desktop bila daemon belum hidup, lalu menunggu sampai siap.
    2. Menyalakan kontainer PostgreSQL (docker compose up -d) dan menunggu pg_isready.
    3. Opsional: menjalankan migrasi schema/ ke ta_paperless dan ta_paperless_test (-Migrate).
    4. Menjalankan server lokal cepat (scripts/serve.php: OPcache aktif, aset hasil build), atau tes bila -Test.
       Dengan -Vite: `composer run dev` (server, antrean, log, Vite dev server) untuk mengubah CSS/JS.

.PARAMETER Test
    Jalankan `vendor\bin\pint --test` dan `vendor\bin\pest` (tanpa grup slow) alih-alih server.

.PARAMETER Migrate
    Jalankan `npm run db:migrate` dan `npm run db:migrate:test` di schema/ sebelum langkah 4.

.PARAMETER Vite
    Jalankan mode lama `composer run dev` (Vite dev server + queue:listen + pail). Lebih lambat; pakai hanya
    saat sedang mengubah CSS/JS dan butuh muat ulang otomatis.

.PARAMETER DbOnly
    Hanya siapkan Docker + PostgreSQL (dan migrasi bila -Migrate), lalu selesai.

.EXAMPLE
    .\scripts\dev.ps1
    .\scripts\dev.ps1 -Migrate
    .\scripts\dev.ps1 -Test
    .\scripts\dev.ps1 -Vite
#>
[CmdletBinding()]
param(
    [switch]$Test,
    [switch]$Migrate,
    [switch]$Vite,
    [switch]$DbOnly
)

$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
$container = 'ta-paperless-pg'

function Test-DockerDaemon {
    docker info *> $null
    return $LASTEXITCODE -eq 0
}

function Wait-Until([scriptblock]$Condition, [int]$TimeoutSeconds, [string]$What) {
    $deadline = (Get-Date).AddSeconds($TimeoutSeconds)
    while (-not (& $Condition)) {
        if ((Get-Date) -gt $deadline) {
            throw "$What belum siap setelah $TimeoutSeconds detik."
        }
        Start-Sleep -Seconds 2
    }
}

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    throw 'Perintah docker tidak ditemukan. Pasang Docker Desktop lebih dulu.'
}

if (-not (Test-DockerDaemon)) {
    $desktop = Join-Path $env:ProgramFiles 'Docker\Docker\Docker Desktop.exe'
    if (-not (Test-Path $desktop)) {
        throw "Docker daemon mati dan Docker Desktop tidak ditemukan di $desktop. Nyalakan Docker secara manual."
    }
    Write-Host 'Menyalakan Docker Desktop...'
    Start-Process $desktop
    Wait-Until { Test-DockerDaemon } 180 'Docker daemon'
}

Write-Host 'Menyalakan PostgreSQL (docker compose up -d)...'
docker compose -f (Join-Path $root 'docker-compose.yml') up -d
if ($LASTEXITCODE -ne 0) { throw 'docker compose up gagal.' }
Wait-Until { docker exec $container pg_isready -U ta *> $null; $LASTEXITCODE -eq 0 } 60 'PostgreSQL'
Write-Host 'PostgreSQL siap.'

Set-Location $root

if ($Migrate) {
    Push-Location (Join-Path $root 'schema')
    try {
        npm run db:migrate
        if ($LASTEXITCODE -ne 0) { throw 'Migrasi ta_paperless gagal.' }
        npm run db:migrate:test
        if ($LASTEXITCODE -ne 0) { throw 'Migrasi ta_paperless_test gagal.' }
    } finally {
        Pop-Location
    }
}

if ($DbOnly) {
    return
}

if ($Test) {
    & (Join-Path $root 'vendor\bin\pint') --test
    $pint = $LASTEXITCODE
    & (Join-Path $root 'vendor\bin\pest') --exclude-group=slow
    $pest = $LASTEXITCODE
    exit [Math]::Max($pint, $pest)
}

if ($Vite) {
    composer run dev
} else {
    Push-Location $root
    try {
        php scripts/serve.php
    } finally {
        Pop-Location
    }
}
