<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Livewire;

use App\Modules\Modul1\Features\MasterData\Http\Requests\RoomRequest;
use App\Modules\Modul1\Features\MasterData\Models\Room;
use App\Modules\Modul1\Features\MasterData\Services\RoomService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** Halaman /master/ruangan (Route API §4.6, FR-M00-04). Hanya BAAF. */
final class Rooms extends Component
{
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $name = '';

    public string $location = '';

    public ?int $capacity = null;

    public string $search = '';

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(): void
    {
        Gate::authorize('create', Room::class);
    }

    public function create(): void
    {
        Gate::authorize('create', Room::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $room = $this->findForUpdate($id);
        $this->editingId = $room->id;
        $this->name = $room->name;
        $this->location = $room->location;
        $this->capacity = $room->capacity;
        $this->showForm = true;
        $this->resetFeedback();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(RoomService $rooms): void
    {
        $this->resetFeedback();
        $data = $this->validate(
            RoomRequest::rulesFor($this->editingId, false),
            ['name.unique' => 'Nama ruangan sudah dipakai.'],
            RoomRequest::attributesFor(),
        );

        if ($this->editingId === null) {
            Gate::authorize('create', Room::class);
            $rooms->create($data);
            $this->notice = "Ruangan {$data['name']} ditambahkan.";
        } else {
            $rooms->update($this->findForUpdate($this->editingId), $data);
            $this->notice = "Ruangan {$data['name']} diperbarui.";
        }
        $this->resetForm();
    }

    public function toggle(int $id, RoomService $rooms): void
    {
        $this->resetFeedback();
        $room = $this->findForUpdate($id);
        $room = $rooms->setActive($room, ! $room->is_active);
        $this->notice = "Ruangan {$room->name} ".($room->is_active ? 'diaktifkan.' : 'dinonaktifkan.');
    }

    public function delete(int $id, RoomService $rooms): void
    {
        $this->resetFeedback();
        $room = $this->findForUpdate($id);

        try {
            $rooms->delete($room);
            $this->notice = "Ruangan {$room->name} dihapus.";
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '23503') {
                throw $e;
            }
            $this->problem = "Ruangan {$room->name} sudah dipakai jadwal sehingga tidak dapat dihapus. Nonaktifkan saja.";
        }
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('modul1-master-data::livewire.rooms', [
            'rooms' => Room::query()
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'ilike', "%$search%")->orWhere('location', 'ilike', "%$search%")))
                ->orderBy('name')
                ->get(),
        ]);
    }

    private function findForUpdate(int $id): Room
    {
        $room = Room::query()->findOrFail($id);
        Gate::authorize('update', $room);

        return $room;
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'showForm', 'name', 'location', 'capacity']);
        $this->resetValidation();
    }

    private function resetFeedback(): void
    {
        $this->notice = null;
        $this->problem = null;
    }
}
