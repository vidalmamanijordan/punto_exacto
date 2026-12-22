<?php

namespace App\Console\Commands;

use App\Models\Support\Incident;
use App\Services\Support\Incidents\IncidentRegistrar;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('support:auto-close-incidents')]
#[Description('Cierra como "sin confirmar" las respuestas del asistente que el usuario no confirmó a tiempo')]
class SupportAutoCloseIncidents extends Command
{
    public function handle(IncidentRegistrar $registrar): int
    {
        $closed = 0;

        Incident::query()
            ->where('status', Incident::STATUS_AWAITING_USER)
            ->whereNotNull('auto_close_at')
            ->where('auto_close_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($incidents) use ($registrar, &$closed) {
                foreach ($incidents as $incident) {
                    $registrar->autoClose($incident);
                    $closed++;
                }
            });

        $this->info("Incidencias cerradas como sin confirmar: {$closed}");

        return self::SUCCESS;
    }
}
