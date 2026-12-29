<?php
// Stunden erfassen und darunter die Woche; ein Klick auf einen Einsatz öffnet ihn zum Bearbeiten
$edit = q('SELECT * FROM hours WHERE id=?', [(int)($_GET['edit'] ?? 0)])[0] ?? null;
// Gezeigt wird die Woche aus der Adresse, sonst die des bearbeiteten Eintrags, sonst die aktuelle
$requested = $_GET['week'] ?? $edit['day'] ?? '';
$week = preg_match('/^20\d\d-\d\d-\d\d$/D', $requested) && strtotime($requested) ? $requested : date('Y-m-d');
$monday = (new DateTimeImmutable($week))->modify('monday this week');
$list = '?p=time&week=' . $monday->format('Y-m-d');
?>
<h1><span class="badge"><?= icon('clock-outline') ?></span>Stunden erfassen</h1>
<?php $error = $_SESSION['error'] ?? null; unset($_SESSION['error']); if ($error && !$edit): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
<?= form('hours', 'newhours') ?><input type=hidden name=id value=""><label>Person <select name=employee required><?= options() ?></select></label><label>Datum <input type=date name=day value="<?= date('Y-m-d') ?>" required></label><?= time_select('from', 'Von', '10:00') ?><?= time_select('to', 'Bis', '14:00') ?><button>Speichern</button></form>
<?php require __DIR__ . '/plan.php'; ?>
<?php if ($edit): // Bearbeiten im Popup; Schliessen führt zurück zur Liste ?>
<dialog id="hours-dialog" aria-labelledby="hours-title" data-show data-back="<?= e($list) ?>">
<?= form('hours', 'dialog-form') ?><input type=hidden name=id value="<?= $edit['id'] ?>">
<h2 id="hours-title"><?= icon('clock-edit-outline') ?>Eintrag bearbeiten</h2>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
<div class="who-row"><label>Person <select name=employee required><?= options((int)$edit['employee_id']) ?></select></label>
<label>Datum <input type=date name=day value="<?= e($edit['day']) ?>" required></label></div>
<div class="times-row"><?= time_select('from', 'Von', $edit['time_from'] ?? '10:00') ?><?= time_select('to', 'Bis', $edit['time_to'] ?? '14:00') ?></div>
<label class="rate">Stundensatz <input type=tel name=rate inputmode=decimal pattern="[0-9]+([.,][0-9]{1,2})?" title="Zahl mit höchstens 2 Nachkommastellen" value="<?= number_format((int)$edit['rate'] / 100, 2, '.', '') ?>"></label>
<label class="refresh" title="Erfasst: AHV/IV/EO <?= e($edit['pct_ahv']) ?> %, ALV <?= e($edit['pct_alv']) ?> %, Quellensteuer <?= e($edit['pct_qst']) ?> %, NBU <?= e($edit['pct_nbu']) ?> %"><input type=checkbox name=refresh value=1> Aktuelle Abzugssätze übernehmen</label>
<div class="buttons"><button class="remove" form="delete-entry" onclick="return confirm('Eintrag wirklich löschen?')">Löschen</button><button type="button" class="cancel" data-close>Abbrechen</button><button>Speichern</button></div>
</form>
<?php // Eigenes Formular, damit die Eingabetaste im Fenster speichert und nicht löscht ?>
<?= str_replace('<form ', '<form id="delete-entry" hidden ', form('delete')) ?><input type=hidden name=id value="<?= $edit['id'] ?>"></form>
</dialog>
<?php endif ?>
