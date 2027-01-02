<?php
declare(strict_types=1);
// Statusseite für die Überwachung (?p=health): «OK» mit Status 200, sonst 503.
// Läuft vor Session und db.php, damit eine fehlende Datenbank auffällt und nicht neu angelegt wird
function health_ok(): bool {
    $file = getenv('ABRECHNUNG_DB') ?: __DIR__ . '/../data/database.sqlite';
    if (!is_file($file)) return false;
    try {
        $db = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
        if ($db->query('PRAGMA quick_check')->fetchColumn() !== 'ok') return false;
        $db->query('SELECT 1 FROM employees, hours, settings LIMIT 1')->fetchAll();
        // Schreibrechte prüfen, ohne etwas zu ändern
        $db->exec('BEGIN IMMEDIATE');
        $db->exec('ROLLBACK');
        return true;
    } catch (PDOException $e) {
        error_log('Curahora health: ' . $e->getMessage());
        return false;
    }
}
