<?php

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/navigation.php';
?>
<main id="main-content" class="container section-sm">
    <h1>Administration</h1>
    <dl class="card p-4">
        <dt>Environnement</dt>
        <dd><?= IS_PROD ? 'Production' : 'Développement' ?></dd>
        <dt>Serveur SMTP</dt>
        <dd><?= MAIL_HOST ? 'Configuré' : 'Non configuré' ?></dd>
    </dl>
    <a href="<?= APP_URL ?>/ready">Vérifier la connexion à la base de données</a>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
