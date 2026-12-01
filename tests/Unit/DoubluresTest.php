<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

interface EnvoiAlerte
{
    public function envoyer(string $message): bool;
}

class AlerteRecette
{
    public function __construct(private EnvoiAlerte $envoi) {}

    public function avertir(string $nom): bool
    {
        return $this->envoi->envoyer("Recette : $nom");
    }
}

class DoubluresTest extends TestCase
{
    public function test_stub_fournit_une_reponse_prevue(): void
    {
        $envoi = $this->createStub(EnvoiAlerte::class);
        $envoi->method('envoyer')->willReturn(true);

        $this->assertTrue((new AlerteRecette($envoi))->avertir('Essai'));
    }

    public function test_mock_verifie_l_appel_attendu(): void
    {
        $envoi = $this->createMock(EnvoiAlerte::class);
        $envoi->expects($this->once())
            ->method('envoyer')
            ->with('Recette : Essai')
            ->willReturn(true);

        $this->assertTrue((new AlerteRecette($envoi))->avertir('Essai'));
    }
}