<?php

namespace Tests\Unit;

use App\Models\Ressource;
use App\Services\Rag\RagResourceTextExtractor;
use App\Services\RessourceStorage;
use App\Services\RessourceService;
use App\Support\ResourceStorageDisk;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class RessourceStorageTest extends TestCase
{
    private string $temporaryStorageRoot;

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $this->temporaryStorageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'questlearn-phase2-'.getmypid().'-'.bin2hex(random_bytes(5));
        $app->useStoragePath($this->temporaryStorageRoot);
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('e2e');
        config(['pedagogie.ressources.storage_path' => 'ressources_pedagogiques']);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (isset($this->temporaryStorageRoot)) {
            (new Filesystem)->deleteDirectory($this->temporaryStorageRoot);
        }
    }

    public function test_disk_selector_keeps_normal_local_and_requires_explicit_e2e_mode(): void
    {
        $this->assertSame('local', config('filesystems.default'));
        $this->assertSame('local', ResourceStorageDisk::select('testing', 'false'));
        $this->assertSame('local', ResourceStorageDisk::select('e2e', 'false'));
        $this->assertSame('e2e', ResourceStorageDisk::select('e2e', 'true'));
        $this->assertSame('local', ResourceStorageDisk::select('local', 'false', 'e2e'));
        $this->assertSame('public', ResourceStorageDisk::select('local', 'true', 'public'));
        ResourceStorageDisk::assertEffectiveSelection('local', 'testing', 'false');
        ResourceStorageDisk::assertEffectiveSelection('e2e', 'e2e', 'true');
        $this->expectException(\RuntimeException::class);
        ResourceStorageDisk::assertEffectiveSelection('local', 'e2e', 'true');
    }

    public function test_upload_and_download_use_the_configured_e2e_disk(): void
    {
        config(['filesystems.default' => 'e2e']);
        $path = app(RessourceStorage::class)->store(
            UploadedFile::fake()->createWithContent('lesson.txt', 'Contenu pédagogique E2E'),
            'ressources_pedagogiques',
        );

        $this->assertIsString($path);
        Storage::disk('e2e')->assertExists($path);
        Storage::disk('local')->assertMissing($path);

        $resource = new Ressource(['cheminFichier' => $path, 'titreRessource' => 'Leçon E2E']);
        $response = app(RessourceService::class)->downloadFile($resource);

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame(Storage::disk('e2e')->path($path), $response->getFile()->getPathname());
    }

    public function test_rag_extraction_reads_from_the_configured_e2e_disk(): void
    {
        config(['filesystems.default' => 'e2e']);
        $path = 'ressources_pedagogiques/lesson.txt';
        Storage::disk('e2e')->put($path, 'Texte pédagogique isolé.');
        $resource = new Ressource(['cheminFichier' => $path]);

        $result = app(RagResourceTextExtractor::class)->extract($resource);

        $this->assertSame('Texte pédagogique isolé.', $result['text']);
        $this->assertNull($result['reason']);
    }

    public function test_delete_uses_selected_disk_and_never_crosses_between_local_and_e2e(): void
    {
        $path = 'ressources_pedagogiques/shared.txt';
        Storage::disk('local')->put($path, 'Normal');
        Storage::disk('e2e')->put($path, 'E2E');
        $storage = app(RessourceStorage::class);

        config(['filesystems.default' => 'e2e']);
        $storage->delete($path);
        Storage::disk('e2e')->assertMissing($path);
        Storage::disk('local')->assertExists($path);

        Storage::disk('e2e')->put($path, 'E2E');
        config(['filesystems.default' => 'local']);
        $storage->delete($path);
        Storage::disk('local')->assertMissing($path);
        Storage::disk('e2e')->assertExists($path);
    }
}
