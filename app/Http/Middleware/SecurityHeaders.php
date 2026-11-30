<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SecurityHeaders
 * ---------------------------------------------------------------------
 * Header keamanan dasar untuk semua respons web (2026-11-30):
 * - X-Frame-Options / nosniff / Referrer-Policy: cegah clickjacking & sniffing.
 * - Permissions-Policy: geolokasi & kamera hanya untuk situs ini (dipakai
 *   absensi), mikrofon dimatikan.
 * - HSTS hanya saat request HTTPS (tidak mengganggu `php artisan serve` lokal).
 * - X-Robots-Tag noindex untuk semua halaman NON-publik (login, app,
 *   dashboard, dst) supaya mesin pencari hanya mengindeks halaman informasi.
 *
 * Sengaja TIDAK memasang Content-Security-Policy: peta absensi memuat tile
 * OpenStreetMap dan halaman memakai script inline; CSP yang salah bisa
 * mematikan absensi yang sedang dipakai operasional.
 * ---------------------------------------------------------------------
 */
class SecurityHeaders
{
    /** Halaman informasi yang boleh diindeks. */
    private const INDEXABLE = ['/', 'tentang-kami', 'layanan', 'karir', 'karir/*', 'kontak'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (! $request->is(...self::INDEXABLE)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}