<?php

declare(strict_types=1);

namespace OCA\BrTop\Service;

use OCA\BrTop\AppInfo\Application;
use OCA\BrTop\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\BrTop\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert die synthetische Demo-Sitzung mit Demo-TOPs und Demo-Beschlüssen
 * (Eigentümer: Demokonto flz-demo-brtop-vorsitz) und räumt sie vollständig wieder auf.
 * Vertrag: Bestehende fremde Konten und read-only LDAP-Gruppen werden vom
 * Provisioning-Preflight vor jeder Änderung abgewiesen.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf app-eigene
 * Daten (die registrierte Demo-Sitzung) und die über die gemeinsame Suite-Demokonto-Registry
 * registrierten Demokonten; setActive() setzt nur den app-eigenen AppConfig-Status.
 */
final class BrtopDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'brtop-demo';
    public const DEMO_UID = 'flz-demo-brtop-vorsitz';
    // Reale Rollengruppe: BR-Vorsitzende (statt Demo-Gruppe), damit sie produktiv weiterverwendet wird.
    public const DEMO_GROUP = 'BR-Vorsitzende';
    private const ACTIVE_KEY = 'demo_content_active';
    private const MEETING_IDS_KEY = 'demo_content_meeting_ids';

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private DemoDataService $demoData,
        private MeetingService $meetings,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /**
     * @return array{accounts:array,meetingId:int,tops:int}
     */
    public function install(): array {
        $accounts = $this->accounts->provision(self::PACK_ID, [
            [
                'uid' => self::DEMO_UID,
                'displayName' => 'Demo-BR-Vorsitz (brtop)',
                'groups' => [self::DEMO_GROUP],
            ],
        ]);
        $meeting = $this->demoData->createDemoMeetingForOwner(self::DEMO_UID);
        $ids = $this->demoMeetingIds();
        $ids[] = $meeting['meetingId'];
        $this->config->setValueString(Application::APP_ID, self::MEETING_IDS_KEY, (string)json_encode($ids));
        $this->setActive(true);
        return ['accounts' => $accounts, 'meetingId' => $meeting['meetingId'], 'tops' => $meeting['tops']];
    }

    /**
     * Entfernt die app-eigenen Demo-Sitzungen (exakt die bei install() registrierten IDs)
     * und ruft das Cleanup der registrierten Demokonten/Demo-Gruppen des Packs auf.
     * Idempotent; Fremddaten werden weder hier noch im Provisioning-Service angefasst.
     *
     * @return array{meetings:list<int>,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $removedMeetings = [];
        foreach ($this->demoMeetingIds() as $meetingId) {
            $this->meetings->delete($meetingId);
            $removedMeetings[] = $meetingId;
        }
        $this->config->deleteKey(Application::APP_ID, self::MEETING_IDS_KEY);
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['meetings' => $removedMeetings] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }

    /** @return list<int> */
    private function demoMeetingIds(): array {
        $raw = $this->config->getValueString(Application::APP_ID, self::MEETING_IDS_KEY, '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $ids = [];
        foreach ($decoded as $id) {
            if (is_int($id) && $id > 0) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
}
