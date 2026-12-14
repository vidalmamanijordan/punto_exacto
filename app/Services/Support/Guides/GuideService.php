<?php

namespace App\Services\Support\Guides;

use App\Models\Support\Area;
use App\Models\Support\Guide;
use App\Models\User;
use App\Services\Support\Areas\AreaAccessService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class GuideService
{
    public function __construct(
        protected AreaAccessService $access
    ) {}

    public function list(User $user): Collection
    {
        $areaIds = $this->access->areaIdsFor($user);

        return Guide::query()
            ->with('area:id,name,code')
            ->withCount('steps')
            ->when($areaIds !== null, fn($q) => $q->whereIn('area_id', $areaIds))
            ->orderBy('title')
            ->get();
    }

    public function areaOptions(User $user): Collection
    {
        $areaIds = $this->access->areaIdsFor($user);

        return Area::query()
            ->where('is_active', true)
            ->when($areaIds !== null, fn($q) => $q->whereIn('id', $areaIds))
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    public function authorizeArea(User $user, int $areaId): void
    {
        abort_unless(
            $this->access->canAccess($user, $areaId),
            403,
            'No tienes acceso a esta área.'
        );
    }

    public function find(Guide $guide): Guide
    {
        return $guide->load(['area:id,name,code', 'steps'])
            ->loadCount('steps');
    }

    public function create(array $data, User $user): Guide
    {
        $this->authorizeArea($user, (int) $data['area_id']);

        return DB::transaction(function () use ($data, $user) {
            $steps = $data['steps'] ?? [];
            unset($data['steps']);
            $data['trigger_phrases'] = $this->cleanPhrases($data['trigger_phrases'] ?? []);
            $data['created_by'] = $user->id;
            $guide = Guide::create($data);
            $this->replaceSteps($guide, $steps);
            return $this->find($guide);
        });
    }

    public function update(Guide $guide, array $data, User $user): Guide
    {
        $this->authorizeArea($user, (int) $data['area_id']);

        return DB::transaction(function () use ($guide, $data) {
            $steps = $data['steps'] ?? [];
            unset($data['steps']);
            $data['trigger_phrases'] = $this->cleanPhrases($data['trigger_phrases'] ?? []);
            $guide->update($data);
            $this->replaceSteps($guide, $steps);
            return $this->find($guide->fresh());
        });
    }

    public function delete(Guide $guide): void
    {
        $guide->delete();
    }

    private function replaceSteps(Guide $guide, array $steps): void
    {
        $guide->steps()->delete();

        foreach (array_values($steps) as $index => $step) {
            $guide->steps()->create([
                'position' => $index + 1,
                'title' => $step['title'] ?? null,
                'content' => $step['content'],
            ]);
        }
    }

    private function cleanPhrases(array $phrases): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn($p) => trim((string) $p), $phrases),
            fn($p) => $p !== ''
        )));
    }
}
