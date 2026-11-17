<?php
require 'db.php';
require_once __DIR__ . '/models/Event.php';
require_once __DIR__ . '/models/Category.php';

$events = Event::upcoming($pdo, 3);
Event::registerImpressions($pdo, array_column($events, 'id'));
$catOptions = Category::map($pdo);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Календарь православных святцев: поиск святых по имени, фильтр по лику и ближайшие дни памяти.">
    <title>Святцы — Главная</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php $navCurrent = 'home'; require __DIR__ . '/partials/header.php'; ?>

    <main>
        <h1 class="main-title">Удобный сайт для навигации по Святцам</h1>
        <div class="content-grid">
            <div class="column">
                <label class="column-title" for="home-q">Поиск по имени святых</label>
                <form action="search.php" method="get" class="search-bar home-search" role="search">
                    <input id="home-q" type="search" name="q" placeholder="Имя святого..." autocomplete="off">
                    <button type="submit" aria-label="Найти по имени">&#128269;</button>
                </form>
            </div>

            <div class="column">
                <p class="column-title">Ближайшие события<br>православного календаря</p>
                <?php if (count($events) > 0): ?>
                    <?php foreach ($events as $event): ?>
                        <div class="card-box">
                            <strong><?= date('d.m.Y', strtotime($event['event_date'])) ?>:</strong>
                            <span><?= htmlspecialchars($event['title']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="card-box">Ближайших дней памяти в этом году больше нет.</div>
                <?php endif; ?>
                <a href="calendar.php" class="primary-btn">Перейти к календарю</a>
            </div>

            <div class="column">
                <label class="column-title" for="lik">Фильтр по лику святых</label>
                <form action="search.php" method="get" class="filter-form">
                    <select id="lik" name="category" class="filter-select" required>
                        <option value="" disabled selected>Выберите лик...</option>
                        <?php foreach ($catOptions as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="primary-btn">Найти по фильтру</button>
                </form>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
