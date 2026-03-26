<?php 
require 'db.php'; 

$stmt = $pdo->query("SELECT * FROM events ORDER BY event_date ASC LIMIT 3");
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Святцы - Главная</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="logo">СВЯТЦЫ</div>
        <div class="header-controls">
            <div class="search-bar">
                <input type="text" placeholder="Поиск по имени">
                <span>🔍</span>
            </div>
            <a href="calendar.html" class="header-btn">Календарь</a>
            <a href="search.html" class="header-btn">Фильтр по лику</a>
        </div>
    </header>

    <main>
        <h1 class="main-title">Удобный сайт для навигации по Святцам</h1>
        <div class="content-grid">
            
            <div class="column">
                <div class="column-title">Поиск по имени святых</div>
                <form action="search.php" method="GET" style="width: 100%; display: flex; justify-content: center;">
                    <div class="search-bar" style="background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; width: 100%; max-width: 300px; padding: 12px 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.04); margin-bottom: 20px;">
                        <input type="text" name="q" placeholder="Имя святого..." style="color: var(--text-main);">
                        <button type="submit" style="background: none; border: none; color: var(--accent); font-size: 18px; cursor: pointer;">🔍</button>
                    </div>
                </form>
            </div>

            <div class="column">
                <div class="column-title">Ближайшие события<br>православного календаря</div>
                <?php if (count($events) > 0): ?>
                    <?php foreach ($events as $event): ?>
                        <div class="card-box">
                            <strong><?= date('d.m.Y', strtotime($event['event_date'])) ?>:</strong>
                            <span style="margin-top: 5px; color: var(--text-light);">
                                <?= htmlspecialchars($event['title']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="card-box">Нет ближайших событий</div>
                <?php endif; ?>
                <a href="calendar.php" class="primary-btn">Перейти к календарю</a>
            </div>

            <div class="column">
                <div class="column-title">Фильтр по лику святых</div>
                <form action="search.php" method="GET" style="width: 100%; display: flex; flex-direction: column; align-items: center;">
                    <select name="category" class="filter-select">
                        <option value="" disabled selected>Выберите лик...</option>
                        <option value="apostles">Апостолы</option>
                        <option value="martyrs">Мученики</option>
                        <option value="prophets">Пророки</option>
                        <option value="saints">Святители</option>
                        <option value="reverend">Преподобные</option>
                    </select>
                    <button type="submit" class="primary-btn">Найти по фильтру</button>
                </form>
            </div>
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <div class="copyright">
                &copy; 2026 Сайт «Святцы». Все права защищены.
            </div>
            <div class="footer-links">
                Контакты: <a href="mailto:info@svyatcy.ru">info@svyatcy.ru</a> | +7 (999) 000-00-00
            </div>
        </div>
    </footer>
</body>
</html>