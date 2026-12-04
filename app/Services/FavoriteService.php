<?php

namespace App\Services;

use App\Models\Favorite;

class FavoriteService
{
    public function getAll(?string $deviceId = null)
    {
        return Favorite::with([
            'user',
            'place.campus',
            'place.category',
        ])->when(
            $deviceId !== null,
            fn($query) => $query->where('device_id', $deviceId)
        )->latest()->get();
    }

    public function create(array $data)
    {
        return Favorite::create($data)->load([
            'user',
            'place.campus',
            'place.category',
        ]);
    }

    public function update(
        Favorite $favorite,
        array $data
    ) {
        $favorite->update($data);
        return $favorite->fresh()->load([
            'user',
            'place.campus',
            'place.category',
        ]);
    }

    public function delete(Favorite $favorite)
    {
        $favorite->delete();
    }

    public function deleteByDeviceAndPlace(string $deviceId, int $placeId): bool
    {
        return Favorite::where('device_id', $deviceId)
            ->where('place_id', $placeId)
            ->delete() > 0;
    }
}
