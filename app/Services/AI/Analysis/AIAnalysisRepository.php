<?php

namespace App\Services\AI\Analysis;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class AIAnalysisRepository
{
    protected string $storagePath;

    public function __construct()
    {
        $this->storagePath = storage_path('app/ai_analyses');
        if (!File::exists($this->storagePath)) {
            File::makeDirectory($this->storagePath, 0755, true);
        }
    }

    protected function getFilePath(): string
    {
        return $this->storagePath . '/analyses_history.json';
    }

    /**
     * Charger toutes les analyses depuis le stockage persistant.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $path = $this->getFilePath();
        if (!File::exists($path)) {
            return [];
        }

        $content = File::get($path);
        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Enregistrer une nouvelle analyse pédagogique.
     *
     * @param array<string, mixed> $analysisData
     * @return array<string, mixed>
     */
    public function save(array $analysisData): array
    {
        $analyses = $this->all();
        $id = count($analyses) > 0 ? max(array_column($analyses, 'id') ?: [0]) + 1 : 1;

        $record = array_merge([
            'id' => $id,
            'created_at' => now()->toIso8601String(),
        ], $analysisData);

        // Insérer au début pour ordre antéchronologique
        array_unshift($analyses, $record);

        File::put($this->getFilePath(), json_encode($analyses, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $record;
    }

    /**
     * Trouver une analyse par son identifiant.
     */
    public function find(int $id): ?array
    {
        foreach ($this->all() as $analysis) {
            if (($analysis['id'] ?? null) === $id) {
                return $analysis;
            }
        }
        return null;
    }

    /**
     * Obtenir l'historique des analyses pour un étudiant donné.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByStudentId(int $studentId): array
    {
        return array_values(array_filter($this->all(), function ($item) use ($studentId) {
            return ($item['student_id'] ?? null) === $studentId;
        }));
    }

    /**
     * Obtenir la dernière analyse d'un étudiant.
     */
    public function getLatestForStudent(int $studentId): ?array
    {
        $history = $this->findByStudentId($studentId);
        return $history[0] ?? null;
    }

    /**
     * Obtenir les statistiques globales d'analyse.
     *
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        $all = $this->all();
        $totalAnalyses = count($all);
        $uniqueStudents = count(array_unique(array_filter(array_column($all, 'student_id'))));

        $studentsNeedingAttention = 0;
        foreach ($all as $analysis) {
            $level = $analysis['analysis']['performance_level'] ?? '';
            if (in_array($level, ['EN_DIFFICULTE', 'CRITIQUE'], true)) {
                $studentsNeedingAttention++;
            }
        }

        $recent = array_slice($all, 0, 5);

        return [
            'total_analyses' => $totalAnalyses,
            'students_analyzed' => $uniqueStudents,
            'students_needing_attention' => $studentsNeedingAttention,
            'latest_analyses' => $recent,
        ];
    }
}
