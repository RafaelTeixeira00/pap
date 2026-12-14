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
    <script src="../js/site-navigation.js"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>Músicas de fundo — PowerLift Gym</title>
    <link rel="stylesheet" href="../css/musica.css">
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
