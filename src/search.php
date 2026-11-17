<?php
require 'db.php';
require_once __DIR__ . '/models/Event.php';
require_once __DIR__ . '/models/Category.php';

$searchQuery = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';

$catNames = Category::map($pdo);
$results = Event::search($pdo, $searchQuery, $category);

$hasFilters = $searchQuery !== '' || $category !== '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Поиск дней памяти по имени святого и фильтр по лику: апостолы, мученики, святители, преподобные, пророки, праздники.">
    <title>Святцы — Поиск</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php $navCurrent = 'search'; require __DIR__ . '/partials/header.php'; ?>

    <main>
        <h1 class="page-title">Поиск по святцам</h1>

        <form action="search.php" method="get" class="page-search-bar" role="search">
            <?php if ($category !== ''): ?>
                <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
            <?php endif; ?>
            <label class="visually-hidden" for="page-q">Имя святого</label>
            <input id="page-q" type="search" name="q" placeholder="Имя святого..." value="<?= htmlspecialchars($searchQuery) ?>" autocomplete="off">
            <button type="submit" aria-label="Найти">&#128269;</button>
        </form>

        <form id="filter" action="search.php" method="get" class="filter-form filter-form-inline">
            <?php if ($searchQuery !== ''): ?>
                <input type="hidden" name="q" value="<?= htmlspecialchars($searchQuery) ?>">
            <?php endif; ?>
            <label class="column-title" for="filter-lik">Фильтр по лику</label>
            <select id="filter-lik" name="category" class="filter-select">
                <option value="">Все лики</option>
                <?php foreach ($catNames as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value) ?>"<?= $category === $value ? ' selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="primary-btn">Показать</button>
        </form>

        <?php if ($category !== '' && isset($catNames[$category])): ?>
            <div class="active-filter">
                <span>Фильтр: <strong><?= $catNames[$category] ?></strong></span>
                <a href="search.php<?= $searchQuery !== '' ? '?q=' . urlencode($searchQuery) : '' ?>">Сбросить фильтр</a>
            </div>
        <?php endif; ?>

        <?php if ($hasFilters): ?>
            <h2>Результаты: найдено <?= count($results) ?></h2>
        <?php else: ?>
            <h2>Все записи: <?= count($results) ?></h2>
        <?php endif; ?>

        <div class="results-list">
            <?php if (count($results) > 0): ?>
                <?php foreach ($results as $event): ?>
                    <article class="result-card">
                        <h3><?= htmlspecialchars($event['title']) ?></h3>
                        <p><strong>Дата памяти:</strong> <?= date('d.m.Y', strtotime($event['event_date'])) ?></p>
                        <?php if (!empty($event['image_path'])): ?>
                            <img class="result-image" src="<?= htmlspecialchars($event['image_path']) ?>" alt="">
                        <?php endif; ?>
                        <?php if (!empty($event['description'])): ?>
                            <p><?= htmlspecialchars($event['description']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($catNames[$event['category']] ?? '')): ?>
                            <p class="result-lik"><?= $catNames[$event['category']] ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>По запросу «<?= htmlspecialchars($searchQuery !== '' ? $searchQuery : ($catNames[$category] ?? 'выбранный лик')) ?>» ничего не найдено.</p>
                    <p>Проверьте написание имени или откройте календарь: день памяти может быть записан под другим названием.</p>
                    <a class="primary-btn" href="calendar.php">Открыть календарь</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
