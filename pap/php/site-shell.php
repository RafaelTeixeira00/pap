<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
start_app_session();

$tracks = require __DIR__ . DIRECTORY_SEPARATOR . 'musicas-config.php';
$basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath = ($basePath === '/' || $basePath === '.') ? '/' : rtrim($basePath, '/') . '/';
$requestedRoute = isset($_GET['path']) && is_string($_GET['path'])
    ? $_GET['path']
    : $basePath . 'index.php';
$requestedPath = parse_url($requestedRoute, PHP_URL_PATH);
if (is_string($requestedPath) && $requestedPath === $basePath) {
    $requestedRoute = $basePath . 'index.php' . substr($requestedRoute, strlen($requestedPath));
    $requestedPath = $basePath . 'index.php';
}
$allowedPages = [
    'index.php', 'Aulas.php', 'musica.php', 'horario.php', 'FAQ.php',
    'contactos.php', 'privacidade.php', 'SignIn.php', 'login.php',
    'registar.php', 'area-cliente.php', 'admin.php', 'admin-clientes.php',
    'admin-config.php', 'admin-pedidos.php',
];
$relativePage = is_string($requestedPath) && strpos($requestedPath, $basePath) === 0
    ? substr($requestedPath, strlen($basePath))
    : '';

if (!in_array($relativePage, $allowedPages, true)) {
    http_response_code(400);
    exit('A página solicitada não é válida.');
}

$initialTrack = $_SESSION['powerlift_background_music'] ?? 'skillet-monster';
if (!is_string($initialTrack) || !isset($tracks[$initialTrack])) {
    $initialTrack = 'skillet-monster';
}

function shell_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>PowerLift Gym</title>
    <link rel="stylesheet" href="../css/site-shell.css">
</head>
<body>
<div id="site-shell">
    <iframe id="site-frame" title="PowerLift Gym" src="<?= shell_e($requestedRoute) ?>"></iframe>
    <section class="player-dock" id="player-dock" aria-label="Leitor de música" hidden>
        <div class="dock-layout">
            <div class="track-info">
                <img class="track-cover" id="dock-cover" src="<?= shell_e($tracks[$initialTrack]['cover']) ?>" alt="Capa de <?= shell_e($tracks[$initialTrack]['title']) ?>">
                <div class="track-copy">
                    <span class="track-title" id="dock-title"><?= shell_e($tracks[$initialTrack]['title']) ?></span>
                    <span class="track-artist" id="dock-artist"><?= shell_e($tracks[$initialTrack]['artist']) ?></span>
                </div>
                <span class="playing-dot" id="playing-dot" aria-label="Em pausa"></span>
            </div>
            <div class="playback" aria-label="Controlos da música">
                <div class="controls">
                    <button id="shuffle" type="button" aria-label="Reprodução aleatória" aria-pressed="false" title="Aleatório">⤨</button>
                    <button id="previous" type="button" aria-label="Música anterior" title="Anterior">|◀</button>
                    <button class="play-button" id="play" type="button" aria-label="Reproduzir" title="Reproduzir">▶</button>
                    <button id="next" type="button" aria-label="Música seguinte" title="Seguinte">▶|</button>
                    <button id="repeat" type="button" aria-label="Repetição desligada" aria-pressed="false" title="Repetir">↻</button>
                </div>
                <div class="progress-line">
                    <span id="current-time">0:00</span>
                    <input id="progress" type="range" min="0" max="100" step="0.1" value="0" aria-label="Posição da música">
                    <span id="duration">0:00</span>
                </div>
            </div>
            <div class="extras" aria-label="Opções do leitor">
                <label class="volume-control" for="volume">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 10v4h4l5 4V6l-5 4H4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M16 9a5 5 0 0 1 0 6M18.5 6.5a8.5 8.5 0 0 1 0 11" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    <input id="volume" type="range" min="0" max="1" step="0.05" value="0.8" aria-label="Volume">
                </label>
                <label class="sr-only" for="track-select">Escolher música</label>
                <select id="track-select">
                    <?php foreach ($tracks as $key => $availableTrack): ?>
                        <option value="<?= shell_e($key) ?>" <?= $initialTrack === $key ? 'selected' : '' ?>><?= shell_e($availableTrack['artist'] . ' — ' . $availableTrack['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <a class="home-link" id="home-link" href="<?= shell_e($basePath . 'index.php') ?>" aria-label="Voltar à página principal">
                    <img src="<?= shell_e($basePath . '../assets/images/Icon.png') ?>" alt="">
                </a>
            </div>
        </div>
        <audio id="audio" preload="metadata"></audio>
        <p class="status" id="status" role="status" aria-live="polite">Seleciona uma música para começar.</p>
    </section>
    <section class="intro-screen" id="intro-screen" aria-label="Introdução PowerLift Gym">
        <video class="intro-video" id="intro-video" autoplay playsinline preload="auto" aria-label="Vídeo de apresentação PowerLift Gym">
            <source src="<?= shell_e($basePath . '../assets/video/IntroPowerLiftGym.mp4') ?>" type="video/mp4">
        </video>
        <div class="intro-shade" aria-hidden="true"></div>
        <p class="intro-status" id="intro-status" role="status" aria-live="polite">A tua força começa aqui.</p>
        <div class="intro-controls" id="intro-controls" hidden>
            <button type="button" id="intro-play" hidden>Reproduzir intro com som</button>
        </div>
    </section>
</div>
<script>
(() => {
    const tracks = <?= json_encode($tracks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const trackKeys = Object.keys(tracks);
    let currentIndex = trackKeys.indexOf(<?= json_encode($initialTrack, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    let shuffleEnabled = false;
    let repeatMode = 'off';
    let initialFrameLoad = true;

    const frame = document.getElementById('site-frame');
    const dock = document.getElementById('player-dock');
    const audio = document.getElementById('audio');
    const cover = document.getElementById('dock-cover');
    const title = document.getElementById('dock-title');
    const artist = document.getElementById('dock-artist');
    const dot = document.getElementById('playing-dot');
    const playButton = document.getElementById('play');
    const shuffleButton = document.getElementById('shuffle');
    const repeatButton = document.getElementById('repeat');
    const progress = document.getElementById('progress');
    const currentTime = document.getElementById('current-time');
    const duration = document.getElementById('duration');
    const volume = document.getElementById('volume');
    const trackSelect = document.getElementById('track-select');
    const status = document.getElementById('status');
    const homeLink = document.getElementById('home-link');
    const intro = document.getElementById('intro-screen');
    const introVideo = document.getElementById('intro-video');
    const introStatus = document.getElementById('intro-status');
    const introControls = document.getElementById('intro-controls');
    const introPlay = document.getElementById('intro-play');

    let introFinished = false;
    const finishIntro = () => {
        if (introFinished) return;
        introFinished = true;
        intro.classList.add('is-leaving');
        window.setTimeout(() => {
            intro.hidden = true;
            introVideo.pause();
        }, 450);
    };

    introPlay.addEventListener('click', () => {
        introVideo.play().then(() => {
            introPlay.hidden = true;
            introControls.hidden = true;
            introStatus.textContent = 'A tua força começa aqui.';
        }).catch(() => {
            introStatus.textContent = 'Não foi possível reproduzir a intro. Tenta novamente.';
        });
    });
    introVideo.addEventListener('playing', () => {
        introPlay.hidden = true;
        introControls.hidden = true;
    });
    introVideo.addEventListener('ended', finishIntro);
    introVideo.addEventListener('error', () => {
        finishIntro();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !intro.hidden) finishIntro();
    });
    introVideo.play().catch(() => {
        introPlay.hidden = false;
        introControls.hidden = false;
        introStatus.textContent = 'O navegador bloqueou o som automático. Carrega para iniciar a intro com som.';
    });

    const formatTime = (seconds) => {
        if (!Number.isFinite(seconds)) return '0:00';
        return `${Math.floor(seconds / 60)}:${String(Math.floor(seconds % 60)).padStart(2, '0')}`;
    };

    const showDock = () => {
        dock.hidden = false;
    };

    const updateTrack = (index, shouldPlay) => {
        currentIndex = (index + trackKeys.length) % trackKeys.length;
        const key = trackKeys[currentIndex];
        const track = tracks[key];
        title.textContent = track.title;
        artist.textContent = track.artist;
        cover.src = track.cover;
        cover.alt = `Capa de ${track.title}`;
        trackSelect.value = key;
        progress.value = 0;
        currentTime.textContent = '0:00';
        duration.textContent = '0:00';
        audio.src = track.audio;
        showDock();
        audio.load();

        if (shouldPlay) {
            audio.play().catch(() => {
                status.textContent = 'Carrega em reproduzir para começar a ouvir.';
            });
        }
    };

    const randomTrackIndex = () => {
        if (trackKeys.length < 2) return currentIndex;
        let nextIndex = currentIndex;
        while (nextIndex === currentIndex) nextIndex = Math.floor(Math.random() * trackKeys.length);
        return nextIndex;
    };

    const nextTrackIndex = () => shuffleEnabled
        ? randomTrackIndex()
        : (currentIndex + 1) % trackKeys.length;

    const updatePlayState = (isPlaying) => {
        dot.classList.toggle('active', isPlaying);
        dot.setAttribute('aria-label', isPlaying ? 'A tocar' : 'Em pausa');
        playButton.textContent = isPlaying ? 'Ⅱ' : '▶';
        playButton.setAttribute('aria-label', isPlaying ? 'Pausar' : 'Reproduzir');
        playButton.title = isPlaying ? 'Pausar' : 'Reproduzir';
    };

    const currentFrameRoute = () => {
        try {
            const route = frame.contentWindow.location;
            return `${route.pathname}${route.search}${route.hash}`;
        } catch (error) {
            return null;
        }
    };

    const syncAddressBar = (replace) => {
        const route = currentFrameRoute();
        if (!route) return;
        const currentRoute = `${location.pathname}${location.search}${location.hash}`;
        if (route === currentRoute) return;
        history[replace ? 'replaceState' : 'pushState']({ powerLiftShell: true }, '', route);
    };

    frame.addEventListener('load', () => {
        syncAddressBar(initialFrameLoad);
        initialFrameLoad = false;
        try {
            frame.contentWindow.addEventListener('hashchange', () => syncAddressBar(false));
        } catch (error) {
            status.textContent = 'Não foi possível acompanhar a navegação desta página.';
        }
    });

    window.addEventListener('popstate', () => {
        const route = `${location.pathname}${location.search}${location.hash}`;
        if (frame.contentWindow.location.pathname + frame.contentWindow.location.search + frame.contentWindow.location.hash !== route) {
            frame.src = route;
        }
    });

    window.addEventListener('message', (event) => {
        if (event.origin !== location.origin || event.source !== frame.contentWindow) return;
        const message = event.data;
        if (!message || message.type !== 'powerlift-play-track' || typeof message.track !== 'string') return;
        const index = trackKeys.indexOf(message.track);
        if (index >= 0) updateTrack(index, true);
    });

    audio.addEventListener('play', () => {
        updatePlayState(true);
        status.textContent = 'A reproduzir.';
    });
    audio.addEventListener('pause', () => {
        updatePlayState(false);
        status.textContent = 'Em pausa.';
    });
    audio.addEventListener('ended', () => {
        if (repeatMode === 'one') {
            audio.currentTime = 0;
            audio.play();
        } else if (repeatMode === 'all') {
            updateTrack(nextTrackIndex(), true);
        } else if (shuffleEnabled || currentIndex < trackKeys.length - 1) {
            updateTrack(nextTrackIndex(), true);
        } else {
            status.textContent = 'A música terminou.';
        }
    });
    audio.addEventListener('error', () => {
        updatePlayState(false);
        status.textContent = 'Não foi possível reproduzir este ficheiro de áudio.';
    });
    audio.addEventListener('loadedmetadata', () => { duration.textContent = formatTime(audio.duration); });
    audio.addEventListener('timeupdate', () => {
        currentTime.textContent = formatTime(audio.currentTime);
        progress.value = audio.duration > 0 ? (audio.currentTime / audio.duration) * 100 : 0;
    });

    playButton.addEventListener('click', () => {
        if (!audio.src) {
            updateTrack(currentIndex, true);
        } else if (audio.paused) {
            audio.play().catch(() => { status.textContent = 'Não foi possível iniciar a reprodução.'; });
        } else {
            audio.pause();
        }
    });
    document.getElementById('previous').addEventListener('click', () => {
        updateTrack(shuffleEnabled ? randomTrackIndex() : currentIndex - 1, true);
    });
    document.getElementById('next').addEventListener('click', () => updateTrack(nextTrackIndex(), true));
    shuffleButton.addEventListener('click', () => {
        shuffleEnabled = !shuffleEnabled;
        shuffleButton.setAttribute('aria-pressed', String(shuffleEnabled));
        status.textContent = shuffleEnabled ? 'Reprodução aleatória ativada.' : 'Reprodução aleatória desativada.';
    });
    repeatButton.addEventListener('click', () => {
        repeatMode = repeatMode === 'off' ? 'all' : repeatMode === 'all' ? 'one' : 'off';
        repeatButton.setAttribute('aria-pressed', String(repeatMode !== 'off'));
        repeatButton.setAttribute('aria-label', repeatMode === 'one' ? 'Repetir esta música' : repeatMode === 'all' ? 'Repetir todas' : 'Repetição desligada');
        repeatButton.textContent = repeatMode === 'one' ? '↻¹' : '↻';
        repeatButton.title = repeatMode === 'one' ? 'Repetir esta música' : repeatMode === 'all' ? 'Repetir todas' : 'Repetir';
    });
    trackSelect.addEventListener('change', () => updateTrack(trackKeys.indexOf(trackSelect.value), true));
    progress.addEventListener('input', () => {
        if (audio.duration > 0) audio.currentTime = (Number(progress.value) / 100) * audio.duration;
    });
    volume.addEventListener('input', () => { audio.volume = Number(volume.value); });
    homeLink.addEventListener('click', (event) => {
        event.preventDefault();
        frame.src = homeLink.href;
    });
    audio.volume = Number(volume.value);
})();
</script>
</body>
</html>
