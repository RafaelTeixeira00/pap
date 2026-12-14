<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'idioma.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'gym.php';
start_app_session();
$admin = require_admin();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$connection = app_database();
$pendingBookings = (int) $connection->query(
    "SELECT COUNT(*) FROM bookings WHERE status = 'pending'"
)->fetchColumn();
$activeClients = (int) $connection->query(
    'SELECT COUNT(*) FROM client_accounts WHERE is_active = 1 AND is_admin = 0'
)->fetchColumn();
$upcomingBookings = (int) $connection->query(
    "SELECT COUNT(*) FROM bookings WHERE booking_date >= CURRENT_DATE AND status <> 'cancelled'"
)->fetchColumn();
$settings = app_gym_settings();
?>
<!doctype html>
<html lang="<?= e(app_language_tag()) ?>">
<head>
    <script src="../js/site-navigation.js"></script>
    <meta charset="utf-8">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('Painel de administração')) ?> — PowerLift Gym</title>
    <script src="../js/login-notification.js" defer></script>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
<main>
    <header>
        <div>
            <p class="eyebrow"><?= e(t('Administração')) ?></p>
            <h1><?= e(t('Olá, ')) ?><?= e($admin['name']) ?></h1>
            <p class="muted"><?= e($settings['gym_name']) ?></p>
        </div>
        <form method="post" action="logout.php">
            <input type="hidden" name="auth_csrf_token" value="<?= e(app_csrf_token()) ?>">
            <button class="button" type="submit"><?= e(t('Terminar sessão')) ?></button>
        </form>
    </header>
    <section class="grid" aria-label="<?= e(t('Resumo')) ?>">
        <article class="card"><strong><?= e($pendingBookings) ?></strong><span><?= e(t('Pedidos pendentes')) ?></span></article>
        <article class="card"><strong><?= e($upcomingBookings) ?></strong><span><?= e(t('Marcações futuras')) ?></span></article>
        <article class="card"><strong><?= e($activeClients) ?></strong><span><?= e(t('Clientes ativos')) ?></span></article>
    </section>
    <section class="panel">
        <h2><?= e(t('Gestão do ginásio')) ?></h2>
        <nav class="links" aria-label="<?= e(t('Gestão do ginásio')) ?>">
            <a class="link" href="admin-pedidos.php"><?= e(t('Gerir marcações')) ?></a>
            <a class="link" href="admin-clientes.php"><?= e(t('Gerir clientes')) ?></a>
            <a class="link" href="admin-config.php"><?= e(t('Contactos e preços')) ?></a>
            <a class="link" href="contactos.php"><?= e(t('Ver página de contactos')) ?></a>
            <a class="link" href="privacidade.php"><?= e(t('Ver política de privacidade')) ?></a>
        </nav>
    </section>
</main>
</body>
</html>
