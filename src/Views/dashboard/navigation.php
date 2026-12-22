<?php
use App\Services\Authorization;

?>
<nav class="container d-flex gap-4 py-3" aria-label="Tableau de bord">
    <a href="<?= APP_URL ?>/dashboard">Tableau de bord</a>
    <?php if (Authorization::hasAnyRole(['admin'])): ?>
        <a href="<?= APP_URL ?>/dashboard/admin">Administration</a>
    <?php endif; ?>
</nav>
