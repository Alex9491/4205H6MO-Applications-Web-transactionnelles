<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Recette;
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

    public function test_un_nom_vide_est_refuse(): void
    {
        $user = User::factory()->create();
        $categorie = Categorie::factory()->create();

        $this->actingAs($user)
            ->post(route('recettes.store'), [
                'nom' => '',
                'description' => 'Contenu de test.',
                'idcategorie' => $categorie->idcategorie,
            ])
            ->assertSessionHasErrors('nom');

        $this->assertDatabaseCount('Recettes', 0);
    }

    public function test_un_autre_compte_ne_peut_pas_modifier_recette(): void
    {
        $recette = Recette::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->patch(route('recettes.update', $recette), [
                'nom' => 'Tentative',
                'description' => $recette->description,
                'idcategorie' => $recette->idcategorie,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recette->idrecette,
            'nom' => $recette->nom,
            'description' => $recette->description,
            'idutilisateur' => $recette->idutilisateur,
        ]);
    }

    public function test_consultation_publique_liste_recettes(): void
    {
        $recette = Recette::factory()->create(['nom' => 'Soupe aux pois']);

        $this->get(route('recettes.index'))
            ->assertOk()
            ->assertSee('Soupe aux pois');
    }

    public function test_ecriture_sans_connexion_est_refusee(): void
    {
        $categorie = Categorie::factory()->create();

        $this->post(route('recettes.store'), [
            'nom' => 'Recette non autorisée',
            'description' => 'Contenu.',
            'idcategorie' => $categorie->idcategorie,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('Recettes', 0);
    }
}