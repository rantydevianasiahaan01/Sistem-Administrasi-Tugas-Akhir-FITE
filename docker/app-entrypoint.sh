#!/bin/sh
# Entrypoint kontainer aplikasi.
#
# Skema database dikelola Sequelize di `schema/` (bukan `php artisan migrate`), sehingga
# kontainer harus menjalankan migrasi sebelum server siap. Tanpa langkah ini aplikasi
# mengembalikan HTTP 500 "relation sessions does not exist" pada database baru.
#
# Variabel lingkungan:
#   DB_MIGRATE=false  lewati migrasi skema (mis. saat memakai database eksternal yang sudah siap)
#   DB_SEED=false     lewati seeder dasar (peran, prodi, syarat kelayakan)
#   DB_WAIT=false     lewati penantian PostgreSQL
set -eu

cd /var/www/html

# Folder runtime yang biasa ditutup volume Docker (storage_data) agar Laravel tidak gagal menulis.
mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Tunggu PostgreSQL menerima koneksi. Compose sudah memakai healthcheck, tetapi ini menjaga
# `docker run` langsung tetap aman.
if [ "${DB_WAIT:-true}" = "true" ]; then
    php -r '
        $host = getenv("DB_HOST") ?: "127.0.0.1";
        $port = getenv("DB_PORT") ?: "5432";
        $db = getenv("DB_DATABASE") ?: "ta_fite";
        $user = getenv("DB_USERNAME") ?: "ta";
        $pass = getenv("DB_PASSWORD") ?: "";
        $dsn = "pgsql:host={$host};port={$port};dbname={$db}";
        for ($i = 0; $i < 60; $i++) {
            try {
                new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 2]);
                exit(0);
            } catch (Throwable $e) {
                sleep(2);
            }
        }
        fwrite(STDERR, "PostgreSQL tidak dapat dihubungi di {$host}:{$port}/{$db}\n");
        exit(1);
    '
fi

# Migrasi skema + data dasar (idempoten, aman dijalankan ulang setiap kontainer mulai).
if [ "${DB_MIGRATE:-true}" = "true" ]; then
    echo "→ Menjalankan migrasi skema (Sequelize) ..."
    npm --prefix schema run db:migrate

    if [ "${DB_SEED:-true}" = "true" ]; then
        echo "→ Menjalankan seeder dasar ..."
        # Seeder yang gagal (mis. seeder data demo) tidak boleh membuat kontainer gagal menyala
        # dan memutar ulang terus (nginx 502). Seeder dasar (peran, prodi) berjalan lebih dulu.
        if ! php artisan db:seed --force; then
            echo "⚠ Sebagian seeder gagal (lihat galat di atas). Aplikasi tetap dijalankan." >&2
        fi
    fi
fi

exec "$@"
