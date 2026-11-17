<?php
$navCurrent = $navCurrent ?? '';
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $viewPath = basename($_SERVER['SCRIPT_NAME'] ?? 'page');
        $viewStmt = $pdo->prepare('INSERT INTO page_views (path) VALUES (:path)');
        $viewStmt->execute(['path' => $viewPath]);
    } catch (Throwable $e) {
    }
}
?>
<header>
    <a class="logo" href="index.php">СВЯТЦЫ</a>
    <div class="header-controls">
        <form class="search-bar" action="search.php" method="get" role="search">
            <label class="visually-hidden" for="header-q">Поиск по имени святого</label>
            <input id="header-q" type="search" name="q" placeholder="Поиск по имени" autocomplete="off">
            <button type="submit" aria-label="Найти">&#128269;</button>
        </form>
        <?php $adminUrl = getenv('ADMIN_URL') ?: ''; ?>
        <?php if ($adminUrl !== ''): ?>
            <a href="<?= htmlspecialchars($adminUrl) ?>" class="header-btn">Панель</a>
        <?php endif; ?>
        <a href="calendar.php" class="header-btn"<?= $navCurrent === 'calendar' ? ' aria-current="page"' : '' ?>>Календарь</a>
        <a href="search.php#filter" class="header-btn"<?= $navCurrent === 'search' ? ' aria-current="page"' : '' ?>>Фильтр по лику</a>
    </div>
</header>
