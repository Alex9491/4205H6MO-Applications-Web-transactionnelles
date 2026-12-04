<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Recette;
use App\Models\User;
use Database\Seeders\CategorieSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategorieSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_only_the_required_categories_idempotently(): void
    {
        $this->seed(CategorieSeeder::class);
        $this->seed(CategorieSeeder::class);

        $this->assertSame(
            ['Boissons', 'Desserts', 'Plats', 'Salades'],
            Categorie::query()->orderBy('nom')->pluck('nom')->all(),
        );
        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Recette::query()->count());
    }
}
