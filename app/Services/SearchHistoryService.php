<?php

namespace App\Services;

use App\Models\SearchHistory;

class SearchHistoryService
{
    public function getAll(?string $deviceId = null, ?int $limit = null)
    {
        return SearchHistory::with(['user', 'place.campus', 'place.category'])
            ->when(
                $deviceId !== null,
                fn($query) => $query->where('device_id', $deviceId)
            )
            ->latest()
            ->when($limit !== null, fn($query) => $query->limit($limit))
            ->get();
    }

    public function create(array $data)
    {
        return SearchHistory::create($data);
    }

    public function update(
        SearchHistory $searchHistory,
        array $data
    ) {
        $searchHistory->update($data);
        return $searchHistory->fresh([
            'user',
            'place'
        ]);
    }

    public function delete(SearchHistory $searchHistory)
    {
        $searchHistory->delete();
    }

    public function clearByDevice(string $deviceId): int
    {
        return SearchHistory::where('device_id', $deviceId)->delete();
    }
}
