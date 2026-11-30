<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'idioma.php';
start_app_session();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$tracks = require __DIR__ . DIRECTORY_SEPARATOR . 'musicas-config.php';

$selectedTrack = $_SESSION['powerlift_background_music'] ?? 'skillet-monster';
if (!is_string($selectedTrack) || !array_key_exists($selectedTrack, $tracks)) {
    $selectedTrack = 'skillet-monster';
}
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $submittedTrack = $_POST['track'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], (string) $submittedToken)) {
        $notice = 'Não foi possível guardar a seleção.';
    } elseif (!array_key_exists($submittedTrack, $tracks)) {
        $notice = 'Seleciona uma música válida.';
    } else {
        $_SESSION['powerlift_background_music'] = $submittedTrack;
        $selectedTrack = $submittedTrack;
        $notice = 'Música selecionada para o anúncio.';
    }
}
?>
<!doctype html>
<html lang="<?= e(app_language_tag()) ?>">
<head>
    <script src="site-navigation.js"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <link rel="icon" type="image/png" href="Icon.png">
    <title>Músicas de fundo — PowerLift Gym</title>
    <style>
        :root { color-scheme: dark; --bg: #090909; --red: #ed1025; --text: #f5f5f5; --muted: #c4b8ba; }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: 22px;
            background: radial-gradient(ellipse at 8% 12%, rgba(237,16,37,.24), transparent 36%), radial-gradient(ellipse at 92% 88%, rgba(237,16,37,.16), transparent 40%), var(--bg);
            color: var(--text);
            font: 16px/1.6 Arial, Helvetica, sans-serif;
        }
        main { width: min(100%, 820px); padding: clamp(22px, 5vw, 40px); border: 1px solid #55202a; border-radius: 16px; background: linear-gradient(145deg, #191214, #111); box-shadow: 0 24px 70px rgba(0,0,0,.45); }
        .page-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px; }
        .brand-logo { display: block; width: 110px; height: 104px; object-fit: contain; }
        .language-switch { display: flex; align-items: center; gap: 6px; }
        .language-switch select, .language-switch button { min-height: 36px; border: 1px solid #54202a; border-radius: 7px; background: #120d0e; color: #fff; font: inherit; font-size: 13px; }
        .language-switch select { padding: 0 8px; }
        .language-switch button { padding: 0 10px; cursor: pointer; }
        .visually-hidden { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        .eyebrow { margin: 0 0 8px; color: var(--red); font-size: 12px; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
        h1 { margin: 0; color: #fff; font-size: clamp(28px, 5vw, 36px); }
        .intro { margin: 8px 0 24px; color: var(--muted); }
        .track-list { display: grid; gap: 12px; margin: 0; padding: 0; border: 0; }
        .track-card { position: relative; display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 14px; padding: 16px; border: 1px solid #4b2027; border-left: 4px solid #67222e; border-radius: 10px; background: linear-gradient(115deg, #1a1113, #0d0b0c); }
        .track-card:has(input:checked) { border-color: #9c2534; border-left-color: var(--red); background: linear-gradient(115deg, #311116, #111); box-shadow: 0 8px 24px rgba(237,16,37,.16); }
        .track-card input { width: 19px; height: 19px; margin: 0; accent-color: var(--red); }
        .track-info { display: grid; }
        .track-info strong { color: #fff; }
        .track-info span { color: #ff7581; }
        .notice { min-height: 24px; margin: 16px 0 0; color: #ff7581; }
        .save-button { width: 100%; min-height: 48px; margin-top: 8px; border: 0; border-radius: 8px; background: var(--red); color: #fff; font: inherit; font-size: 16px; font-weight: 800; cursor: pointer; }
        .save-button:hover { background: #ff263b; }
        .rights-note { margin: 16px 0 0; color: #a99c9f; font-size: 13px; }
        .mini-player { display: grid; grid-template-columns: 112px 1fr auto; align-items: center; gap: 18px; margin: 18px 0 20px; padding: 16px; border: 1px solid #5a2029; border-radius: 14px; background: linear-gradient(145deg, #171012, #090909); box-shadow: 0 12px 34px rgba(0,0,0,.28); }
        .player-cover { display: block; width: 112px; aspect-ratio: 1; border-radius: 10px; object-fit: cover; box-shadow: 0 0 0 1px rgba(237,16,37,.4); animation: cover-pulse 2.4s ease-in-out infinite; }
        @keyframes cover-pulse { 0%, 100% { transform: scale(1); box-shadow: 0 0 0 1px rgba(237,16,37,.4), 0 0 12px rgba(237,16,37,.12); } 50% { transform: scale(1.045); box-shadow: 0 0 0 2px rgba(237,16,37,.75), 0 0 28px rgba(237,16,37,.4); } }
        .player-copy { min-width: 0; }
        .player-copy strong, .player-copy span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .player-copy strong { color: #fff; font-size: clamp(17px, 3vw, 22px); }
        .player-copy span { margin-top: 4px; color: #ff7581; font-size: 14px; }
        .listen-link { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; padding: 0 15px; border: 0; border-radius: 22px; background: var(--red); color: #fff; text-decoration: none; font: inherit; font-size: 14px; font-weight: 800; white-space: nowrap; cursor: pointer; }
        .listen-link:hover { background: #ff263b; }
        .page-links { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 20px; }
        .page-links a { display: inline-flex; min-height: 44px; align-items: center; padding: 0 15px; border: 1px solid #6b2530; border-radius: 8px; background: #1b1012; color: #ffe8eb; text-decoration: none; font-weight: 700; }
        .page-links a:hover { border-color: #ff5362; background: #92202d; }
        @media (max-width: 600px) {
            body { padding: 14px; }
            .page-header { align-items: flex-start; }
            .brand-logo { width: 88px; height: 84px; }
            .mini-player { grid-template-columns: 82px 1fr; gap: 12px; padding: 12px; }
            .player-cover { width: 82px; }
            .listen-link { grid-column: 1 / -1; }
        }
        @media (prefers-reduced-motion: reduce) { .player-cover { animation: none; } }
    </style>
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
    <h1>Música de fundo</h1>
    <p class="intro">Escolhe uma faixa e carrega em reproduzir. O leitor fica fixo no rodapé enquanto navegas no site.</p>

    <section class="mini-player" aria-label="Reprodutor de música">
        <img class="player-cover" id="player-cover" src="<?= e($tracks[$selectedTrack]['cover']) ?>" alt="Capa de <?= e($tracks[$selectedTrack]['title']) ?>">
        <div class="player-copy">
            <strong id="player-title"><?= e($tracks[$selectedTrack]['title']) ?></strong>
            <span id="player-artist"><?= e($tracks[$selectedTrack]['artist']) ?></span>
        </div>
        <a class="listen-link" id="listen-link" href="musica-player.php?track=<?= e($selectedTrack) ?>">▶ Reproduzir</a>
    </section>

    <nav class="page-links" aria-label="Navegação da página">
        <a href="index.php">← Voltar à página principal</a>
        <a href="Aulas.php">Aulas</a>
    </nav>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <fieldset class="track-list">
            <legend class="visually-hidden">Músicas disponíveis</legend>
            <?php foreach ($tracks as $trackKey => $track): ?>
                <label class="track-card">
                    <input type="radio" name="track" value="<?= e($trackKey) ?>" <?= $selectedTrack === $trackKey ? 'checked' : '' ?>>
                    <span class="track-info">
                        <strong><?= e($track['title']) ?></strong>
                        <span><?= e($track['artist']) ?></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <p class="notice" role="status" aria-live="polite"><?= e($notice) ?></p>
        <button class="save-button" type="submit">Guardar música selecionada</button>
    </form>

    <p class="rights-note">A música continua a tocar no leitor fixo no fundo da página enquanto navegas.</p>

</main>
<script>
(() => {
    const tracks = <?= json_encode($tracks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const titleElement = document.getElementById('player-title');
    const artistElement = document.getElementById('player-artist');
    const coverElement = document.getElementById('player-cover');
    const listenLink = document.getElementById('listen-link');
    const radios = Array.from(document.querySelectorAll('input[name="track"]'));

    listenLink.addEventListener('click', (event) => {
        if (window.parent !== window) {
            event.preventDefault();
            const selectedRadio = radios.find((radio) => radio.checked);
            if (selectedRadio) {
                window.parent.postMessage({
                    type: 'powerlift-play-track',
                    track: selectedRadio.value
                }, window.location.origin);
            }
        }
    });

    radios.forEach((radio) => {
        radio.addEventListener('change', () => {
            if (!radio.checked) return;
            const track = tracks[radio.value];
            titleElement.textContent = track.title;
            artistElement.textContent = track.artist;
            coverElement.src = track.cover;
            coverElement.alt = `Capa de ${track.title}`;
            listenLink.href = `musica-player.php?track=${encodeURIComponent(radio.value)}`;
        });
    });
})();
</script>
</body>
</html>
