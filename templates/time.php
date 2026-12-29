<?php
// Filter nach Mitarbeiter (0 = alle) und allenfalls der Eintrag, der bearbeitet wird
$filter = (int)($_GET['filter'] ?? 0);
$edit = q('SELECT * FROM hours WHERE id=?', [(int)($_GET['edit'] ?? 0)])[0] ?? null;
$list = "?p=time&month=$month&filter=$filter";
?>
<h1><span class="badge"><?= icon('clock-outline') ?></span>Stunden erfassen</h1>
<?php $error = $_SESSION['error'] ?? null; unset($_SESSION['error']); if ($error && !$edit): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
<?= form('hours', 'newhours') ?><input type=hidden name=id value=""><label>Person <select name=employee required><?= options($filter ?: null) ?></select></label><label>Datum <input type=date name=day value="<?= date('Y-m-d') ?>" required></label><?= time_select('from', 'Von', '10:00') ?><?= time_select('to', 'Bis', '14:00') ?><button>Speichern</button></form>
<h1><span class="badge"><?= icon('calendar-month') ?></span>Erfasste Stunden</h1>
<form><input type=hidden name=p value=time><div class="monthnav"><?php foreach (['-1' => ['chevron-left', 'Vorheriger Monat'], '+1' => ['chevron-right', 'Nächster Monat']] as $step => [$arrow, $label]):
    $target = (new DateTimeImmutable("$month-01"))->modify("$step month")->format('Y-m');
    $link = '<a class="step" href="?p=time&amp;month=' . $target . '&amp;filter=' . $filter . '" title="' . $label . '" aria-label="' . $label . '">' . icon($arrow) . '</a>';
    if ((int)$step < 0): ?><?= $link ?><input type=month name=month value="<?= $month ?>" aria-label="Monat" onchange="this.form.submit()"><?php else: ?><?= $link ?><?php endif; endforeach ?></div><select name=filter aria-label="Person filtern" onchange="this.form.submit()"><option value=0>Alle Mitarbeitenden</option><?= options($filter, true) ?></select></form>
<table class="entries times"><?php
$rows = q('SELECT h.*,e.name FROM hours h JOIN employees e ON e.id=employee_id WHERE substr(day,1,7)=? AND (CAST(? AS INTEGER)=0 OR employee_id=CAST(? AS INTEGER)) ORDER BY day, time_from', [$month, $filter, $filter]);
// Aufeinanderfolgende Wochen erhalten abwechselnd eine andere Farbe
$week = null; $color = -1;
foreach ($rows as $h):
    $kw = date('W', strtotime($h['day']));
    if ($kw !== $week) { $week = $kw; $color++; } ?>
<tr class="wk<?= $color % 4 ?>"><td class=kw><span>KW <?= $kw ?></span><td class=date><?= ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'][(int)date('w', strtotime($h['day']))] . ', ' . date('d.m.Y', strtotime($h['day'])) ?><td><?= e($h['name']) ?><td><?= $h['time_from'] ? e($h['time_from'] . ' – ' . $h['time_to']) : '' ?><td><?= round($h['hours'], 2) ?> h<td>CHF <?= chf((int)$h['rate']) ?>/h<td><div class=actions><a class=edit href="<?= e("$list&edit={$h['id']}") ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= icon('pencil-outline') ?></a><?= form('delete') ?><input type=hidden name=id value=<?= $h['id'] ?>><button onclick="return confirm('Eintrag wirklich löschen?')" class=del title="Löschen" aria-label="Löschen"><?= icon('trash-can-outline') ?></button></form></div>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td>Keine Einträge in diesem Monat.<?php endif ?></table>
<?php if ($rows):
    // Bruttolohn wie auf der Lohnabrechnung, über alle angezeigten Personen
    $ids = array_column($rows, 'employee_id');
    $gross = 0;
    foreach ($employees as $x) if (in_array($x['id'], $ids)) $gross += payroll($x, $month)[0][1];
?>
<p class="monthtotal"><span>Total <?= count($rows) === 1 ? '1 Einsatz' : count($rows) . ' Einsätze' ?></span><strong><?= round(array_sum(array_column($rows, 'hours')), 2) ?> h · CHF <?= chf($gross) ?> brutto</strong></p>
<?php endif ?>
<?php
// Warnung für Wochen über der Stundengrenze im gewählten Monat.
// Ganze Kalenderwochen (Montag bis Sonntag), auch wenn sie in den Nachbarmonat reichen
$weekLimit = 8;
$first = new DateTimeImmutable("$month-01");
$from = $first->modify('monday this week')->format('Y-m-d');
$to = $first->modify('last day of this month')->modify('sunday this week')->format('Y-m-d');
$weeks = [];
foreach (q('SELECT h.day,h.hours,h.employee_id,e.name FROM hours h JOIN employees e ON e.id=employee_id WHERE day BETWEEN ? AND ? AND (CAST(? AS INTEGER)=0 OR employee_id=CAST(? AS INTEGER)) ORDER BY day, e.name', [$from, $to, $filter, $filter]) as $h) {
    $monday = (new DateTimeImmutable($h['day']))->modify('monday this week')->format('Y-m-d');
    $weeks[$monday][$h['employee_id']] ??= ['name' => $h['name'], 'hours' => 0];
    $weeks[$monday][$h['employee_id']]['hours'] += $h['hours'];
}
$warnings = [];
foreach ($weeks as $monday => $people) foreach ($people as $p)
    if (round($p['hours'], 2) > $weekLimit) $warnings[] = [new DateTimeImmutable($monday), $p];
if ($warnings): ?>
<div class="weekwarn" role="alert"><strong><span class="blink" aria-hidden="true">⚠</span> Mehr als <?= $weekLimit ?> Stunden pro Woche</strong><table><?php foreach ($warnings as [$start, $p]): ?>
<tr><td>KW <?= $start->format('W') ?><td><?= $start->format('d.m.') ?> – <?= $start->modify('+6 days')->format('d.m.Y') ?><td><?= e($p['name']) ?><td><?= round($p['hours'], 2) ?> h<?php endforeach ?></table></div>
<?php endif ?>
<?php if ($edit): // Bearbeiten im Popup; Schliessen führt zurück zur Liste ?>
<dialog id="hours-dialog" aria-labelledby="hours-title" data-show data-back="<?= e($list) ?>">
<?= form('hours', 'dialog-form') ?><input type=hidden name=id value="<?= $edit['id'] ?>">
<h2 id="hours-title"><?= icon('clock-edit-outline') ?>Eintrag bearbeiten</h2>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
<label>Person <select name=employee required><?= options((int)$edit['employee_id']) ?></select></label>
<label>Datum <input type=date name=day value="<?= e($edit['day']) ?>" required></label>
<div class="times-row"><?= time_select('from', 'Von', $edit['time_from'] ?? '10:00') ?><?= time_select('to', 'Bis', $edit['time_to'] ?? '14:00') ?></div>
<label class="rate">Stundensatz <input type=tel name=rate inputmode=decimal pattern="[0-9]+([.,][0-9]{1,2})?" title="Zahl mit höchstens 2 Nachkommastellen" value="<?= number_format((int)$edit['rate'] / 100, 2, '.', '') ?>"></label>
<label class="refresh" title="Erfasst: AHV/IV/EO <?= e($edit['pct_ahv']) ?> %, ALV <?= e($edit['pct_alv']) ?> %, Quellensteuer <?= e($edit['pct_qst']) ?> %, NBU <?= e($edit['pct_nbu']) ?> %"><input type=checkbox name=refresh value=1> Aktuelle Abzugssätze übernehmen</label>
<div class="buttons"><button type="button" class="cancel" data-close>Abbrechen</button><button>Änderungen speichern</button></div>
</form>
</dialog>
<?php endif ?>
