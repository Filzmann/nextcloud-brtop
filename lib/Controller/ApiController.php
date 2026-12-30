<?php

declare(strict_types=1);

namespace OCA\BrTop\Controller;

use OCA\BrTop\AppInfo\Application;
use OCA\BrTop\Exception\DocumentGenerationException;
use OCA\BrTop\Model\Meeting;
use OCA\BrTop\Service\AgendaMutationService;
use OCA\BrTop\Service\AgendaTemplateService;
use OCA\BrTop\Service\BrAccessService;
use OCA\BrTop\Service\BrtopLogger;
use OCA\BrTop\Service\BrtopSettingsService;
use OCA\BrTop\Service\DemoDataService;
use OCA\BrTop\Service\DocumentGenerationService;
use OCA\BrTop\Service\MeetingService;
use OCA\BrTop\Service\MeetingAbsenceService;
use OCA\BrTop\Service\MeetingStateService;
use OCA\BrTop\Service\LegislatureService;
use OCA\BrTop\Service\ProtocolBlockService;
use OCA\BrTop\Service\ProtocolPreparationService;
use OCA\BrTop\Service\SprechstundenberichtGateway;
use OCA\BrTop\Service\BrPermissionService;
use OCA\BrTop\Vendor\Filzmann\Shared\Controller\ApiResponder;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

class ApiController extends Controller {
    public function __construct(IRequest $request,
        private IUserSession $userSession,
        private BrtopLogger $logger,
        private BrtopSettingsService $settings,
        private AgendaTemplateService $agendaTemplateService,
        private AgendaMutationService $agendaMutationService,
        private MeetingStateService $meetingStateService,
        private DocumentGenerationService $documentGenerationService,
        private MeetingService $meetingService,
        private DemoDataService $demoDataService,
        private ProtocolBlockService $protocolBlockService,
        private ProtocolPreparationService $protocolPreparationService,
        private LegislatureService $legislatureService,
        private MeetingAbsenceService $meetingAbsenceService,
        private BrAccessService $accessService,
        private SprechstundenberichtGateway $sprechstundenberichtGateway,
        private ApiResponder $responder,
        private ?IL10N $l10n = null) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    private function uid(): string {
        $user = $this->userSession->getUser();
        if ($user === null) {
            throw new \RuntimeException('Nicht angemeldet');
        }
        return $user->getUID();
    }

    #[NoAdminRequired]
    public function state(): DataResponse {
        $uid = $this->uid();
        return new DataResponse([
            'meetings' => $this->meetingStateService->meetings(),
            'settings' => $this->settingsPayload(),
            'capabilities' => [
                'canManageSession' => $this->accessService->can($uid, BrPermissionService::SESSION_MANAGE),
                'canGenerateDocuments' => $this->accessService->can($uid, BrPermissionService::DOCUMENT_GENERATE),
                'canManageSettings' => $this->accessService->can($uid, BrPermissionService::SETTINGS_MANAGE),
                'canManageLegislature' => $this->accessService->can($uid, BrPermissionService::LEGISLATURE_MANAGE),
                'canConfirmAbsence' => $this->accessService->can($uid, BrPermissionService::ABSENCE_CONFIRM),
            ],
            'notice' => 'Standardstruktur: 1 Protokolle, 2 Arbeitsorganisatorisches, 3 Personelle Einzelmaßnahmen (§99/§100/§102), 4 Bericht aus den Sprechstunden. Einladung zusammengefasst, Protokoll und Beschlüsse getrennt.'
        ]);
    }

    #[NoAdminRequired]
    public function legislature(): DataResponse {
        return new DataResponse([
            'ok' => true,
            'legislature' => $this->legislatureService->latest(),
        ]);
    }

    #[NoAdminRequired]
    public function saveLegislature(string $configurationJson): DataResponse {
        return $this->responder->respond(
            function () use ($configurationJson): array {
                $payload = json_decode($configurationJson, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($payload)) {
                    throw new \InvalidArgumentException('Die Legislaturdaten sind ungueltig.');
                }
                return [
                    'ok' => true,
                    'legislature' => $this->legislatureService->saveDraft($payload, $this->uid()),
                ];
            },
            [$this->logger, 'error'],
            'save_legislature',
            [],
            $this->t('Die Legislatur konnte nicht gespeichert werden.')
        );
    }

    #[NoAdminRequired]
    public function activateLegislature(int $legislatureId): DataResponse {
        return $this->responder->respond(
            fn(): array => [
                'ok' => true,
                'legislature' => $this->legislatureService->activate($legislatureId),
            ],
            [$this->logger, 'error'],
            'activate_legislature',
            ['legislature_id' => $legislatureId],
            $this->t('Die Legislatur konnte nicht aktiviert werden.')
        );
    }

    /**
     * MoG-Liste (Monatsgespräch BR/GF) zu einer Sitzung: die im Sprechstundenbuch
     * mit MoG markierten Einträge und Einzelfälle als Vorbereitung auf das
     * Monatsgespräch. Fail-closed: ohne Provider-App bleibt die Liste leer.
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function monatsgespraech(int $meetingId): DataResponse {
        $uid = $this->uid();
        $meeting = $this->meetingService->assertMeetingExists($meetingId);
        $liste = $this->sprechstundenberichtGateway->monatsgespraechListe($uid);
        return new DataResponse([
            'ok' => true,
            'meeting_id' => $meetingId,
            'meeting_type' => $meeting->meetingType,
            'provider_available' => $liste !== null,
            'monatsgespraech' => $liste ?? ['eintraege' => [], 'faelle' => []],
        ]);
    }

    /**
     * MoG-Markierung (Monatsgespräch BR/GF) in der Sitzung setzen oder entfernen
     * (im TOP „Bericht aus den Sprechstunden“): delegiert fail-closed an den
     * öffentlichen V1-Vertrag des Sprechstundenbuchs. Schreiben erfordert
     * CSRF-Schutz und SESSION_MANAGE (siehe BrAccessMiddleware).
     */
    #[NoAdminRequired]
    public function monatsgespraechMog(int $meetingId): DataResponse {
        $uid = $this->uid();
        $this->meetingService->assertMeetingExists($meetingId);
        $typ = $this->request->getParam('typ');
        $id = $this->request->getParam('id');
        $mog = $this->request->getParam('mog');
        if (!in_array($typ, ['eintrag', 'fall'], true) || !is_numeric($id) || !is_bool($mog))
        {
            return new DataResponse([
                'ok' => false,
                'error' => $this->t('typ, id und mog (true/false) sind erforderlich.'),
            ], Http::STATUS_UNPROCESSABLE_ENTITY);
        }
        $result = $this->sprechstundenberichtGateway->setMogMarkierung($uid, $typ, (int)$id, $mog);
        if ($result === null)
        {
            return new DataResponse([
                'ok' => false,
                'provider_available' => false,
                'error' => $this->t('Die MoG-Markierung konnte nicht geändert werden.'),
            ], Http::STATUS_BAD_GATEWAY);
        }
        return new DataResponse([
            'ok' => true,
            'meeting_id' => $meetingId,
            'mog' => $result,
        ]);
    }

    #[NoAdminRequired]
    public function absenceSuggestions(int $meetingId): DataResponse {
        return new DataResponse([
            'ok' => true,
            'absenceState' => $this->meetingAbsenceService->prepare($meetingId),
        ]);
    }

    #[NoAdminRequired]
    public function saveConfirmedAbsences(int $meetingId, string $memberIdsJson = '[]'): DataResponse {
        return $this->responder->respond(
            function () use ($meetingId, $memberIdsJson): array {
                $memberIds = json_decode($memberIdsJson, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($memberIds)) {
                    throw new \InvalidArgumentException('Die Verhinderungsliste ist ungueltig.');
                }
                return [
                    'ok' => true,
                    'absenceState' => $this->meetingAbsenceService->saveConfirmed($meetingId, $memberIds, $this->uid()),
                ];
            },
            [$this->logger, 'error'],
            'save_confirmed_absences',
            ['meeting_id' => $meetingId],
            $this->t('Die bestaetigten Verhinderungen konnten nicht gespeichert werden.')
        );
    }

    private function settingsPayload(): array {
        $settings = $this->settings->values();
        $settings['regularAgendaTemplateJson'] = $this->agendaTemplateService->jsonForSettings();

        return $settings;
    }

    #[NoAdminRequired]
    public function updateSettings(
        string $defaultMeetingTitle,
        int $regularMeetingWeekday,
        int $invitationWeekday,
        string $defaultMeetingTime,
        string $defaultLocation,
        string $regularAgendaTemplateJson = ''
    ): DataResponse {
        return $this->responder->respond(
            function () use (
                $defaultMeetingTitle,
                $regularMeetingWeekday,
                $invitationWeekday,
                $defaultMeetingTime,
                $defaultLocation,
                $regularAgendaTemplateJson
            ): array {
                $regularAgendaTemplateJson = $this->agendaTemplateService->normalizeJsonForStorage($regularAgendaTemplateJson);

                $this->settings->save(
                    $defaultMeetingTitle,
                    $regularMeetingWeekday,
                    $invitationWeekday,
                    $defaultMeetingTime,
                    $defaultLocation,
                    $regularAgendaTemplateJson
                );

                return [
                    'ok' => true,
                    'settings' => $this->settingsPayload(),
                ];
            },
            [$this->logger, 'error'],
            'update_settings',
            [],
            $this->t('Die Einstellungen konnten nicht gespeichert werden. Details stehen im Nextcloud-Log.')
        );
    }

    #[NoAdminRequired]
    public function createMeeting(
        string $title,
        string $meetingDate,
        string $meetingTime = '',
        string $location = '',
        string $meetingType = 'custom',
        string $committeeCode = ''
    ): DataResponse {
        return new DataResponse([
            'ok' => true,
            'id' => $this->meetingService->create(
                $this->uid(),
                $title,
                $meetingDate,
                $meetingTime,
                $location,
                $meetingType,
                $committeeCode
            ),
        ]);
    }

    #[NoAdminRequired]
    public function planNextRegularMeeting(): DataResponse {
        return $this->responder->respond(
            function (): array {
                $planned = $this->meetingService->planNextRegular($this->uid());

                return [
                    'ok' => true,
                ] + $planned;
            },
            [$this->logger, 'error'],
            'plan_next_regular_meeting',
            [],
            $this->t('Die nächste BR-Sitzung konnte nicht geplant werden. Details stehen im Nextcloud-Log.')
        );
    }

    #[NoAdminRequired]
    public function addTop(
        int $meetingId,
        string $type,
        string $subject,
        string $personName = '',
        string $legalBasis = '',
        string $resolutionText = '',
        bool $requiresResolution = false,
        string $agendaItemKind = '',
        int $parentId = 0,
        string $protocolContent = '',
        string $invitationNote = '',
        string $attachmentPaths = '',
        int $resolutionCount = 0
    ): DataResponse {
        return $this->agendaMutationResponse($meetingId, function () use (
            $meetingId,
            $type,
            $subject,
            $personName,
            $legalBasis,
            $resolutionText,
            $requiresResolution,
            $agendaItemKind,
            $parentId,
            $protocolContent,
            $invitationNote,
            $attachmentPaths,
            $resolutionCount
        ): void {
            $this->agendaMutationService->addItem(
                $meetingId,
                $type,
                $subject,
                $personName,
                $legalBasis,
                $resolutionText,
                $requiresResolution,
                $agendaItemKind,
                $parentId,
                $protocolContent,
                $invitationNote,
                $attachmentPaths,
                $resolutionCount
            );
        });
    }

    #[NoAdminRequired]
    public function moveTop(int $meetingId, int $topId, string $direction): DataResponse {
        return $this->agendaMutationResponse($meetingId, function () use ($meetingId, $topId, $direction): void {
            $this->agendaMutationService->moveItem($meetingId, $topId, $direction);
        });
    }

    #[NoAdminRequired]
    public function changeTopDepth(int $meetingId, int $topId, string $direction): DataResponse {
        return $this->agendaMutationResponse($meetingId, function () use ($meetingId, $topId, $direction): void {
            $this->agendaMutationService->changeItemDepth($meetingId, $topId, $direction);
        });
    }

    #[NoAdminRequired]
    public function updateTopSubject(int $meetingId, int $topId, string $subject): DataResponse {
        return $this->agendaMutationResponse($meetingId, function () use ($meetingId, $topId, $subject): void {
            $this->agendaMutationService->updateItemSubject($meetingId, $topId, $subject);
        });
    }

    #[NoAdminRequired]
    public function deleteTop(int $meetingId, int $topId): DataResponse {
        return $this->agendaMutationResponse(
            $meetingId,
            function () use ($meetingId, $topId): void {
                $this->agendaMutationService->deleteItemWithProtocolBlocks($meetingId, $topId);
            },
            'delete_top',
            $this->t('Der TOP konnte nicht gelöscht werden. Details stehen im Nextcloud-Log.'),
            [
                'meeting_id' => $meetingId,
                'top_id' => $topId,
            ]
        );
    }

    #[NoAdminRequired]
    public function deleteMeeting(int $meetingId): DataResponse {
        return $this->responder->respond(
            function () use ($meetingId): array {
                $this->assertMeetingOwner($meetingId);
                $this->meetingService->delete($meetingId);

                return ['ok' => true];
            },
            [$this->logger, 'error'],
            'delete_meeting',
            ['meeting_id' => $meetingId],
            $this->t('Die Sitzung konnte nicht gelöscht werden. Details stehen im Nextcloud-Log.')
        );
    }

    #[NoAdminRequired]
    public function addProtocolBlock(
        int $meetingId,
        int $topId,
        string $blockType = 'text',
        string $content = ''
    ): DataResponse {
        $this->assertMeetingOwner($meetingId);

        try {
            $block = $this->protocolBlockService->addBlock($meetingId, $topId, $blockType, $content);
        }
        catch (\InvalidArgumentException $e)
        {
            return new DataResponse([
                'ok' => false,
                'message' => $this->t($e->getMessage()),
            ], Http::STATUS_BAD_REQUEST);
        }
        catch (\OutOfBoundsException $e)
        {
            return new DataResponse([
                'ok' => false,
                'message' => $this->t($e->getMessage()),
            ], Http::STATUS_NOT_FOUND);
        }

        return new DataResponse([
            'ok' => true,
            'block' => $block->toArray(),
        ]);
    }

    #[NoAdminRequired]
    public function updateProtocolBlock(
        int $meetingId,
        int $topId,
        int $blockId,
        string $content = ''
    ): DataResponse {
        $this->assertMeetingOwner($meetingId);

        try {
            $this->protocolBlockService->updateBlockContent($meetingId, $topId, $blockId, $content);
        } catch (\OutOfBoundsException $e) {
            return new DataResponse([
                'ok' => false,
                'message' => $this->t($e->getMessage()),
            ], Http::STATUS_NOT_FOUND);
        }

        return new DataResponse(['ok' => true]);
    }

    #[NoAdminRequired]
    public function seedDemo(): DataResponse {
        return new DataResponse(['ok' => true] + $this->demoDataService->seedForOwner($this->uid()));
    }

    #[NoAdminRequired]
    public function generateInvitation(int $meetingId): DataResponse {
        $meeting = $this->assertMeetingOwner($meetingId);

        try {
            return new DataResponse($this->documentGenerationService->generateInvitation($this->uid(), $meeting));
        } catch (\Throwable $e) {
            return $this->documentErrorResponse(
                'generate_invitation',
                $e,
                $this->t('Die Einladung konnte nicht erzeugt werden. Details stehen im Nextcloud-Log.'),
                ['meeting_id' => $meetingId, 'document_type' => 'invitation'],
                $this->partialDocumentData($e)
            );
        }
    }

    #[NoAdminRequired]
    public function prepareProtocol(int $meetingId): DataResponse {
        return $this->responder->respond(
            function () use ($meetingId): array {
                $this->assertMeetingOwner($meetingId);
                $imported = $this->protocolPreparationService->prepare($meetingId, $this->uid());

                return [
                    'ok' => true,
                    'imported' => $imported,
                ];
            },
            [$this->logger, 'error'],
            'prepare_protocol',
            ['meeting_id' => $meetingId],
            $this->t('Das Protokoll konnte nicht vorbereitet werden. Details stehen im Nextcloud-Log.')
        );
    }

    #[NoAdminRequired]
    public function generateProtocol(int $meetingId): DataResponse {
        $meeting = $this->assertMeetingOwner($meetingId);

        try {
            return new DataResponse($this->documentGenerationService->generateProtocol($this->uid(), $meeting));
        } catch (\Throwable $e) {
            return $this->documentErrorResponse(
                'generate_protocol',
                $e,
                $this->t('Das Protokoll konnte nicht erzeugt werden. Details stehen im Nextcloud-Log.'),
                ['meeting_id' => $meetingId, 'document_type' => 'protocol'],
                $this->partialDocumentData($e)
            );
        }
    }

    #[NoAdminRequired]
    public function generateResolutions(int $meetingId): DataResponse {
        $meeting = $this->assertMeetingOwner($meetingId);

        try {
            return new DataResponse($this->documentGenerationService->generateResolutions($this->uid(), $meeting));
        } catch (\Throwable $e) {
            return $this->documentErrorResponse(
                'generate_resolutions',
                $e,
                $this->t('Die Beschlussdokumente konnten nicht erzeugt werden. Details stehen im Nextcloud-Log.'),
                ['meeting_id' => $meetingId, 'document_type' => 'resolutions'],
                $this->partialDocumentData($e)
            );
        }
    }

    private function partialDocumentData(\Throwable $e): array {
        if ($e instanceof DocumentGenerationException) {
            return $e->responseData();
        }

        return [];
    }

    private function agendaMutationResponse(
        int $meetingId,
        callable $mutation,
        ?string $serverErrorAction = null,
        string $serverErrorMessage = '',
        array $serverErrorContext = []
    ): DataResponse {
        $this->assertMeetingOwner($meetingId);

        try {
            $mutation();
        } catch (\InvalidArgumentException $e) {
            return new DataResponse([
                'ok' => false,
                'message' => $this->t($e->getMessage()),
            ], Http::STATUS_BAD_REQUEST);
        } catch (\Throwable $e) {
            if ($serverErrorAction === null) {
                throw $e;
            }

            $this->logger->error($serverErrorAction, $e, $serverErrorContext);

            return new DataResponse([
                'ok' => false,
                'message' => $serverErrorMessage,
            ], Http::STATUS_INTERNAL_SERVER_ERROR);
        }

        return new DataResponse(['ok' => true]);
    }

    private function documentErrorResponse(
        string $action,
        \Throwable $exception,
        string $message,
        array $context = [],
        array $data = []
    ): DataResponse {
        $this->logger->error($action, $exception, $context);

        return new DataResponse(array_merge($data, [
            'ok' => false,
            'message' => $message,
        ]), Http::STATUS_INTERNAL_SERVER_ERROR);
    }

    private function assertMeetingOwner(int $meetingId): Meeting {
        return $this->meetingService->assertMeetingExists($meetingId);
    }

}
