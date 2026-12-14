<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'idioma.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'gym.php';
start_app_session();

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$currentUser = app_current_client();
$accountLink = $currentUser === null
    ? 'SignIn.php'
    : (!empty($currentUser['is_admin']) ? 'admin.php' : 'area-cliente.php');
$accountName = is_array($currentUser) && isset($currentUser['name']) && is_string($currentUser['name'])
    ? $currentUser['name']
    : null;

$plans = [
    'base' => t('Base'),
    'power' => t('Power'),
    'personal' => t('Personal Training'),
];
$gymSettings = app_gym_settings(true);
$prices = [
    'base' => $gymSettings['price_base'] !== '' ? $gymSettings['price_base'] : t('A combinar'),
    'power' => $gymSettings['price_power'] !== '' ? $gymSettings['price_power'] : t('A combinar'),
    'personal' => $gymSettings['price_personal'] !== '' ? $gymSettings['price_personal'] : t('A combinar'),
];

$times = ['07:00', '08:00', '09:00', '12:00', '17:00', '18:00', '19:00', '20:00'];
$values = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'plan' => '',
    'date' => '',
    'time' => '',
];
$errors = [];
?>
<!doctype html>
<html lang="<?= e(app_language_tag()) ?>">
<head>
    <script src="../js/site-navigation.js"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title><?= e(t('PowerLift Gym — Supera os teus limites')) ?></title>
    <link rel="stylesheet" href="../css/index.css">
</head>
<body>
<header class="site-header">
    <div class="wrap nav">
        <a class="brand" href="#inicio" aria-label="<?= e(t('PowerLift Gym, início')) ?>">
            <?php include __DIR__ . DIRECTORY_SEPARATOR . 'Icon.php'; ?>
        </a>
        <button class="menu-toggle" type="button" aria-label="<?= e(t('Abrir menu')) ?>" aria-expanded="false" aria-controls="nav-links">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
        <nav class="nav-links" id="nav-links" aria-label="<?= e(t('Navegação principal')) ?>">
            <a href="#inicio" aria-current="page"><?= e(t('Início')) ?></a>
            <a href="#treinos"><?= e(t('Treinos')) ?></a>
            <a href="Aulas.php"><?= e(t('Aulas')) ?></a>
            <a href="musica.php">Músicas</a>
            <a href="#planos"><?= e(t('Planos')) ?></a>
            <a href="#horarios"><?= e(t('Horários')) ?></a>
            <a href="#sobre"><?= e(t('Sobre Nós')) ?></a>
            <a class="nav-login-mobile" href="<?= e($accountLink) ?>"><?= e($accountName ?? t('Login / Área de Cliente')) ?></a>
        </nav>
        <div class="nav-actions">
            <?= language_selector() ?>
            <a class="button button-outline nav-account" href="<?= e($accountLink) ?>"><?= e($accountName ?? t('Login')) ?></a>
            <a class="button" href="#marcar"><?= e(t('Marcar Horário')) ?></a>
        </div>
    </div>
</header>

<main>
    <section class="hero" id="inicio">
        <div class="wrap">
            <div class="hero-copy">
                <p class="eyebrow"><?= e(t('Treina com propósito')) ?></p>
                <h1>PowerLift <span>Gym</span></h1>
                <h2><?= e(t('Supera os teus ')) ?><span><?= e(t('limites')) ?></span></h2>
                <p><?= e(t('Treina, evolui e alcança os teus objetivos connosco. Um ginásio feito para ti!')) ?></p>
                <div class="hero-buttons">
                    <a class="button" href="#planos"><?= e(t('Conhece os Nossos Planos')) ?> <span aria-hidden="true">→</span></a>
                    <a class="button button-quiet" href="#marcar"><?= e(t('Marcar Horário')) ?> <img class="button-icon" src="../assets/images/Calendario-sem-fundo.png" alt="" width="36" height="36" aria-hidden="true"></a>
                </div>
            </div>
        </div>
    </section>

    <section class="features" aria-label="<?= e(t('Vantagens PowerLift')) ?>">
        <div class="wrap feature-grid">
            <article class="feature">
                <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M4 19v10M10 12v24M16 7v34M21 19v10M27 19v10M32 7v34M38 12v24M44 19v10M16 21h16v6H16z" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <h3><?= e(t('Treinos Personalizados')) ?></h3><p><?= e(t('Planos adaptados aos teus objetivos.')) ?></p>
            </article>
            <article class="feature">
                <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><rect x="7" y="10" width="34" height="33" rx="3" stroke="currentColor" stroke-width="3"/><path d="M15 5v10M33 5v10M7 19h34M15 26h5M27 26h5M15 34h5M27 34h5" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <h3><?= e(t('Horários Flexíveis')) ?></h3><p><?= e(t('Treina quando quiseres.')) ?></p>
            </article>
            <article class="feature">
                <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><circle cx="24" cy="14" r="7" stroke="currentColor" stroke-width="3"/><circle cx="10" cy="18" r="5" stroke="currentColor" stroke-width="3"/><circle cx="38" cy="18" r="5" stroke="currentColor" stroke-width="3"/><path d="M10 41v-5c0-7 6-12 14-12s14 5 14 12v5H10ZM2 39v-4c0-5 3-8 8-9M46 39v-4c0-5-3-8-8-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <h3><?= e(t('Acompanhamento Profissional')) ?></h3><p><?= e(t('Estamos contigo em cada passo.')) ?></p>
            </article>
            <article class="feature">
                <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M14 7h20v7c0 10-4 16-10 16S14 24 14 14V7ZM14 12H5v4c0 7 5 11 13 12M34 12h9v4c0 7-5 11-13 12M24 30v8M17 42h14M19 38h10" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><path d="m24 12 1.6 3.2 3.5.5-2.5 2.4.6 3.5-3.2-1.7-3.2 1.7.6-3.5-2.5-2.4 3.5-.5L24 12Z" fill="currentColor"/></svg>
                <h3><?= e(t('Resultados Reais')) ?></h3><p><?= e(t('Supera-te connosco.')) ?></p>
            </article>
        </div>
    </section>

    <section class="content-section" id="treinos">
        <div class="wrap">
            <div class="section-heading">
                <p class="eyebrow"><?= e(t('O teu treino, à tua maneira')) ?></p>
                <h2><?= e(t('Mais do que treinar.')) ?><br><span class="red"><?= e(t('Evoluir todos os dias.')) ?></span></h2>
                <p><?= e(t('Encontra o acompanhamento e o espaço certo para chegares mais longe.')) ?></p>
            </div>
            <div class="cards">
                <article class="card">
                    <svg class="card-icon" viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M4 19v10M10 12v24M16 7v34M21 19v10M27 19v10M32 7v34M38 12v24M44 19v10M16 21h16v6H16z" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <h3><?= e(t('Musculação')) ?></h3><p><?= e(t('Equipamento completo para treinares força, técnica e confiança ao teu ritmo.')) ?></p>
                </article>
                <article class="card">
                    <svg class="card-icon" viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M24 5v8M24 35v8M5 24h8M35 24h8M10.6 10.6l5.7 5.7m15.4 15.4 5.7 5.7m0-26.8-5.7 5.7m-15.4 15.4-5.7 5.7" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><circle cx="24" cy="24" r="11" stroke="currentColor" stroke-width="3"/></svg>
                    <h3><?= e(t('Treino funcional')) ?></h3><p><?= e(t('Movimento, resistência e energia em sessões dinâmicas para todo o corpo.')) ?></p>
                </article>
                <article class="card">
                    <svg class="card-icon" viewBox="0 0 48 48" fill="none" aria-hidden="true"><circle cx="24" cy="14" r="7" stroke="currentColor" stroke-width="3"/><path d="M10 42v-5c0-8 6-13 14-13s14 5 14 13v5H10Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="m18 34 4 4 8-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <h3><?= e(t('Acompanhamento')) ?></h3><p><?= e(t('Orientação próxima para definires metas realistas e manteres a motivação.')) ?></p>
                </article>
            </div>
        </div>
    </section>

    <section class="content-section plans-section" id="planos">
        <div class="wrap">
            <div class="section-heading">
                <p class="eyebrow"><?= e(t('Começa hoje')) ?></p>
                <h2><?= e(t('Um plano para cada ')) ?><span class="red"><?= e(t('objetivo.')) ?></span></h2>
                <p><?= e(t('Escolhe a opção que combina contigo. Os valores podem ser definidos pelo teu ginásio.')) ?></p>
                <p><?= e(t('Clica no nome de cada plano para veres uma breve descrição de como funciona.')) ?></p>
            </div>
            <div class="cards">
                <article class="card plan-card">
                    <h3><button class="plan-title-toggle" type="button" aria-expanded="false" aria-controls="plan-description-base"><?= e(t('Base')) ?><span class="plan-toggle-indicator" aria-hidden="true">+</span></button></h3>
                    <p class="plan-description" id="plan-description-base" hidden><?= e(t('O plano Base dá-te acesso ao ginásio e ao equipamento para treinares por conta própria, ao teu ritmo e durante o horário de funcionamento.')) ?></p>
                    <p class="price"><?= e($prices['base']) ?></p>
                    <ul><li><?= e(t('Acesso ao ginásio')) ?></li><li><?= e(t('Treina ao teu ritmo')) ?></li><li><?= e(t('Equipamento completo')) ?></li></ul>
                    <a class="button button-outline" href="#marcar" data-plan="base"><?= e(t('Escolher Base')) ?></a>
                </article>
                <article class="card plan-card featured">
                    <span class="plan-tag"><?= e(t('Mais escolhido')) ?></span>
                    <h3><button class="plan-title-toggle" type="button" aria-expanded="false" aria-controls="plan-description-power"><?= e(t('Power')) ?><span class="plan-toggle-indicator" aria-hidden="true">+</span></button></h3>
                    <p class="plan-description" id="plan-description-power" hidden><?= e(t('O plano Power inclui tudo do Base, mais uma avaliação inicial e acompanhamentos periódicos para rever a tua evolução e ajustar os teus objetivos.')) ?></p>
                    <p class="price"><?= e($prices['power']) ?></p>
                    <ul><li><?= e(t('Tudo do plano Base')) ?></li><li><?= e(t('Avaliação inicial')) ?></li><li><?= e(t('Acompanhamento periódico')) ?></li></ul>
                    <a class="button" href="#marcar" data-plan="power"><?= e(t('Escolher Power')) ?></a>
                </article>
                <article class="card plan-card">
                    <h3><button class="plan-title-toggle" type="button" aria-expanded="false" aria-controls="plan-description-personal"><?= e(t('Personal Training')) ?><span class="plan-toggle-indicator" aria-hidden="true">+</span></button></h3>
                    <p class="plan-description" id="plan-description-personal" hidden><?= e(t('No Personal Training, treinas em sessões individuais com um profissional, com um plano adaptado aos teus objetivos e acompanhamento próximo.')) ?></p>
                    <p class="price"><?= e($prices['personal']) ?></p>
                    <ul><li><?= e(t('Sessões individuais')) ?></li><li><?= e(t('Plano adaptado a ti')) ?></li><li><?= e(t('Acompanhamento próximo')) ?></li></ul>
                    <a class="button button-outline" href="#marcar" data-plan="personal"><?= e(t('Escolher Personal')) ?></a>
                </article>
            </div>
        </div>
    </section>

    <section class="content-section" id="horarios">
        <div class="wrap schedule-layout">
            <div class="schedule-copy">
                <p class="eyebrow"><?= e(t('Estamos à tua espera')) ?></p>
                <h2><?= e(t('O teu próximo treino começa ')) ?><span class="red"><?= e(t('aqui.')) ?></span></h2>
                <p><?= e(t('Escolhe um horário e envia o teu pedido. A equipa confirma contigo a disponibilidade.')) ?></p>
                <table class="hours">
                    <thead><tr><th><?= e(t('Dia')) ?></th><th><?= e(t('Horário')) ?></th></tr></thead>
                    <tbody>
                        <tr><td><?= e(t('Segunda a sexta')) ?></td><td>07:00 — 22:00</td></tr>
                        <tr><td><?= e(t('Sábado')) ?></td><td>09:00 — 18:00</td></tr>
                        <tr><td><?= e(t('Domingo')) ?></td><td>09:00 — 13:00</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="form-card" id="marcar">
                <h3><?= e(t('Marca o teu horário')) ?></h3>
                <p><?= e(t('Preenche os dados para pedires uma sessão experimental.')) ?></p>
                <form class="booking-form" method="post" action="horario.php">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <div class="field">
                        <label for="name"><?= e(t('Nome')) ?></label>
                        <input id="name" name="name" autocomplete="name" required minlength="2" value="<?= e($values['name']) ?>" <?= isset($errors['name']) ? 'aria-describedby="name-error"' : '' ?>>
                        <?php if (isset($errors['name'])): ?><span class="field-error" id="name-error"><?= e($errors['name']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="email"><?= e(t('Email')) ?></label>
                        <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($values['email']) ?>" <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>>
                        <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error"><?= e($errors['email']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="phone"><?= e(t('Telefone')) ?></label>
                        <input id="phone" name="phone" type="tel" autocomplete="tel" required value="<?= e($values['phone']) ?>" <?= isset($errors['phone']) ? 'aria-describedby="phone-error"' : '' ?>>
                        <?php if (isset($errors['phone'])): ?><span class="field-error" id="phone-error"><?= e($errors['phone']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="plan"><?= e(t('Plano')) ?></label>
                        <select id="plan" name="plan" required <?= isset($errors['plan']) ? 'aria-describedby="plan-error"' : '' ?>>
                            <option value=""><?= e(t('Seleciona um plano')) ?></option>
                            <?php foreach ($plans as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $values['plan'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['plan'])): ?><span class="field-error" id="plan-error"><?= e($errors['plan']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="date"><?= e(t('Data')) ?></label>
                        <input id="date" name="date" type="date" min="<?= e((new DateTimeImmutable('today'))->format('Y-m-d')) ?>" required value="<?= e($values['date']) ?>" <?= isset($errors['date']) ? 'aria-describedby="date-error"' : '' ?>>
                        <?php if (isset($errors['date'])): ?><span class="field-error" id="date-error"><?= e($errors['date']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="time"><?= e(t('Hora')) ?></label>
                        <select id="time" name="time" required <?= isset($errors['time']) ? 'aria-describedby="time-error"' : '' ?>>
                            <option value=""><?= e(t('Seleciona uma hora')) ?></option>
                            <?php foreach ($times as $time): ?>
                                <option value="<?= e($time) ?>" <?= $values['time'] === $time ? 'selected' : '' ?>><?= e($time) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['time'])): ?><span class="field-error" id="time-error"><?= e($errors['time']) ?></span><?php endif; ?>
                    </div>
                    <div class="field full">
                        <label class="privacy-consent" for="privacy_consent">
                            <input id="privacy_consent" name="privacy_consent" type="checkbox" value="1" required>
                            <span><?= e(t('Li e aceito a')) ?> <a href="privacidade.php" target="_blank" rel="noopener"><?= e(t('Política de Privacidade')) ?></a>.</span>
                        </label>
                    </div>
                    <button class="button" type="submit"><?= e(t('Pedir marcação')) ?> <span aria-hidden="true">→</span></button>
                    <p class="form-note"><?= e(t('O envio confirma apenas a receção do pedido; a disponibilidade será confirmada pela equipa.')) ?></p>
                </form>
            </div>
        </div>
    </section>

    <section class="content-section about-section" id="sobre">
        <div class="wrap about-panel">
            <div>
                <p class="eyebrow"><?= e(t('Sobre nós')) ?></p>
                <h2><?= e(t('Treina forte.')) ?><br><span class="red"><?= e(t('Sente-te em casa.')) ?></span></h2>
                <p><?= e(t('Na PowerLift Gym, acreditamos que cada pessoa tem o seu próprio caminho. Aqui encontras espaço, equipamento e apoio para construíres hábitos mais fortes, um treino de cada vez.')) ?></p>
                <a class="button button-outline" href="#marcar"><?= e(t('Vem conhecer o ginásio')) ?></a>
            </div>
            <div class="stat-grid" aria-label="<?= e(t('O que podes esperar')) ?>">
                <div class="stat"><strong>100%</strong><span><?= e(t('Foco nos teus objetivos')) ?></span></div>
                <div class="stat"><strong>+1</strong><span><?= e(t('Passo mais perto da tua meta')) ?></span></div>
                <div class="stat"><strong><?= e(t('Tu')) ?></strong><span><?= e(t('No centro de cada treino')) ?></span></div>
                <div class="stat"><strong><?= e(t('Juntos')) ?></strong><span><?= e(t('Em cada passo da tua jornada')) ?></span></div>
            </div>
        </div>
    </section>
</main>

<footer>
    <div class="wrap footer-inner">
        <p>© <?= e(date('Y')) ?> PowerLift Gym. <?= e(t('Todos os direitos reservados.')) ?></p>
        <div class="footer-links"><a href="#inicio"><?= e(t('Início')) ?></a><a href="Aulas.php"><?= e(t('Aulas')) ?></a><a href="#planos"><?= e(t('Planos')) ?></a><a href="#marcar"><?= e(t('Marcar horário')) ?></a><a href="FAQ.php"><?= e(t('FAQ')) ?></a><a href="contactos.php"><?= e(t('Contactos')) ?></a><a href="privacidade.php"><?= e(t('Privacidade')) ?></a></div>
    </div>
</footer>

<script>
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    menuToggle.addEventListener('click', () => {
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? <?= json_encode(t('Abrir menu')) ?> : <?= json_encode(t('Fechar menu')) ?>);
        navLinks.classList.toggle('is-open', !isOpen);
    });

    navLinks.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            navLinks.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', <?= json_encode(t('Abrir menu')) ?>);
        });
    });

    document.querySelectorAll('.plan-title-toggle').forEach((button) => {
        button.addEventListener('click', () => {
            const expanded = button.getAttribute('aria-expanded') === 'true';
            const description = document.getElementById(button.getAttribute('aria-controls'));
            button.setAttribute('aria-expanded', String(!expanded));
            button.querySelector('.plan-toggle-indicator').textContent = expanded ? '+' : '-';
            description.hidden = expanded;
        });
    });

    const planSelect = document.querySelector('#plan');
    document.querySelectorAll('[data-plan]').forEach((link) => {
        link.addEventListener('click', () => {
            planSelect.value = link.dataset.plan;
        });
    });

</script>
</body>
</html>