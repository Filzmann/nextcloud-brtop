# Changelog

## Unreleased

- PermissionChangeHandler: `BrtopPermissionChangeHandler` (Detailed-Vertrag) registriert brtop am `right-change`-Event der flz_permission_matrix; Grant/Revoke schreibt über `BrDpoAssignmentService::setDpoGroup()` die app-lokale DPO-Zuweisungsgruppe (`br_dpo_group`, Revoke stellt den Default wieder her). Alle übrigen BRTop-Zeilen bleiben read-only. Test: `tests/Service/PermissionChangeHandlerTest.php`; PHP-/JS-Suiten grün, L10nCatalogContractTest OK.

- Version-Assertions in `DocumentTemplateMigrationContractTest` und `SuiteNavigationSmokeTest` hartkodierten `<version>0.1.36</version>` und brachen ab 0.1.37; beide prüfen jetzt per `version_compare` auf mindestens 0.1.36. PHP-Suite grün.

- Admin-Vollzugriff: Lese- und Verwaltungsrecht serverseitig getrennt (2026-12-29, Simon) — `BrAdminAccessManagerPolicy` implementiert zusätzlich `TemporaryAdminAccessHistoryViewerPolicy`; die Historie (`brtop.admin_access.read`) ist nur mit Viewer-Recht in `state()` sichtbar, `activate()`/`revoke()` bleiben Manager-only (`brtop.admin_access.manage`). Vendor-Bundle auf flz_shared PHP-Runtime 0.12.0 neu gebaut. Aktuell darf derselbe Personenkreis (BR-Vorsitz bzw. zugewiesene DPO-Rolle) beides; eine feinere Trennung ist auf dieser Ebene nicht separat konfigurierbar. PHP-/JS-Suiten grün.

- - Graduelle Berechtigungen (2026-12-29, Simon): Admin-Vollzugriff aufgeteilt — `brtop.admin_access.manage` (Freigaben erteilen/widerrufen) und eigene Zeile `brtop.admin_access.read` (Historie lesen). 2 neue l10n-Schlüssel. Tests: PermissionProviderTest, PHP-Suite grün.

- MoG-Liste (Monatsgespräch BR/GF, 2026-12-22): Neuer lesender Endpunkt `GET /api/meetings/{meetingId}/monatsgespraech` (Fachrecht `SESSION_READ` über `BrAccessMiddleware`), der die MoG-markierten Einträge und Einzelfälle aus dem Sprechstundenbuch über den öffentlichen V1-Vertrag bezieht. Neuer schreibender Endpunkt `POST /api/meetings/{meetingId}/monatsgespraech/mog` (Fachrecht `SESSION_MANAGE`, CSRF-geschützt) zum Entmarkieren in der Sitzung. Neue fail-closed Consumer `SprechstundenberichtGateway::monatsgespraechListe()` und `SprechstundenberichtGateway::setMogMarkierung()` (additive V1-Methoden des Providers; fehlender/inkompatibler Provider liefert `null` bzw. `provider_available=false`). Der Protokoll-Editor zeigt die MoG-markierten Einträge und Fälle mit MoG-Button im TOP „Bericht aus den Sprechstunden“ (TOP-Typen `consultation_report`/`sprechstunden`), damit die Markierung in der Sitzung entfernt werden kann. Tests: `tests/Service/SprechstundenberichtGatewayMogTest.php`, Permission-Einträge in `PermissionMiddlewareContractTest`, MoG-Szenario in `tests/js/protocol-preparation-smoke.js`; PHP- und JS-Suite grün.

- Gruppen-Vereinheitlichung (2026-12-22): Default der BR-Datenschutzgruppe in `BrDpoAssignmentService` von `br_dpo` auf die gemeinsame Gruppe `Datenschutzbeauftragte` umgestellt (wie `flz_dpa` und `flz_data_protection`); AppConfig `br_dpo_group` bleibt überschreibbar. Test `BrPermissionServiceTest` entsprechend angepasst; PHP-Suite grün.

- FR-02 Teil 4 (2026-12-20): Öffentlicher V1-Handshake vollständig — neue `lib/PublicApi/V1/Contract.php` (APP_ID/VERSION `1.0`/`supports()`), `ProductFamilyCapability` deklariert additiv `version = Contract::VERSION`; bestehende Vertragskonstanten (`CONTRACT_VERSION`) an `Contract::VERSION` gekoppelt. Test: `tests/Contract/ProductFamilyCapabilityV1ContractTest.php` (Handshake, Version im Payload, exakte V1-Schlüsselmenge); PHP-Suite grün.

- BR-Gruppen-Erkennung: Fallback ohne Vertrags-Snapshot nutzt den kanonischen `BrRoleGroupDetector` (flz_shared 0.6.0) — vorhandene passende Gruppen (z. B. „BR-Mitglieder“/„Betriebsrat*“) werden erkannt und wiederverwendet, statt Duplikate anzulegen; Legacy-Mitgliedergruppe und Defaults nur als Fallback. Vendor-Bundle auf 0.6.0 aktualisiert. Erweiterter `BrGroupsServiceSmokeTest`.
- Version 0.1.36: Harte App-Abhängigkeiten entfernt (MKT-BRTOP-01) — `appinfo/info.xml` deklariert nur noch `php` (min 8.3) und `nextcloud` (33–35); das Template lädt keine `orgsuite`-Assets mehr, das Host-Div `orgsuite-host` bleibt für die Suite-Navigation erhalten. Eigener `StandaloneNavigationListener` registriert den Standalone-Einstieg „Sitzungen". `BrCalendarAbsenceService::suggestedMemberUids()` ist fail-closed: ohne aktivierte calendar-App (`IManager::isEnabled() === false`) wird `[]` geliefert, ohne Lookup. BR-Rollen- und Sprechstundenbericht-Gateways waren bereits fail-closed (IAppManager + class_exists + try/catch). SuiteNavigationSmokeTest invertiert: keine `<app>`-Deps, keine `orgsuite`-Assets im Template, Host-Div und Standalone-Listener präsent.

- PermissionProvider jetzt vollständig (`complete: true`): Die BR-Datenschutzberechtigung ist gruppenbasiert — neue Regel `brtop.br_dpo` mit Bedingung `(Gruppe BR-Mitglieder UND Gruppe <dpo-group>)` (UND-Zellen in der Permission-Matrix). `BrTopPermissionSourceInterface::dpoGroupId()` reicht die app-lokale Zuweisungsgruppe (AppConfig `br_dpo_group`, Default `br_dpo`) an den Provider durch (`BrDpoAssignmentService::dpoGroupId()` public). Der Matrix-Scan meldet brtop damit als `SUPPORTED` statt `Unklar`.

- Browser-Bundle auf `flz_shared` 0.4.0 aktualisiert (Dateiliste inkl. `tabs.js`, Lock-Version 0.4.0); die B-Tabs in `js/settings-tabs.js` laufen nun über `shared.ui.Tabs` mit `tabSelector: '[data-brtop-tab]'`, das Template lädt `shared/tabs` vor dem Konsumenten. Sichtbares Tab-Verhalten (Klick, Tastatur, aria-selected, roving tabindex, Panel hidden) bleibt identisch; Vertragstests auf Bundle 0.4.0/Dateiliste/`tabs.js` angepasst.
- JavaScript-L10N-Collector erkennt app-eigene Übersetzungsschlüssel wieder; eine synthetische Positiv-/Fremd-App-Probe sichert das bestehende Gate ab.
- Dokumentvorlageneditor übersetzt Labels, Versionsstatus und ODT-Vorschau genau einmal; der UI-Smoke prüft den englischen Katalog und verweigerte Vorschau ohne Datei.

- Neue Standardladungen ordnen Protokolle, Arbeitsorganisatorisches,
  personelle Einzelmaßnahmen und Sprechstundenbericht als TOP 1 bis 4.
  Variable TOPs bleiben in der gemeinsamen Tagesordnung.
- BRTop übernimmt den Sprechstundenbericht erstmals beim Bearbeiten oder
  Erzeugen des Protokolls ab dem Sitzungstag. Der öffentliche V1-Dienst des
  BR-Sprechstundenbuchs liefert pro Termin die wichtigen Kurztexte. Eigene
  Bearbeitungen bleiben beim erneuten Öffnen und Exportieren erhalten.

- min-version auf Nextcloud 33 angehoben: NC 29–32 sind offiziell EOL (25.11.2026); der RC-Kompatibilitätsgate zeigte auf NC 29 eine nicht vorhandene private API (`AppManager::getEnabledApps()`).
- Zustandslose Browserbausteine aus `flz_shared` 0.1.0 werden als geprüftes,
  app-lokales Bundle unter `window.OCA.BrTop.Shared` ausgeliefert. LocalBase-
  Browserassets sind keine Laufzeitabhängigkeit.
- Browser-Consumer-Smoke ordnet die ausgeführten App-Quellen über absolute
  VM-Dateipfade der Coverage zu und prüft verweigerte, nicht als JSON gelieferte
  sowie leere API-Antworten. Die Produktivlogik bleibt unverändert.
- Getrennte BRTop-Fachrechte für Sitzungslesen, Sitzungsbearbeitung,
  Dokumenterzeugung, Einstellungen, Legislatur und Abwesenheitsbestätigung
  eingeführt. Alle aktuellen BR-Mitglieder erhalten diese Rechte als Default
  im gemeinsamen Scope aller Sitzungen; native Administration benötigt
  weiterhin eine aktive app-lokale Freigabe. Der BR-Vorsitz kann die
  Freigabesteuerung einzelnen aktuellen BR-Mitgliedern als persönliche
  BR-Datenschutzberechtigung über ein Auswahlmenü übertragen. Provider,
  Art.-15-Projektion und Verarbeitungskatalog bilden die neue Grenze ab.
- BR-Datenschutzberechtigung auf native Nextcloud-Gruppe umgestellt (SSOT): `BrDpoAssignmentService` speichert nur noch die Gruppen-ID (AppConfig `br_dpo_group`, Default `br_dpo`); `replace()` setzt/entzieht die Mitgliedschaft in der Gruppe, `isAssigned()` prüft `IGroupManager::isInGroup` plus BR-Mitgliedschaft. Die alte UID-Liste `br_dpo_permission_uids` wird nicht mehr gelesen oder geschrieben (Fresh Install/Reinstall ist der autorisierte Übergang). API-Payload (UID-Liste) und UI bleiben unverändert.
- Dokumentkonfiguration ergänzt: Organisationsstammdaten und Ausschusskataloge
  werden validiert gespeichert; Text- und Protokoll-ODT-Vorlagen können als
  Entwurf versioniert, geprüft und ausdrücklich freigegeben werden. Neue
  Dokumentmetadaten führen Vorlagentyp und Version; ungültige freigegebene
  Versionen nutzen die eingebaute Vorlage als Rückfall. Die ODT-Archivprüfung
  ist durch Tests belegt, eine vollständige Browser-/DDEV-/Nextcloud-
  Runtime-Abnahme bleibt offen.
- Nextcloud 35.0.1 durch Fresh Install, Upgrade 34→35 sowie Provider-,
  Berechtigungs-, Runtime-, UI-/API- und Asset-Smokes bestätigt. Der
  Permission-Provider-Listener erfüllt nun Nextclouds öffentlichen
  `IEventListener`-Vertrag; die Berechtigungssemantik bleibt unverändert.
  Die deklarierten Hauptversionen 29 bis 32 waren nicht Teil dieses Laufs.
- Die app-lokale Admin-Vollzugriffssteuerung aus dem technischen Adminbereich
  in die rollenabhängige BRTop-Fachoberfläche verschoben; native Administration
  allein, gewöhnliche Konten und manipulierte Ziele bleiben mutationsfrei
  abgewiesen. Sichere Hinweis- und Direktlinkregeln sowie Datenschutz- und
  Berechtigungsprojektionen wurden daran angeglichen.
- App-eigenen Processing-Metadata-Katalog für sechs BR-TOP-Verarbeitungen über
  den öffentlichen Datenschutz-V1-Vertrag veröffentlicht.
- Dokumentations- und Steuerungsstruktur vereinheitlicht.

- info.xml: Marketing-Positionierung (DSGVO/Self-Hosted/AGPL, Filzmann-Brand) in name/summary/description; website/bugs-URL ergänzt; l10n-Kataloge synchronisiert.

## 0.1.34

- Bestehender BRTop-Entwicklungsstand bei Einführung dieses Changelogs.
- Frühere Einzeländerungen sind nicht nachträglich rekonstruiert; der aktuelle
  Funktionsumfang steht in `README.md`.
