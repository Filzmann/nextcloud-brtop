<?php

declare(strict_types=1);

namespace OCA\BrTop\Settings;

use OCA\BrTop\AppInfo\Application;
use OCA\BrTop\Service\BrtopDemoPackService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

final class Admin implements ISettings {
    public function __construct(private BrtopDemoPackService $demoPack) {}
    public function getForm(): TemplateResponse { return new TemplateResponse(Application::APP_ID, 'admin', ['demoActive' => $this->demoPack->isActive()]); }
    public function getSection(): string { return Application::APP_ID; }
    public function getPriority(): int { return 30; }
}
