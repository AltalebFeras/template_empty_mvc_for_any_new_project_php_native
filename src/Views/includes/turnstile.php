<?php
/**
 * Cloudflare Turnstile CAPTCHA Widget.
 *
 * Include in any form that needs bot protection:
 *   <?php include __DIR__ . '/../includes/turnstile.php'; ?>
 *
 * The Turnstile JS is loaded lazily — only when the user first interacts
 * with any form field. The response token is submitted as 'cf-turnstile-response'.
 * Verify it server-side using App\Services\Turnstile::verify().
 */

$turnstileSiteKey = \App\Services\Config::get('TURNSTILE_SITE_KEY', '');
?>

<?php if ($turnstileSiteKey !== ''): ?>
    <div class="cf-turnstile-wrapper">
        <div class="cf-turnstile"
             data-sitekey="<?= htmlspecialchars($turnstileSiteKey, ENT_QUOTES, 'UTF-8') ?>"
             data-theme="auto"
             data-size="normal">
        </div>
    </div>
    <script src="<?= asset_url('assets/js/turnstile.js') ?>" defer></script>
<?php endif; ?>
