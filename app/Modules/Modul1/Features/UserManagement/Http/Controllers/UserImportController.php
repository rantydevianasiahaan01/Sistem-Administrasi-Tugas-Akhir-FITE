<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Controllers;

use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Http\Requests\StoreUserImportRequest;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Modules\Modul1\Features\UserManagement\Services\UserImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Impor pengguna Excel (Route API v3 §4.2; FR-M00-03 AC1, AC2, AC5; T4-32). */
final class UserImportController extends Controller
{
    public function __construct(private readonly UserImportService $imports) {}

    public function template(Request $request): BinaryFileResponse|StreamedResponse
    {
        Gate::authorize('import', User::class);

        if ($request->query('format') === 'csv') {
            return response()->streamDownload(fn () => print ($this->imports->templateCsv()), 'template-impor-pengguna.csv',
                ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return response()->download($this->imports->templatePath(), 'template-impor-pengguna.xlsx')
            ->deleteFileAfterSend();
    }

    public function store(StoreUserImportRequest $request): JsonResponse
    {
        $import = $this->imports->start($request->file('file'), $request->user());

        return response()->json(['data' => $this->summary($import->refresh())], 202);
    }

    public function show(Request $request, UserImport $userImport): JsonResponse
    {
        $this->authorizeOwner($request, $userImport);

        return response()->json(['data' => $this->summary($userImport)]);
    }

    public function credentials(Request $request, UserImport $userImport): BinaryFileResponse
    {
        $this->authorizeOwner($request, $userImport);
        $path = $this->imports->takeCredentials($userImport); // 410 bila sudah diunduh

        return response()->download($path, "kata-sandi-awal-impor-{$userImport->id}.xlsx", [
            'Cache-Control' => 'no-store',
        ])->deleteFileAfterSend();
    }

    private function authorizeOwner(Request $request, UserImport $import): void
    {
        Gate::authorize('import', User::class);
        abort_unless($import->imported_by === $request->user()->id, 403, 'Hanya BAAF pengimpor yang dapat membuka hasil impor ini.');
    }

    /** @return array<string, mixed> */
    private function summary(UserImport $import): array
    {
        return [
            'id' => $import->id,
            'file_name' => $import->file_name,
            'status' => $import->status,
            'total_rows' => $import->total_rows,
            'success_count' => $import->success_count,
            'failed_count' => $import->failed_count,
            'failed_rows' => $import->failed_rows ?? [],
            'credentials_available' => $import->status === 'done'
                && $import->success_count > 0
                && $import->credentials_downloaded_at === null,
        ];
    }
}
