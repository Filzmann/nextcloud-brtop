# Roadmap – BRTop

Diese Datei enthält ausschließlich offene Arbeit, zurückgestellte Vorhaben
und Freigabegates. Der aktuelle Funktionsumfang steht in `README.md`,
erledigte Änderungen in `CHANGELOG.md` und geltende Architektur in
`docs/architecture.md`.

## Nextcloud-Kompatibilitätsgate

### BRT-NC-COMPAT – RC-Kompatibilität und Zukunftsobergrenze nachweisen

Erledigt 2026-12-07 (portfolioweiter RC-Gate, RC=0 2026-12-07T21:30:46Z): fresh
NC 33.0.11/34.0.6/35.0.3/36-master + Upgrades 33→34, 34→35, 35→36, alle Stages
grün, alle 18 Apps; diese App gepinnt auf `d659b02` (= aktuelles HEAD).
Evidence `/home/filzmann/br-compat-gate/work/evidence-rc-20261208/` (Manifest
mit gepinnten Commits), Gate-Log `work/gate-pm-20261208.log`. Deklarierte Range
33–35 vollständig nachgewiesen; NC36-master grün als Zukunftsobergrenze
(`max-version` bleibt 35). Erneuter lückenloser Nachweis beim nächsten
veröffentlichungsfähigen RC.

Die `min-version` muss beim Release Candidate die aktuelle, autoritativ
ermittelte openDesk-Nextcloud-Hauptversion abdecken. Erst beim Erstellen eines
veröffentlichungsfähigen RC werden alle deklarierten Majors lückenlos geprüft:
Fresh Install/Upgrade, DI, Migrationen, Jobs, Sitzungs-/Dokumentpfad,
Exportdateien, Assets und sichtbare Oberfläche. `max-version` folgt ausschließlich
der höchsten lückenlos nachgewiesenen Major aus offiziellen, gepinnten
Nextcloud-Git-Quellen; eine offiziell benannte und testbare künftige Major (z. B.
NC36) wird dabei geprüft. Der regelmäßige Check der neuesten veröffentlichten
Entwicklungsruntime ist davon getrennt und ersetzt keinen RC-Nachweis.

## Freigegebene Umsetzungsaufgaben

## Aktueller Fokus

- Den bestehenden Sitzungs-, Agenda- und Dokumentprozess fachlich
  charakterisieren und auf einem realitätsnahen Staging abnehmen.
- Vor produktiver Nutzung ein vollständiges Rollen-, Rechte-, Datenschutz-
  und Aufbewahrungskonzept festlegen und serverseitig absichern.
- Die implementierte Dokumentkonfiguration auf Staging fachlich und visuell
  abnehmen; insbesondere ODT-ZIP-Runtime, Freigabe, Fallback und historische
  Dokumentmetadaten prüfen.

## Geplante Erweiterungen

- Ersatzmitglied- und Nachladungslogik.
- Import oder read-only Integration von Urlaubs- und Krankmeldungen erst nach
  geklärtem Datenschutz- und Rechtevertrag.
- Direkter E-Mail-Versand mit konfigurierbarer Absenderadresse.
- PDF-/DOCX-Ausgabe zusätzlich zu den vorhandenen Dokumentwegen.
- Eigene Dokumentübersicht mit Datenbankmetadaten für Einladungen,
  Protokolle und Beschlussdokumente.
- Konfigurierbare Agenda-Templates, Sitzungstypen und Ausschusskataloge,
  soweit der aktuelle Vertrag dies noch nicht vollständig abbildet.

## Vor der Umsetzung zu klären

- Zusammensetzung des Gremiums, Listen, Ersatzmitglieder und Reihenfolge der
  Nachladung.
- Rechtsverbindlichkeit, Versionierung, Korrektur und Aufbewahrung erzeugter
  Dokumente.
- Ablageort, Dateirechte, Lösch- und Rückbauvertrag.
- E-Mail-Empfänger*innen, Absender, Versandzeitpunkt und Nachweis.

## Bewusst zurückgestellt – niedrigste Priorität

### BRT-L10N – Oberfläche und Dokumentausgabe lokalisieren

Status seit 17. September 2026: Die Umsetzung beginnt erst nach allen höher
priorisierten Roadmap-Aufgaben und einer erneuten ausdrücklichen Freigabe des
Root-Vorhabens `ZM-06`. Neue Funktionen und Codeänderungen berücksichtigen
die spätere Lokalisierbarkeit an den jeweils berührten Stellen, lösen aber
keine flächige Umstellung oder Übersetzungsimplementierung aus.

Bei der späteren Umsetzung folgen Oberfläche und Meldungen der persönlichen
Nextcloud-Locale. Für Einladungen, E-Mails und Dokumente wird app-lokal eine
reproduzierbare persönliche oder organisationsweite Dokumentsprache
entschieden und mit der Vorlagenversion gespeichert; technische TOP-Arten,
Status, Rechtsgrundlagen, IDs und Freitexte bleiben unverändert.

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/brtop.md, review-2026-12-06.md)

### MKT-BRTOP-01 – Harte App-Abhängigkeiten in optionale fail-closed Integrationen umbauen

- Aufgabe: Die harten App-Abhängigkeiten (`calendar`, `flz_permission_matrix`, `orgsuite` in `appinfo/info.xml`) in optionale fail-closed Integrationen umbauen, damit die App store-fähig wird; Store-Einzelprodukt bleibt ausgeschlossen — nur Suite-Bestandteil.
- Begründung: `docs/market-analysis/produkte/brtop.md` nennt die harten Deps als Store-Blockade (ADR 0005: „der Store kennt keine App-App-Abhängigkeiten") und empfiehlt „priorisiert weiterentwickeln — aber nicht als store-fähiges Einzelprodukt, sondern als Suite-Bestandteil"; `docs/market-analysis/roadmap-empfehlungen.md` §1: „zurückstellen: brtop als Store-Produkt".
- Status: umgesetzt 2026-12-08 (Version 0.1.36): info.xml deklariert nur noch `php` + `nextcloud` als Dependencies; Template lädt keine `orgsuite`-Assets mehr (Host-Div `orgsuite-host` bleibt für die Suite-Navigation); eigener `StandaloneNavigationListener` (Label „Sitzungen"); `BrCalendarAbsenceService` fail-closed via `IManager::isEnabled()`; BR-Rollen-/Sprechstundenbericht-Gateways waren bereits fail-closed. Tests grün (inkl. invertiertem SuiteNavigationSmokeTest und Negativfall isEnabled=false).
- Gate: Freigabe Simon

### MKT-BRTOP-02 – 6 Verarbeitungen mit PRIVACY-DECISION-REQUIRED fachlich klären

- Aufgabe: Die 6 Verarbeitungen mit `PRIVACY-DECISION-REQUIRED` (Rechtsgrundlagen etc. in `resources/privacy-processing.json`) fachlich klären.
- Begründung: `docs/market-analysis/roadmap-empfehlungen.md` §6 listet „brtop 6 Verarbeitungen" als `PRIVACY-DECISION-REQUIRED`-Gate vor Vermarktung (`[FACT Inventare]`).
- Status: Rechtsgrundlagen aller 6 Verarbeitungen entschieden 2026-12-06 (Entscheidung Simon: Art. 6 Abs. 1 lit. c DSGVO — BetrVG, mit Erforderlichkeitsbegrenzung je Verarbeitung) und in `resources/privacy-processing.json` eingetragen; `php tests/run.php` grün. Verbleibend offen (weiterhin sichtbar als PDR): Retention/Backup/Restore, Empfängerkategorien, Einschränkungs-/Lösch-Workflows. Haftung siehe MKT-BRTOP-03.
- Gate: Freigabe Simon

### MKT-BRTOP-03 – Haftung für erzeugte Beschlussdokumente klären

- Aufgabe: Haftung für erzeugte Beschlussdokumente klären (README: „nicht produktiv und nicht rechtssicher") vor öffentlicher Vermarktung.
- Begründung: `docs/market-analysis/roadmap-empfehlungen.md` §6 fordert Haftungsausschluss/Rechtsprüfung für brtop-Beschlussdokumente vor öffentlicher Vermarktung („nicht rechtssicher" laut eigener Doku, `[FACT README]`).
- Status: entschieden 2026-12-08 (Simon): Haftungsausschluss für erzeugte Beschlussdokumente in `README.md` (Abschnitt Status) und `docs/manual/HANDBUCH.md` (Einleitung) verankert — Dokumente sind nicht rechtsverbindlich, ersetzen keine formgerechten Originaldokumente, Haftung für Rechtswirksamkeit/Vollständigkeit ausgeschlossen.
- Gate: Freigabe Simon
