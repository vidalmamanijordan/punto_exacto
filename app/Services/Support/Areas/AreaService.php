<?php

namespace App\Services\Support\Areas;

use App\Models\Support\Area;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class AreaService
{
    public function getAll(): Collection
    {
        return Area::query()
            ->withCount('users')
            ->orderBy('name')
            ->get();
    }

    public function getWithUsers(Area $area): Area
    {
        return $area->load(['users:id,name,email'])
            ->loadCount('users');
    }

    public function create(array $data): Area
    {
        return Area::create($data);
    }

    public function update(Area $area, array $data): Area
    {
        $area->update($data);
        return $area->fresh();
    }

    public function delete(Area $area): void
    {
        $area->delete();
    }

    public function syncUsers(Area $area, array $userIds): Area
    {
        $area->users()->sync($userIds);
        return $this->getWithUsers($area);
    }

    public function staffOptions(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
