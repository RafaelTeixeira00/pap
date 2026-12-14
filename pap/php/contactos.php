<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'idioma.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'gym.php';
start_app_session();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$settings = app_gym_settings(true);
?>
<!doctype html>
<html lang="<?= e(app_language_tag()) ?>">
<head>
    <script src="../js/site-navigation.js"></script>
    <meta charset="utf-8">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <title><?= e(t('Contactos')) ?> — PowerLift Gym</title>
    <link rel="stylesheet" href="../css/contactos.css">
</head>
<body>
<main>
    <?= language_selector() ?>
    <p class="eyebrow"><?= e($settings['gym_name']) ?></p>
    <h1><?= e(t('Contacta o ginásio')) ?></h1>
    <div class="contact">
        <strong><?= e(t('Email de contacto')) ?></strong>
        <a href="mailto:<?= e($settings['contact_email']) ?>"><?= e($settings['contact_email']) ?></a>
    </div>
    <div class="contact">
        <strong><?= e(t('Telefone')) ?></strong>
        <?php if ($settings['contact_phone'] !== ''): ?>
            <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $settings['contact_phone'])) ?>"><?= e($settings['contact_phone']) ?></a>
        <?php else: ?>
            <?= e(t('Por definir')) ?>
        <?php endif; ?>
    </div>
    <div class="contact">
        <strong><?= e(t('Morada')) ?></strong>
        <?= $settings['contact_address'] !== '' ? nl2br(e($settings['contact_address'])) : e(t('Por definir')) ?>
    </div>
    <a class="back" href="index.php"><?= e(t('← Voltar à página inicial')) ?></a>
</main>
</body>
</html>
