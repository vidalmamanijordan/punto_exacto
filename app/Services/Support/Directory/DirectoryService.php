<?php

namespace App\Services\Support\Directory;

use App\Models\Support\DirectoryImport;
use App\Models\Support\DirectoryPerson;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class DirectoryService
{
    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $term = trim((string) ($filters['q'] ?? ''));

        return DirectoryPerson::query()
            ->when(
                ! empty($filters['type']),
                fn($q) => $q->where('type', $filters['type'])
            )
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';

                $q->where(function ($q) use ($like) {
                    $q->where('full_name', 'ILIKE', $like)
                        ->orWhere('code', 'ILIKE', $like)
                        ->orWhere('institutional_email', 'ILIKE', $like)
                        ->orWhere('username', 'ILIKE', $like);
                });
            })
            ->orderBy('full_name')
            ->paginate($perPage);
    }

    public function recentImports(int $limit = 10): Collection
    {
        return DirectoryImport::query()
            ->with('importer:id,name')
            ->latest()
            ->limit($limit)
            ->get();
    }
}
