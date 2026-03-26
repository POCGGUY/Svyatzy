<?php
require 'db.php';

$searchQuery = $_GET['q'] ?? '';
$category = $_GET['category'] ?? '';

$sql = "SELECT * FROM events WHERE 1=1";
$params =[];

if ($searchQuery !== '') {
    $sql .= " AND title ILIKE :q";
    $params['q'] = '%' . $searchQuery . '%';
}

if ($category !== '') {
    $sql .= " AND category = :category";
    $params['category'] = $category;
}

$sql .= " ORDER BY event_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$catNames =[
    'apostles' => 'Апостолы', 'martyrs' => 'Мученики', 
    'prophets' => 'Пророки', 'saints' => 'Святители', 'reverend' => 'Преподобные'
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Святцы - Результаты</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="logo">СВЯТЦЫ</div>
        <div class="header-controls">
            <a href="index.php" class="header-btn">На главную</a>
            <a href="calendar.php" class="header-btn">Календарь</a>
        </div>
    </header>

    <main>
        <form action="search.php" method="GET" class="page-search-bar">
            <input type="text" name="q" placeholder="Поиск святых..." value="<?= htmlspecialchars($searchQuery) ?>">
            <button type="submit" style="background:none;border:none;color:var(--accent);font-size:18px;cursor:pointer;">🔍</button>
        </form>

        <?php if ($category !== ''): ?>
            <div class="active-filter">
                <span>Фильтр: <strong><?= $catNames[$category] ?? $category ?></strong> </span>
                <a href="search.php" style="margin-left: 10px; color: var(--accent); text-decoration: none;">Сбросить фильтр ✖</a>
            </div>
        <?php endif; ?>

        <h2>Результаты: найдено <?= count($results) ?></h2><br>

        <div class="results-list">
            <?php if (count($results) > 0): ?>
                <?php foreach ($results as $event): ?>
                    <div class="result-card">
                        <h3><?= htmlspecialchars($event['title']) ?></h3>
                        <p><strong>Дата памяти:</strong> <?= date('d.m.Y', strtotime($event['event_date'])) ?></p>
                        <p style="margin-top: 5px;"><?= htmlspecialchars($event['description']) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>По вашему запросу ничего не найдено.</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>