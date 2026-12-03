<?php

namespace Tests\Feature\System;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Favicon, ikon aplikasi, dan gambar Open Graph (public/aset): file ada dan berukuran benar,
 * tag head terpasang di setiap layout, dan deploy ikut mengirim folder aset ke hosting.
 */
class BrandAssetsTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    public function test_brand_files_exist_with_the_expected_dimensions(): void
    {
        $expected = [
            'aset/favicon-16.png' => [16, 16],
            'aset/favicon-32.png' => [32, 32],
            'aset/favicon-48.png' => [48, 48],
            'aset/apple-touch-icon.png' => [180, 180],
            'aset/icon-192.png' => [192, 192],
            'aset/icon-512.png' => [512, 512],
            'aset/icon-maskable-512.png' => [512, 512],
            'aset/og-wsm-office.jpg' => [1200, 630],
            'aset/og-wsm-public.jpg' => [1200, 630],
        ];

        foreach ($expected as $file => [$width, $height]) {
            $path = public_path($file);
            $this->assertFileExists($path, $file);
            $size = getimagesize($path);
            $this->assertSame([$width, $height], [$size[0], $size[1]], $file);
        }

        $this->assertFileExists(public_path('aset/favicon.svg'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')), 'favicon.ico tidak boleh kosong');
        foreach (['aset/og-wsm-office.jpg', 'aset/og-wsm-public.jpg'] as $og) {
            $this->assertLessThan(300 * 1024, filesize(public_path($og)), "$og terlalu besar untuk pratinjau chat");
        }
    }

    public function test_web_manifest_is_valid_and_points_to_existing_icons(): void
    {
        $manifest = json_decode(file_get_contents(public_path('aset/site.webmanifest')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('WSM Office System', $manifest['name']);
        $this->assertNotEmpty($manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_public_pages_and_login_carry_favicon_and_open_graph_tags(): void
    {
        // Halaman publik memakai gambar OG publik; login (tujuan /dashboard) memakai gambar sistem internal.
        foreach (['/' => 'og-wsm-public.jpg', '/tentang-kami' => 'og-wsm-public.jpg', '/login' => 'og-wsm-office.jpg'] as $url => $ogFile) {
            $this->get($url)->assertOk()
                ->assertSee('rel="icon"', false)
                ->assertSee('aset/favicon.svg', false)
                ->assertSee('rel="apple-touch-icon"', false)
                ->assertSee('rel="manifest"', false)
                ->assertSee('property="og:image" content="' . asset('aset/' . $ogFile) . '"', false)
                ->assertSee('property="og:image:width" content="1200"', false)
                ->assertSee('name="twitter:card" content="summary_large_image"', false);
        }
    }

    public function test_open_graph_title_follows_the_page_title(): void
    {
        $this->get('/tentang-kami')->assertOk()
            ->assertSee('property="og:title" content="Tentang Kami — Whisnu Santika Musik"', false);
    }

    public function test_internal_layouts_have_favicons(): void
    {
        $company = $this->company();

        $this->actingAs($company['owner'])->get(route('owner.dashboard'))->assertOk()->assertSee('aset/favicon-32.png', false);
        $this->actingAs($company['aldora'])->get(route('employee.home'))->assertOk()->assertSee('aset/favicon-32.png', false);
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('aset/favicon-32.png', false);
    }

    public function test_deploy_workflow_ships_the_public_asset_folder(): void
    {
        $workflow = file_get_contents(base_path('.github/workflows/deploy.yml'));

        $this->assertStringContainsString('aset favicon.ico', $workflow);
    }
}