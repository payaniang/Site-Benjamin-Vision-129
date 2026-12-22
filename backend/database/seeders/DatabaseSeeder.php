<?php

namespace Database\Seeders;

use App\Models\Commission;
use App\Models\Event;
use App\Models\EventPhase;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Le DatabaseSeeder contient des données de démonstration et ne doit pas être exécuté en production.');
        }

        foreach ([
            ['Organisation', 'Préparation et coordination des événements de l’association.'],
            ['Finances', 'Suivi des recettes et dépenses de l’association.'],
            ['Communication', 'Publications, photos, vidéos et relations avec le public.'],
        ] as [$name, $description]) {
            Commission::firstOrCreate(['name' => $name], ['description' => $description]);
        }

        foreach ([
            ['Journée de nettoyage communautaire', 'Activité collective des membres et volontaires.', now()->addDays(12)],
            ['Appel de Seydina Limamou Laye', 'Préparation, accueil et service communautaire.', now()->addMonths(2)],
            ['Gamou', 'Mobilisation des commissions et des bénévoles.', now()->addMonths(5)],
        ] as [$title, $description, $date]) {
            $event = Event::firstOrCreate(
                ['title' => $title],
                [
                    'description' => $description,
                    'location' => 'Lieu à confirmer',
                    'starts_at' => $date,
                ],
            );

            foreach (['avant', 'pendant', 'apres'] as $phase) {
                EventPhase::firstOrCreate(['event_id' => $event->id, 'phase' => $phase]);
            }
        }
    }
}
