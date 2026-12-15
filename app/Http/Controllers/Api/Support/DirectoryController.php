<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\ImportDirectoryRequest;
use App\Http\Resources\Support\DirectoryImportResource;
use App\Http\Resources\Support\DirectoryPersonResource;
use App\Services\Support\Directory\DirectoryImportService;
use App\Services\Support\Directory\DirectoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DirectoryController extends Controller
{
    public function __construct(
        protected DirectoryService $directoryService,
        protected DirectoryImportService $importService
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 5), 50);

        return DirectoryPersonResource::collection(
            $this->directoryService->search($request->only(['q', 'type']), $perPage)
        );
    }

    public function imports(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => DirectoryImportResource::collection(
                $this->directoryService->recentImports()
            ),
        ]);
    }

    public function import(ImportDirectoryRequest $request): JsonResponse
    {
        $file = $request->file('file');

        $log = $this->importService->importStudents(
            $file,
            $file->getClientOriginalName(),
            $request->user()->id
        );

        $log->load('importer:id,name');

        $completed = $log->status === 'completed';

        return response()->json([
            'success' => $completed,
            'message' => $completed
                ? "Importación completada: {$log->created_count} nuevos y {$log->updated_count} actualizados."
                : 'No se pudo completar la importación.',
            'data' => new DirectoryImportResource($log),
        ]);
    }
}
