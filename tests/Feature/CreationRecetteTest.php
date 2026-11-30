<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreationRecetteTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_personne_connectee_peut_creer_une_recette(): void
    {
        // Préparer
        $user = User::factory()->create();
        $categorie = Categorie::factory()->create();

        // Agir
        $response = $this->actingAs($user)->post(route('recettes.store'), [
            'nom' => 'Recette testée',
            'description' => 'Contenu de test.',
            'idcategorie' => $categorie->idcategorie,
        ]);

        // Vérifier
        $response->assertRedirect();
        $this->assertDatabaseHas('Recettes', [
            'nom' => 'Recette testée',
            'description' => 'Contenu de test.',
            'idutilisateur' => $user->idUtilisateurs,
            'idcategorie' => $categorie->idcategorie,
        ]);
    }
}