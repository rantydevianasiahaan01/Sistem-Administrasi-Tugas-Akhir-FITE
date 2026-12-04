# Arsitektur Modul 1 (ringkas)

> Draf awal dari Fase 6 (S-6.6). Isi lengkap ditulis di S-11.3.

## Struktur fitur

Setiap fitur ada di `app/Modules/Modul1/Features/<Fitur>/` (dibuat dengan `scripts/new-feature.ps1`):

| Folder / berkas | Isi |
|---|---|
| `bindings.php` | `bind` (kontrak → implementasi) dan `file_access` (resolver hak unduh, tag `modul1.file_access`) |
| `Http/{Controllers,Requests,Resources}` | API `/api/v1` |
| `Livewire/` | Komponen halaman |
| `Models/`, `Services/`, `Data/`, `Policies/` | Domain fitur |
| `Views/` | Blade, namespace `modul1-<slug>` (mis. `modul1-master-data::periode.index`) |
| `routes/web.php` | Nama route `m1.` |
| `routes/api.php` | Prefix `api/v1`, middleware `auth:sanctum`, `abilities:modul1:*`, `throttle:api`, nama `api.v1.m1.` |
| `routes/api.guest.php` | Hanya `Auth` (login, token) |

Semua dimuat otomatis oleh `App\Modules\Modul1\Modul1ServiceProvider`.

## Komponen Livewire 4

Livewire yang terpasang: **v4.x**. Livewire 4 punya namespace komponen (`Livewire::addNamespace`), dan `Modul1ServiceProvider` mendaftarkan satu namespace per fitur:

| Namespace | Kelas | View kelas |
|---|---|---|
| `modul1-<slug>` | `App\Modules\Modul1\Features\<Fitur>\Livewire\*` | `Features/<Fitur>/Views/livewire/*` |

Contoh untuk fitur `MasterData`:

```php
// app/Modules/Modul1/Features/MasterData/Livewire/PeriodIndex.php
namespace App\Modules\Modul1\Features\MasterData\Livewire;

use Livewire\Component;

final class PeriodIndex extends Component
{
    public function render()
    {
        return view('modul1-master-data::livewire.period-index');
    }
}
```

Dipakai di Blade: `<livewire:modul1-master-data::period-index />`.
Dipakai di route: `Route::livewire('/periode', 'modul1-master-data::period-index')->name('periode.index');`
(atau `Route::get('/periode', PeriodIndex::class)` dengan kelasnya langsung).

Aturan:

- Selalu sebut namespace fitur; jangan taruh komponen Modul 1 di `app/Livewire` bawaan.
- `render()` mengembalikan view dengan namespace `modul1-<slug>::` secara eksplisit.
- Komponen tidak memanggil Model fitur lain; ambil data lewat Service fitur sendiri atau kontrak publik.
