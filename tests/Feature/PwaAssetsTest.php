<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PwaAssetsTest extends TestCase
{
    public function test_manifest_files_exist_and_are_valid_json(): void
    {
        $manifestPath = public_path('manifest.json');
        $assetsManifestPath = public_path('assets/manifest.json');

        $this->assertTrue(File::exists($manifestPath), 'public/manifest.json harus ada');
        $this->assertTrue(File::exists($assetsManifestPath), 'public/assets/manifest.json harus ada');

        $data = json_decode(File::get($manifestPath), true);
        $this->assertIsArray($data);
        $this->assertEquals('E-Presensi GPS & Selfie', $data['name']);
        $this->assertEquals('E-Presensi', $data['short_name']);
        $this->assertEquals('/', $data['start_url']);
        $this->assertEquals('standalone', $data['display']);
        $this->assertNotEmpty($data['icons']);
    }

    public function test_service_worker_files_exist_and_protect_sensitive_routes(): void
    {
        $swPath = public_path('sw.js');
        $serviceWorkerPath = public_path('service-worker.js');

        $this->assertTrue(File::exists($swPath), 'public/sw.js harus ada');
        $this->assertTrue(File::exists($serviceWorkerPath), 'public/service-worker.js harus ada');

        $content = File::get($swPath);
        // Memastikan sensitive path dilarang di-cache offline
        $this->assertStringContainsString('/presensi', $content);
        $this->assertStringContainsString('/dashboard', $content);
        $this->assertStringContainsString('/storage/uploads', $content);
        $this->assertStringContainsString('/storage', $content);
        $this->assertStringContainsString('/offline.html', $content);

        $swContent2 = File::get($serviceWorkerPath);
        $this->assertStringContainsString('/presensi', $swContent2);
        $this->assertStringContainsString('/storage/uploads', $swContent2);

        $baseJs = File::get(public_path('assets/js/base.js'));
        $this->assertStringContainsString("navigator.serviceWorker.register('/sw.js')", $baseJs);
    }

    public function test_offline_page_exists_and_contains_clear_notice(): void
    {
        $offlinePath = public_path('offline.html');
        $this->assertTrue(File::exists($offlinePath), 'public/offline.html harus ada');

        $content = File::get($offlinePath);
        $this->assertStringContainsString('Koneksi Terputus', $content);
        $this->assertStringContainsString('memerlukan koneksi internet aktif', $content);
        $this->assertStringContainsString('tidak dapat dilakukan secara offline', $content);
    }

    public function test_pwa_icons_exist_for_all_declared_resolutions(): void
    {
        $resolutions = ['72x72', '96x96', '128x128', '144x144', '152x152', '192x192', '384x384', '512x512'];
        foreach ($resolutions as $res) {
            $this->assertTrue(
                File::exists(public_path("assets/img/icon/{$res}.png")),
                "Icon {$res}.png harus tersedia di public/assets/img/icon"
            );
        }
    }
}
