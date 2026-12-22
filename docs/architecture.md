# Architektur – BRTop

## Verantwortung

BRTop ist die kanonische Quelle für Sitzungen, Tagesordnungspunkte,
Ladungssnapshots, Protokollinhalte, Beschlüsse und die daraus erzeugten
Dokumente. OrgSuite stellt nur die BR-Navigation bereit; flz_organization liefert
gemeinsame, versionierte Basisverträge.
Der Betriebsrat ist fachlicher Owner dieser Verarbeitungen. Die fachliche
Adminfreigabehistorie verwalten BR-Vorsitz und persönlich berechtigte aktuelle
BR-Mitglieder; allgemeine Datenschutzbeauftragte verantworten davon getrennt
Retention-Policies und zweckgebundene Sperren.

## Schichten und Daten

- Controller koordinieren Requests; Fachlogik liegt in Services,
  Datenzugriff in Repositorys beziehungsweise Stores und Darstellung in
  Templates und JavaScript-Komponenten.
- Agenda, Ladungssnapshot, Protokoll, Beschluss und Dokumentmetadaten bleiben
  getrennte Verantwortungen.
- Einladungen speichern einen unveränderlichen Snapshot der geladenen
  Mitglieder. Spätere Gruppenänderungen verändern alte Einladungen nicht.
- Dokumente werden aus den kanonischen Sitzungs- und TOP-Daten abgeleitet;
  erzeugte Dateien bilden keine zweite Fachwahrheit.

## Sprechstundenbericht

Das BR-Sprechstundenbuch ist die Quelle der Sprechstunden und ihrer
Wichtig-Markierung. Die Planung legt ausschließlich die TOPs der gewählten
Vorlage an. Beim Vorbereiten des Protokolls und vor dessen direktem Export
prüft BRTop das Sitzungsbearbeitungsrecht und sperrt die Sitzungszeile in
einer Transaktion. Nur geladene reguläre Sitzungen mit vorhandenem
Berichts-TOP auf der obersten Ebene sind ab dem Sitzungstag zulässig.
Das Intervall beginnt nach dem letzten früheren geladenen regulären
Sitzungstag und endet einschließlich des aktuellen Sitzungstags. Als
Stichtag zählt die letzte reguläre BR-Sitzung (`regular_br`) mit erstellter
Ladung (`invitation_status = created`) und Sitzungsstatus `draft` oder
`planned`. Ein abgeschlossenes Protokoll ist dafür keine Voraussetzung.
Ohne Vorgänger wird kein Zeitraum abgefragt.

Der optionale V1-Dienst `SprechstundenprotokollService` prüft die Sitzung
des anfragenden BR-Mitglieds. Der Gateway prüft zuvor die App-Freigabe
für dieses Konto. Pro Termin werden Datum und Nextcloud-Anzeigename
(ersatzweise UID) als `consultation_heading` sowie wichtige Kurztexte oder
der Leerhinweis als editierbare Textblöcke übernommen. Es gibt keine
Übernahme von Akten, Anhängen oder übrigen Einträgen.

Die erste Überschrift kennzeichnet eine vollständig übernommene Vorlage.
Schreibfehler rollen die Übernahme zurück. Ohne Daten bleibt ein späterer
Versuch möglich. Vorhandene Texte bleiben erhalten. Für die eigene Kopie
gelten Zugriff, Auskunft und Aufbewahrung des Protokolls. Auch ein Rückbau
der Anbindung löscht diese Texte oder bereits erzeugte Dokumente nicht.
Die Verarbeitung betrifft `meeting_agenda_and_protocol_management` und
`document_generation_and_file_storage` im app-eigenen Datenschutzkatalog.

## App-lokales Browserbundle

Die zustandslosen Browserbausteine `ApiClient`, `Model`, `Repository`,
`Notice` und `Tabs` (`shared.ui.Tabs`, ARIA-Tablist mit Klick und
ArrowLeft/Right/Home/End) aus `flz_shared` 0.4.0 liegen reproduzierbar unter
`js/shared` und werden ausschließlich im app-eigenen Namespace
`window.OCA.BrTop.Shared` bereitgestellt. Die B-Tabs (`js/settings-tabs.js`)
nutzen `shared.ui.Tabs` mit `tabSelector: '[data-brtop-tab]'`; das Template
lädt `shared/tabs` an derselben Position vor dem Konsumenten. Die Paketversion und der Quellhash stehen in
`js/shared/flz-shared.lock.json`. Zur Laufzeit lädt BRTop weder Dateien aus
einem benachbarten Repository noch LocalBase-Browserassets; bestehende
Kategorie-B-Verträge bleiben getrennt.

Das Bundle hat keinen eigenen Nextcloud-Lebenszyklus und keinen persistenten
Zustand. Installation, Aktualisierung und Deinstallation erfolgen mit der
jeweiligen BRTop-Version. Ein Update von `flz_shared` erfordert ein neu
gebautes und geprüftes BRTop-Artefakt; der Rückbau auf die vorherige
BRTop-Version stellt zugleich deren festgeschriebene Bundleversion wieder
her.

## Rechte und Integrationen

Der kanonische BR-Gruppenvertrag (flz_organization, Erkennung über flz_shared) ist die einzige Laufzeitquelle für Mitglieder,
Vorsitz und Stellvertretung. Alle aktuellen Mitglieder erhalten standardmäßig
die getrennten Rechte `brtop.session.read`, `brtop.session.manage`,
`brtop.document.generate`, `brtop.settings.manage`,
`brtop.legislature.manage` und `brtop.absence.confirm`. Lesen und Bearbeiten
gelten im gemeinsamen Scope aller BR-Sitzungen und bleiben serverseitig
getrennt geprüft; Navigation erteilt keine Rechte. Native
Nextcloud-Administration benötigt für fachlichen Vollzugriff eine app-lokale,
zeitlich begrenzte Freigabe. Der aktuelle BR-Vorsitz darf die
Freigabehistorie lesen, Freigaben für aktuelle native Administrationskonten
erteilen oder widerrufen und die persönliche BR-Datenschutzberechtigung
ausschließlich aktuellen BR-Mitgliedern zuweisen. Die Zuweisung erfolgt als
Mitgliedschaft in der nativen Nextcloud-Gruppe `Datenschutzbeauftragte` (Gruppen-ID per AppConfig
`br_dpo_group` konfigurierbar, Default `Datenschutzbeauftragte` — die gemeinsame DPO-Gruppe
aller Apps) — Single Source of Truth für
„wer dazugehört“ ist die Core-Gruppenverwaltung, keine app-eigene UID-Liste
(altes `br_dpo_permission_uids` wird nicht mehr geschrieben). Persönlich Berechtigte
dürfen Freigaben verwalten, aber die Berechtigung nicht weiterdelegieren.
Die authentifizierten Endpunkte sind deshalb nicht an die native Adminroute
gebunden; Schreibrequests bleiben CSRF-geschützt und prüfen Rolle, Zielkonto
und Dauer serverseitig. Rollenverlust, ungültige Ziele, Persistenzfehler,
Ablauf und Verlust des nativen Adminstatus verweigern ohne zusätzliche
Fachrechte. Ein fehlender Vollzugriff wird ausschließlich dem betroffenen
Administrationskonto angezeigt; der direkte Sprung zur Steuerung erscheint
nur beim selben Konto mit fachlichem Freigabeverwaltungsrecht.

Datenschutz- und Berechtigungsprovider projizieren nur ausdrücklich
zuordenbare app-eigene Informationen. Datei- und Dokumentinhalte werden ohne
gesonderten sicheren Vertrag nicht als Volltext ausgewertet.

## Processing-Metadaten

`resources/privacy-processing.json` ist die einzige app-eigene Policyquelle
für `council_legislature_and_roster_management`,
`meeting_agenda_and_protocol_management`,
`invitation_snapshot_and_absence_management`,
`document_generation_and_file_storage`, `temporary_admin_full_access` und
`br_dpo_permission_assignment`.
Der öffentliche V1-Provider von `flz_data_protection` lädt diesen Katalog
lazy und veröffentlicht keine personenbezogenen Laufzeitdaten.

Die Trennung folgt den vorhandenen Verantwortungsgrenzen: Legislatur und
Besetzung liefern die personelle Basis; Sitzungs-, Agenda- und
Protokolltabellen halten die kanonischen Gremieninhalte; Ladungssnapshots und
Abwesenheitsprüfung dokumentieren den konkreten Empfängerkreis; abgeleitete
Dokumente werden im persönlichen Nextcloud-Dateibereich gespeichert und sind
keine zweite Fachwahrheit. Der bestehende temporäre Admin-Vollzugriff und die
persönliche BR-Datenschutzberechtigung bleiben als getrennte Verarbeitungen
sichtbar.

Die bestehende Art.-15-Projektion bleibt bewusst `partial`: Unsichere
Freitexttreffer, Datei- und Anhangpfade sowie Gremien- und Dateiinhalte werden
nicht automatisch ausgegeben. Der Katalog hält die beschlossenen Fristen für
Protokolle, Beschlüsse, Anwesenheitsnachweise, Ladungen, Entwürfe und
abgeleitete Dokumente sowie die sechsmonatige Adminhistorie. Ungeklärt
bleiben insbesondere Rechtsgrundlagen, Empfängerscopes, Backup/Restore,
Kalenderinfrastruktur, Shares, Spezialfristen sensibler Inhalte und der
getestete konsistente Datei-/Metadaten-Löschweg; bis dahin erfolgt keine
automatische Retention-Ausführung.
