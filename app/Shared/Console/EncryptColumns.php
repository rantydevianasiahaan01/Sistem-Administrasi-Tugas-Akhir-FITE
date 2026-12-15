<?php

declare(strict_types=1);

namespace App\Shared\Console;

use App\Shared\Casts\EncryptedText;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Mengenkripsi baris lama (teks biasa) pada kolom EncryptedText::COLUMNS. Aman dijalankan berulang (FR-M00-11).
 *
 * --rekey (ANALISIS-KRIPTOGRAFI K-03): mengenkripsi ulang SEMUA nilai dengan APP_KEY saat ini. Dipakai saat rotasi
 * kunci: kunci lama dipindah ke APP_PREVIOUS_KEYS, perintah ini dijalankan, lalu kunci lama boleh dihapus.
 * Nilai yang tidak dapat didekripsi oleh kunci mana pun dilaporkan dan dibiarkan apa adanya (exit code 1).
 */
final class EncryptColumns extends Command
{
    protected $signature = 'security:encrypt-columns
        {--dry-run : Hanya hitung, jangan ubah}
        {--rekey : Enkripsi ulang semua nilai dengan APP_KEY saat ini (rotasi kunci)}';

    protected $description = 'Enkripsi catatan teks biasa, atau enkripsi ulang semua catatan dengan kunci baru (--rekey)';

    public function handle(): int
    {
        $rekey = (bool) $this->option('rekey');
        $dryRun = (bool) $this->option('dry-run');
        $total = 0;
        $failed = 0;
        foreach (EncryptedText::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $n = 0;
                DB::table($table)->whereNotNull($column)->orderBy('id')->select(['id', $column])
                    ->chunkById(500, function ($rows) use ($table, $column, $rekey, $dryRun, &$n, &$failed) {
                        foreach ($rows as $r) {
                            $value = (string) $r->{$column};
                            if (! $rekey && EncryptedText::looksEncrypted($value)) {
                                continue;
                            }
                            $new = $rekey ? EncryptedText::reencrypt($value) : Crypt::encryptString($value);
                            if ($new === null) {
                                $failed++;
                                $this->warn("$table.$column id={$r->id}: tidak dapat didekripsi dengan APP_KEY maupun APP_PREVIOUS_KEYS.");

                                continue;
                            }
                            $n++;
                            if (! $dryRun) {
                                DB::table($table)->where('id', $r->id)->update([$column => $new]);
                            }
                        }
                    });
                if ($n > 0) {
                    $this->line("$table.$column: $n baris");
                }
                $total += $n;
            }
        }
        $kata = $rekey ? 'dienkripsi ulang' : 'dienkripsi';
        $this->info(($dryRun ? "Akan $kata: " : ucfirst($kata).': ').$total.' nilai.');
        if ($failed > 0) {
            $this->error("$failed nilai gagal didekripsi. Jangan hapus kunci lama sebelum ini diperiksa.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
