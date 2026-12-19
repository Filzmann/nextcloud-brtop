# AGENTS.md - BRTop

## Projekt

Nextcloud-App `brtop` fuer Betriebsrats-Sitzungen, TOP-Listen, Ladungen, Protokolle und Dokumenterzeugung.

Lokale App-URL in der gemeinsamen DDEV-Umgebung:

    https://nextcloud-dev.ddev.site/apps/brtop/

Nextcloud-App-ID:

    brtop

Zukünftige Ziele und noch ungeklärte Produktentscheidungen stehen
ausschließlich in `ROADMAP.md`.

## Zielsetzung

BRTop soll den wiederkehrenden Sitzungs- und Dokumentprozess des Betriebsrats abbilden, nicht nur einzelne Dateien erzeugen.

Kernprozess:

- Es gibt einen Betriebsrat mit `n` Mitgliedern; die Mitgliederzahl ist eine Setup- bzw. Konfigurationsvariable.
- Ein BR-Mitglied ist ein Nextcloud-User in der Gruppe `Betriebsrat`.
- Listen, Ersatzmitglieder und Nachladungen sind nicht Bestandteil des
  geltenden Fachvertrags; ihre spätere Ausgestaltung steht in `ROADMAP.md`.
- Die regulaere BR-Sitzung findet in einem konfigurierbaren Rhythmus statt, zunaechst typischerweise woechentlich am Dienstag zu einer konfigurierbaren Uhrzeit.
- Die Einladung erfolgt an einem konfigurierbaren Wochentag vor der Sitzung, zunaechst typischerweise am Freitag vorher.
- Sitzungen werden nicht automatisch vorerzeugt, sondern ueber "naechste Sitzung planen" angelegt.
- Beim Erzeugen einer Einladung wird die Ladungsliste als rechtssicherer Snapshot gespeichert; spaetere Gruppenaenderungen duerfen alte Einladungen nicht veraendern.
- TOPs und Sub-TOPs werden bis Ebene 3 mit Ueberschrift, Reihenfolge, fachlicher TOP-Art und spaeterem Protokollinhalt in der Datenbank gespeichert.
- Aus denselben gespeicherten Sitzungs- und TOP-Daten werden TOP-Liste fuer Einladung, Mailtext, Protokollvorlage und Dokumente erzeugt.

Start-Sitzungstypen:

- regulaere BR-Sitzung
- Monatsgespraech
- Betriebsausschuss
- Ausschuss / AG
- freie Sitzung

Aktuelle Ausschuss- bzw. AG-Codes:

- ASA
- DPA
- IKT
- BA
- IBF

Architekturfolge: Refactorings sollen zuerst dieses Prozessmodell, Sitzungstypen, Konfiguration, Agenda-Templates, Ladungssnapshots und Dokumentmetadaten beruecksichtigen, bevor Renderer- oder Controller-Details grossflaechig umgebaut werden.

## Fachliche BR-Logik

Standardstruktur einer regulaeren BR-Sitzung:

1. Protokolle
2. Arbeitsorganisatorisches
3. Personelle Einzelmaßnahmen
4. Bericht aus den Sprechstunden
5. Weitere Tagesordnungspunkte

Unter TOP 3 derzeit beruecksichtigt:

- Personelle Einzelmassnahmen nach Paragraf 99 BetrVG.
- Vorlaeufige personelle Massnahmen nach Paragraf 100 BetrVG.
- Anhoerungen zu Kuendigungen nach Paragraf 102 BetrVG.

Einladung:

- Paragraf-99-, Paragraf-100- und Paragraf-102-Faelle duerfen kompakt unter "Personelle Einzelmaßnahmen" zusammengefasst werden.

Protokoll:

- Paragraf-99-, Paragraf-100- und Paragraf-102-Faelle muessen getrennt aufgefuehrt werden.
- Nicht jeder TOP ist beschlussrelevant. TOPs koennen fachlich Gliederungspunkte, Berichte, Beratungen oder Beschluesse sein.
- Ein TOP kann mehrere Beschluesse erfordern.

Beschluesse:

- Jeder beschlussrelevante Fall erhaelt ein eigenes Beschlussdokument.
- Das gilt auch dann, wenn mehrere Faelle gemeinsam abgestimmt wurden.

## Repository und gemeinsamer Arbeitsablauf

- Lokalisierung (ZM-06): Sichtbare Texte ausschließlich über Nextcloud-l10n — deutsche Quelltexte via `IL10N::t()`/`window.t('brtop', …)`, Kataloge `l10n/en.*` und `l10n/en_GB.*` (Englisch); technische IDs bleiben unübersetzt. `tests/Ui/L10nCatalogContractTest.php` erzwingt das Rohtext-Gate (siehe `docs/l10n-inventory.md`).


- Dieses Verzeichnis ist ein eigenstaendiges Git-Repository fuer die BR-App `brtop`.
- Andere eigene Nextcloud-Apps, zum Beispiel `flzplaner`, leben in eigenen Repositories.
- Diese Datei und lokal referenzierte Skills bilden bei einem direkten Start in diesem Repository die vollständige Repository-Steuerung.
- Fuer Git-, Sandbox-, DDEV-/`occ`-Sicherheit, Verifikation und Learning Candidates gilt der lokal mitgefuehrte Skill `work-in-nextcloud-app`; die folgenden BRTop-Regeln und Pruefungen ergaenzen ihn.

## DDEV

Die gemeinsame Nextcloud-DDEV-Umgebung wird aus dem dokumentierten
Parent-Unterverzeichnis `nextcloud-dev` gesteuert. Bei einem eigenständigen
Checkout ist der lokale DDEV-Pfad zuerst anhand der realen Umgebung zu
ermitteln.

BRTop nutzt gemeinsame Basisbausteine aus `flz_shared` (app-lokal gebündelt) und die öffentlichen V1-Verträge von `flz_organization`. `localbase` wurde am 2026-11-28 aufgelöst und ist keine Laufzeitabhängigkeit.

Der kanonische BR-Gruppenvertrag (flz_organization, Erkennung über `BrRoleGroupDetector` aus flz_shared) ist die einzige Laufzeitquelle
für Mitglieder-, Vorsitz- und Stellvertretungsgruppe. Vorsitzende und
Stellvertretungen müssen zugleich Mitglieder der konfigurierten
Mitgliedergruppe sein; fehlende, beschädigte oder widersprüchliche Verträge
werden serverseitig abgewiesen. Der frühere BRTop-Wert `member_group_name`
wird nur einmalig migriert und danach nicht mehr als Einstellung angeboten.
Neue lokale BRTop-Demokonten verwenden `Benutzername = Passwort`.

Wichtige Pruefungen:

    ddev exec -d /var/www/html/html php occ app:list | grep -i flz_organization
    ddev exec -d /var/www/html/html php occ status
    ddev exec -d /var/www/html/html php occ app:list
    ddev exec -d /var/www/html/html php occ upgrade

## Architekturregeln

- Der lokale Skill `work-in-nextcloud-app` ist die kanonische Quelle für
  gemeinsame Schichtungs-, Modell-, Sicherheits-, UI- und Testregeln.
- Sitzungsprozess, Agenda, Ladungssnapshot, Protokollinhalt,
  Beschlussdokumente, Dokumentmetadaten und Dateiablage bleiben getrennte
  fachliche Verantwortungen.
- Refactorings berücksichtigen zuerst Prozessmodell, Sitzungstypen,
  Konfiguration, Agenda-Templates, Ladungssnapshots und Dokumentmetadaten.
- App-spezifische Dokument- und BR-Fachlogik bleibt in BRTop; gemeinsame
  Bausteine wandern erst bei mindestens zwei semantisch gleichen, testbaren
  Nutzungen nach `flz_shared`.
- Der öffentliche Privacy-V1-Provider projiziert nur explizit per
  Nextcloud-UID zuordenbare Metadaten. Datei- und Anhangpfade, Dateiinhalte,
  TOP-, Protokoll- und Beschlussinhalte sowie unsichere Freitexttreffer sind
  vorerst ausgeschlossen und werden als Vollständigkeitseinschränkung
  ausgewiesen. Eine spätere sichere Inhaltslösung bleibt möglich.
- Der app-eigene Processing-Katalog unter
  `resources/privacy-processing.json` ist die kanonische Metadatenquelle für
  Legislatur/Besetzung, Sitzungen/Agenda/Protokoll, Ladung/Abwesenheit,
  Dokumenterzeugung/Dateiablage, temporären Admin-Vollzugriff und die
  persönliche BR-Datenschutzberechtigung. Er enthält
  keine personenbezogenen Laufzeitdaten und markiert ungeklärte Rechtsgrundlagen,
  Empfänger-, Retention-, Backup-, Kalender- und Dateientscheidungen mit
  `PRIVACY-DECISION-REQUIRED`. Der öffentliche V1-Provider liest ausschließlich
  diesen Katalog; eine zweite Registry oder kopierte Policyquelle ist verboten.

## Verbindliche Suite-Navigation

- BRTop besitzt keinen eigenen Nextcloud-Hauptnavigationseintrag. `orgsuite` stellt den gemeinsamen Einstieg `BR` bereit.
- Das Template bindet das zentrale OrgSuite-Menue mit `data-suite="br"` und `data-current-app="brtop"` ein.
- BR- und Sitzungsrechte bleiben ausschliesslich serverseitig im BRTop; Menuesichtbarkeit ist keine Berechtigung.
- Native Nextcloud-Administration erteilt keinen fachlichen BRTop-Vollzugriff. Er setzt pro Administrationskonto eine aktive, app-lokale Freigabe von höchstens 24 Stunden voraus; Beginn, geplantes Ende und Widerruf bleiben historisch protokolliert. Der aktuelle BR-Vorsitz sowie aktuelle BR-Mitglieder mit einer durch den Vorsitz explizit zugewiesenen persönlichen BR-Datenschutzberechtigung lesen die Historie und erteilen oder widerrufen Freigaben in der BRTop-Fachoberfläche.
- Die persönliche BR-Datenschutzberechtigung darf ausschließlich aktuellen Mitgliedern des kanonischen BR-Gruppenvertrags (flz_organization) zugewiesen werden, verliert ohne Mitgliedschaft sofort ihre Wirkung und erlaubt keine Weiterdelegation. Ein fehlender Vollzugriff wird nur dem betroffenen Administrationskonto angezeigt; ein direkter Link zur Freigabesteuerung erscheint ausschließlich, wenn dasselbe Konto die Freigaben fachlich verwalten darf. Änderungen an Freigabehistorie oder BRTop-Rechten werden gleichzeitig im PersonalDataProvider und PermissionProvider nachgeführt.


## Tests

Vor groesseren Refactorings zuerst Charakterisierungstests fuer das bestehende gewuenschte Verhalten schreiben oder aktualisieren.

- Tests sind Teil der Architekturarbeit und kein optionaler Nachtrag. Neue oder refaktorierte BRTop-Fachlogik bekommt passende Charakterisierungs-, Unit-, Contract- oder Smoke-Tests, bevor darauf weiter aufgebaut wird.
- Schnelle PHP-Suite: `php tests/run.php`
- Schnelle JavaScript-Suite: `node tests/run-js.mjs`
- Nach Aenderungen am BR-Gruppenvertrag (flz_shared/flz_organization) mindestens die betroffenen BRTop-Smoke-/Contract-Tests laufen lassen.
- Gemeinsame Test-Harness-Helper aus dem Parent (`test-harness/`) nutzen, wenn dadurch echte Setup-Duplizierung verschwindet, ohne die Lesbarkeit des einzelnen Tests zu verschlechtern.
- Bei Controller-, DI-, Migrations- oder Nextcloud-Container-Aenderungen zusaetzlich gezielte DDEV-/`occ`-Checks ausfuehren.

Wichtige lokale Pruefungen:

    php tests/run.php
    node tests/run-js.mjs

Einzelne Checks, die durch die Testlaeufer gebuendelt werden:

    find js -name '*.js' -print0 | xargs -0 -n1 node --check
    node tests/js/model-smoke.js
    node tests/js/meeting-repository-smoke.js

## Zielstruktur

```text
brtop/
├── appinfo/
├── css/
├── js/
│   ├── components/
│   ├── models/
│   ├── modules/
│   ├── repositories/
│   └── main.js
├── lib/
│   ├── AppInfo/
│   ├── Controller/
│   ├── Exception/
│   ├── Model/
│   ├── Repository/
│   ├── Service/
│   └── Store/
├── templates/
│   ├── partials/
│   └── index.php
└── tests/
```

## Dokumentenverantwortung

- `README.md` beschreibt ausschließlich den aktuellen nutzbaren Stand,
  Installation, Betrieb, Tests und den Dokumentationsindex.
- `ROADMAP.md` enthält ausschließlich offene, zurückgestellte oder
  freigabepflichtige Arbeit und Entscheidungen.
- `CHANGELOG.md` dokumentiert erledigte Änderungen releasebezogen; erledigte
  Checklisten verbleiben nicht in der Roadmap.
- `docs/architecture.md` ist die ausführliche Quelle für geltende fachliche
  und technische Architekturverträge.
- `docs/manual-acceptance.md` enthält wiederholbare manuelle Prüfungen und
  keine Produktplanung.
- `AGENTS.md` enthält ausschließlich verbindliche Arbeits-, Sicherheits-,
  Architektur- und Prüfregeln. Zusätzliche Dokumente werden in `README.md`
  mit eindeutiger Zuständigkeit eingeordnet.

## Bedienungsbeständigkeit

„Was funktioniert, darf bleiben“ (verbindlich ab 2026-12-04): Bewährte
Navigation, Bezeichnungen, Position und Reihenfolge häufig benutzter
Bedienelemente, Symbole, semantische Farben, Standardwerte und Interaktionen
bleiben erhalten; sichtbare Änderungen brauchen einen konkreten Nutzen und
erfolgen als kleinste wirksame Änderung. Die vollständige Regel steht im
lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and accessibility
contract“). Das Release-Gate „Bedienungsregression“ ist in
`docs/manual-acceptance.md` verankert; wesentliche geplante Änderungen am
erlernten Bedienablauf benötigen vor regulärer Umsetzung bzw. Veröffentlichung
die explizite Freigabe durch Simon.

## Parent-Governance-Vertrag: 2

- Die für dieses Subrepository anwendbaren Regeln des Parent-Workspaces sind
  verbindlich. Dazu gehören insbesondere app-übergreifende ADRs und
  öffentliche Verträge, Repositorygrenzen sowie Workspace-, Delivery- und
  Release-Gates.
- Diese lokale `AGENTS.md` und die lokalen Skills bleiben die vollständige,
  ohne Parent-Checkout arbeitsfähige Repository-Steuerung. Die anwendbaren
  Parent-Regeln werden dafür hier oder in den lokalen Skills mitgeführt.
- Repository-lokale Regeln dürfen Parent-Verträge konkretisieren und verschärfen,
  aber nicht abschwächen oder umgehen.
- Bei einem Widerspruch gilt bis zur Klärung die strengere Regel. Die Arbeit
  stoppt, bis die kanonische Quelle bestimmt, die Regelprojektionen
  synchronisiert und eine erforderliche Entscheidung dokumentiert ist.
- Ist der Parent-Workspace nicht verfügbar, bleibt die lokale Steuerung
  wirksam. Vor Cross-App-, Release- oder Delivery-Arbeit muss ein vermuteter
  neuerer Parent-Stand oder eine Regelungslücke zuerst gegen den Parent
  geprüft werden.

### Entwicklungsphase und Kompatibilitätsbedarf

Entscheidung vom 5. September 2026: Das Gesamtprojekt befindet sich vollständig
in der Entwicklung. Es gibt kein PROD, keinen produktiven Datenbestand und
keinen bereits betriebenen Bestand mit zu erhaltendem Upgradepfad. STAGING
ist eine wegwerfbare Entwicklungs- und Integrationsumgebung und darf im
konkret beauftragten Reinstall vollständig neu aufgebaut werden. Wenige
externe Testnutzer ändern diese Einordnung nicht.
Klarstellung (2026-12-19): „Kein PROD" bezieht sich auf die Entwicklungsphase
dieses Workspaces. Davon unberührt sind freigegebene Store-Apps, die gemäß
ADR 0005 Production sind und produktive Instanzen betreiben.

Vor einer Datenmigration, Legacy-Unterstützung, Compatibility Layer,
Deprecated API, Dual-Read/Dual-Write, einem Altschema-Fallback, Übergangsformat
oder der Unterstützung historischer Entwicklungsstände wird geprüft:

1. Wurde der betroffene Zustand jemals produktiv eingesetzt?
2. Benötigen reale Daten oder Nutzer seine Erhaltung?
3. Gibt es einen anderen konkreten technischen Erhaltungsgrund, insbesondere
   einen geltenden Plattform- oder externen API-Vertrag?

Sind alle relevanten Antworten nein, ist die saubere Breaking-Change-/
Reinstall-Lösung der Standard. Frühere rein interne Entwicklungsstände
begründen weder Abwärtskompatibilität noch eine Deprecationfrist.
Entwicklungsschemata dürfen durch ein kanonisches Installationsschema ersetzt,
alte interne APIs und Konfigurationsformate samt ausschließlich dafür
benötigten Adaptern und Tests entfernt werden. Architekturqualität und der
saubere Zielzustand haben Vorrang. Nextclouds nötige Installationsmigrationen
bleiben erhalten; ein Verzeichnisname `Migration` beweist keine Altlast.

Breaking Changes werden im selben Änderungskontext vollständig durchgezogen:
betroffene Provider, Consumer, standardisierte APIs, Vertragsversionen,
Metadaten, Tests und Dokumentation müssen zusammenpassen. Unterstützte
Nextcloud-/openDesk-Plattformverträge, externe Standards, Autorisierung und
Datenschutz gelten unverändert. Fehlende oder inkompatible optionale Provider
bleiben kontrolliert sichtbar. Ein Reinstall erlaubt keine privaten
Fremdtabellenzugriffe oder parallel erfundenen Plattformmechanismen.

Vor destruktiver Arbeit werden die tatsächlich benötigten externen
Testidentitäten, Gruppen, Rollen und nicht reproduzierbaren Testdaten gezielt
gesichert oder über bestehende native Setup-Strukturen reproduzierbar gemacht.
Echte Personen- und Zugangsdaten bleiben außerhalb von Git. Diese begrenzte
Sicherung begründet keine allgemeine Legacy-Unterstützung. Ein Reinstall
bleibt ein normaler unterstützter Entwicklungsweg; der vorhandene
Compatibility-Workflow besitzt den Fresh-Install-Nachweis, dessen aktueller
Belegstatus in `docs/workspace.md` beschrieben ist.

Diese Phase endet ausschließlich durch einen ausdrücklich dokumentierten,
von Simon freigegebenen **Production-Readiness-/Production-Freeze-Entscheid**.
Ein Release Candidate, eine Versionsnummer, ein Staging-Deployment oder ein
externer Testzugang lösen den Wechsel nicht aus. Der Entscheid wird in dieser
kanonischen Lifecycle-Quelle mit Datum, Geltungsbereich und betroffenem
Versions-/Datenstand festgehalten und in die lokale Steuerung projiziert.
Dann werden Upgradepfade, Datenbankmigrationen, Persistenz, Backup/Restore,
Rollback, Release-/API-Kompatibilitätszusagen, Deployment-/Freigabeprozess und
PROD→STAGING/COPY-Strategie neu bewertet. Eine vollständige PROD-Governance
wird jetzt nicht vorweggenommen.

Diese Regel entscheidet den Kompatibilitätsbedarf, erweitert aber keinen
Repository-Schreibauftrag und ersetzt keine Freigabe für eine konkrete
destruktive Aktion. Lokale Regelprojektionen folgen dem bestehenden
`docs/parent-governance-contract.md`; ein unsynchronisierter Einzel-Checkout
darf keinen abweichenden Phasenstand stillschweigend annehmen.

### Prüfaufwand

- Vor einem neuen Test, Scan, Linter, Architektur- oder Systemcheck wird
  geprüft, welcher bestehende Check dieselbe Eigenschaft bereits nachweist.
  Diesen erweitern oder sein nachweislich passendes Ergebnis wiederverwenden;
  ein zusätzlicher Check braucht eine benannte zusätzliche Fehlerklasse oder
  Vertrauensgrenze. Gleicher Input, gleiche Prüfung, gleiche Fehlerklasse und
  gleiche Phase begründen keinen zweiten Lauf. Gestaffelte Unit-, Contract-
  und Runtime-Nachweise bleiben erhalten. Die dokumentierten lokalen
  Prüfeinstiege bestimmen Umfang und Ergebnisgültigkeit.
