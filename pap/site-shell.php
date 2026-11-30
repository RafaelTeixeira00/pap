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
    <link rel="icon" type="image/png" href="Icon.png">
    <title>PowerLift Gym</title>
    <style>
        :root { color-scheme: dark; --red: #ed1025; --red-light: #ff4052; --text: #f5f5f6; --muted: #aeb1b9; }
        * { box-sizing: border-box; }
        html, body { width: 100%; height: 100%; margin: 0; overflow: hidden; background: #08090b; color: var(--text); font: 13px/1.4 Arial, Helvetica, sans-serif; }
        #site-shell { display: flex; width: 100%; height: 100vh; height: 100dvh; flex-direction: column; }
        #site-frame { display: block; width: 100%; min-height: 0; flex: 1 1 auto; border: 0; background: #090909; }
        .player-dock { display: grid; min-height: 82px; flex: 0 0 auto; align-items: center; padding: 8px 18px; border-top: 1px solid #3b2024; background: linear-gradient(180deg, #111214, #08090a); box-shadow: 0 -7px 22px rgba(237,16,37,.2), 0 -18px 38px rgba(237,16,37,.1); }
        .player-dock[hidden] { display: none; }
        .dock-layout { display: grid; grid-template-columns: minmax(190px,.9fr) minmax(300px,1.5fr) minmax(190px,.9fr); align-items: center; gap: 24px; width: min(100%,1320px); margin: 0 auto; }
        .track-info { display: grid; grid-template-columns: 48px minmax(0,1fr) auto; align-items: center; gap: 12px; min-width: 0; }
        .track-cover { display: block; width: 48px; height: 48px; overflow: hidden; border: 1px solid #35373d; border-radius: 5px; background: #17181b; object-fit: cover; box-shadow: 0 0 0 1px rgba(237,16,37,.35), 0 0 14px rgba(237,16,37,.22); }
        .track-copy { min-width: 0; }
        .track-title, .track-artist { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .track-title { color: #fff; font-size: 13px; font-weight: 700; }
        .track-artist { margin-top: 3px; color: var(--muted); font-size: 11px; }
        .playing-dot { width: 9px; height: 9px; border: 2px solid #777; border-radius: 50%; }
        .playing-dot.active { border-color: var(--red); background: var(--red); box-shadow: 0 0 9px rgba(237,16,37,.7); }
        .playback { display: grid; grid-template-rows: 34px 20px; gap: 3px; min-width: 0; }
        .controls { display: flex; align-items: center; justify-content: center; gap: clamp(8px,2vw,24px); }
        .player-dock button { display: grid; min-width: 30px; min-height: 30px; place-items: center; padding: 0 4px; border: 1px solid transparent; border-radius: 50%; background: transparent; color: #c9cbd0; font: 700 15px Arial,sans-serif; cursor: pointer; transition: color .18s,background .18s,border-color .18s,transform .18s; }
        .player-dock button:hover, .player-dock button[aria-pressed="true"] { border-color: rgba(237,16,37,.4); background: rgba(237,16,37,.12); color: var(--red-light); }
        .player-dock button:focus-visible, .player-dock select:focus-visible, .player-dock input:focus-visible, .player-dock a:focus-visible { outline: 2px solid var(--red-light); outline-offset: 3px; }
        .player-dock button:active { transform: scale(.94); }
        .player-dock .play-button { min-width: 34px; min-height: 34px; border: 0; background: var(--red); color: #fff; font-size: 14px; box-shadow: 0 0 12px rgba(237,16,37,.3); }
        .player-dock .play-button:hover { background: #ff263b; color: #fff; }
        .progress-line { display: grid; grid-template-columns: 34px minmax(0,1fr) 34px; align-items: center; gap: 8px; color: #b5b7bd; font-size: 10px; font-variant-numeric: tabular-nums; }
        .progress-line span:last-child { text-align: right; }
        .player-dock input[type="range"] { width: 100%; height: 4px; margin: 0; appearance: none; border-radius: 99px; background: #373943; cursor: pointer; }
        .player-dock input[type="range"]::-webkit-slider-thumb { width: 11px; height: 11px; appearance: none; border: 2px solid #fff; border-radius: 50%; background: var(--red); box-shadow: 0 0 0 2px rgba(237,16,37,.2); }
        .player-dock input[type="range"]::-moz-range-thumb { width: 8px; height: 8px; border: 2px solid #fff; border-radius: 50%; background: var(--red); box-shadow: 0 0 0 2px rgba(237,16,37,.2); }
        .extras { display: flex; align-items: center; justify-content: flex-end; gap: 13px; min-width: 0; }
        .volume-control { display: flex; width: min(100%,130px); align-items: center; gap: 8px; color: #c9cbd0; }
        .volume-control svg { width: 16px; height: 16px; flex: 0 0 16px; }
        .player-dock select { width: min(100%,145px); min-height: 30px; padding: 0 7px; border: 1px solid #30323a; border-radius: 5px; background: #151619; color: #d8d9dd; font: inherit; font-size: 10px; }
        .home-link { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border-radius: 5px; }
        .home-link:hover { background: rgba(237,16,37,.13); }
        .home-link img { width: 23px; height: 23px; object-fit: contain; }
        .status, .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        @media (max-width: 760px) {
            .player-dock { min-height: 136px; padding: 10px 14px; }
            .dock-layout { grid-template-columns: minmax(0,1fr) auto; gap: 8px 14px; }
            .track-info { grid-template-columns: 44px minmax(0,1fr) auto; gap: 9px; }
            .track-cover { width: 44px; height: 44px; }
            .playback { grid-column: 1 / -1; grid-row: 2; }
            .extras { gap: 9px; }
            .volume-control { width: 88px; }
            .player-dock select { width: 112px; }
        }
        @media (prefers-reduced-motion: reduce) { .player-dock button { transition-duration: .01ms; } }
    </style>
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
                    <img src="<?= shell_e($basePath . 'Icon.png') ?>" alt="">
                </a>
            </div>
        </div>
        <audio id="audio" preload="metadata"></audio>
        <p class="status" id="status" role="status" aria-live="polite">Seleciona uma música para começar.</p>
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
        audio.src = encodeURIComponent(track.audio);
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
