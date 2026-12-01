<?php

namespace Tests\Feature\System;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Ikon antarmuka memakai SVG inline (<x-icon>), bukan karakter simbol Unicode.
 * Banyak HP Android tidak punya glyph untuk simbol seperti ⏻ ✉ ⌂ ◷, sehingga tampil
 * sebagai kotak kosong atau terlalu kecil. Tes ini menjaga agar simbol itu tidak kembali.
 */
class MobileIconsTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** Simbol yang tidak boleh dipakai sebagai ikon di view. */
    private const FORBIDDEN_GLYPHS = [
        '✕',
        '✉',
        '⏻',
        '⌂',
        '◷',
        '◎',
        '☰',
        '☷',
        '▦',
        '≡',
        '✦',
        '◫',
        '◉',
        '⌘',
        '♪',
        '⟳',
        '⚿',
        '▤',
        '⇅',
        '⏱',
        '⌛',
    ];

    public function test_no_view_uses_unicode_symbols_as_icons(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $source = preg_replace('/\{\{--.*?--\}\}/s', '', $file->getContents());

            foreach (self::FORBIDDEN_GLYPHS as $glyph) {
                if (str_contains($source, $glyph)) {
                    $offenders[] = $file->getRelativePathname() . " memakai {$glyph}";
                }
            }
        }

        $this->assertSame([], $offenders, "Pakai <x-icon name=\"...\" /> sebagai ganti simbol:\n" . implode("\n", $offenders));
    }

    public function test_icon_component_renders_an_accessible_svg_and_ignores_unknown_names(): void
    {
        $svg = view('components.icon', ['name' => 'home', 'attributes' => new \Illuminate\View\ComponentAttributeBag(['class' => 'h-6 w-6'])])->render();

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('aria-hidden="true"', $svg);
        $this->assertStringContainsString('stroke="currentColor"', $svg);
        $this->assertStringContainsString('h-6 w-6', $svg);

        $empty = view('components.icon', ['name' => 'tidak-ada', 'attributes' => new \Illuminate\View\ComponentAttributeBag([])])->render();
        $this->assertStringContainsString('<svg', $empty);
        $this->assertStringNotContainsString('<path', $empty);
    }

    public function test_every_icon_name_used_in_views_exists_in_the_component(): void
    {
        $component = File::get(resource_path('views/components/icon.blade.php'));
        preg_match_all("/^\s+'([a-z-]+)' =>/m", $component, $defined);

        $missing = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/<x-icon\s+name="([a-z-]+)"/', $file->getContents(), $used);

            foreach ($used[1] as $name) {
                if (! in_array($name, $defined[1], true)) {
                    $missing[] = $file->getRelativePathname() . " → {$name}";
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_app_mode_header_and_bottom_nav_render_svg_icons(): void
    {
        $company = $this->company();

        $html = $this->actingAs($company['owner'])->get(route('employee.home'))->assertOk()->getContent();

        $this->assertGreaterThanOrEqual(8, substr_count($html, 'viewBox="0 0 24 24"'));
        $this->assertStringContainsString('bottom-nav-wsm', $html);

        foreach (['⏻', '✉', '⌂', '◷'] as $glyph) {
            $this->assertStringNotContainsString($glyph, $html);
        }
    }

    public function test_dashboard_sidebar_renders_svg_icons(): void
    {
        $html = $this->actingAs($this->company()['owner'])->get(route('dashboard.index'))->assertOk()->getContent();

        $this->assertGreaterThanOrEqual(5, substr_count($html, 'viewBox="0 0 24 24"'));
    }
}