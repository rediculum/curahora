<?php
// Stunden oder private Termine erfassen und darunter die Woche; ein Klick auf einen Eintrag öffnet ihn zum Bearbeiten
$edit = q('SELECT * FROM hours WHERE id=?', [(int)($_GET['edit'] ?? 0)])[0] ?? null;
$private = $edit ? null : q('SELECT * FROM appointments WHERE id=?', [(int)($_GET['private'] ?? 0)])[0] ?? null;
// Gezeigt wird die Woche aus der Adresse, sonst die des bearbeiteten Eintrags, sonst die aktuelle
$requested = $_GET['week'] ?? $edit['day'] ?? $private['day'] ?? '';
$week = preg_match('/^20\d\d-\d\d-\d\d$/D', $requested) && strtotime($requested) ? $requested : date('Y-m-d');
$monday = (new DateTimeImmutable($week))->modify('monday this week');
// Umschalter über dem Formular: «Einsatz» oder «Privater Termin»; die Wahl bleibt beim Blättern erhalten
$kind = ($_GET['kind'] ?? '') === 'private' ? '&kind=private' : '';
$base = '?p=time&week=' . $monday->format('Y-m-d');
$list = $base . $kind;
$error = $_SESSION['error'] ?? null; unset($_SESSION['error']);
// Nach einem Fehler die Eingaben des Termins wieder anzeigen
$old = $_SESSION['private_old'] ?? null; unset($_SESSION['private_old']);
$val = fn(string $k, string $default): string => (string)($old[$k] ?? $private[$k] ?? $default);
$clock = fn(string $k, string $default): string => isset($old[$k . '_h'], $old[$k . '_m']) ? $old[$k . '_h'] . ':' . $old[$k . '_m'] : ($private["time_$k"] ?? $default);
?>
<h1><span class="badge"><?= icon('clock-outline') ?></span>Stunden erfassen</h1>
<div class="kind"><a href="<?= e($base) ?>"<?= $kind ? '' : ' class=on aria-current=true' ?>>Einsatz</a><a href="<?= e($base) ?>&amp;kind=private"<?= $kind ? ' class=on aria-current=true' : '' ?>>Privater Termin</a></div>
<?php if ($error && !$edit && !$private): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
<?php if ($kind): // Solange ein Termin im Fenster offen ist, bleibt dieses Formular leer
    $new = $private ? null : $old; ?>
<?= form('private', 'newhours private') ?><input type=hidden name=id value=""><label class="title">Titel <input name=title maxlength=100 list=titles autocomplete=off value="<?= $new ? e($val('title', '')) : '' ?>" required></label><label>Datum <input type=date name=day value="<?= $new ? e($val('day', '')) : date('Y-m-d') ?>" required></label><?= time_select('from', 'Von', $new ? $clock('from', '10:00') : '10:00') ?><?= time_select('to', 'Bis', $new ? $clock('to', '11:00') : '11:00') ?><?= swatches($new ? color_value($new['color'] ?? null) : 0) ?><button>Speichern</button></form>
<?php else: // Vorgewählt ist die Person des zuletzt erfassten Einsatzes, am selben Tag auch dessen Datum, sonst heute
    $last = q('SELECT employee_id FROM hours JOIN employees ON employees.id = employee_id WHERE active = 1 ORDER BY hours.id DESC LIMIT 1')[0]['employee_id'] ?? null;
    [$entered, $lastDay] = explode(' ', $set['last_day'] ?? '') + ['', '']; ?>
<?= form('hours', 'newhours') ?><input type=hidden name=id value=""><label>Person <select name=employee required><?= options($last) ?></select></label><label>Datum <input type=date name=day value="<?= e($entered === date('Y-m-d') ? $lastDay : date('Y-m-d')) ?>" required></label><?= time_select('from', 'Von', '10:00') ?><?= time_select('to', 'Bis', '14:00') ?><button>Speichern</button></form>
<?php endif ?>
<?php if ($kind || $private): // Bisherige Titel als Vorschläge, die zuletzt verwendeten zuerst ?>
<datalist id="titles"><?php foreach (q('SELECT title FROM appointments GROUP BY title ORDER BY MAX(day) DESC LIMIT 20') as $r): ?><option value="<?= e($r['title']) ?>"><?php endforeach ?></datalist>
<?php endif ?>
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
<?php elseif ($private): ?>
<dialog id="hours-dialog" aria-labelledby="hours-title" data-show data-back="<?= e($list) ?>">
<?= form('private', 'dialog-form') ?><input type=hidden name=id value="<?= $private['id'] ?>">
<h2 id="hours-title"><?= icon('clock-edit-outline') ?>Privaten Termin bearbeiten</h2>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif ?>
<label>Titel <input name=title maxlength=100 list=titles autocomplete=off value="<?= e($val('title', '')) ?>" required></label>
<label>Datum <input type=date name=day value="<?= e($val('day', '')) ?>" required></label>
<div class="times-row"><?= time_select('from', 'Von', $clock('from', '10:00')) ?><?= time_select('to', 'Bis', $clock('to', '11:00')) ?></div>
<?= swatches($old ? color_value($old['color'] ?? null) : (int)$private['color']) ?>
<div class="buttons"><button class="remove" form="delete-entry" onclick="return confirm('Termin wirklich löschen?')">Löschen</button><button type="button" class="cancel" data-close>Abbrechen</button><button>Speichern</button></div>
</form>
<?= str_replace('<form ', '<form id="delete-entry" hidden ', form('delete_private')) ?><input type=hidden name=id value="<?= $private['id'] ?>"></form>
</dialog>
<?php endif ?>
