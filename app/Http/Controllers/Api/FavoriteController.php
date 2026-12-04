<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFavoriteRequest;
use App\Http\Requests\UpdateFavoriteRequest;
use App\Http\Resources\FavoriteResource;
use App\Models\Favorite;
use App\Services\FavoriteService;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function __construct(
        protected FavoriteService $service
    ) {}

    public function index(Request $request)
    {
        return FavoriteResource::collection(
            $this->service->getAll(deviceId: $request->string('device_id')->toString() ?: null)
        );
    }

    public function store(StoreFavoriteRequest $request)
    {
        $favorite = $this->service->create(
            $request->validated()
        );

        return new FavoriteResource($favorite);
    }

    public function show(Favorite $favorite)
    {
        return new FavoriteResource(
            $favorite->load([
                'user',
                'place.campus',
                'place.category',
            ])
        );
    }

    public function update(UpdateFavoriteRequest $request, Favorite $favorite)
    {
        $favorite = $this->service->update(
            $favorite,
            $request->validated()
        );

        return new FavoriteResource($favorite);
    }

    public function destroy(Favorite $favorite)
    {
        $this->service->delete($favorite);

        return response()->json([
            'message' => 'Favorito eliminado correctamente.',
        ]);
    }

    public function destroyByPlace(Request $request, int $placeId)
    {
        $request->validate([
            'device_id' => ['required', 'string'],
        ]);

        $deleted = $this->service->deleteByDeviceAndPlace(
            $request->string('device_id')->toString(),
            $placeId
        );

        return response()->json([
            'message' => $deleted
                ? 'Favorito eliminado correctamente.'
                : 'No se encontró ese favorito para este dispositivo.',
        ]);
    }
}
