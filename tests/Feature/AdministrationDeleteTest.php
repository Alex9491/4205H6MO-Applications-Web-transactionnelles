<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Menu;
use App\Models\Recette;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdministrationDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_administrateur_peut_supprimer_un_utilisateur_et_ses_dependances(): void
    {
        // Préparer
        $administrateur = User::factory()->create([
            'role' => User::ROLE_MANAGER,
        ]);
        $utilisateur = User::factory()->create([
            'role' => User::ROLE_MEMBER,
        ]);
        $categorie = Categorie::factory()->create();
        $recetteUtilisateur = Recette::factory()->create([
            'idutilisateur' => $utilisateur->idUtilisateurs,
            'idcategorie' => $categorie->idcategorie,
        ]);
        $recetteAdministrateur = Recette::factory()->create([
            'idutilisateur' => $administrateur->idUtilisateurs,
            'idcategorie' => $categorie->idcategorie,
        ]);
        $menuUtilisateur = Menu::factory()->create([
            'idutilisateur' => $utilisateur->idUtilisateurs,
        ]);
        $menuAdministrateur = Menu::factory()->create([
            'idutilisateur' => $administrateur->idUtilisateurs,
        ]);
        $menuUtilisateur->recettes()->attach([
            $recetteUtilisateur->idrecette,
            $recetteAdministrateur->idrecette,
        ]);
        $menuAdministrateur->recettes()->attach($recetteUtilisateur->idrecette);
        Avis::factory()->create([
            'idutilisateur' => $utilisateur->idUtilisateurs,
            'idrecette' => $recetteAdministrateur->idrecette,
        ]);
        Avis::factory()->create([
            'idutilisateur' => $administrateur->idUtilisateurs,
            'idrecette' => $recetteUtilisateur->idrecette,
        ]);
        DB::table('Favoris')->insert([
            [
                'idutilisateur' => $utilisateur->idUtilisateurs,
                'idrecette' => $recetteAdministrateur->idrecette,
            ],
            [
                'idutilisateur' => $administrateur->idUtilisateurs,
                'idrecette' => $recetteUtilisateur->idrecette,
            ],
        ]);

        // Agir
        $response = $this->actingAs($administrateur)
            ->delete(route('admin.utilisateurs.destroy', $utilisateur));

        // Vérifier
        $response->assertRedirect(route('admin.index'))
            ->assertSessionHas('status', __('interface.user_deleted'));

        $this->assertDatabaseMissing('Utilisateurs', [
            'idUtilisateurs' => $utilisateur->idUtilisateurs,
        ]);
        $this->assertDatabaseHas('Utilisateurs', [
            'idUtilisateurs' => $administrateur->idUtilisateurs,
        ]);
        $this->assertDatabaseMissing('Menus', [
            'idmenu' => $menuUtilisateur->idmenu,
        ]);
        $this->assertDatabaseHas('Menus', [
            'idmenu' => $menuAdministrateur->idmenu,
        ]);
        $this->assertDatabaseMissing('Recettes', [
            'idrecette' => $recetteUtilisateur->idrecette,
        ]);
        $this->assertDatabaseHas('Recettes', [
            'idrecette' => $recetteAdministrateur->idrecette,
        ]);
        $this->assertDatabaseCount('Menu_Recettes', 0);
        $this->assertDatabaseCount('Avis', 0);
        $this->assertDatabaseCount('Favoris', 0);
    }

    public function test_un_administrateur_ne_peut_pas_supprimer_son_propre_compte(): void
    {
        // Préparer
        $administrateur = User::factory()->create([
            'role' => User::ROLE_MANAGER,
        ]);

        // Agir
        $response = $this->actingAs($administrateur)
            ->delete(route('admin.utilisateurs.destroy', $administrateur));

        // Vérifier
        $response->assertRedirect(route('admin.index'))
            ->assertSessionHas('error', __('interface.cannot_delete_own_account'));
        $this->assertDatabaseCount('Utilisateurs', 1);
        $this->assertDatabaseHas('Utilisateurs', [
            'idUtilisateurs' => $administrateur->idUtilisateurs,
        ]);
    }

    public function test_un_membre_ne_peut_pas_supprimer_un_utilisateur(): void
    {
        // Préparer
        $membre = User::factory()->create([
            'role' => User::ROLE_MEMBER,
        ]);
        $utilisateur = User::factory()->create();

        // Agir
        $response = $this->actingAs($membre)
            ->delete(route('admin.utilisateurs.destroy', $utilisateur));

        // Vérifier
        $response->assertForbidden();
        $this->assertDatabaseCount('Utilisateurs', 2);
        $this->assertDatabaseHas('Utilisateurs', [
            'idUtilisateurs' => $membre->idUtilisateurs,
        ]);
        $this->assertDatabaseHas('Utilisateurs', [
            'idUtilisateurs' => $utilisateur->idUtilisateurs,
        ]);
    }

    public function test_un_invite_est_redirige_vers_la_connexion_sans_supprimer_l_utilisateur(): void
    {
        // Préparer
        $utilisateur = User::factory()->create();

        // Agir
        $response = $this->delete(route('admin.utilisateurs.destroy', $utilisateur));

        // Vérifier
        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('Utilisateurs', 1);
        $this->assertDatabaseHas('Utilisateurs', [
            'idUtilisateurs' => $utilisateur->idUtilisateurs,
        ]);
    }
}
