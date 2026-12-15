<?php

declare(strict_types=1);

// Kunci permukaan kontrak publik v1.0.0 (S-8.4; Spesifikasi Kontrak v1.0 §6.1).
//
// Merangkum tanda tangan publik semua berkas di app/Contracts (kecuali Fakes): metode, parameter, tipe,
// nilai bawaan, properti publik, konstanta, dan case enum; lalu membandingkannya dengan surface.lock.json.
// Perubahan kontrak apa pun membuat tes ini gagal sampai kunci diperbarui di PR yang sama:
//   $env:UPDATE_CONTRACT_LOCK='1'; vendor\bin\pest tests\Contracts; Remove-Item Env:UPDATE_CONTRACT_LOCK
// Periksa diff surface.lock.json, tentukan golongannya (tambahan/merusak), dan catat di CHANGELOG-kontrak.md.

use Symfony\Component\Finder\Finder;

/** @return array<string, mixed> */
function contractSurface(): array
{
    $surface = [];
    $files = (new Finder)->files()->in(base_path('app/Contracts'))->name('*.php')->notPath('Fakes');

    foreach ($files as $file) {
        $class = 'App\\Contracts\\'.str_replace(['/', '\\', '.php'], ['\\', '\\', ''], $file->getRelativePathname());

        if (enum_exists($class)) {
            $surface[$class] = array_map(
                static fn (UnitEnum $case): string => $case->name.($case instanceof BackedEnum ? '='.$case->value : ''),
                $class::cases(),
            );

            continue;
        }

        if (! interface_exists($class) && ! class_exists($class)) {
            continue;
        }

        $reflection = new ReflectionClass($class);
        $entry = ['kind' => contractKind($reflection)];

        $methods = [];
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $class && ! $reflection->isInterface()) {
                continue; // metode warisan (mis. dari Exception) bukan bagian permukaan kontrak ini
            }
            $params = array_map(
                static fn (ReflectionParameter $p): string => contractType($p->getType(), $class).($p->isVariadic() ? ' ...' : ' ').'$'.$p->getName()
                    .($p->isDefaultValueAvailable() ? ' = '.var_export($p->getDefaultValue(), true) : ''),
                $method->getParameters(),
            );
            $methods[$method->getName()] = ($method->isStatic() ? 'static ' : '')
                .'('.implode(', ', $params).'): '.contractType($method->getReturnType(), $class);
        }
        ksort($methods);
        $entry['methods'] = $methods;

        $properties = [];
        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->getDeclaringClass()->getName() === $class) {
                $properties[$property->getName()] = contractType($property->getType(), $class);
            }
        }
        ksort($properties);
        if ($properties !== []) {
            $entry['properties'] = $properties;
        }

        $constants = [];
        foreach ($reflection->getReflectionConstants(ReflectionClassConstant::IS_PUBLIC) as $constant) {
            if ($constant->getDeclaringClass()->getName() === $class) {
                $constants[$constant->getName()] = var_export($constant->getValue(), true);
            }
        }
        ksort($constants);
        if ($constants !== []) {
            $entry['constants'] = $constants;
        }

        $surface[$class] = $entry;
    }

    ksort($surface);

    return $surface;
}

/**
 * Tipe sebagai teks. PHP 8.5 menulis `self` sebagai nama kelas lengkap, PHP sebelumnya menulis `self`;
 * keduanya sama artinya, jadi nama kelas itu sendiri dinormalkan ke `self` agar kunci tidak bergantung versi PHP.
 */
function contractType(?ReflectionType $type, string $class): string
{
    $pattern = '/(?<![\w\\\\])'.preg_quote($class, '/').'(?![\w\\\\])/';

    return (string) preg_replace($pattern, 'self', (string) ($type ?? 'mixed'));
}

function contractKind(ReflectionClass $reflection): string
{
    if ($reflection->isInterface()) {
        return 'interface';
    }

    return implode(' ', array_filter([
        $reflection->isFinal() ? 'final' : null,
        $reflection->isReadOnly() ? 'readonly' : null,
        $reflection->isAbstract() ? 'abstract' : null,
        'class',
        $reflection->getParentClass() ? 'extends '.$reflection->getParentClass()->getName() : null,
    ]));
}

it('permukaan kontrak publik sama dengan kunci v1.0.0', function () {
    $lockFile = base_path('tests/Contracts/surface.lock.json');
    $current = contractSurface();

    if (getenv('UPDATE_CONTRACT_LOCK') === '1') {
        file_put_contents($lockFile, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    }

    expect(is_file($lockFile))->toBeTrue('surface.lock.json belum ada; jalankan dengan UPDATE_CONTRACT_LOCK=1.');

    $lock = json_decode((string) file_get_contents($lockFile), true, 512, JSON_THROW_ON_ERROR);

    expect($current)->toEqual($lock);
});

it('kunci mencakup 15 interface Modul 1 dan AssessmentStatusProvider', function () {
    $interfaces = array_keys(array_filter(contractSurface(), fn ($e) => is_array($e) && ($e['kind'] ?? null) === 'interface'));

    expect($interfaces)->toHaveCount(16)
        ->toContain('App\Contracts\Modul2\Assessment\AssessmentStatusProvider', 'App\Contracts\Modul1\Groups\GroupAccessGate');
});
