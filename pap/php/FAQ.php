<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'idioma.php';
start_app_session();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$faqs = [
    [
        'question' => t('Como posso pedir uma sessão experimental?'),
        'answer' => t('Preenche o formulário de marcação na página inicial com os teus dados e horário pretendido. A equipa confirma a disponibilidade.'),
    ],
    [
        'question' => t('O pedido de marcação fica confirmado imediatamente?'),
        'answer' => t('O envio confirma apenas a receção do pedido; a disponibilidade será confirmada pela equipa.'),
    ],
    [
        'question' => t('Qual é o horário do ginásio?'),
        'answer' => t('Segunda a sexta: 07:00 - 22:00. Sábado: 09:00 - 18:00. Domingo: 09:00 - 13:00.'),
    ],
    [
        'question' => t('Que planos estão disponíveis?'),
        'answer' => t('Estão disponíveis os planos Base, Power e Personal Training. Consulta a secção Planos para veres o que inclui cada um.'),
    ],
    [
        'question' => t('Onde posso consultar os preços?'),
        'answer' => t('Os preços atuais aparecem na secção Planos. Se um preço não estiver indicado, contacta a receção para mais informação.'),
    ],
    [
        'question' => t('Preciso de uma conta para pedir uma marcação?'),
        'answer' => t('Não. Podes enviar um pedido através do formulário da página inicial sem iniciar sessão. Para consultar ou cancelar marcações na área de cliente, estas têm de estar associadas à tua conta.'),
    ],
    [
        'question' => t('Como posso cancelar uma marcação?'),
        'answer' => t('Inicia sessão, abre a área de cliente e seleciona Cancelar marcação numa marcação futura. As marcações passadas não podem ser canceladas.'),
    ],
    [
        'question' => t('Como crio uma conta de cliente?'),
        'answer' => t('Acede a SignIn.php e escolhe Criar conta. Depois do registo, a sessão é iniciada automaticamente.'),
    ],
    [
        'question' => t('Como posso contactar o ginásio?'),
        'answer' => t('Consulta a página Contactos para veres o email, telefone e morada disponíveis.'),
    ],
];
?>
<!doctype html>
<html lang="<?= e(app_language_tag()) ?>">
<head>
    <script src="../js/site-navigation.js"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title><?= e(t('FAQ')) ?> — PowerLift Gym</title>
    <link rel="stylesheet" href="../css/faq.css">
</head>
<body>
<main>
    <header class="page-header">
        <a href="index.php" aria-label="<?= e(t('PowerLift Gym, início')) ?>">
            <?php include __DIR__ . DIRECTORY_SEPARATOR . 'Icon.php'; ?>
        </a>
        <?= language_selector() ?>
    </header>
    <p class="eyebrow">PowerLift Gym</p>
    <h1><?= e(t('FAQ')) ?></h1>
    <p class="intro"><?= e(t('Encontra respostas às dúvidas mais comuns sobre planos, marcações e contas.')) ?></p>
    <section aria-label="<?= e(t('FAQ')) ?>">
        <?php foreach ($faqs as $faq): ?>
            <article class="faq-item">
                <h2><?= e($faq['question']) ?></h2>
                <p><?= e($faq['answer']) ?></p>
            </article>
        <?php endforeach; ?>
    </section>
    <nav class="page-links" aria-label="<?= e(t('Navegação principal')) ?>">
        <a href="index.php#marcar"><?= e(t('Pedir marcação')) ?></a>
        <a href="SignIn.php"><?= e(t('Inicia sessão')) ?></a>
        <a href="contactos.php"><?= e(t('Contactos')) ?></a>
        <a href="index.php"><?= e(t('← Voltar à página inicial')) ?></a>
    </nav>
</main>
</body>
</html>
