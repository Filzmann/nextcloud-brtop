# Filzmann BR TOP- und Sitzungsverwaltung

Die BR-TOP- und Sitzungsverwaltung organisiert Sitzungen des Betriebsrats: von der
Einladung über die Tagesordnung (TOP-Liste) bis zu Protokoll und Beschlussvorlagen.

## Für Anwenderinnen und Anwender

### Sitzungsliste (Hauptansicht)

Die Startseite listet alle Sitzungen mit Datum, Uhrzeit und Titel. Über den
Plus-Button legen Sie eine neue Sitzung an, über die Aktions-Icons bearbeiten oder
löschen Sie bestehende Sitzungen.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Sitzung mit TOP-Liste und Protokoll (Bedienung)

In der Sitzungsansicht verwalten Sie die TOP-Liste: Titel anlegen und bearbeiten,
Einträge per Hoch/Runter verschieben, Gliederungsebenen ändern (rein/raus), Einträge
als Gliederung, Bericht, Beratung oder Beschluss kennzeichnen. Der Ladungsstatus zeigt,
ob bereits eine Ladungsliste erzeugt wurde; „Verhinderungen prüfen“ gleicht
Kalenderdaten mit den BR-Mitgliedern ab. Das Protokoll wird aus den TOPs und
Protokollblöcken erzeugt; Dokumente (Einladung, Protokoll) werden aus den
konfigurierten Vorlagen generiert.

![Bedienung einer Sitzung mit TOP-Liste mit synthetischen Demo-Daten](screenshots/bedienung.png)

### Legislaturen und Verhinderungen

Legislaturen kapseln Einstellungen und sind nach Aktivierung versiegelt; erzeugte
Einladungssnapshots bleiben unverändert. Die Verhinderungsansicht zeigt pro
Sitzungsdatum die gemeldeten Abwesenheiten der Mitglieder als Vorbelegung — erst die
administrative Bestätigung wirkt auf die Nachladung.

## Für Administratorinnen und Administratoren

### Einrichtung

Aktivieren Sie die App; die Dokumentkonfiguration (Organisationsstammdaten,
Ausschusskatalog, Anreden, Einladungs- und Protokolltexte, Vorlagen) richten Sie im
Admin-Bereich ein. BR-Fachrechte kommen aus der nativen Gremiengruppe bzw. der
Berechtigungsmatrix; ohne Berechtigung erscheint ein entsprechender Hinweis.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ brtop:demo:seed` erzeugt eine synthetische Demo-Sitzung mit Demo-TOPs und
-Beschlüssen sowie ein Demokonto; `occ brtop:demo:cleanup` entfernt alles wieder.
Der Datenschutzbeauftragte kann den Demo-Content zentral über `flz_organization`
(de-)aktivieren.

### Querverträge zu anderen Apps

- **brsprechstundenbuch** liefert den Sprechstundenbericht als TOP 4 der Sitzung —
  dafür ist es ratsam, beide Apps zusammen zu betreiben.
- **flz_permission_matrix** stellt die BR-Rollen als `BrRoleSnapshot` (V1) bereit,
  die brtop konsumiert (fail-closed ohne Provider).
- **flz_data_protection** bündelt Auskunft (Art. 15) und Aufbewahrung für
  Sitzungsdaten.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- `ProductFamilyCapability` (Version 1.0) deklariert die Produktfamilie `br`.
- Consumer von `BrRoleSnapshot`/`RegisterPermissionProvidersEvent` der
  Berechtigungsmatrix (`flz_permission_matrix`, V1): fehlender Provider liefert
  kontrolliert leer/UNKNOWN, nie Rechte.
- Demo-Content-Vertrag DC-01: `brtop:demo:seed` / `brtop:demo:cleanup`.
- Handshake-Regeln siehe zentrales Register `docs/contracts/public-v1-registry.md`
  (Parent): `Contract`-Klasse mit `APP_ID`/`VERSION`/`supports()`, additive
  Änderungen, deny by default.

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
