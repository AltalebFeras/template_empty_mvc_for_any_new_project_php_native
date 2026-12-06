<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Config;
use App\Services\ConfigRouter;

/**
 * Security Headers Middleware
 *
 * Sets defense-in-depth HTTP response headers on every request.
 * These headers instruct browsers to enforce security policies that
 * mitigate XSS, clickjacking, MIME sniffing, and other client-side attacks.
 */
final class SecurityHeaders
{
    /**
     * Sends all security headers. Call early in the request lifecycle.
     */
    public static function send(): void
    {
        // Prevent MIME-type sniffing (mitigates XSS via type confusion).
        header('X-Content-Type-Options: nosniff');

        // Clickjacking protection — blocks this site from being framed.
        header('X-Frame-Options: SAMEORIGIN');

        // Control Referer header leakage.
        header('Referrer-Policy: strict-origin-when-cross-origin');

        // Disable unused browser features.
        header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=()');

        // Prevent browser from caching dynamic HTML / response pages
        header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Remove PHP version fingerprint.
        header_remove('X-Powered-By');

        // --- HSTS (production only, requires HTTPS) ---
        if (Config::isProduction()) {
            // 1 year + subdomains + preload-ready
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
        }

        // --- Content Security Policy ---
        // No inline scripts/styles and no wildcard hosts. Add origins here only when a feature needs them.
        $cspDirectives = [
            "default-src 'self'",
            "script-src 'self' https://challenges.cloudflare.com",
            "style-src 'self' https://cdn.jsdelivr.net",
            "img-src 'self' data: blob:",
            "font-src 'self' https://cdn.jsdelivr.net data:",
            "connect-src 'self' https://challenges.cloudflare.com",
            "frame-src 'self' https://challenges.cloudflare.com",
            "child-src 'self' https://challenges.cloudflare.com",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ];

        // Only upgrade insecure requests if the request is served over HTTPS
        if (ConfigRouter::isHttps()) {
            $cspDirectives[] = 'upgrade-insecure-requests';
        }

        header('Content-Security-Policy: ' . implode('; ', $cspDirectives));

        // --- Cross-Origin policies ---
        // COOP requires a trustworthy origin (HTTPS or localhost)
        if (ConfigRouter::isHttps()) {
            header('Cross-Origin-Opener-Policy: same-origin');
        }
        header('Cross-Origin-Resource-Policy: same-origin');
    }
}
