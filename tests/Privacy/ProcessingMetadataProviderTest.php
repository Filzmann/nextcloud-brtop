<?php

declare(strict_types=1);

namespace OCP\AppFramework {
    class App { public function __construct(string $appName, array $urlParams = []) {} }
}

namespace OCP\AppFramework\Bootstrap {
    interface IBootContext {}
    interface IBootstrap {}
    interface IRegistrationContext {
    public function registerCapability(string $capability): void;}
}

namespace OCP\EventDispatcher {
    class Event { public function __construct() {} }
    interface IEventListener { public function handle(Event $event): void; }
}

namespace {
    use OCA\BrTop\Privacy\BrTopProcessingMetadataProvider;
    use OCA\BrTop\Privacy\BrTopProcessingMetadataProviderListener;
    use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
    use OCP\EventDispatcher\Event;

    $provider = new BrTopProcessingMetadataProvider();
    $catalog = $provider->catalog();
    $descriptor = $provider->descriptor();
    if ($descriptor->appId() !== 'brtop' || $descriptor->displayName() !== 'BR TOP- und Sitzungsverwaltung' || $descriptor->contractVersion() !== '1.0') {
        throw new RuntimeException('Der Processing-Metadata-Provider beschreibt BR TOP nicht korrekt.');
    }
    if ($catalog->appId() !== 'brtop') {
        throw new RuntimeException('Processing-Metadata-Provider und Katalog verwenden nicht die kanonische App-ID.');
    }
    if ($catalog->processingIds() !== [
        'council_legislature_and_roster_management',
        'meeting_agenda_and_protocol_management',
        'invitation_snapshot_and_absence_management',
        'document_generation_and_file_storage',
        'temporary_admin_full_access',
        'br_dpo_permission_assignment',
    ]) {
        throw new RuntimeException('Der app-lokale Processing-Katalog ist unvollständig.');
    }
    if (array_key_exists('personal_runtime_data', $catalog->toArray())) {
        throw new RuntimeException('Der Processing-Katalog enthält personenbezogene Laufzeitdaten.');
    }
    $encodedCatalog = json_encode($catalog->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    if (!str_contains($encodedCatalog, 'Freigabesteuerung in der BRTop-Fachoberfläche') || str_contains($encodedCatalog, 'Allow-, Deny- und Manipulationsprüfungen stehen aus')) {
        throw new RuntimeException('Der Processing-Katalog bildet die durchgesetzte Datenschutzrollen-Grenze nicht ab.');
    }
    foreach (['Vorlagenversion', 'Organisationsstammdaten', 'Freitextinhalte der Vorlagen werden nicht automatisch Personen zugeordnet'] as $contract) {
        if (!str_contains($encodedCatalog, $contract)) {
            throw new RuntimeException('Der Processing-Katalog bildet die Dokumentkonfiguration nicht vollständig ab: ' . $contract);
        }
    }
    foreach (['AppConfig-Zuweisung der BR-Datenschutzberechtigung', 'ausschließlich aktuellen BR-Mitgliedern', 'BR-Vorsitz'] as $contract) {
        if (!str_contains($encodedCatalog, $contract)) {
            throw new RuntimeException('Der Processing-Katalog bildet die persönliche BR-Datenschutzberechtigung nicht vollständig ab: ' . $contract);
        }
    }

    $processings = array_column($catalog->toArray()['processings'], null, 'processing_id');
    $minutes = $processings['meeting_agenda_and_protocol_management'];
    $files = $processings['document_generation_and_file_storage'];
    if (!str_contains(implode(' ', $minutes['data_sources']), 'SprechstundenprotokollService')
        || !str_contains(implode(' ', $minutes['data_categories']), 'wichtiger Ereignisse')
        || !str_contains(implode(' ', $files['special_safeguards']), 'Sprechstundenbericht'))
    {
        throw new RuntimeException('Herkunft, Umfang und Ausgabe des Sprechstundenberichts fehlen.');
    }

    $registration = new RegisterProcessingMetadataProvidersEvent();
    $listener = new BrTopProcessingMetadataProviderListener($provider);
    $listener->handle(new Event());
    if ($registration->providers() !== []) {
        throw new RuntimeException('Ein fremdes Event registriert den Processing-Metadata-Provider.');
    }
    $listener->handle($registration);
    if (($registration->providers()['brtop'] ?? null) !== $provider) {
        throw new RuntimeException('Der Processing-Metadata-Provider wird nicht lazy registriert.');
    }

    $application = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/AppInfo/Application.php');
    if (!str_contains($application, 'registerEventListener(RegisterProcessingMetadataProvidersEvent::class, BrTopProcessingMetadataProviderListener::class)')) {
        throw new RuntimeException('Der Bootstrap registriert den Processing-Metadata-Provider nicht am öffentlichen V1-Event.');
    }

    echo "BR TOP processing metadata provider test passed\n";
}
