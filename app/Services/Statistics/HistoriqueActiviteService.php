<?php

namespace App\Services\Statistics;

use App\Models\HistoriqueActivite;

/**
 * Service centralisé d'enregistrement des activités (Phase 10).
 *
 * Chaque méthode publique représente un événement métier et garantit
 * qu'aucune donnée sensible (mot de passe, token) n'est stockée.
 */
class HistoriqueActiviteService
{
    /**
     * Méthode générique interne d'enregistrement.
     */
    private function enregistrer(
        string $type,
        string $description,
        ?int $idEtudiant = null,
        ?int $idAdministrateur = null,
        ?int $idTentative = null,
        ?int $idSalle = null,
        array $donnees = []
    ): HistoriqueActivite {
        return HistoriqueActivite::create([
            'typeActivite' => $type,
            'descriptionActivite' => $description,
            'dateActivite' => now(),
            'idEtudiant' => $idEtudiant,
            'idAdministrateur' => $idAdministrateur,
            'idTentative' => $idTentative,
            'idSalle' => $idSalle,
            'donneesComplementaires' => empty($donnees) ? null : $donnees,
        ]);
    }

    /**
     * Connexion d'un étudiant.
     */
    public function connexionEtudiant(int $idEtudiant, ?string $email = null): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_CONNEXION,
            "Connexion de l'étudiant #{$idEtudiant}",
            idEtudiant: $idEtudiant,
            donnees: $email !== null ? ['email' => $email] : []
        );
    }

    /**
     * Lecture d'une leçon par un étudiant.
     */
    public function lectureLecon(int $idEtudiant, int $idLecon, string $titreLecon): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_LECTURE_LECON,
            "Lecture de la leçon : {$titreLecon}",
            idEtudiant: $idEtudiant,
            donnees: ['idLecon' => $idLecon, 'titreLecon' => $titreLecon]
        );
    }

    /**
     * Début d'un défi (tentative démarrée).
     */
    public function debutDefi(int $idEtudiant, int $idTentative, int $idDefi, ?int $idSalle = null): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_DEBUT_DEFI,
            "Début du défi #{$idDefi}",
            idEtudiant: $idEtudiant,
            idTentative: $idTentative,
            idSalle: $idSalle,
            donnees: ['idDefi' => $idDefi]
        );
    }

    /**
     * Fin d'une tentative de défi (réussie ou échouée).
     */
    public function finDefi(int $idEtudiant, int $idTentative, int $idDefi, string $statut, float $score, ?int $idSalle = null): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_FIN_DEFI,
            "Tentative terminée sur le défi #{$idDefi} — {$statut}",
            idEtudiant: $idEtudiant,
            idTentative: $idTentative,
            idSalle: $idSalle,
            donnees: ['idDefi' => $idDefi, 'statut' => $statut, 'score' => $score]
        );
    }

    /**
     * Utilisation d'un indice.
     */
    public function utilisationIndice(int $idEtudiant, int $idTentative, int $idIndice, ?int $idSalle = null): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_INDICE,
            "Utilisation de l'indice #{$idIndice}",
            idEtudiant: $idEtudiant,
            idTentative: $idTentative,
            idSalle: $idSalle,
            donnees: ['idIndice' => $idIndice]
        );
    }

    /**
     * Passage/déblocage d'une salle.
     */
    public function passageSalle(int $idEtudiant, int $idSalle, string $nomSalle, string $statut): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_PASSAGE_SALLE,
            "Salle {$nomSalle} — statut : {$statut}",
            idEtudiant: $idEtudiant,
            idSalle: $idSalle,
            donnees: ['nomSalle' => $nomSalle, 'statut' => $statut]
        );
    }

    /**
     * Message envoyé au chatbot IA ou au compagnon.
     */
    public function messageChatIA(int $idEtudiant, string $typeConversation, int $idConversation): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_CHAT_IA,
            "Message envoyé au {$typeConversation} (conversation #{$idConversation})",
            idEtudiant: $idEtudiant,
            donnees: ['typeConversation' => $typeConversation, 'idConversation' => $idConversation]
        );
    }

    /**
     * Décision administrative suite à une notification.
     */
    public function decisionAdmin(int $idAdministrateur, int $idNotification, string $typeDecision, ?int $idEtudiantConcerne = null): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_DECISION_ADMIN,
            "Décision admin : {$typeDecision} sur notification #{$idNotification}",
            idEtudiant: $idEtudiantConcerne,
            idAdministrateur: $idAdministrateur,
            donnees: ['idNotification' => $idNotification, 'typeDecision' => $typeDecision]
        );
    }

    /**
     * Passage du test de positionnement initial.
     */
    /**
     * Validation admin d'un diagnostic de positionnement (score jamais modifié ici).
     */
    public function validationDiagnostic(int $idAdministrateur, int $idEtudiant, int $idTest, string $statut): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_VALIDATION_DIAGNOSTIC,
            "Diagnostic du test #{$idTest} marqué {$statut}",
            idEtudiant: $idEtudiant,
            idAdministrateur: $idAdministrateur,
            donnees: ['idTest' => $idTest, 'statutValidation' => $statut]
        );
    }

    public function testPositionnement(int $idEtudiant, int $idTest, string $niveauEstime, float $score): void
    {
        $this->enregistrer(
            HistoriqueActivite::TYPE_TEST_POSITIONNEMENT,
            "Test de positionnement #{$idTest} passé — niveau : {$niveauEstime}",
            idEtudiant: $idEtudiant,
            donnees: ['idTest' => $idTest, 'niveauEstime' => $niveauEstime, 'score' => $score]
        );
    }
}
