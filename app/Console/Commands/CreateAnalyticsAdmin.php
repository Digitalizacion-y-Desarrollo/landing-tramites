<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('analytics:admin')]
#[Description('Crea o habilita una cuenta para consultar las estadísticas administrativas.')]
class CreateAnalyticsAdmin extends Command
{
    public function handle(): int
    {
        $email = trim((string) $this->ask('Correo institucional'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Escribe un correo válido.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            $name = trim((string) $this->ask('Nombre'));
            $password = (string) $this->secret('Contraseña (mínimo 12 caracteres)');
            if ($name === '' || mb_strlen($password) < 12) {
                $this->error('Se requiere un nombre y una contraseña de al menos 12 caracteres.');

                return self::FAILURE;
            }
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info('Cuenta administrativa lista.');

        return self::SUCCESS;
    }
}
