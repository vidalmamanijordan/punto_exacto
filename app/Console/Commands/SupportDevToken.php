<?php

namespace App\Console\Commands;

use App\Models\Member;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('support:dev-token {email} {--name=Estudiante de prueba}')]
#[Description('Genera un token de prueba para una cuenta de la app (solo entorno local)')]
class SupportDevToken extends Command
{
    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Este comando solo funciona en entorno local.');

            return self::FAILURE;
        }

        $member = Member::firstOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'email_verified_at' => now()]
        );

        $token = $member->createToken('dev-postman')->plainTextToken;

        $this->info("Cuenta: {$member->email} (id {$member->id})");
        $this->line($token);

        return self::SUCCESS;
    }
}
