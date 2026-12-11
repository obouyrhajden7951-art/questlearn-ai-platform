<?php

namespace App\Console\Commands;

use App\Exceptions\RagServiceException;
use App\Models\Cours;
use App\Services\Rag\RagCourseIndexingService;
use Illuminate\Console\Command;
use Throwable;

class IndexRagCourses extends Command
{
    protected $signature = 'questlearn:rag-index {--course= : Synchroniser un seul cours par idCours}';

    protected $description = 'Indexe de manière ciblée les contenus pédagogiques publiés dans le service RAG.';

    public function handle(RagCourseIndexingService $indexingService): int
    {
        $summary = [
            'courses_examined' => 0,
            'indexed' => 0,
            'unchanged' => 0,
            'ignored' => 0,
            'deleted' => 0,
            'indexed_by_type' => [],
            'unchanged_by_type' => [],
            'ignored_by_type' => [],
            'deleted_by_type' => [],
            'ignored_items' => [],
            'errors' => [],
        ];

        $courseOption = $this->option('course');
        if ($courseOption !== null) {
            $courseId = filter_var($courseOption, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($courseId === false) {
                $this->error('L’option --course doit être un idCours entier positif.');
                return self::INVALID;
            }

            $summary['courses_examined']++;
            try {
                $this->mergeCourseResult($summary, $indexingService->syncCourse((int) $courseId));
            } catch (Throwable $exception) {
                $summary['errors'][] = $exception->getMessage();
            }
        } else {
            Cours::query()->orderBy('idCours')->chunkById(50, function ($courses) use ($indexingService, &$summary): void {
                foreach ($courses as $course) {
                    $summary['courses_examined']++;
                    try {
                        $this->mergeCourseResult($summary, $indexingService->syncCourse((int) $course->idCours));
                    } catch (Throwable $exception) {
                        $summary['errors'][] = "Cours {$course->idCours} : {$exception->getMessage()}";
                    }
                }
            }, 'idCours');
        }

        $this->newLine();
        $this->info('Cours examinés : '.$summary['courses_examined']);
        $this->info('Documents indexés : '.$summary['indexed']);
        $this->info('Documents déjà à jour : '.$summary['unchanged']);
        $this->info('Documents ignorés : '.$summary['ignored']);
        $this->info('Documents supprimés de façon ciblée : '.$summary['deleted']);
        foreach (['COURS' => 'Cours', 'CHAPITRE' => 'Chapitres', 'LECON' => 'Leçons', 'RESSOURCE' => 'Ressources', 'TRANSCRIPTION' => 'Transcriptions'] as $type => $label) {
            $this->line("{$label} indexés : ".($summary['indexed_by_type'][$type] ?? 0));
        }
        foreach ($summary['ignored_items'] as $ignoredItem) {
            $this->line('- Ignoré : '.$ignoredItem);
        }
        $this->info('Erreurs : '.count($summary['errors']));

        foreach ($summary['errors'] as $error) {
            $this->line('- '.$error);
        }

        return $summary['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }

    /** @param array<string, mixed> $summary
     *  @param array{indexed: int, unchanged: int, ignored: int, deleted: int, errors: list<string>} $courseResult
     */
    private function mergeCourseResult(array &$summary, array $courseResult): void
    {
        $summary['indexed'] += $courseResult['indexed'];
        $summary['unchanged'] += $courseResult['unchanged'];
        $summary['ignored'] += $courseResult['ignored'];
        $summary['deleted'] += $courseResult['deleted'];
        foreach (['indexed_by_type', 'unchanged_by_type', 'ignored_by_type', 'deleted_by_type'] as $key) {
            foreach ($courseResult[$key] ?? [] as $type => $count) {
                $summary[$key][$type] = ($summary[$key][$type] ?? 0) + $count;
            }
        }
        array_push($summary['ignored_items'], ...($courseResult['ignored_items'] ?? []));
        array_push($summary['errors'], ...$courseResult['errors']);
    }
}

