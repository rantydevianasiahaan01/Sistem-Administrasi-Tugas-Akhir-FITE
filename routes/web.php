<?php

use Illuminate\Support\Facades\Route;

// Route halaman ditulis per fitur di app/Modules/Modul1/Features/<Fitur>/routes/web.php.
// Akar situs diarahkan ke Beranda; middleware auth akan meneruskan ke /login.
Route::redirect('/', '/dashboard');
