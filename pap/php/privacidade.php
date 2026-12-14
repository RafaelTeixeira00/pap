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
    <title><?= e(t('Política de Privacidade')) ?> — PowerLift Gym</title>
    <link rel="stylesheet" href="../css/privacidade.css">
</head>
<body>
<main>
    <?= language_selector() ?>
    <p class="eyebrow"><?= e($settings['gym_name']) ?></p>
    <h1><?= e(t('Política de Privacidade')) ?></h1>

    <h2><?= e(t('Responsável pelo tratamento')) ?></h2>
    <p><?= e($settings['gym_name']) ?> — <a href="mailto:<?= e($settings['contact_email']) ?>"><?= e($settings['contact_email']) ?></a></p>

    <h2><?= e(t('Dados recolhidos')) ?></h2>
    <p><?= e(t('Recolhemos nome, email e palavra-passe para contas, e nome, email, telefone, plano ou aula, data e hora nos pedidos de marcação.')) ?></p>

    <h2><?= e(t('Como usamos os dados')) ?></h2>
    <p><?= e(t('Os dados são usados para gerir a tua conta e responder a pedidos de marcação.')) ?></p>

    <h2><?= e(t('Armazenamento e acesso')) ?></h2>
    <p><?= e(t('Os dados são guardados na base de dados do ginásio e são acessíveis apenas a administradores autorizados.')) ?></p>
    <p><?= e(t('A palavra-passe é guardada protegida por hash e nunca em texto simples.')) ?></p>

    <h2><?= e(t('Os teus direitos')) ?></h2>
    <p><?= e(t('Para pedir acesso, correção ou remoção dos teus dados, contacta-nos por email.')) ?></p>

    <p class="draft-note"><?= e(t('Esta página é informativa e deve ser revista com os dados legais e prazos de conservação aplicáveis ao ginásio.')) ?></p>
    <a class="back" href="index.php"><?= e(t('← Voltar à página inicial')) ?></a>
</main>
</body>
</html>
