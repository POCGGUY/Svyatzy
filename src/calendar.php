<?php
require 'db.php';
require_once __DIR__ . '/models/Event.php';

$ym = $_GET['ym'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
    $ym = date('Y-m');
}

$pageSize = 3;
$offset = max(0, intval($_GET['offset'] ?? 0));
$offset = intdiv($offset, $pageSize) * $pageSize;

$timestamp = strtotime($ym . '-01');
if ($timestamp === false) {
    $ym = date('Y-m');
    $timestamp = strtotime($ym . '-01');
}

$prevMonth = date('Y-m', strtotime('-1 month', $timestamp));
$nextMonth = date('Y-m', strtotime('+1 month', $timestamp));

$monthsRu = ['01'=>'января', '02'=>'февраля', '03'=>'марта', '04'=>'апреля', '05'=>'мая', '06'=>'июня', '07'=>'июля', '08'=>'августа', '09'=>'сентября', '10'=>'октября', '11'=>'ноября', '12'=>'декабря'];
$monthNames = ['01'=>'Январь', '02'=>'Февраль', '03'=>'Март', '04'=>'Апрель', '05'=>'Май', '06'=>'Июнь', '07'=>'Июль', '08'=>'Август', '09'=>'Сентябрь', '10'=>'Октябрь', '11'=>'Ноябрь', '12'=>'Декабрь'];

$currentMonthStr = $monthNames[date('m', $timestamp)] . ' ' . date('Y', $timestamp);

$allEvents = Event::byMonth($pdo, $ym);

$groupedEvents = [];
foreach ($allEvents as $e) {
    $groupedEvents[$e['event_date']][] = $e;
}

$allEventsList = [];
foreach ($groupedEvents as $date => $dayEvents) {
    foreach ($dayEvents as $event) {
        $allEventsList[] = ['date' => $date, 'event' => $event];
    }
}

$totalEvents = count($allEventsList);
$currentEvents = array_slice($allEventsList, $offset, $pageSize);

$currentGroupedEvents = [];
foreach ($currentEvents as $item) {
    $currentGroupedEvents[$item['date']][] = $item['event'];
}

$from = $totalEvents === 0 ? 0 : $offset + 1;
$to = min($offset + $pageSize, $totalEvents);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Православный календарь по месяцам: дни памяти святых с кратким описанием.">
    <title>Святцы — Календарь</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php $navCurrent = 'calendar'; require __DIR__ . '/partials/header.php'; ?>

    <main>
        <h1 class="page-title">Календарь событий</h1>

        <nav class="calendar-nav" aria-label="Выбор месяца">
            <a href="?ym=<?= $prevMonth ?>" class="nav-arrow" aria-label="Предыдущий месяц"><span class="nav-full">← Предыдущий</span><span class="nav-short">← Назад</span></a>
            <span><?= $currentMonthStr ?></span>
            <a href="?ym=<?= $nextMonth ?>" class="nav-arrow" aria-label="Следующий месяц"><span class="nav-full">Следующий →</span><span class="nav-short">Далее →</span></a>
        </nav>

        <div class="calendar-events-list">
            <?php if (count($currentGroupedEvents) > 0): ?>
                <p class="pager-status">Показаны <?= $from ?>–<?= $to ?> из <?= $totalEvents ?></p>

                <?php foreach ($currentGroupedEvents as $date => $dayEvents): ?>
                    <section class="calendar-day-block">
                        <div class="day-header">
                            <h2><?= date('d', strtotime($date)) ?> <?= $monthsRu[date('m', strtotime($date))] ?> <?= date('Y', strtotime($date)) ?></h2>
                        </div>
                        <div class="events-container">
                            <?php foreach ($dayEvents as $event): ?>
                                <article class="event-item">
                                    <h3><?= htmlspecialchars($event['title']) ?></h3>
                                    <p><?= htmlspecialchars($event['description']) ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>

                <div class="pager">
                    <?php if ($offset > 0): ?>
                        <a href="?ym=<?= $ym ?>&offset=<?= $offset - $pageSize ?>" class="header-btn">Предыдущие</a>
                    <?php endif; ?>
                    <?php if ($offset + $pageSize < $totalEvents): ?>
                        <a href="?ym=<?= $ym ?>&offset=<?= $offset + $pageSize ?>" class="header-btn">Следующие</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>В <?= $monthsRu[date('m', $timestamp)] ?> <?= date('Y', $timestamp) ?> нет записей.</p>
                    <p>Откройте другой месяц или воспользуйтесь поиском по имени.</p>
                    <a class="primary-btn" href="search.php">Перейти к поиску</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
