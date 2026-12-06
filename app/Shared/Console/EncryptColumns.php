<?php

declare(strict_types=1);

namespace App\Shared\Console;

use App\Shared\Casts\EncryptedText;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Mengenkripsi baris lama (teks biasa) pada kolom EncryptedText::COLUMNS. Aman dijalankan berulang (FR-M00-11). */
final class EncryptColumns extends Command
{
    protected $signature = 'security:encrypt-columns {--dry-run : Hanya hitung, jangan ubah}';

    protected $description = 'Enkripsi catatan teks biasa yang tersimpan sebelum enkripsi kolom aktif';

    public function handle(): int
    {
        $total = 0;
        foreach (EncryptedText::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $n = 0;
                DB::table($table)->whereNotNull($column)->orderBy('id')->select(['id', $column])
                    ->chunkById(500, function ($rows) use ($table, $column, &$n) {
                        foreach ($rows as $r) {
                            if (EncryptedText::looksEncrypted((string) $r->{$column})) {
                                continue;
                            }
                            $n++;
                            if (! $this->option('dry-run')) {
                                DB::table($table)->where('id', $r->id)->update([$column => Crypt::encryptString((string) $r->{$column})]);
                            }
                        }
                    });
                if ($n > 0) {
                    $this->line("$table.$column: $n baris");
                }
                $total += $n;
            }
        }
        $this->info(($this->option('dry-run') ? 'Akan dienkripsi: ' : 'Dienkripsi: ').$total.' nilai.');

        return self::SUCCESS;
    }
}
