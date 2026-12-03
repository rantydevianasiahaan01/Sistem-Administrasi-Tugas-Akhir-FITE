param(
  [Parameter(Mandatory)][ValidateSet('Modul1','Modul2')][string]$Module,
  [Parameter(Mandatory)][ValidatePattern('^[A-Z][A-Za-z0-9]+$')][string]$Name
)
$root = Split-Path $PSScriptRoot -Parent
$base = Join-Path $root "app\Modules\$Module\Features\$Name"
if (Test-Path $base) { throw "Fitur $Name sudah ada di $Module" }

$dirs = 'Http\Controllers','Http\Requests','Http\Resources','Livewire','Models','Policies','Services','Data','Views','routes'
foreach ($d in $dirs) {
  New-Item -ItemType Directory -Force (Join-Path $base $d) | Out-Null
  New-Item -ItemType File -Force (Join-Path $base "$d\.gitkeep") | Out-Null
}

$bindings = @(
  '<?php',
  '',
  'declare(strict_types=1);',
  '',
  '// Implementasi kontrak yang disediakan fitur ini.',
  '// ''bind''        => [Kontrak::class => Implementasi::class]',
  '// ''file_access'' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)',
  'return [',
  '    ''bind'' => [],',
  '    ''file_access'' => [],',
  '];'
)
# LF, bukan CRLF, agar lolos Pint.
[IO.File]::WriteAllText((Join-Path $base 'bindings.php'), (($bindings -join "`n") + "`n"))

$t = Join-Path $root "tests\Features\$Module\$Name"
New-Item -ItemType Directory -Force $t | Out-Null
New-Item -ItemType File -Force (Join-Path $t '.gitkeep') | Out-Null
Write-Host "Fitur dibuat: $base"
