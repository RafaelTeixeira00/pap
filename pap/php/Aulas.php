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

$classDefinitions = require __DIR__ . DIRECTORY_SEPARATOR . 'aulas-config.php';
$classes = [];
foreach ($classDefinitions as $key => $class) {
    $classes[$key] = [
        'title' => t($class['title']),
        'description' => t($class['description']),
        'schedule' => $class['schedule'],
    ];
}
$calendarData = [
    'classes' => $classes,
    'serverNow' => time(),
    'serverOffsetMinutes' => (int) (date('Z') / 60),
    'weekdays' => [
        t('Segunda'), t('Terça'), t('Quarta'), t('Quinta'),
        t('Sexta'), t('Sábado'), t('Domingo'),
    ],
    'timePlaceholder' => t('Seleciona uma hora'),
    'selectionPrompt' => t('Escolhe um dia disponível no calendário.'),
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
    <title><?= e(t('Tipos de aulas')) ?> — PowerLift Gym</title>
    <link rel="stylesheet" href="../css/aulas.css">
</head>
<body>
<main class="page">
    <header class="page-header">
        <a href="index.php" aria-label="<?= e(t('PowerLift Gym, início')) ?>">
            <?php include __DIR__ . DIRECTORY_SEPARATOR . 'Icon.php'; ?>
        </a>
        <?= language_selector() ?>
    </header>
    <p class="eyebrow">PowerLift Gym</p>
    <h1><?= e(t('Tipos de aulas')) ?></h1>
    <p class="intro"><?= e(t('Explora as modalidades de treino disponíveis no ginásio e escolhe a que melhor se adapta aos teus objetivos.')) ?></p>
    <p class="intro"><?= e(t('Os horários semanais são uma proposta e todos os pedidos ficam sujeitos a confirmação pela equipa.')) ?></p>
    <section class="class-grid" aria-label="<?= e(t('Tipos de aulas')) ?>">
    <?php foreach ($classes as $classKey => $class): ?>
        <button class="class-card" type="button" data-class-key="<?= e($classKey) ?>">
            <span class="class-card-title"><?= e($class['title']) ?></span>
            <span class="class-card-action"><?= e(t('Ver descrição e calendário')) ?></span>
        </button>
        <?php endforeach; ?>
    </section>
    <section class="class-details" id="class-details" hidden aria-labelledby="selected-class-title">
    <div class="detail-grid">
        <div class="detail-copy">
            <h2 id="selected-class-title"></h2>
            <p id="selected-class-description"></p>
            <h3 class="schedule-title"><?= e(t('Horário semanal proposto')) ?></h3>
            <ul class="schedule-days" id="schedule-days"></ul>
        </div>
        <div class="calendar-card">
            <div class="calendar-header">
                <button class="month-button" id="previous-month" type="button" aria-label="<?= e(t('Mês anterior')) ?>">‹</button>
                <h3 id="calendar-month"></h3>
                <button class="month-button" id="next-month" type="button" aria-label="<?= e(t('Mês seguinte')) ?>">›</button>
            </div>
            <div class="calendar-weekdays" id="calendar-weekdays"></div>
            <div class="calendar-days" id="calendar-days" role="group" aria-label="<?= e(t('Calendário de aulas')) ?>"></div>
            <p class="calendar-legend"><?= e(t('Os dias com aulas estão destacados.')) ?></p>
            <p class="calendar-selection" id="calendar-selection" aria-live="polite"><?= e(t('Escolhe um dia disponível no calendário.')) ?></p>
        </div>
    </div>
    <div class="booking-panel" id="booking-panel" hidden>
        <h3><?= e(t('Pedir marcação')) ?></h3>
        <form class="booking-form" method="post" action="horario.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="class_key" id="booking-class-key">
            <input type="hidden" name="date" id="booking-date" required>
            <label class="booking-field">
                <?= e(t('Hora')) ?>
                <select name="time" id="booking-time" required>
                    <option value=""><?= e(t('Seleciona uma hora')) ?></option>
                </select>
            </label>
            <label class="booking-field">
                <?= e(t('Nome')) ?>
                <input name="name" autocomplete="name" required minlength="2" maxlength="120">
            </label>
            <label class="booking-field">
                <?= e(t('Email')) ?>
                <input name="email" type="email" autocomplete="email" required maxlength="254">
            </label>
            <label class="booking-field full">
                <?= e(t('Telefone')) ?>
                <input name="phone" type="tel" autocomplete="tel" required maxlength="30">
            </label>
            <label class="privacy-consent">
                <input name="privacy_consent" type="checkbox" value="1" required>
                <span><?= e(t('Li e aceito a')) ?> <a href="privacidade.php" target="_blank" rel="noopener"><?= e(t('Política de Privacidade')) ?></a>.</span>
            </label>
            <button class="submit-booking" type="submit"><?= e(t('Pedir marcação')) ?> →</button>
        </form>
    </div>
    </section>
    <nav class="page-links" aria-label="<?= e(t('Navegação principal')) ?>">
        <a href="index.php#marcar"><?= e(t('Marcar Horário')) ?></a>
        <a href="index.php"><?= e(t('← Voltar à página inicial')) ?></a>
    </nav>
</main>
<script type="application/json" id="class-calendar-data"><?= json_encode($calendarData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script>
    const calendarData = JSON.parse(document.querySelector('#class-calendar-data').textContent);
    const classDetails = document.querySelector('#class-details');
    const pageStartTimestamp = Date.now();
    const serverNowTimestamp = calendarData.serverNow * 1000;
    const serverOffsetMilliseconds = calendarData.serverOffsetMinutes * 60 * 1000;
    const firstServerDate = serverLocalDateTime();
    const monthDate = new Date(firstServerDate.getUTCFullYear(), firstServerDate.getUTCMonth(), 1);
    let activeClassKey = null;
    let selectedCalendarDate = null;

    const calendarElement = document.querySelector('#calendar-days');
    const monthLabel = document.querySelector('#calendar-month');
    const dateInput = document.querySelector('#booking-date');
    const timeSelect = document.querySelector('#booking-time');
    const bookingPanel = document.querySelector('#booking-panel');
    const selectionLabel = document.querySelector('#calendar-selection');

    calendarData.weekdays.forEach((weekday) => {
        const label = document.createElement('span');
        label.textContent = weekday.slice(0, 3);
        document.querySelector('#calendar-weekdays').append(label);
    });

    function renderCalendar() {
        const year = monthDate.getFullYear();
        const month = monthDate.getMonth();
        const selectedClass = calendarData.classes[activeClassKey];
        const now = serverLocalDateTime();
        const today = new Date(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate());
        monthLabel.textContent = monthDate.toLocaleDateString(document.documentElement.lang, { month: 'long', year: 'numeric' });
        calendarElement.replaceChildren();

        const firstWeekdayOffset = (new Date(year, month, 1).getDay() + 6) % 7;
        for (let blank = 0; blank < firstWeekdayOffset; blank++) {
            const spacer = document.createElement('span');
            spacer.setAttribute('aria-hidden', 'true');
            calendarElement.append(spacer);
        }

        const daysInMonth = new Date(year, month + 1, 0).getDate();
        for (let day = 1; day <= daysInMonth; day++) {
            const dayDate = new Date(year, month, day);
            const weekDay = dayDate.getDay() || 7;
            const scheduledTimes = availableTimesForDate(
                dayDate,
                selectedClass.schedule[String(weekDay)] || []
            );
            const dateButton = document.createElement('button');
            dateButton.type = 'button';
            dateButton.className = 'calendar-day';
            dateButton.textContent = String(day);
            dateButton.disabled = scheduledTimes.length === 0 || dayDate < today;
            dateButton.setAttribute('aria-label', `${day} ${monthLabel.textContent}`);
            if (scheduledTimes.length > 0) {
                dateButton.classList.add('available');
                dateButton.setAttribute('aria-pressed', selectedCalendarDate === formatDate(dayDate) ? 'true' : 'false');
            }
            if (!dateButton.disabled) {
                dateButton.addEventListener('click', () => selectDate(dayDate, scheduledTimes));
            }
            calendarElement.append(dateButton);
        }
    }

    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function availableTimesForDate(date, times) {
        const now = serverLocalDateTime();
        const todayDate = new Date(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate());
        if (date > todayDate) {
            return times;
        }

        return times.filter((time) => {
            const [hour, minute] = time.split(':').map(Number);
            const slotTimestamp = Date.UTC(date.getFullYear(), date.getMonth(), date.getDate(), hour, minute);
            const nowTimestamp = Date.UTC(
                now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate(),
                now.getUTCHours(), now.getUTCMinutes(), now.getUTCSeconds(), now.getUTCMilliseconds()
            );
            return slotTimestamp > nowTimestamp;
        });
    }

    function serverLocalDateTime() {
        return new Date(
            serverNowTimestamp +
            (Date.now() - pageStartTimestamp) +
            serverOffsetMilliseconds
        );
    }

    function selectDate(date, times) {
        times = availableTimesForDate(date, times);
        if (times.length === 0) {
            return;
        }
        selectedCalendarDate = formatDate(date);
        dateInput.value = selectedCalendarDate;
        selectionLabel.textContent = date.toLocaleDateString(document.documentElement.lang, {
            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
        });
        timeSelect.replaceChildren(new Option(calendarData.timePlaceholder, ''));
        times.forEach((time) => timeSelect.add(new Option(time, time)));
        bookingPanel.hidden = false;
        renderCalendar();
    }

    function clearSelectedDate() {
        selectedCalendarDate = null;
        dateInput.value = '';
        selectionLabel.textContent = calendarData.selectionPrompt;
        timeSelect.replaceChildren(new Option(calendarData.timePlaceholder, ''));
        bookingPanel.hidden = true;
    }

    document.querySelectorAll('.class-card').forEach((button) => {
        button.addEventListener('click', () => {
            activeClassKey = button.dataset.classKey;
            clearSelectedDate();
            const selectedClass = calendarData.classes[activeClassKey];
            document.querySelector('#selected-class-title').textContent = selectedClass.title;
            document.querySelector('#selected-class-description').textContent = selectedClass.description;
            document.querySelector('#booking-class-key').value = activeClassKey;
            const scheduleList = document.querySelector('#schedule-days');
            scheduleList.replaceChildren();
            Object.keys(selectedClass.schedule).sort((a, b) => Number(a) - Number(b)).forEach((dayKey) => {
                const item = document.createElement('li');
                item.textContent = `${calendarData.weekdays[Number(dayKey) - 1]}: ${selectedClass.schedule[dayKey].join(', ')}`;
                scheduleList.append(item);
            });

            classDetails.hidden = false;
            renderCalendar();
            classDetails.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    document.querySelector('#previous-month').addEventListener('click', () => {
        monthDate.setMonth(monthDate.getMonth() - 1);
        clearSelectedDate();
        renderCalendar();
    });
    document.querySelector('#next-month').addEventListener('click', () => {
        monthDate.setMonth(monthDate.getMonth() + 1);
        clearSelectedDate();
        renderCalendar();
    });
</script>
</body>
</html>
