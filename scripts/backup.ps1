<#
.SYNOPSIS
    Cadangan harian basis data dan berkas unggahan, simpan 30 hari (NFR-21).

.DESCRIPTION
    1. pg_dump format custom dari kontainer PostgreSQL (docker compose, kontainer ta-paperless-pg)
       ke backups\db-<tanggal-jam>.dump.
    2. Arsip zip berkas unggahan (storage\app\private) ke backups\berkas-<tanggal-jam>.zip.
    3. Menghapus cadangan yang lebih tua dari -Hari (bawaan 30).
    Jadwalkan harian dengan Task Scheduler Windows, lihat docs/BACKUP.md.

.PARAMETER Hari
    Masa simpan cadangan dalam hari (bawaan 30).

.PARAMETER Tujuan
    Folder cadangan (bawaan .\backups di akar repo; folder ini diabaikan git).

.EXAMPLE
    .\scripts\backup.ps1
    .\scripts\backup.ps1 -Hari 14 -Tujuan D:\Cadangan\TA
#>
[CmdletBinding()]
param(
    [int]$Hari = 30,
    [string]$Tujuan = ''
)
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
if (-not $Tujuan) { $Tujuan = Join-Path $root 'backups' }
New-Item -ItemType Directory -Force -Path $Tujuan | Out-Null

$env = @{}
Get-Content (Join-Path $root '.env') | Where-Object { $_ -match '^\s*DB_[A-Z_]+=' } | ForEach-Object {
    $k, $v = $_ -split '=', 2; $env[$k.Trim()] = $v.Trim().Trim('"')
}
$db = $env['DB_DATABASE']; $user = $env['DB_USERNAME']
$cap = Get-Date -Format 'yyyyMMdd-HHmm'

Write-Host "1/3 Mencadangkan basis data $db ..."
$dump = Join-Path $Tujuan "db-$cap.dump"
docker exec ta-paperless-pg pg_dump -U $user -d $db -Fc -f /tmp/cadangan.dump
docker cp ta-paperless-pg:/tmp/cadangan.dump $dump | Out-Null
docker exec ta-paperless-pg rm -f /tmp/cadangan.dump
if (-not (Test-Path $dump) -or (Get-Item $dump).Length -eq 0) { throw 'pg_dump gagal: berkas cadangan kosong.' }

Write-Host '2/3 Mengarsipkan berkas unggahan ...'
$berkas = Join-Path $root 'storage\app\private'
if (Test-Path $berkas) {
    Compress-Archive -Path (Join-Path $berkas '*') -DestinationPath (Join-Path $Tujuan "berkas-$cap.zip") -Force
}

Write-Host "3/3 Menghapus cadangan lebih dari $Hari hari ..."
Get-ChildItem $Tujuan -File | Where-Object { $_.Name -match '^(db|berkas)-\d{8}-\d{4}\.(dump|zip)$' -and $_.LastWriteTime -lt (Get-Date).AddDays(-$Hari) } |
    Remove-Item -Force

Write-Host "Selesai. Cadangan di $Tujuan" -ForegroundColor Green
