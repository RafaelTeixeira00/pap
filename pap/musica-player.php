<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'idioma.php';
start_app_session();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$tracks = require __DIR__ . DIRECTORY_SEPARATOR . 'musicas-config.php';
$trackKey = $_GET['track'] ?? ($_SESSION['powerlift_background_music'] ?? 'skillet-monster');

if (!is_string($trackKey) || !array_key_exists($trackKey, $tracks)) {
    http_response_code(404);
    exit('A música selecionada não existe.');
}

$track = $tracks[$trackKey];
$audioPath = __DIR__ . DIRECTORY_SEPARATOR . $track['audio'];
if (!is_file($audioPath)) {
    http_response_code(404);
    exit('O ficheiro de áudio desta música não foi encontrado.');
}

$audioUrl = rawurlencode($track['audio']);
?>
<!doctype html>
<html lang="<?= e(app_language_tag()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <link rel="icon" type="image/png" href="Icon.png">
    <title><?= e($track['title']) ?> — PowerLift Gym</title>
    <style>
        :root { color-scheme: dark; --red: #ed1025; --red-light: #ff4052; --text: #f5f5f6; --muted: #aeb1b9; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; display: grid; place-items: center; margin: 0; padding: 10px; background: #08090b; color: var(--text); font: 13px/1.4 Arial, Helvetica, sans-serif; }
        main { display: grid; grid-template-columns: minmax(190px, .9fr) minmax(300px, 1.5fr) minmax(190px, .9fr); align-items: center; gap: 24px; width: min(100%, 1320px); min-height: 82px; padding: 9px 16px; border: 1px solid #3b2024; border-radius: 12px; background: linear-gradient(180deg, #111214, #08090a); box-shadow: 0 0 18px rgba(237,16,37,.2), 0 0 38px rgba(237,16,37,.1), 0 14px 32px rgba(0,0,0,.38); }
        .track-info { display: grid; grid-template-columns: 48px minmax(0,1fr) auto; align-items: center; gap: 12px; min-width: 0; }
        .vinyl { width: 48px; height: 48px; overflow: hidden; border: 1px solid #35373d; border-radius: 5px; background: #17181b; box-shadow: 0 3px 10px rgba(0,0,0,.28); }
        .vinyl-art { display: block; width: 100%; height: 100%; object-fit: cover; }
        .vinyl.playing { box-shadow: 0 0 0 1px rgba(237,16,37,.6), 0 0 12px rgba(237,16,37,.28); }
        .track-copy { min-width: 0; }
        h1 { margin: 0; overflow: hidden; color: #fff; font-size: 13px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
        .artist { margin: 3px 0 0; overflow: hidden; color: #aeb1b9; font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
        .playing-badge { width: 9px; height: 9px; overflow: hidden; border: 2px solid #777; border-radius: 50%; font-size: 0; }
        .playing-badge.active { border-color: var(--red); background: var(--red); box-shadow: 0 0 9px rgba(237,16,37,.7); }
        .playback { display: grid; grid-template-rows: 34px 20px; gap: 3px; min-width: 0; }
        .controls { display: flex; justify-content: center; align-items: center; gap: clamp(8px, 2vw, 24px); }
        button { display: grid; min-width: 30px; min-height: 30px; place-items: center; padding: 0 4px; border: 1px solid transparent; border-radius: 50%; background: transparent; color: #c9cbd0; font: 700 15px Arial, sans-serif; cursor: pointer; transition: color .18s, background .18s, border-color .18s, transform .18s; }
        button:hover, button[aria-pressed="true"] { border-color: rgba(237,16,37,.4); background: rgba(237,16,37,.12); color: var(--red-light); }
        button:focus-visible, select:focus-visible, input[type="range"]:focus-visible, a:focus-visible { outline: 2px solid var(--red-light); outline-offset: 3px; }
        button:active { transform: scale(.94); }
        button.play { min-width: 34px; min-height: 34px; border: 0; background: var(--red); color: #fff; font-size: 14px; box-shadow: 0 0 12px rgba(237,16,37,.22); }
        button.play:hover { background: #ff263b; color: #fff; }
        .progress-line { display: grid; grid-template-columns: 34px minmax(0,1fr) 34px; align-items: center; gap: 8px; color: #b5b7bd; font-size: 10px; font-variant-numeric: tabular-nums; }
        .progress-line span:last-child { text-align: right; }
        input[type="range"] { width: 100%; height: 4px; margin: 0; appearance: none; border-radius: 99px; background: #373943; cursor: pointer; }
        input[type="range"]::-webkit-slider-thumb { width: 11px; height: 11px; appearance: none; border: 2px solid #fff; border-radius: 50%; background: var(--red); box-shadow: 0 0 0 2px rgba(237,16,37,.2); }
        input[type="range"]::-moz-range-thumb { width: 8px; height: 8px; border: 2px solid #fff; border-radius: 50%; background: var(--red); box-shadow: 0 0 0 2px rgba(237,16,37,.2); }
        .extras { display: flex; align-items: center; justify-content: flex-end; gap: 13px; min-width: 0; }
        .volume-control { display: flex; align-items: center; gap: 8px; width: min(100%, 130px); color: #c9cbd0; }
        .volume-control svg { flex: 0 0 16px; width: 16px; height: 16px; }
        select { width: min(100%, 145px); min-height: 30px; padding: 0 7px; border: 1px solid #30323a; border-radius: 5px; background: #151619; color: #d8d9dd; font: inherit; font-size: 10px; }
        select:hover { border-color: rgba(237,16,37,.55); }
        .brand { display: grid; width: 28px; height: 28px; flex: 0 0 28px; place-items: center; border-radius: 5px; }
        .brand:hover { background: rgba(237,16,37,.13); }
        .brand img { width: 23px; height: 23px; object-fit: contain; }
        .status, .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        @media (max-width: 760px) {
            body { padding: 0; }
            main { grid-template-columns: 1fr; gap: 10px; width: 100%; min-height: 100vh; align-content: center; padding: 18px; border: 0; border-radius: 0; }
            .track-info { grid-template-columns: 54px minmax(0,1fr) auto; }
            .vinyl { width: 54px; height: 54px; }
            .playback { grid-row: 2; }
            .extras { justify-content: center; }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { transition-duration: .01ms !important; } }
    </style>
</head>
<body>
<main>
    <section class="track-info" aria-label="Faixa atual">
        <div class="vinyl" id="vinyl">
            <img class="vinyl-art" id="vinyl-art" src="<?= e($track['cover']) ?>" alt="Capa de <?= e($track['title']) ?>">
        </div>
        <div class="track-copy">
            <h1 id="track-title"><?= e($track['title']) ?></h1>
            <p class="artist" id="track-artist"><?= e($track['artist']) ?></p>
        </div>
        <span class="playing-badge" id="playing-badge" aria-label="Em pausa"></span>
    </section>
    <section class="playback" aria-label="Controlos da música">
        <div class="controls">
            <button id="shuffle" type="button" aria-label="Reprodução aleatória" aria-pressed="false" title="Aleatório">⤨</button>
            <button id="previous" type="button" aria-label="Música anterior" title="Anterior">|◀</button>
            <button class="play" id="play" type="button" aria-label="Reproduzir" title="Reproduzir">▶</button>
            <button id="next" type="button" aria-label="Música seguinte" title="Seguinte">▶|</button>
            <button id="repeat" type="button" aria-label="Repetição desligada" aria-pressed="false" title="Repetir">↻</button>
        </div>
        <div class="progress-line">
            <span id="current-time">0:00</span>
            <input id="progress" type="range" min="0" max="100" step="0.1" value="0" aria-label="Posição da música">
            <span id="duration">0:00</span>
        </div>
    </section>
    <section class="extras" aria-label="Opções do leitor">
        <label class="volume-control" for="volume">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 10v4h4l5 4V6l-5 4H4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M16 9a5 5 0 0 1 0 6M18.5 6.5a8.5 8.5 0 0 1 0 11" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <input id="volume" type="range" min="0" max="1" step="0.05" value="0.8" aria-label="Volume">
        </label>
        <label class="sr-only" for="track-select">Escolher música</label>
        <select id="track-select">
            <?php foreach ($tracks as $key => $availableTrack): ?>
                <option value="<?= e($key) ?>" <?= $trackKey === $key ? 'selected' : '' ?>><?= e($availableTrack['artist'] . ' — ' . $availableTrack['title']) ?></option>
            <?php endforeach; ?>
        </select>
        <a class="brand" id="home-link" href="index.php" aria-label="Voltar à página principal">
            <img src="Icon.png" alt="">
        </a>
    </section>
    <audio id="audio" preload="metadata" autoplay>
        <source src="<?= e($audioUrl) ?>" type="audio/mpeg">
        O teu navegador não suporta a reprodução de áudio.
    </audio>
    <p class="status" id="status" role="status" aria-live="polite">Se a reprodução não começar automaticamente, carrega em reproduzir.</p>
</main>
<script>
(() => {
    const tracks = <?= json_encode($tracks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const trackKeys = Object.keys(tracks);
    let currentIndex = trackKeys.indexOf(<?= json_encode($trackKey, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    let shuffleEnabled = false;
    let repeatMode = 'off';

    const audio = document.getElementById('audio');
    const vinyl = document.getElementById('vinyl');
    const vinylArt = document.getElementById('vinyl-art');
    const trackTitle = document.getElementById('track-title');
    const trackArtist = document.getElementById('track-artist');
    const playingBadge = document.getElementById('playing-badge');
    const playButton = document.getElementById('play');
    const shuffleButton = document.getElementById('shuffle');
    const repeatButton = document.getElementById('repeat');
    const previousButton = document.getElementById('previous');
    const nextButton = document.getElementById('next');
    const progress = document.getElementById('progress');
    const currentTime = document.getElementById('current-time');
    const duration = document.getElementById('duration');
    const volume = document.getElementById('volume');
    const trackSelect = document.getElementById('track-select');
    const status = document.getElementById('status');
    const homeLink = document.getElementById('home-link');

    const formatTime = (seconds) => {
        if (!Number.isFinite(seconds)) return '0:00';
        const minutes = Math.floor(seconds / 60);
        const remainder = Math.floor(seconds % 60);
        return `${minutes}:${String(remainder).padStart(2, '0')}`;
    };

    const updateTrack = (index, shouldPlay) => {
        currentIndex = (index + trackKeys.length) % trackKeys.length;
        const key = trackKeys[currentIndex];
        const track = tracks[key];
        trackTitle.textContent = track.title;
        trackArtist.textContent = track.artist;
        vinylArt.src = track.cover;
        vinylArt.alt = `Capa de ${track.title}`;
        trackSelect.value = key;
        document.title = `${track.title} — PowerLift Gym`;
        progress.value = 0;
        currentTime.textContent = '0:00';
        duration.textContent = '0:00';
        audio.src = encodeURIComponent(track.audio);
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
        while (nextIndex === currentIndex) {
            nextIndex = Math.floor(Math.random() * trackKeys.length);
        }
        return nextIndex;
    };

    const nextTrackIndex = () => shuffleEnabled
        ? randomTrackIndex()
        : (currentIndex + 1) % trackKeys.length;

    const updatePlayState = (isPlaying) => {
        vinyl.classList.toggle('playing', isPlaying);
        playingBadge.classList.toggle('active', isPlaying);
        playingBadge.setAttribute('aria-label', isPlaying ? 'A tocar' : 'Em pausa');
        playButton.textContent = isPlaying ? 'Ⅱ' : '▶';
        playButton.setAttribute('aria-label', isPlaying ? 'Pausar' : 'Reproduzir');
        playButton.title = isPlaying ? 'Pausar' : 'Reproduzir';
    };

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

    audio.addEventListener('loadedmetadata', () => {
        duration.textContent = formatTime(audio.duration);
    });
    audio.addEventListener('timeupdate', () => {
        currentTime.textContent = formatTime(audio.currentTime);
        progress.value = audio.duration > 0 ? (audio.currentTime / audio.duration) * 100 : 0;
    });

    playButton.addEventListener('click', () => {
        if (audio.paused) {
            audio.play().catch(() => {
                status.textContent = 'Não foi possível iniciar a reprodução.';
            });
        } else {
            audio.pause();
        }
    });
    previousButton.addEventListener('click', () => {
        const index = shuffleEnabled ? randomTrackIndex() : currentIndex - 1;
        updateTrack(index, true);
    });
    nextButton.addEventListener('click', () => {
        updateTrack(nextTrackIndex(), true);
    });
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
        repeatButton.title = repeatMode === 'one' ? 'Repetir esta música' : repeatMode === 'all' ? 'Repetir todas' : 'Repetição desligada';
    });
    trackSelect.addEventListener('change', () => {
        const nextIndex = trackKeys.indexOf(trackSelect.value);
        updateTrack(nextIndex, true);
    });
    progress.addEventListener('input', () => {
        if (audio.duration > 0) {
            audio.currentTime = (Number(progress.value) / 100) * audio.duration;
        }
    });
    volume.addEventListener('input', () => {
        audio.volume = Number(volume.value);
    });

    homeLink.addEventListener('click', (event) => {
        if (window.opener && !window.opener.closed) {
            event.preventDefault();
            window.opener.location.href = homeLink.href;
            window.opener.focus();
        }
    });
    audio.volume = Number(volume.value);
    audio.play().catch(() => {
        status.textContent = 'Carrega em reproduzir para começar a ouvir.';
    });
})();
</script>
</body>
</html>
