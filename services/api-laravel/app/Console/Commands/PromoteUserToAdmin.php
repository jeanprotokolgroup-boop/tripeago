<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteUserToAdmin extends Command
{
    protected $signature = 'users:promote-admin {email : Correo de la cuenta existente}';

    protected $description = 'Otorga permisos de administración a una cuenta existente.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error('No existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        $user->is_admin = true;
        $user->save();
        $this->info("{$user->email} ahora es administrador.");

        return self::SUCCESS;
    }
}
