<?php
// Wochenplan unter der Erfassung; $monday und $items kommen aus time.php
$sunday = $monday->modify('+6 days');
$hours = q('SELECT id entry, employee_id id, day, time_from f, time_to t FROM hours WHERE day BETWEEN ? AND ? AND time_from IS NOT NULL ORDER BY day, time_from, time_to',
    [$monday->format('Y-m-d'), $sunday->format('Y-m-d')]);

// Der Vorname genügt, ausser er kommt zweimal vor
$color = person_colors();
$firsts = array_count_values(array_map(fn($x) => strtok($x['name'], ' '), $employees));
$names = [];
foreach ($employees as $x) $names[$x['id']] = $firsts[strtok($x['name'], ' ')] > 1 ? $x['name'] : strtok($x['name'], ' ');

// Einsätze und private Termine in einer gemeinsamen, nach Zeit sortierten Liste
$entries = array_map(fn($r) => $r + ['name' => $names[$r['id']], 'c' => $color[$r['id']], 'class' => '', 'link' => "$list&edit={$r['entry']}"], $hours);
foreach (q('SELECT id, title, day, time_from f, time_to t, color FROM appointments WHERE day BETWEEN ? AND ?', [$monday->format('Y-m-d'), $sunday->format('Y-m-d')]) as $r)
    $entries[] = $r + ['name' => $r['title'], 'c' => color_var((int)$r['color']), 'class' => ' private', 'link' => "$list&private={$r['id']}"];
usort($entries, fn($a, $b) => [$a['day'], $a['f'], $a['t']] <=> [$b['day'], $b['f'], $b['t']]);

// Raster von 8 bis 18 Uhr, bei früheren oder späteren Einsätzen grösser
$minutes = fn(string $time): int => (int)substr($time, 0, 2) * 60 + (int)substr($time, 3, 2);
$first = min([8, ...array_map(fn($r) => intdiv($minutes($r['f']), 60), $entries)]);
$last = max([18, ...array_map(fn($r) => (int)ceil($minutes($r['t']) / 60), $entries)]);

// Gleichzeitige Einsätze stehen nebeneinander: je Gruppe von Überschneidungen die erste freie Spur
$days = array_fill(0, 7, []);
foreach ($entries as $r) $days[(int)date('N', strtotime($r['day'])) - 1][] = $r;
foreach ($days as &$items) {
    $group = []; $lanes = []; $end = '';
    $close = function () use (&$items, &$group, &$lanes) {
        foreach ($group as $i) $items[$i]['lanes'] = count($lanes);
        $group = []; $lanes = [];
    };
    foreach ($items as $i => $r) {
        if ($r['f'] >= $end) $close();
        for ($lane = 0; isset($lanes[$lane]) && $lanes[$lane] > $r['f']; $lane++);
        $lanes[$lane] = $r['t']; $items[$i]['lane'] = $lane; $group[] = $i;
        $end = max($end, $r['t']);
    }
    $close();
}
unset($items);

$weekdays = ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'];
$date = fn(DateTimeImmutable $d): string => $d->format('j') . '. ' . month_name($d->format('Y-m'));
// z. B. «4. – 10. Januar 2027» oder «28. Dezember 2026 – 3. Januar 2027»
$range = ($monday->format('Y-m') === $sunday->format('Y-m') ? $monday->format('j') . '.'
    : $date($monday) . ($monday->format('Y') === $sunday->format('Y') ? '' : ' ' . $monday->format('Y'))) . ' – ' . $date($sunday) . ' ' . $sunday->format('Y');
$step = fn(string $weeks, string $arrow, string $label): string => '<a class="step" href="?p=time&amp;week=' . $monday->modify($weeks)->format('Y-m-d') . e($kind)
    . '" title="' . $label . '" aria-label="' . $label . '">' . icon($arrow) . '</a>';
?>
<div class="weeknav"><?= $step('-1 week', 'chevron-left', 'Vorherige Woche') ?><strong>KW <?= (int)$monday->format('W') ?> · <?= $range ?></strong><?= $step('+1 week', 'chevron-right', 'Nächste Woche') ?><a class="step today" href="?p=time<?= e($kind) ?>" title="Zur aktuellen Woche">Heute</a><button type="button" class="printbtn" onclick="window.print()" title="Drucken / als PDF speichern" aria-label="Drucken / als PDF speichern"><?= icon('printer') ?></button><button type="button" class="printbtn" id="plan-image" title="Als Bild teilen oder speichern" aria-label="Als Bild teilen oder speichern"><?= icon('image') ?></button></div>
<?php // Kopf und Querformat gelten nur für den Ausdruck ?>
<style>@media print{@page{size:A4 landscape;margin:10mm}}</style>
<div class="plan-title"><span><?= trim($set['employer_name']) !== '' ? 'Betreuung ' . e(trim($set['employer_name'])) : '' ?></span><h2>Wochenplan KW <?= (int)$monday->format('W') ?></h2><span><?= $monday->format('Y') === $sunday->format('Y') ? $monday->format('Y') : $monday->format('Y') . ' / ' . $sunday->format('Y') ?></span></div>

<div class="plan" style="--hours:<?= $last - $first ?>">
<div class="plan-times"><div class="plan-head"></div><div class="plan-body"><?php for ($h = $first; $h < $last; $h++): ?><span><?= sprintf('%02d:00', $h) ?></span><?php endfor ?></div></div>
<?php foreach ($days as $i => $items): ?>
<div><div class="plan-head"><b><?= $weekdays[$i] ?></b><small><?= $date($monday->modify("+$i days")) ?></small></div><div class="plan-body">
<?php foreach ($items as $r): $time = $r['f'] . '–' . $r['t']; ?>
<a class="shift<?= $r['class'] ?>" href="<?= e($r['link']) ?>" title="<?= e($r['name'] . ', ' . $time) ?> bearbeiten" style="--c:<?= $r['c'] ?>;--from:<?= round($minutes($r['f']) / 60 - $first, 2) ?>;--length:<?= round(($minutes($r['t']) - $minutes($r['f'])) / 60, 2) ?>;--lane:<?= $r['lane'] ?>;--lanes:<?= $r['lanes'] ?>"><b><?= e($r['name']) ?></b><small><?= $time ?></small></a>
<?php endforeach ?></div></div>
<?php endforeach ?>
</div>

<p class="plan-foot">Curahora <?= APP_VERSION ?></p>
<div class="plan-list"><?php foreach ($days as $i => $items): if (!$items) continue; ?>
<div class="day"><h2><?= $weekdays[$i] ?>, <?= $date($monday->modify("+$i days")) ?></h2>
<?php foreach ($items as $r): ?><a class="<?= trim($r['class']) ?>" href="<?= e($r['link']) ?>" style="--c:<?= $r['c'] ?>"><span><?= $r['f'] . '–' . $r['t'] ?></span><b><?= e($r['name']) ?></b></a><?php endforeach ?></div>
<?php endforeach ?></div>
<?php if (!$hours): ?><p>In dieser Woche sind keine Stunden erfasst.</p><?php endif ?>
<?php // Totale der gezeigten Woche und ihres Monats (massgebend ist der Donnerstag), Brutto wie auf der Abrechnung
$count = fn(int $n): string => $n === 1 ? '1 Einsatz' : "$n Einsätze";
$weekRows = q('SELECT employee_id, day, rate, SUM(hours) h, SUM(hours * rate) a, COUNT(*) n FROM hours WHERE day BETWEEN ? AND ? GROUP BY employee_id, day, rate',
    [$monday->format('Y-m-d'), $sunday->format('Y-m-d')]);
$month = $monday->modify('+3 days')->format('Y-m');
$monthRow = q('SELECT COALESCE(SUM(hours),0) h, COUNT(*) n FROM hours WHERE substr(day,1,7)=?', [$month])[0];
$monthGross = 0;
foreach ($employees as $x) $monthGross += payroll($x, $month)[0][1];
?>
<div class="totals">
<p><span>Woche (KW <?= (int)$monday->format('W') ?>) · <?= $count((int)array_sum(array_column($weekRows, 'n'))) ?></span><strong><?= round(array_sum(array_column($weekRows, 'h')), 2) ?> h · CHF <?= chf((int)array_sum(array_map(fn($r) => (int)round($r['a']), $weekRows))) ?> brutto</strong></p>
<p><span>Monat <?= month_name($month) ?> · <?= $count((int)$monthRow['n']) ?></span><strong><?= round($monthRow['h'], 2) ?> h · CHF <?= chf($monthGross) ?> brutto</strong></p>
</div>
