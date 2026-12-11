<?php

namespace Tests\Support;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Utilisateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

trait CreatesPhase4Fixtures
{
    protected function phase4User(array $attributes = []): Utilisateur
    {
        return Utilisateur::create(array_replace([
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Phase4',
            'email' => 'phase4-' . Str::uuid() . '@questlearn.ai',
            'motDePasse' => 'Secret12345',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ], $attributes));
    }

    protected function phase4Course(array $attributes = []): Cours
    {
        if (! array_key_exists('idUtilisateurCreateur', $attributes)) {
            $attributes['idUtilisateurCreateur'] = $this->phase4User([
                'role' => Utilisateur::ROLE_ADMIN,
            ])->idUtilisateur;
        }

        return Cours::create(array_replace([
            'titreCours' => 'Cours ' . Str::uuid(),
            'statutCours' => Cours::STATUT_BROUILLON,
        ], $attributes));
    }

    protected function phase4Chapter(array $attributes = []): Chapitre
    {
        if (! array_key_exists('idCours', $attributes)) {
            $attributes['idCours'] = $this->phase4Course()->idCours;
        }

        return Chapitre::create(array_replace([
            'titreChapitre' => 'Chapitre ' . Str::uuid(),
            'ordreChapitre' => 1,
        ], $attributes));
    }

    protected function phase4PngUpload(string $name): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jWlsAAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent($name, $png);
    }
}
