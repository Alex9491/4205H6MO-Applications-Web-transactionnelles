<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;

class CategorieSeeder extends Seeder
{
    public function run(): void
    {
        $nextId = (int) Categorie::query()->max('idcategorie');

        Categorie::unguarded(function () use (&$nextId): void {
            foreach (['Plats', 'Desserts', 'Boissons', 'Salades'] as $nom) {
                Categorie::firstOrCreate(
                    ['nom' => $nom],
                    ['idcategorie' => ++$nextId],
                );
            }
        });
    }
}
