<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InscriptionCaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_captcha_refuse_empeche_l_inscription(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' =>
                Http::response(['success' => false], 200),
        ]);

        $this->post(route('register.store'), [
            'nom' => 'Compte test',
            'courriel' => 'refus@example.test',
            'courriel_confirmation' => 'refus@example.test',
            'motdepasse' => 'mot-de-passe-test',
            'motdepasse_confirmation' => 'mot-de-passe-test',
            'g-recaptcha-response' => 'jeton-test',
        ])->assertSessionHasErrors('g-recaptcha-response');

        $this->assertDatabaseMissing('Utilisateurs', ['courriel' => 'refus@example.test']);
    }

    public function test_un_captcha_valide_permet_l_inscription(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' =>
                Http::response(['success' => true], 200),
        ]);

        $this->post(route('register.store'), [
            'nom' => 'Compte valide',
            'courriel' => 'valide@example.test',
            'courriel_confirmation' => 'valide@example.test',
            'motdepasse' => 'mot-de-passe-test',
            'motdepasse_confirmation' => 'mot-de-passe-test',
            'g-recaptcha-response' => 'jeton-test',
        ])->assertRedirect(route('recettes.index'));

        $this->assertDatabaseHas('Utilisateurs', ['courriel' => 'valide@example.test']);
    }
}