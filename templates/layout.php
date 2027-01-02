<!doctype html><html lang="de-CH"<?= $colorblind ? ' data-palette="colorblind"' : '' ?>><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $page === 'stats' ? e(file_title('Statistik', preg_match('/^\d{4}$/D', $_GET['year'] ?? '') ? $_GET['year'] : date('Y'), 'Curahora')) : ($page === 'payroll' && $emp ? e(file_title('Lohnabrechnung', $emp['name'], str_replace('-', '', $month)))
    : ($page === 'time' ? e(file_title('Wochenplan', $set['employer_name'], 'KW' . week_monday($_GET['week'] ?? '')->format('W')))
    : ($page === 'year' ? e(file_title('Jahresübersicht', $set['employer_name'], overview_year($_GET['year'] ?? ''))) : 'Curahora'))) ?></title>
<meta name="application-name" content="Curahora"><meta name="apple-mobile-web-app-title" content="Curahora">
<link rel="icon" href="favicon.ico?v=<?= APP_VERSION ?>" sizes="48x48"><link rel="icon" href="favicon.svg?v=<?= APP_VERSION ?>" type="image/svg+xml"><link rel="apple-touch-icon" href="apple-touch-icon.png?v=<?= APP_VERSION ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap">
<link rel="stylesheet" href="style.css?v=<?= e(APP_VERSION) ?>">
<script src="theme.js?v=<?= e(APP_VERSION) ?>"></script>
<?php // Je Seite: Eintrag im Menü, Titel in der Kopfzeile, Symbol
$pages = ['time' => ['Zeiterfassung', 'Stunden erfassen', 'clock-outline'], 'payroll' => ['Lohnabrechnung', 'Lohnabrechnung erstellen', 'cash-multiple'],
    'year' => ['Jahresübersicht', 'Jahresübersicht', 'calendar-month'], 'stats' => ['Statistik', 'Statistik', 'chart-box-outline'], 'admin' => ['Verwaltung', 'Verwaltung', 'cog']]; ?>
<nav><button type="button" id="menu-toggle" aria-label="Menü" aria-expanded="false" aria-controls="menu"><?= icon('menu') . icon('close') ?></button>
<div class="apptitle"><div class="title"><span class="badge"><?= icon($pages[$page][2]) ?></span><h1><?= $pages[$page][1] ?></h1></div>
<?php readfile(__DIR__ . '/logo.svg') ?>
<span class="who"><?= e(trim($set['employer_name'] ?? '')) ?></span></div>
<button type="button" id="theme" title="Design: Automatisch" aria-label="Design: Automatisch"><svg data-mode="auto" viewBox="0 0 24 24" aria-hidden="true"><path d="M14.3,16L13.6,14H10.4L9.7,16H7.8L11,7H13L16.2,16H14.3M20,8.69V4H15.31L12,0.69L8.69,4H4V8.69L0.69,12L4,15.31V20H8.69L12,23.31L15.31,20H20V15.31L23.31,12L20,8.69M10.85,12.65H13.15L12,9L10.85,12.65Z"/></svg><svg data-mode="light" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.55 19.09L4.96 20.5L6.76 18.71L5.34 17.29M12 6C8.69 6 6 8.69 6 12S8.69 18 12 18 18 15.31 18 12C18 8.68 15.31 6 12 6M20 13H23V11H20M17.24 18.71L19.04 20.5L20.45 19.09L18.66 17.29M20.45 5L19.04 3.6L17.24 5.39L18.66 6.81M13 1H11V4H13M6.76 5.39L4.96 3.6L3.55 5L5.34 6.81L6.76 5.39M1 13H4V11H1M13 20H11V23H13"/></svg><svg data-mode="dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.75,4.09L15.22,6.03L16.13,9.09L13.5,7.28L10.87,9.09L11.78,6.03L9.25,4.09L12.44,4L13.5,1L14.56,4L17.75,4.09M21.25,11L19.61,12.25L20.2,14.23L18.5,13.06L16.8,14.23L17.39,12.25L15.75,11L17.81,10.95L18.5,9L19.19,10.95L21.25,11M18.97,15.95C19.8,15.87 20.69,17.05 20.16,17.8C19.84,18.25 19.5,18.67 19.08,19.07C15.17,23 8.84,23 4.94,19.07C1.03,15.17 1.03,8.83 4.94,4.93C5.34,4.53 5.76,4.17 6.21,3.85C6.96,3.32 8.14,4.21 8.06,5.04C7.79,7.9 8.75,10.87 10.95,13.06C13.14,15.26 16.1,16.22 18.97,15.95M17.33,17.97C14.5,17.81 11.7,16.64 9.53,14.5C7.36,12.31 6.2,9.5 6.04,6.68C3.23,9.82 3.34,14.64 6.35,17.66C9.37,20.67 14.19,20.78 17.33,17.97Z"/></svg></button>
<div id="menu"><?php foreach ($pages as $k => [$l, , $i]) echo "<a href='?p=$k'" . ($page === $k ? " class=on aria-current=page" : "") . ">" . icon($i) . "<span>$l</span></a>"; ?></div></nav>
<?php require __DIR__ . "/$page.php"; ?>
<?php if (isset($_SESSION['notice'])): ?><div class="toast" role="status"><?= e($_SESSION['notice']) ?></div><?php unset($_SESSION['notice']); endif ?>
<footer class="version"><a href="https://github.com/rediculum/curahora" target="_blank" rel="noopener noreferrer">Curahora</a> <?= APP_VERSION ?> – PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION ?></footer>
</html>
