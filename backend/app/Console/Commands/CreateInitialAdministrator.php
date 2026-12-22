<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateInitialAdministrator extends Command
{
    protected $signature = 'admin:create-first {name : Nom du premier administrateur} {email : Adresse e-mail de connexion}';

    protected $description = 'Create the first administrator using an interactively entered password';

    public function handle(): int
    {
        if (User::where('is_admin', true)->exists()) {
            $this->error('Un administrateur existe déjà. Utilisez l’espace d’administration pour en ajouter un autre.');

            return self::FAILURE;
        }

        $name = trim((string) $this->argument('name'));
        $email = mb_strtolower(trim((string) $this->argument('email')));

        if ($name === '' || mb_strlen($name) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Saisissez un nom valide et une adresse e-mail valide.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Cette adresse e-mail est déjà utilisée.');

            return self::FAILURE;
        }

        $password = $this->secret('Choisissez un mot de passe admin de 16 caractères minimum');
        $confirmation = $this->secret('Confirmez le mot de passe');

        if (! is_string($password) || strlen($password) < 16 || ! hash_equals($password, (string) $confirmation)) {
            $this->error('Le mot de passe doit contenir au moins 16 caractères et les deux saisies doivent correspondre.');

            return self::FAILURE;
        }

        $administrator = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
        $administrator->forceFill(['is_admin' => true])->save();

        $this->info('Le premier compte administrateur a été créé.');

        return self::SUCCESS;
    }
}
