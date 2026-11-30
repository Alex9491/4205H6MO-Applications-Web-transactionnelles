<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Recette;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecetteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_est_paginee(): void
    {
        Recette::factory()->count(2)->create();

        $this->getJson('/api/recettes')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_le_detail_d_une_recette_retourne_200(): void
    {
        $recette = Recette::factory()->create(['nom' => 'Tarte aux bleuets']);

        $this->getJson("/api/recettes/{$recette->idrecette}")
            ->assertOk()
            ->assertJsonPath('data.id', $recette->idrecette)
            ->assertJsonPath('data.nom', 'Tarte aux bleuets');
    }

    public function test_une_recette_absente_retourne_404(): void
    {
        $this->getJson('/api/recettes/999999')
            ->assertNotFound();
    }

    public function test_un_visiteur_ne_peut_pas_modifier_une_recette(): void
    {
        $recette = Recette::factory()->create(['nom' => 'Titre initial']);

        $this->putJson("/api/recettes/{$recette->idrecette}", [
            'nom' => 'Titre modifié',
        ])->assertUnauthorized();

        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recette->idrecette,
            'nom' => 'Titre initial',
        ]);
    }

    public function test_le_proprietaire_peut_modifier_sa_recette(): void
    {
        $user = User::factory()->create();
        $recette = Recette::factory()->create([
            'idutilisateur' => $user->idUtilisateurs,
            'nom' => 'Tarte aux bleuets',
            'description' => 'Description initiale',
        ]);
        Sanctum::actingAs($user);

        $this->putJson("/api/recettes/{$recette->idrecette}", [
            'nom' => 'Tarte aux bleuets',
            'description' => 'Description test modifier',
        ])->assertOk()
            ->assertJsonPath('data.nom', 'Tarte aux bleuets')
            ->assertJsonPath('data.description', 'Description test modifier');

        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recette->idrecette,
            'nom' => 'Tarte aux bleuets',
            'description' => 'Description test modifier',
        ]);
    }

    public function test_un_autre_compte_ne_peut_pas_modifier_la_recette(): void
    {
        $proprietaire = User::factory()->create();
        $autre = User::factory()->create();
        $recette = Recette::factory()->create([
            'idutilisateur' => $proprietaire->idUtilisateurs,
            'nom' => 'Nom protégé',
        ]);
        Sanctum::actingAs($autre);

        $this->putJson("/api/recettes/{$recette->idrecette}", [
            'nom' => 'Piratage',
        ])->assertForbidden();

        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recette->idrecette,
            'nom' => 'Nom protégé',
        ]);
    }

    public function test_la_creation_utilise_le_compte_connecte(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $other = User::factory()->create();
        $categorie = Categorie::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/recettes', [
            'nom' => 'Tarte aux bleuets',
            'description' => 'Recette créée depuis Postman avec jeton Bearer.',
            'idcategorie' => $categorie->idcategorie,
            'idutilisateur' => $other->idUtilisateurs,
        ])->assertStatus(201)
            ->assertJsonPath('data.nom', 'Tarte aux bleuets')
            ->assertJsonPath('data.auteur.id', $user->idUtilisateurs);

        $this->assertDatabaseHas('Recettes', [
            'nom' => 'Tarte aux bleuets',
            'idutilisateur' => $user->idUtilisateurs,
        ]);
    }

    public function test_la_creation_avec_image_enregistre_le_fichier(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $categorie = Categorie::factory()->create();
        Sanctum::actingAs($user);

        $image = UploadedFile::fake()->image('recette.jpg');

        $this->post('/api/recettes', [
            'nom' => 'Tarte aux bleuets illustrée',
            'description' => 'Une recette avec photo.',
            'idcategorie' => $categorie->idcategorie,
            'image' => $image,
        ], ['Accept' => 'application/json'])
            ->assertStatus(201)
            ->assertJsonPath('data.nom', 'Tarte aux bleuets illustrée');

        $recette = Recette::query()->where('nom', 'Tarte aux bleuets illustrée')->firstOrFail();

        $this->assertNotNull($recette->image_path);
        Storage::disk('public')->assertExists($recette->image_path);
    }

    public function test_le_proprietaire_peut_supprimer_sa_recette(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $path = UploadedFile::fake()->image('a-supprimer.jpg')->store('recettes', 'public');
        $recette = Recette::factory()->create([
            'idutilisateur' => $user->idUtilisateurs,
            'image_path' => $path,
        ]);
        Avis::factory()->create([
            'idutilisateur' => $user->idUtilisateurs,
            'idrecette' => $recette->idrecette,
        ]);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/recettes/{$recette->idrecette}")
            ->assertNoContent();

        $this->assertDatabaseMissing('Recettes', [
            'idrecette' => $recette->idrecette,
        ]);
        $this->assertDatabaseMissing('Avis', [
            'idrecette' => $recette->idrecette,
        ]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_une_creation_invalide_retourne_422(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MEMBER]);
        Sanctum::actingAs($user);

        $this->postJson('/api/recettes', [
            'nom' => '',
            'description' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['nom', 'description']);

        $this->assertDatabaseCount('Recettes', 0);
    }

    public function test_connexion_et_deconnexion_api(): void
    {
        $user = User::factory()->create([
            'courriel' => 'gestionnaire@example.test',
            'motdepasse' => 'password',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'courriel' => 'gestionnaire@example.test',
            'motdepasse' => 'password',
        ])->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user']);

        $token = $loginResponse->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}