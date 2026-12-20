# BRTop

Nextcloud-App-Prototyp für BR-TOPs, Ladungen, Protokollvorlagen und Beschlussdokumente.

## Status

Development-Prototyp. Nicht produktiv und nicht rechtssicher.

**Haftungshinweis (Beschluss des Maintainers, 2026-12-08):** Die erzeugten Dokumente
(Ladungen, Protokollvorlagen, Beschlussdokumente) sind Arbeits- und Hilfsdokumente
und **nicht rechtsverbindlich**; sie ersetzen keine formgerechten, unterzeichneten
Originaldokumente. Für die Rechtsverbindlichkeit ist die jeweils zuständige
Originaldokumentation maßgeblich. Ausgeschlossen ist jegliche Haftung für die
Rechtswirksamkeit oder Vollständigkeit der erzeugten Dokumente.

Noch nicht enthalten:

- automatische Ersatzmitgliedberechnung,
- geprüfte Nachladungslogik,
- Import von Urlaubs-/Krankmeldungen,
- echte E-Mail-Versendung,
- PDF/DOCX-Export,
- produktionsreifes, frei konfigurierbares Rollen- und Rechtekonzept.

Der aktuelle Entwicklungsstand enthält zusätzlich eine app-lokale
Dokumentkonfiguration: Organisationsstammdaten und Ausschusskataloge können
in der BRTop-Administration validiert gespeichert werden. Textvorlagen für
Einladung, Protokoll und Beschluss sowie die Protokoll-ODT-Vorlage werden als
Entwurf versioniert, geprüft und erst nach ausdrücklicher Freigabe für neue
Dokumente verwendet. Erzeugte Dokumentmetadaten speichern Vorlagentyp und
Version; bei ungültigen freigegebenen Vorlagen fällt die Erzeugung auf die
eingebaute Vorlage zurück.

Die ODT-Prüfung validiert die Archivstruktur und erlaubte Platzhalter. Eine
vollständige Browser-, DDEV- oder echte Nextcloud-Runtime-Abnahme der
Dokumentkonfiguration ist mit diesem Stand noch nicht durchgeführt.

## Sprechstunden im Protokoll

Neue Standardladungen für reguläre BR-Sitzungen beginnen mit **Protokolle**,
**Arbeitsorganisatorisches**, **Personelle Einzelmaßnahmen** und **Bericht aus
den Sprechstunden**. Ladung und Protokoll verwenden dieselbe Tagesordnung,
einschließlich der ergänzten variablen TOPs. Eigene Vorlagen und bestehende
Tagesordnungen bleiben erhalten.

Ab dem Sitzungstag übernimmt BRTop beim Bearbeiten oder Erzeugen des Protokolls
einmalig die Sprechstunden nach der letzten geladenen regulären BR-Sitzung bis
einschließlich des aktuellen Sitzungstags. Dafür braucht es einen vorhandenen
Berichts-TOP, eine erstellte Ladung und Zugriff auf das BR-Sprechstundenbuch.
Ohne vorangegangene geladene Sitzung erfolgt keine automatische Übernahme.

Jede Sprechstunde erhält eine Überschrift mit Datum und BR-Mitglied. Darunter
stehen die bearbeitbaren Kurztexte wichtiger Ereignisse oder „Keine wichtigen
Ereignisse“. Nachträgliche Änderungen im Sprechstundenbuch überschreiben
das Protokoll nicht. Diese Inhalte erscheinen nur im Protokoll, auch beim
Export als Markdown und ODT. Ladung und E-Mail-Entwurf enthalten den TOP-Titel.

## Installation

Nextcloud-Root, Runtimebenutzer, `apps_paths` und CLI-PHP werden aus der realen
Zielumgebung ermittelt. Das App-Verzeichnis muss `brtop` heißen. Nach einem
Backup wird die App mit dem dort verwendeten CLI-PHP und Runtimekontext über
`occ app:enable brtop` aktiviert.

Nextcloud 34 hat keinen `occ migrations:migrate`-Befehl. App-Migrationen laufen
beim Aktivieren der App beziehungsweise über `occ upgrade`, wenn `occ status`
`needsDbUpgrade: true` meldet.

Die zustandslosen Browserbausteine aus `flz_shared` 0.4.0 (inkl. `shared.ui.Tabs`
für ARIA-Tablists) werden reproduzierbar
im app-lokalen `js/shared`-Bundle unter `window.OCA.BrTop.Shared` ausgeliefert.
BRTop benötigt dafür weder eine installierte `flz_shared`-Laufzeit-App noch
LocalBase-Browserassets. Änderungen am gemeinsamen Paket werden mit einer
neuen BRTop-Appversion ausgeliefert; ein Rückbau auf die vorherige Appversion
stellt deren festgeschriebene Bundleversion wieder her.

## Test

```bash
<CLI-PHP> occ app:list | grep brtop
<CLI-PHP> occ status
```

Dann in Nextcloud öffnen:

```text
/apps/brtop
```

Alle aktuellen Mitglieder des kanonischen BR-Gruppenvertrags (flz_organization) erhalten standardmäßig die getrennten Fachrechte für Lesen aller Sitzungen, Bearbeiten des Sitzungsprozesses, Dokumenterzeugung, Einstellungen und Vorlagen, Legislaturverwaltung sowie Abwesenheitsbestätigung. Lese- und Bearbeitungsrecht bleiben technisch getrennt und gelten im gemeinsamen Scope aller BR-Sitzungen.

Ein Nextcloud-Administrationskonto erhält nicht automatisch Sitzungs- oder Gremienrechte. Der aktuelle BR-Vorsitz sowie aktuelle BR-Mitglieder mit einer durch den Vorsitz explizit zugewiesenen persönlichen BR-Datenschutzberechtigung können in der BRTop-Fachoberfläche die Freigabehistorie lesen und aktuellen Administrationskonten für 1, 4, 8 oder höchstens 24 Stunden fachlichen Vollzugriff erteilen oder ihn vorzeitig widerrufen. Native Administration allein genügt nicht. Die persönliche Berechtigung gilt nur während aktueller BR-Mitgliedschaft und erlaubt keine Weiterdelegation. Beginn, geplantes Ende, Freigabe und Widerruf werden app-lokal protokolliert und in Datenschutz- sowie Berechtigungsprovider einbezogen. Technische Systemeinstellungen bleiben davon getrennt im Nextcloud-Adminbereich.

## Datenschutz

Der app-eigene `PersonalDataProvider` projiziert ausschließlich explizit per
Nextcloud-UID zuordenbare Mitgliedschafts-, Ladungs-, Sitzungs-, Dokument- und
Bearbeitungsmetadaten. Datei- und Anhangpfade, Datei-, TOP-, Protokoll- und
Beschlussinhalte sowie nicht sicher zuordenbare Freitextnennungen bleiben zum
Schutz von Gremien- und Drittpersonendaten ausgeschlossen; die Ausgabe weist
diese Grenze als `partial` aus.

Der Processing-Metadata-Provider beschreibt ergänzend die sechs Verarbeitungen
Legislatur/Besetzung, Sitzung/Agenda/Protokoll, Ladung/Abwesenheit,
Dokumenterzeugung mit persönlicher Nextcloud-Dateiablage und temporären
Admin-Vollzugriff sowie die persönliche BR-Datenschutzberechtigung aus
`resources/privacy-processing.json`. Der Katalog enthält
keine personenbezogenen Laufzeitdaten; offene fachliche und rechtliche
Entscheidungen sind als `PRIVACY-DECISION-REQUIRED` sichtbar.

1. Demo-Sitzung anlegen.
2. Dokumente erzeugen.
3. In den Dateien prüfen, ob unter `BR-Sitzungen/...` Markdown-Dateien erzeugt wurden.

Neu angelegte lokale BRTop-Demokonten verwenden ihren Benutzernamen als
Passwort. Diese Zugangsdaten sind ausschließlich für lokale Test- und
Demoumgebungen bestimmt.

Für die fachliche, visuelle und datenschutzbezogene Staging-Prüfung steht ein
ausfüllbares [manuelles Abnahmeformular](docs/manual-acceptance.md) bereit.
Es bezieht sich ausdrücklich auf den aktuellen Entwicklungsstand und erteilt
keine Produktiv- oder Rechtssicherheitsfreigabe.

Geplante Erweiterungen und offene Fachentscheidungen stehen in
[`ROADMAP.md`](ROADMAP.md).

## Dokumentation

- [Architektur](docs/architecture.md)
- [Lokalisierungsinventar](docs/l10n-inventory.md)
- [Manuelle Abnahme](docs/manual-acceptance.md)
- [Handbuch](docs/manual/HANDBUCH.md)
- [Roadmap](ROADMAP.md)
- [Changelog](CHANGELOG.md)
- [Arbeitsregeln](AGENTS.md)
