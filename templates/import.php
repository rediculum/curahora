<?php
// CSV-Import: Anleitung und Vorschau im Popup
$preview = isset($_SESSION['import']) ? import_check($_SESSION['import']) : null;
$error = $_SESSION['import_error'] ?? null; unset($_SESSION['import_error']);
$count = $preview ? array_count_values(array_column($preview, 'status')) + ['ok' => 0, 'skip' => 0, 'error' => 0] : null;
$sample = "\xEF\xBB\xBFMitarbeiter;Datum;Von;Bis;Stundensatz;AHV;ALV;Quellensteuer\r\nFelix Muster;03.11.2026;10:00;14:00;20.00;5.3;1.1;5\r\n";
?>
<h1><span class="badge"><?= icon('file-upload') ?></span>Datenimport</h1>
<p><button type="button" data-open="import-dialog">CSV importieren</button></p>

<dialog id="import-dialog" aria-labelledby="import-title"<?= $preview || $error ? ' data-show' : '' ?><?= $preview ? ' data-back="?p=admin"' : '' ?>>
<?php if (!$preview): ?>
<?= str_replace('<form ', '<form enctype="multipart/form-data" ', form('import_preview', 'dialog-form')) ?>
<h2 id="import-title"><?= icon('file-upload') ?>Einsätze importieren</h2>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
<p>So erstellst du die CSV-Datei in Excel oder LibreOffice:</p>
<ol>
<li>Erste Zeile: <code>Mitarbeiter;Datum;Von;Bis;Stundensatz;AHV;ALV;Quellensteuer</code></li>
<li>Darunter eine Zeile pro Einsatz. Datum als <code>03.11.2026</code>, Zeiten als <code>10:00</code> (Viertelstunden), Prozentsätze ohne %-Zeichen.</li>
<li>Stundensatz und Abzüge dürfen leer bleiben; dann gelten die aktuellen Werte. Eine Spalte <code>NBU</code> ist freiwillig.</li>
<li>Speichern als «CSV UTF-8».</li>
</ol>
<p><a href="data:text/csv;charset=utf-8,<?= rawurlencode($sample) ?>" download="import-vorlage.csv">Beispieldatei herunterladen</a></p>
<label>CSV-Datei <input type=file name=csv accept=".csv,text/csv" required></label>
<div class="buttons"><button type="button" class="cancel" data-close>Abbrechen</button><button>Vorschau anzeigen</button></div>
</form>
<?php else: ?>
<?= form('import_commit', 'dialog-form') ?>
<h2 id="import-title"><?= icon('file-upload') ?>Vorschau</h2>
<p><?= $count['ok'] ?> neu · <?= $count['skip'] ?> bereits vorhanden · <?= $count['error'] ?> fehlerhaft<?= $count['error'] ? ' (werden nicht importiert)' : '' ?></p>
<?php if ($totals = import_totals($preview)): ?>
<table class="preview"><tr><th>Monat<th>Name<th>Einsätze<th>Brutto<th>Netto
<?php foreach ($totals as $t): ?><tr><td><?= e(month_name($t['month']) . ' ' . substr($t['month'], 0, 4)) ?><td><?= e($t['name']) ?><td><?= $t['count'] ?><td><?= chf((int)round($t['gross'])) ?><td><?= chf($t['net']) ?><?php endforeach ?></table>
<?php endif ?>
<table class="preview"><tr><th>Zeile<th>Datum<th>Name<th>Zeit<th>Ansatz<th>Hinweis
<?php foreach ($preview as $r): ?><tr class="<?= $r['status'] ?>"><td><?= $r['line'] ?><td><?= $r['day'] ? date('d.m.Y', strtotime($r['day'])) : e($r['raw']) ?><td><?= e($r['name']) ?><td><?= e(($r['from'] ?? '?') . ' – ' . ($r['to'] ?? '?')) ?><td><?= $r['rate'] === null ? '' : chf($r['rate']) ?><td><?= e($r['note']) ?><?php endforeach ?></table>
<div class="buttons"><button type="button" class="cancel" data-close>Abbrechen</button><?php if ($count['ok']): ?><button><?= $count['ok'] === 1 ? '1 Einsatz' : $count['ok'] . ' Einsätze' ?> importieren</button><?php endif ?></div>
</form>
<?php endif ?>
</dialog>
