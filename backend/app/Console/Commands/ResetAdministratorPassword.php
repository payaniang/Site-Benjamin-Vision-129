<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetAdministratorPassword extends Command
{
    protected $signature = 'admin:reset-password {email : Adresse e-mail de connexion}';

    protected $description = 'Reset an administrator password using an interactively entered password';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Saisissez une adresse e-mail valide.');

            return self::FAILURE;
        }

        $administrator = User::where('email', $email)
            ->where('is_admin', true)
            ->first();

        if ($administrator === null) {
            $this->error('Aucun administrateur ne correspond à cette adresse e-mail.');

            return self::FAILURE;
        }

        $password = $this->secret('Choisissez un mot de passe admin de 8 caractères minimum');
        $confirmation = $this->secret('Confirmez le mot de passe');

        if (! is_string($password) || strlen($password) < 8 || ! hash_equals($password, (string) $confirmation)) {
            $this->error('Le mot de passe doit contenir au moins 8 caractères et les deux saisies doivent correspondre.');

            return self::FAILURE;
        }

        $administrator->password = $password;
        $administrator->save();

        $this->info('Le mot de passe administrateur a été réinitialisé.');

        return self::SUCCESS;
    }
}
