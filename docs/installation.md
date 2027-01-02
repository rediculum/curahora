# Installation und Konfiguration

Zurück zum [README](../README.md), dort stehen auch die Voraussetzungen.

## Datenbank

Die Datenbank wird beim ersten Aufruf angelegt.

| Einstellung | Bedeutung |
|---|---|
| `ABRECHNUNG_DB` | Pfad zur SQLite-Datei (Umgebungsvariable beim PHP-Prozess) |
| ohne Variable | `data/database.sqlite` im Projektordner |

Der PHP-Benutzer braucht Schreibrechte auf den **Ordner** der Datenbank, nicht nur auf die Datei. Den Ordner ausserhalb von `public/` halten.

## nginx

Als `root` nur den Ordner `public/` freigeben. Gekürztes Beispiel:

```nginx
server {
    listen 443 ssl;
    server_name curahora.example.com;
    # ssl_certificate und ssl_certificate_key ergänzen

    root /var/www/curahora/public;
    index index.php;

    auth_basic "Curahora";
    auth_basic_user_file /etc/nginx/curahora.htpasswd;

    location / {
        try_files $uri $uri/ =404;
    }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass php:9000;   # anpassen
    }
    # Nur die Statusseite ist ohne Passwort erreichbar, mit fest vorgegebener Anfrage
    location = /health {
        auth_basic off;
        allow all;               # nötig, falls oben eine IP-Liste mit «deny all» steht
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_param REQUEST_METHOD GET;
        fastcgi_param QUERY_STRING p=health;
        fastcgi_pass php:9000;   # anpassen
    }
    location ~ \.php$ { return 404; }
}
```

Laufen nginx und PHP-FPM in getrennten Containern, muss die App in beiden unter demselben Pfad liegen.

## Passwortschutz

**Die App hat keine eigene Anmeldung.** Sie speichert IBAN, AHV-Nummern und Löhne und darf deshalb nie ungeschützt erreichbar sein. Vorgesehen ist HTTP Basic Auth im Webserver, **nur zusammen mit HTTPS**:

```sh
printf 'benutzer:%s\n' "$(openssl passwd -apr1)" > curahora.htpasswd
```

Zusätzlich empfiehlt sich, den Zugriff auf Heimnetz oder VPN zu beschränken.

## Überwachung

`/health` antwortet mit Status 200 und `OK`, wenn PHP läuft und die Datenbank lesbar, unbeschädigt und beschreibbar ist, sonst mit 503. Die Seite zeigt keine Daten und ändert nichts. Nach einer neuen Installation die App zuerst einmal öffnen, damit die Datenbank existiert.

Beispiel für [Uptime Kuma](https://github.com/louislam/uptime-kuma): Typ «HTTP(s) - Keyword», URL `https://curahora.example.com/health`, Keyword `OK`. Die Adresse ist im nginx-Beispiel oben vom Passwortschutz ausgenommen; ohne diesen Eintrag geht `/?p=health`. Antwortet `/health` mit 403, sperrt eine IP-Liste (`deny all`) den Zugriff: `allow all;` im Abschnitt `/health` hebt das auf, oder `allow` mit der festen IP der Überwachung und `deny all;` lässt nur diese zu.

## Erste Schritte

1. In der **Verwaltung** Arbeitgeber und Mitarbeitende erfassen, die Beispielpersonen ersetzen.
2. **Abzugssätze und Lohngrenzen prüfen.** Die Quellensteuer ist mit 5 % vorbelegt, der NBU-Satz mit 1.432 % (den Satz der eigenen Unfallversicherung eintragen); die Lohngrenzen werden in der Verwaltung je Jahr erfasst.
3. Unter **Zeiterfassung** die Einsätze eintragen.
4. Unter **Lohnabrechnung** Person und Monat wählen und drucken.

## CSV-Import

Verwaltung → **CSV importieren**. Vorher die Datenbank sichern.

```csv
Mitarbeiter;Datum;Von;Bis;Stundensatz;AHV;ALV;Quellensteuer
Felix Muster;03.11.2026;10:00;14:00;20.00;5.3;1.1;5
```

- Pflichtspalten: `Mitarbeiter`, `Datum`, `Von`, `Bis`
- Leere oder fehlende Stundensätze und Abzüge werden mit den aktuellen Werten ergänzt
- Optionale Spalte `NBU`; ohne sie gilt die Einstellung der Person
- Unbekannte Namen werden neu angelegt (dann ist der Stundensatz nötig)
- Höchstens 1000 Zeilen und 200 KB pro Datei

## Daten und Sicherung

Alle Daten liegen in der SQLite-Datei. Gehören `-wal`- und `-shm`-Dateien dazu, werden sie mitgesichert. Am sichersten ist eine Sicherung, während niemand arbeitet.

Für ein Update die Programmdateien ersetzen; die Datenbank bleibt bestehen. Vorher sichern, und einen allfälligen Ordner `data/` nicht löschen.

## Aufbau

```
public/      index.php, style.css, theme.js, Favicons
src/         Datenbank mit Startwerten, Lohnberechnung, QR-Code, Import, Statusseite, Version
templates/   HTML-Ansichten
docs/        Anleitung und Bildschirmfotos
```
