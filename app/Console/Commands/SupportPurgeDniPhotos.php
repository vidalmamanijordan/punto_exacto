<?php

namespace App\Console\Commands;

use App\Models\Support\Incident;
use App\Models\Support\IncidentEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('support:purge-dni-photos {--days=30 : Días desde que la incidencia se finalizó}')]
#[Description('Elimina las fotos de DNI de incidencias finalizadas hace más de N días')]
class SupportPurgeDniPhotos extends Command
{
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $purged = 0;

        Incident::query()
            ->whereNotNull('dni_photo_path')
            ->whereIn('status', [
                Incident::STATUS_RESOLVED,
                Incident::STATUS_CLOSED,
                Incident::STATUS_UNCONFIRMED,
            ])
            ->where('updated_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($incidents) use (&$purged, $days) {
                foreach ($incidents as $incident) {
                    Storage::disk('local')->delete($incident->dni_photo_path);

                    $incident->update(['dni_photo_path' => null]);

                    $incident->events()->create([
                        'type' => IncidentEvent::TYPE_PHOTO_PURGED,
                        'actor_type' => 'system',
                        'actor_id' => null,
                        'body' => 'Foto del DNI eliminada por política de retención',
                        'meta' => ['days' => $days],
                    ]);

                    $purged++;
                }
            });

        $this->info("Fotos de DNI eliminadas: {$purged}");

        return self::SUCCESS;
    }
}
