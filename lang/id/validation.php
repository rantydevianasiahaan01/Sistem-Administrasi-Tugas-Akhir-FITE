<?php

declare(strict_types=1);

// Pesan validasi bahasa Indonesia (APP_LOCALE=id, NFR-15). Sebagian saja: kunci yang
// belum ada di sini otomatis memakai bahasa Inggris (APP_FALLBACK_LOCALE=en).
// Tambahkan kunci baru di sini saat fitur lain membutuhkannya.

return [
    'after' => ':Attribute harus setelah :date.',
    'array' => ':Attribute harus berupa daftar.',
    'boolean' => ':Attribute harus benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date_format' => ':Attribute harus berformat :format.',
    'distinct' => ':Attribute tidak boleh ganda.',
    'exists' => ':Attribute yang dipilih tidak ada.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'max' => [
        'array' => ':Attribute maksimal berisi :max item.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'array' => ':Attribute minimal berisi :min item.',
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'regex' => 'Format :attribute tidak valid.',
    'unique' => ':Attribute sudah dipakai.',
    'password' => [
        'letters' => ':Attribute harus berisi minimal satu huruf.',
        'mixed' => ':Attribute harus berisi huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus berisi minimal satu angka.',
        'symbols' => ':Attribute harus berisi minimal satu simbol.',
        'uncompromised' => ':Attribute ini pernah bocor. Gunakan kata sandi lain.',
    ],
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',

    'attributes' => [
        'username' => 'username',
        'password' => 'kata sandi',
        'current_password' => 'kata sandi saat ini',
        'password_confirmation' => 'konfirmasi kata sandi',
    ],
];
