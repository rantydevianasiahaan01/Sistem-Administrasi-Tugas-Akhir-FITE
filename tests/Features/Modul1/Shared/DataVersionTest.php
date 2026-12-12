<?php

declare(strict_types=1);

// Lencana menu disimpan lintas permintaan dengan kunci versi data; setiap penulisan data bisnis menaikkan versi.

use App\Shared\Support\DataVersion;
use Illuminate\Support\Facades\DB;

it('naik saat data bisnis ditulis, tidak untuk tabel teknis sesi/cache', function () {
    $v = app(DataVersion::class);
    $awal = $v->current();

    $v->noteWrite('insert into "sessions" ("id") values (?)');
    $v->noteWrite('update "cache" set "value" = ?');
    expect($v->current())->toBe($awal);

    DB::table('study_programs')->insert(['code' => 'ZZ', 'name' => 'Prodi Uji', 'created_at' => now(), 'updated_at' => now()]);
    expect($v->current())->toBe($awal + 1);

    // Penulisan berikutnya di permintaan yang sama dikumpulkan dan dinaikkan sekali di akhir permintaan.
    DB::table('study_programs')->where('code', 'ZZ')->update(['name' => 'Prodi Uji 2']);
    expect($v->current())->toBe($awal + 1);
    $v->settle();
    expect($v->current())->toBe($awal + 2);
});
