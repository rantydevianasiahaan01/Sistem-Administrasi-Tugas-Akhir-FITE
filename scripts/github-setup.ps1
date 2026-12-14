<#
.SYNOPSIS
    Pengaturan GitHub repo (Fase 12: S-12.1 label, S-12.2 default branch, S-12.3 tag kontrak).

.DESCRIPTION
    Dijalankan SEKALI oleh pemilik/admin repo (butuh GitHub CLI `gh` yang sudah `gh auth login`
    dengan akun yang punya hak admin). Tanpa -Apply, skrip hanya menampilkan perintah yang akan
    dijalankan (mode lihat). Proteksi branch tidak diatur di sini karena bergantung pada paket
    GitHub (Q-13); lihat bagian akhir skrip.

.PARAMETER Apply
    Benar-benar menjalankan perintah. Tanpa ini hanya menampilkan.

.PARAMETER DefaultBranch
    Branch default repo (M8). Bawaan: main (tempat semua PR digabung sejak PR #18).

.PARAMETER TagContracts
    Buat dan push tag `contracts-v1.0.0` pada commit saat ini (S-12.3). Jalankan setelah branch yang
    berisi tests/Contracts/surface.lock.json digabung ke main dan Anda berada di main terbaru.

.EXAMPLE
    .\scripts\github-setup.ps1                 # lihat saja
    .\scripts\github-setup.ps1 -Apply          # label + default branch
    .\scripts\github-setup.ps1 -Apply -TagContracts
#>
[CmdletBinding()]
param(
    [switch]$Apply,
    [string]$DefaultBranch = 'main',
    [switch]$TagContracts
)

$ErrorActionPreference = 'Stop'

function Invoke-Step([string]$Description, [string[]]$Command) {
    Write-Host "- $Description"
    Write-Host "    $($Command -join ' ')"
    if ($Apply) {
        & $Command[0] $Command[1..($Command.Length - 1)]
        if ($LASTEXITCODE -ne 0) { Write-Warning "Gagal (kode $LASTEXITCODE): $Description" }
    }
}

if ($Apply -and -not (Get-Command gh -ErrorAction SilentlyContinue)) {
    throw 'GitHub CLI (gh) tidak ditemukan. Pasang dari https://cli.github.com lalu jalankan gh auth login.'
}

if (-not $Apply) {
    Write-Host 'Mode lihat: tidak ada yang diubah. Tambahkan -Apply untuk menjalankan.' -ForegroundColor Yellow
}

# S-12.1 Label
Invoke-Step 'Label ack:k4' @('gh', 'label', 'create', 'ack:k4', '--color', '1D76DB', '--description', 'Perlu persetujuan Kelompok 4', '--force')
Invoke-Step 'Label ack:k5' @('gh', 'label', 'create', 'ack:k5', '--color', 'D93F0B', '--description', 'Perlu persetujuan Kelompok 5 (kontrak merusak atau tabel bersama)', '--force')
Invoke-Step 'Label contract:additive' @('gh', 'label', 'create', 'contract:additive', '--color', '0E8A16', '--description', 'Perubahan kontrak publik golongan tambahan', '--force')

# S-12.2 Default branch (M8): saat ini masih chore/setup-modular-monolith
Invoke-Step "Default branch -> $DefaultBranch" @('gh', 'repo', 'edit', '--default-branch', $DefaultBranch)

# S-12.3 Tag kontrak
if ($TagContracts) {
    Invoke-Step 'Tag contracts-v1.0.0' @('git', 'tag', '-a', 'contracts-v1.0.0', '-m', 'Kontrak publik Modul 1 v1.0.0 (surface.lock.json)')
    Invoke-Step 'Push tag contracts-v1.0.0' @('git', 'push', 'origin', 'contracts-v1.0.0')
}

Write-Host ''
Write-Host 'Langkah manual (Settings > Branches / Rulesets), bila paket GitHub mendukung (Q-13):'
Write-Host "  - $DefaultBranch : wajib lewat PR, status check 'CI / test' wajib hijau, 1 persetujuan."
Write-Host '  - Aktifkan "Require review from Code Owners" setelah team dibuat dan .github/CODEOWNERS diaktifkan.'
