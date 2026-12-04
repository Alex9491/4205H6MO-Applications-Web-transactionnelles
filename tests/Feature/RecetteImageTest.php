<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Recette;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecetteImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_recette_peut_recevoir_une_image(): void
    {
        $uploadsDisk = config('filesystems.uploads');
        Storage::fake($uploadsDisk);
        $user = User::factory()->create();
        $categorie = Categorie::factory()->create();

        $this->actingAs($user)->post(route('recettes.store'), [
            'nom' => 'Recette illustrée',
            'description' => 'Un contenu valide.',
            'idcategorie' => $categorie->idcategorie,
            'image' => UploadedFile::fake()->image('photo.png'),
        ])->assertRedirect();

        $recette = Recette::firstOrFail();
        $this->assertDatabaseHas('Recettes', ['idrecette' => $recette->idrecette]);
        Storage::disk($uploadsDisk)->assertExists($recette->image_path);
    }
}
