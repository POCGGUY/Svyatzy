<?php
require 'db.php';

$ym = $_GET['ym'] ?? date('Y-m');
$offset = max(0, intval($_GET['offset'] ?? 0));
$maxEvents = 3;

$timestamp = strtotime($ym . '-01');

$prevMonth = date('Y-m', strtotime('-1 month', $timestamp));
$nextMonth = date('Y-m', strtotime('+1 month', $timestamp));

$monthsRu =['01'=>'Января', '02'=>'Февраля', '03'=>'Марта', '04'=>'Апреля', '05'=>'Мая', '06'=>'Июня', '07'=>'Июля', '08'=>'Августа', '09'=>'Сентября', '10'=>'Октября', '11'=>'Ноября', '12'=>'Декабря'];
$monthNames =['01'=>'Январь', '02'=>'Февраль', '03'=>'Март', '04'=>'Апрель', '05'=>'Май', '06'=>'Июнь', '07'=>'Июль', '08'=>'Август', '09'=>'Сентябрь', '10'=>'Октябрь', '11'=>'Ноябрь', '12'=>'Декабрь'];

$currentMonthStr = $monthNames[date('m', $timestamp)] . ' ' . date('Y', $timestamp);

$stmt = $pdo->prepare("SELECT * FROM events WHERE TO_CHAR(event_date, 'YYYY-MM') = :ym ORDER BY event_date ASC");
$stmt->execute(['ym' => $ym]);
$allEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);

$groupedEvents = [];
foreach ($allEvents as $e) {
    $groupedEvents[$e['event_date']][] = $e;
}

$allEventsList = [];
foreach ($groupedEvents as $date => $dayEvents) {
    foreach ($dayEvents as $event) {
        $allEventsList[] = [
            'date' => $date,
            'event' => $event
        ];
    }
}

$totalEvents = count($allEventsList);
$currentEvents = array_slice($allEventsList, $offset, $maxEvents);

$currentGroupedEvents = [];
foreach ($currentEvents as $item) {
    $currentGroupedEvents[$item['date']][] = $item['event'];
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Святцы - Календарь</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="logo">СВЯТЦЫ</div>
        <div class="header-controls">
            <a href="index.php" class="header-btn">На главную</a>
            <a href="search.php" class="header-btn">Поиск / Фильтр</a>
        </div>
    </header>

    <main>
        <h2 style="text-align: center; margin-bottom: 25px; color: var(--bg-header); font-weight: normal;">Календарь событий</h2>
        
        <div class="calendar-nav">
            <a href="?ym=<?= $prevMonth ?>" class="nav-arrow" style="text-decoration:none;">&#10094; Пред.</a>
            <span><?= $currentMonthStr ?></span>
            <a href="?ym=<?= $nextMonth ?>" class="nav-arrow" style="text-decoration:none;">След. &#10095;</a>
        </div>

        <div class="calendar-events-list">
            <?php if (count($currentGroupedEvents) > 0): ?>
                
                <?php if ($offset > 0): ?>
                    <div class="pagination-nav pagination-top">
                        <a href="?ym=<?= $ym ?>&offset=<?= $offset - 1 ?>" class="pagination-arrow-card">
                            &#10094;
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php foreach ($currentGroupedEvents as $date => $dayEvents): ?>
                    <div class="calendar-day-block">
                        <div class="day-header">
                            <h3><?= date('d', strtotime($date)) ?> <?= $monthsRu[date('m', strtotime($date))] ?> <?= date('Y', strtotime($date)) ?></h3>
                        </div>
                        
                        <div class="events-container">
                            <?php foreach ($dayEvents as $event): ?>
                                <div class="event-item">
                                    <h4><?= htmlspecialchars($event['title']) ?></h4>
                                    <p><?= htmlspecialchars($event['description']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($offset < $totalEvents - $maxEvents): ?>
                    <div class="pagination-nav pagination-bottom">
                        <a href="?ym=<?= $ym ?>&offset=<?= $offset + 1 ?>" class="pagination-arrow-card">
                            &#10095;
                        </a>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div style="text-align:center; padding: 40px; color: var(--text-light);">
                    В этом месяце нет записей в базе данных.
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>