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
        // Arrange
        Recette::factory()->count(2)->create();

        // Act
        $reponse = $this->getJson('/api/recettes');

        // Assert
        $reponse
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_le_detail_d_une_recette_retourne_200(): void
    {
        // Arrange
        $recette = Recette::factory()->create(['nom' => 'Tarte aux bleuets']);

        // Act
        $reponse = $this->getJson("/api/recettes/{$recette->idrecette}");

        // Assert
        $reponse
            ->assertOk()
            ->assertJsonPath('data.id', $recette->idrecette)
            ->assertJsonPath('data.nom', 'Tarte aux bleuets');
    }

    public function test_une_recette_absente_retourne_404(): void
    {
        // Act
        $reponse = $this->getJson('/api/recettes/999999');

        // Assert
        $reponse
            ->assertNotFound();
    }

    public function test_un_visiteur_ne_peut_pas_modifier_une_recette(): void
    {
        // Arrange
        $utilisateur = User::factory()->create();
        $recette = Recette::factory()->create([
            'idutilisateur' => $utilisateur->idUtilisateurs,
            'nom' => 'Titre initial',
        ]);

        // Act
        $reponse = $this->putJson("/api/recettes/{$recette->idrecette}", [
            'nom' => 'Titre modifié',
        ]);

        // Assert
        $reponse->assertUnauthorized();
        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recette->idrecette,
            'idutilisateur' => $utilisateur->idUtilisateurs,
            'nom' => 'Titre initial',
        ]);
        $this->assertDatabaseCount('Recettes', 1);
    }

    public function test_le_proprietaire_peut_modifier_sa_recette(): void
    {
        // Arrange
        $utilisateur = User::factory()->create();
        $recette = Recette::factory()->create([
            'idutilisateur' => $utilisateur->idUtilisateurs,
            'nom' => 'Tarte aux bleuets',
            'description' => 'Description initiale',
        ]);
        Sanctum::actingAs($utilisateur);

        // Act
        $reponse = $this->putJson("/api/recettes/{$recette->idrecette}", [
            'nom' => 'Tarte aux bleuets',
            'description' => 'Description test modifier',
        ]);

        // Assert
        $reponse->assertOk()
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
        // Arrange
        $proprietaire = User::factory()->create();
        $autre = User::factory()->create();
        $recette = Recette::factory()->create([
            'idutilisateur' => $proprietaire->idUtilisateurs,
            'nom' => 'Nom protégé',
        ]);
        Sanctum::actingAs($autre);

        // Act
        $reponse = $this->putJson("/api/recettes/{$recette->idrecette}", [
            'nom' => 'Piratage',
        ]);

        // Assert
        $reponse->assertForbidden();
        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recette->idrecette,
            'idutilisateur' => $proprietaire->idUtilisateurs,
            'nom' => 'Nom protégé',
        ]);
        $this->assertDatabaseCount('Recettes', 1);
    }

    public function test_un_visiteur_ne_peut_pas_creer_une_recette(): void
    {
        // Act
        $reponse = $this->postJson('/api/recettes', [
            'nom' => 'Tarte aux bleuets',
            'description' => 'Recette sans authentification.',
        ]);

        // Assert
        $reponse->assertUnauthorized();
        $this->assertDatabaseCount('Recettes', 0);
    }

    public function test_la_creation_utilise_le_compte_connecte(): void
    {
        // Arrange
        $utilisateur = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $autre = User::factory()->create();
        $categorie = Categorie::factory()->create();
        Sanctum::actingAs($utilisateur);

        // Act
        $reponse = $this->postJson('/api/recettes', [
            'nom' => 'Tarte aux bleuets',
            'description' => 'Recette créée depuis Postman avec jeton Bearer.',
            'idcategorie' => $categorie->idcategorie,
            'idutilisateur' => $autre->idUtilisateurs,
        ]);

        // Assert
        $reponse->assertCreated()
            ->assertJsonPath('data.nom', 'Tarte aux bleuets')
            ->assertJsonPath('data.auteur.id', $utilisateur->idUtilisateurs);

        $this->assertDatabaseHas('Recettes', [
            'nom' => 'Tarte aux bleuets',
            'idutilisateur' => $utilisateur->idUtilisateurs,
        ]);
    }

    public function test_la_creation_avec_image_enregistre_le_fichier(): void
    {
        // Arrange
        $uploadsDisk = config('filesystems.uploads');
        Storage::fake($uploadsDisk);

        $utilisateur = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $categorie = Categorie::factory()->create();
        Sanctum::actingAs($utilisateur);

        $image = UploadedFile::fake()->image('recette.jpg');

        // Act
        $reponse = $this->post('/api/recettes', [
            'nom' => 'Tarte aux bleuets illustrée',
            'description' => 'Une recette avec photo.',
            'idcategorie' => $categorie->idcategorie,
            'image' => $image,
        ], ['Accept' => 'application/json']);

        // Assert
        $reponse
            ->assertStatus(201)
            ->assertJsonPath('data.nom', 'Tarte aux bleuets illustrée');

        $recette = Recette::query()->where('nom', 'Tarte aux bleuets illustrée')->firstOrFail();

        $this->assertNotNull($recette->image_path);
        Storage::disk($uploadsDisk)->assertExists($recette->image_path);
    }

    public function test_le_proprietaire_peut_supprimer_sa_recette(): void
    {
        // Arrange
        $uploadsDisk = config('filesystems.uploads');
        Storage::fake($uploadsDisk);

        $utilisateur = User::factory()->create();
        $path = UploadedFile::fake()->image('a-supprimer.jpg')->store('recettes', $uploadsDisk);
        $recette = Recette::factory()->create([
            'idutilisateur' => $utilisateur->idUtilisateurs,
            'image_path' => $path,
        ]);
        Avis::factory()->create([
            'idutilisateur' => $utilisateur->idUtilisateurs,
            'idrecette' => $recette->idrecette,
        ]);
        Sanctum::actingAs($utilisateur);

        // Act
        $reponse = $this->deleteJson("/api/recettes/{$recette->idrecette}");

        // Assert
        $reponse->assertOk()
            ->assertJsonPath('message', 'Recette supprimée.');
        $this->assertDatabaseMissing('Recettes', [
            'idrecette' => $recette->idrecette,
        ]);
        $this->assertDatabaseMissing('Avis', [
            'idrecette' => $recette->idrecette,
        ]);
        Storage::disk($uploadsDisk)->assertMissing($path);
    }

    public function test_un_visiteur_ne_peut_pas_supprimer_une_recette(): void
    {
        // Arrange
        $recette = Recette::factory()->create(['nom' => 'Recette protégée']);
        $avis = Avis::factory()->create(['idrecette' => $recette->idrecette]);

        // Act
        $reponse = $this->deleteJson("/api/recettes/{$recette->idrecette}");

        // Assert
        $reponse->assertUnauthorized();
        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recette->idrecette,
            'nom' => 'Recette protégée',
        ]);
        $this->assertDatabaseHas('Avis', [
            'idavis' => $avis->idavis,
            'idrecette' => $recette->idrecette,
        ]);
        $this->assertDatabaseCount('Recettes', 1);
        $this->assertDatabaseCount('Avis', 1);
    }

    public function test_un_autre_compte_ne_peut_pas_supprimer_la_recette(): void
    {
        // Arrange
        $proprietaire = User::factory()->create();
        $autre = User::factory()->create();
        $recette = Recette::factory()->create([
            'idutilisateur' => $proprietaire->idUtilisateurs,
            'nom' => 'Recette protégée',
        ]);
        $avis = Avis::factory()->create(['idrecette' => $recette->idrecette]);
        Sanctum::actingAs($autre);

        // Act
        $reponse = $this->deleteJson("/api/recettes/{$recette->idrecette}");

        // Assert
        $reponse->assertForbidden();
        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recette->idrecette,
            'idutilisateur' => $proprietaire->idUtilisateurs,
            'nom' => 'Recette protégée',
        ]);
        $this->assertDatabaseHas('Avis', [
            'idavis' => $avis->idavis,
            'idrecette' => $recette->idrecette,
        ]);
        $this->assertDatabaseCount('Recettes', 1);
        $this->assertDatabaseCount('Avis', 1);
    }

    public function test_une_creation_invalide_retourne_422(): void
    {
        // Arrange
        $utilisateur = User::factory()->create(['role' => User::ROLE_MEMBER]);
        Sanctum::actingAs($utilisateur);

        // Act
        $reponse = $this->postJson('/api/recettes', [
            'nom' => '',
            'description' => '',
        ]);

        // Assert
        $reponse->assertStatus(422)
            ->assertJsonValidationErrors(['nom', 'description']);

        $this->assertDatabaseCount('Recettes', 0);
    }

    public function test_connexion_et_deconnexion_api(): void
    {
        // Arrange
        User::factory()->create([
            'courriel' => 'gestionnaire@example.test',
            'motdepasse' => 'password',
        ]);

        // Act
        $reponseConnexion = $this->postJson('/api/login', [
            'courriel' => 'gestionnaire@example.test',
            'motdepasse' => 'password',
        ]);

        // Assert
        $reponseConnexion->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user']);

        $token = $reponseConnexion->json('token');

        $reponseDeconnexion = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');

        // Assert
        $reponseDeconnexion->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
