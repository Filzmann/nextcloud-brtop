# Manuelles Abnahmeformular – BRTop

Dieses Formular dokumentiert die fachliche und visuelle Abnahme des aktuellen
BRTop-Entwicklungsstands auf einem realitätsnahen Staging-System. Eine
erfolgreiche Abnahme bestätigt weder Produktivreife noch Rechtssicherheit;
die im README genannten Einschränkungen bleiben bestehen. Pro Prüffall wird
genau ein Ergebnis markiert und eine Abweichung knapp begründet.

Keine personenbezogenen Echtdaten, vertraulichen Gremieninhalte,
Dateipfade, Tokens oder Zugangsdaten eintragen. Ausschließlich neutrale
Testkonten, synthetische Sitzungen und dafür vorgesehene Testdateien verwenden.

## Kopfdaten

| Feld | Eintrag |
|---|---|
| Datum und Uhrzeit | |
| Prüfer*in | |
| Umgebung und URL | |
| BRTop-Version | |
| Nextcloud-Version | |
| Browser und Version | |
| Fenstergröße / Zoom | |
| Neutrale Testkonten und Gruppen | |
| Verwendeter synthetischer Sitzungsfall | |

Ergebniskennzeichnung: `[ ] erfolgreich` / `[ ] nicht erfolgreich` /
`[ ] nicht geprüft`. Bei „nicht erfolgreich“ oder „nicht geprüft“ ist eine
Begründung verpflichtend.

## A. Einstieg, Zugriff und Bedienbarkeit

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| A1 | Zugriff für BR-Mitglied | Mit einem neutralen Mitglied der Gruppe `Betriebsrat` BRTop über den BR-Einstieg öffnen. | Sitzungsübersicht und erlaubte Funktionen werden geladen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A2 | Zugriff ohne BR-Mitgliedschaft | Mit einem angemeldeten Testkonto ohne BR-Mitgliedschaft die App und einen direkten API-Aufruf versuchen. | Oberfläche und API verweigern den Zugriff serverseitig; die Menüsichtbarkeit erteilt kein Recht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A3 | Adminabgrenzung | Eine fachliche BRTop-Funktion nacheinander mit BR-Mitglied, Nextcloud-Admin ohne app-lokale Freigabe und einem freigegebenen Nextcloud-Admin versuchen. | BR-Mitglied und freigegebener Admin erhalten die jeweils erforderlichen Fachrechte; native Administration allein wird abgewiesen und verändert nichts. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A4 | BR-Suite-Navigation | Zwischen BRTop und den weiteren aktivierten BR-Apps wechseln. | Der gemeinsame BR-Einstieg markiert BRTop korrekt; die Fachansicht bleibt erreichbar und bedienbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A5 | Tastatur, Fokus und Scrollen | Sitzungsübersicht, Detailansicht, Formulare und Dokumentdialog nur mit Tastatur bedienen; kleines Browserfenster verwenden. | Alle Aktionen sind erreichbar, Fokus ist sichtbar, Dialoge erzeugen keine Tastaturfalle und Inhalte bleiben scrollbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A6 | BR-Rollenhierarchie | Je ein synthetisches Konto ausschließlich der Vorsitz- beziehungsweise Stellvertretungsgruppe zuordnen und danach zusätzlich in die konfigurierte BR-Mitgliedergruppe aufnehmen. | Der widersprüchliche Stand wird serverseitig abgewiesen; erst mit zusätzlicher BR-Mitgliedschaft ist der gemeinsame Gruppenvertrag gültig. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A7 | Konfigurierter Gruppenvertrag | Einen gültigen, vom Default abweichenden LocalBase-BR-Gruppenvertrag verwenden und BRTop mit Mitglied und Nichtmitglied öffnen. | BRTop nutzt die konfigurierte Mitgliedergruppe für Zugriff und neue Ladungssnapshots; der frühere BRTop-Gruppenwert ist nicht mehr editierbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A8 | Getrennte Sitzungsrechte und gemeinsamer Scope | Mit zwei neutralen BR-Mitgliedern je eine Sitzung anlegen; anschließend Lesen und Bearbeiten der jeweils anderen Sitzung sowie direkte Aufrufe mit einem Konto ohne Fachrecht prüfen. | Beide BR-Mitglieder sehen und bearbeiten alle BR-Sitzungen. Lese- und Bearbeitungsendpunkte prüfen getrennte Rechte; abgewiesene direkte Aufrufe verändern keine Sitzung. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## B. Sitzung und Tagesordnung

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| B1 | Nächste reguläre Sitzung | Mit neutralen Einstellungen „nächste Sitzung planen“ ausführen und denselben Vorgang erneut versuchen. | Eine passende nächste Sitzung wird angelegt; die Wiederholung erzeugt keinen widersprüchlichen Doppelstand. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B2 | Sitzungstypen | Je eine synthetische reguläre Sitzung und einen weiteren angebotenen Sitzungstyp anlegen und wieder öffnen. | Typ, Datum, Titel und zugehörige Detailansicht bleiben korrekt erhalten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B3 | Standardagenda | Eine reguläre Sitzung öffnen. | Die fachliche Grundstruktur von Protokollen bis zu weiteren Tagesordnungspunkten erscheint in der vorgesehenen Reihenfolge. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B4 | TOP-Arten und Personalfälle | Neutrale Beratungs-, Berichts- und Gliederungs-TOPs sowie je einen Fall nach § 99, § 100 und § 102 BetrVG anlegen. | Einordnung, Rechtsgrundlage und unterschiedliche Darstellung bleiben fachlich nachvollziehbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B5 | TOP-Hierarchie | TOPs bis zur dritten Ebene verschieben, ein- und ausrücken, umbenennen und einen entbehrlichen Test-TOP löschen. | Reihenfolge und maximale Tiefe bleiben konsistent; die Ansicht zeigt den gespeicherten Baum korrekt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B6 | Mehrere Beschlüsse | Einen beschlussrelevanten Test-TOP mit zwei getrennten Beschlussfragen anlegen. | Beide Beschlüsse bleiben fachlich getrennt und können später als einzelne Beschlussdokumente erzeugt werden. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## C. Legislatur, Ladung und Protokoll

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| C1 | Legislaturentwurf und Aktivierung | Eine ausschließlich synthetische Legislatur mit Testlisten und Testmitgliedern als Entwurf speichern und aktivieren. | Der Entwurf ist bearbeitbar; die aktivierte Legislatur wird versiegelt und eindeutig verwendet. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C2 | Verhinderungen | Für eine Testsitzung vorgeschlagene Verhinderungen prüfen, ändern und verbindlich bestätigen. | Auswahl und Bestätigung sind nachvollziehbar; nach der Bestätigung bleibt der Stand stabil. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C3 | Ladungssnapshot | Eine Einladung erzeugen, danach die synthetische Gremienbesetzung ändern und die bestehende Einladung erneut prüfen. | Die bereits erzeugte Ladung behält ihren ursprünglichen Empfänger-Snapshot. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C4 | Getrennte Personalfälle | Einladung und Protokoll für die Testfälle nach § 99, § 100 und § 102 erzeugen. | Die Einladung darf kompakt zusammenfassen; im Protokoll bleiben die Fälle getrennt aufgeführt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C5 | Protokollbearbeitung | Mehrere Protokollblöcke bearbeiten, speichern, neu laden und einen Fehlerfall durch ungültige Eingabe auslösen. | Gespeicherte Inhalte bleiben erhalten; Fehler werden verständlich angezeigt und überschreiben keinen gültigen Stand. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C6 | Sprechstundenbericht | Zwei reguläre BR-Sitzungen mit Ladung und variablem TOP anlegen. Zwischen den Terminen zwei Sprechstunden mit und ohne wichtige Einträge erfassen. Am zweiten Sitzungstag das Protokoll öffnen, einen Kurztext ändern, erneut öffnen und als Markdown und ODT erzeugen. | Unter TOP 4 erscheint je Termin eine Überschrift mit Datum und BR-Mitglied. Nur wichtige Kurztexte und der Hinweis „Keine wichtigen Ereignisse“ erscheinen. Eigene Änderungen und variable TOPs bleiben erhalten. Ladung und Mail enthalten keine Berichtsdetails. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## D. Dokumente und Abgrenzung des Entwicklungsstands

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| D1 | Einladung und Protokoll | Für die synthetische Sitzung Einladung und Protokoll erzeugen und über die Dokumentansicht öffnen. | Beide Dokumente werden aus dem gespeicherten Sitzungs- und TOP-Stand erzeugt und sind lesbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D2 | Einzelne Beschlussdokumente | Für B6 Beschlussdokumente erzeugen. | Für jede Beschlussfrage entsteht ein eigenes Dokument; Inhalte anderer Beschlüsse werden nicht vermischt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D3 | Vorgesehene Dateiablage | Die ausschließlich für die Abnahme erzeugten Dateien im Nextcloud-Dateibereich prüfen. | Dateien liegen im vorgesehenen BR-Sitzungsbereich; fremde Dateien wurden nicht verändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D4 | Nicht vorhandene Produktfunktionen | README-Einschränkungen mit der sichtbaren Oberfläche vergleichen. | Nicht umgesetzte Ersatzmitglied-, E-Mail-, PDF-/DOCX- und Produktivrechte-Funktionen werden nicht fälschlich als abgenommen dokumentiert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D5 | Datensparsame Abnahmeunterlagen | Formular, Screenshots und erzeugte Testdokumente auf Inhalte prüfen. | Es wurden nur synthetische Daten dokumentiert; keine vertraulichen Inhalte, Zugangsdaten oder unnötigen Pfade sind enthalten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## F. Dokumentkonfiguration

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| F1 | Organisationsstammdaten | In der BRTop-Administration synthetischen Gremiennamen, Anschrift, Ausstellungsort, Ausschusskatalog und Einladungstexte speichern; anschließend neu laden. | Werte werden validiert gespeichert und nach dem Neuladen unverändert angezeigt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F2 | Textvorlagen als Entwurf | Eine Einladung-, Protokoll- oder Beschlussvorlage mit ausschließlich erlaubten Platzhaltern prüfen und als Entwurf speichern. | Die Vorschau verwendet synthetische Beispielwerte; der Entwurf ist versioniert und noch nicht aktiv. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F3 | Freigabe und Nutzung | Einen gültigen Entwurf freigeben und danach ein neues synthetisches Dokument erzeugen. | Nur die freigegebene Version wird für neue Dokumente verwendet; Metadaten enthalten Vorlagentyp und Version. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F4 | Ungültige Vorlage und Fallback | Eine Vorlage mit unbekanntem Pflichtplatzhalter beziehungsweise eine ungültige freigegebene Version prüfen. | Die Validierung weist den Entwurf zurück; bei einer ungültigen freigegebenen Version bleibt die eingebaute Vorlage nutzbar und der Fehler wird diagnostizierbar protokolliert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F5 | ODT-Vorlage | Eine synthetische ODT-Datei mit gültiger Archivstruktur sowie eine manipulierte oder unzulässige Datei prüfen. | ZIP-/ODT-Struktur, MIME-Typ, Pfade, Platzhalter und aktive Inhalte werden serverseitig geprüft; unzulässige Dateien werden abgewiesen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F6 | Runtime-Abgrenzung | Dokumentkonfiguration und erzeugte Dateien im realen DDEV-/Nextcloud-/Browserkontext prüfen. | Dieser Nachweis ist mit dem vorliegenden Entwicklungsstand noch offen; Tests allein ersetzen keine echte ODT-ZIP-Runtime- oder sichtbare Browserabnahme. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## E. Zeitlich begrenzter Admin-Vollzugriff

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| E1 | BR-Vorsitz und persönliche Berechtigung | Als BR-Vorsitz einem zweiten aktuellen BR-Mitglied über das Auswahlmenü die persönliche BR-Datenschutzberechtigung zuweisen. Mit beiden Konten Historie lesen und einem aktuellen nativen Admin für eine Stunde Zugriff erteilen. | Beide dürfen die CSRF-geschützte Freigabe ausführen; die jeweilige Akteur-UID wird protokolliert. Das persönlich berechtigte Mitglied kann die Berechtigung nicht weiterdelegieren. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E2 | Native Administration allein | Als nativer Admin ohne BR-Vorsitz oder persönliche BR-Datenschutzberechtigung Status, Freigabe und Widerruf direkt aufrufen. | Der sichere Hinweis erscheint ohne Direktlink; API-Zugriffe werden verweigert und die Historie bleibt unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E3 | Kombinierte Rollen | Dasselbe Konto gleichzeitig als nativen Admin und als BR-Vorsitz beziehungsweise persönlich berechtigtes aktuelles BR-Mitglied ohne aktive Freigabe öffnen. | Der Hinweis enthält einen Direktlink zur Freigabesteuerung; Tastaturfokus und horizontaler Tabellenbereich bleiben bedienbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E4 | Manipulation | Als gewöhnliches Konto sowie mit leerem, fremdem oder nichtadministrativem Ziel und mit mehr als 24 Stunden direkte Requests senden. | Zugriff beziehungsweise Eingabe wird verweigert; es entsteht keine Freigabe und keine Auditmutation. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E5 | CSRF und Wirksamkeitsende | Schreibrequests ohne gültigen Requesttoken senden, danach eine Freigabe widerrufen, ablaufen lassen sowie dem Ziel den nativen Adminstatus entziehen. | Requests ohne Token mutieren nichts; Widerruf, Ablauf und Adminverlust beenden den fachlichen Zugriff sofort. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E6 | Verlust der BR-Mitgliedschaft | Einem aktuellen BR-Mitglied die persönliche BR-Datenschutzberechtigung zuweisen, anschließend die kanonische BR-Mitgliedschaft entziehen und Status-, Freigabe- sowie Widerrufsaufrufe versuchen. | Die persönliche Berechtigung verliert sofort ihre Wirkung; alle Aufrufe werden ohne Mutation verweigert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |


## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): kein freigegebener Tag vorhanden; Entwicklungsreferenzstand `1554dac` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `1554dac`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): BESTANDEN – HTTP 200; Menüpunkt „Sitzungen“ aktiv, App-Root sichtbar, Bezeichnung korrekt. Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | Abschnitt A: Einstieg, Zugriff und Bedienbarkeit | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | Abschnitt B: Sitzung und Tagesordnung | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | Abschnitt C: Legislatur, Ladung und Protokoll | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R4 | Abschnitt D: Dokumente und Abgrenzung des Entwicklungsstands | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R5 | Abschnitt F: Dokumentkonfiguration | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R6 | Abschnitt E: Zeitlich begrenzter Admin-Vollzugriff | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |

## Abschlussentscheidung

| Feld | Eintrag |
|---|---|
| Anzahl erfolgreich | |
| Anzahl nicht erfolgreich | |
| Anzahl nicht geprüft | |
| Kritische Abweichungen / Ticketreferenzen | |
| Erneute Prüfung erforderlich bis | |
| Entscheidung zum aktuellen Entwicklungsstand | [ ] abgenommen [ ] mit Auflagen abgenommen [ ] nicht abgenommen |
| Produktiv- oder Rechtssicherheitsfreigabe | nicht Bestandteil dieses Formulars |
| Begründung der Gesamtentscheidung | |
| Name / Datum | |

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get brtop enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/brtop/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- Keine app-spezifischen DDEV-Smoke-Skripte vorhanden; Abdeckung über PHP-/JS-Suiten und Browser-Pass.


Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.

---

## Automatisierte Abnahme (DDEV)

Die oben aufgeführten Fälle werden – soweit automatisierbar – per DDEV abgenommen:

```bash
# im Parent-Workspace (br-nextcloud-apps), alle Apps:
bash scripts/check-manual-acceptance-ddev.sh
# nur diese App:
bash scripts/check-manual-acceptance-ddev.sh brtop
```

App-spezifische Prüfschritte liegen in `tests/acceptance-ddev.cases.sh` dieser App
(`handle_case <ID> ...`, Rückgabe 0 = automatisiert bestanden, 2 = manuell).
Rein fachliche UI-/API-Flows (Anlegen/Bearbeiten/Löschen von Fachobjekten,
Berechtigungsworkflows mit mehreren Akteuren) bleiben manuelle Abnahmefälle;
der Lauf weist sie als „manuell ausstehend" aus und schlägt nur bei echten
Fehlern (FAIL) fehl. Synthetische Akzeptanz-Konten (`flz-accept-*`) werden
vor dem Lauf angelegt und danach entfernt.
