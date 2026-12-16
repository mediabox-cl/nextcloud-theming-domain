<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Michael Epstein <mepstein@live.cl>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\AppInfo;

use OCA\ThemingDomain\Listeners\ThemingDomainListener;
use OCA\ThemingDomain\Listeners\WallpaperListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'theming_domain';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	#[\Override]
	public function register(IRegistrationContext $context): void {
		$context->registerEventListener(BeforeLoginTemplateRenderedEvent::class, ThemingDomainListener::class);
		$context->registerEventListener(BeforeLoginTemplateRenderedEvent::class, WallpaperListener::class, WallpaperListener::PRIORITY);
		$context->registerEventListener(BeforeTemplateRenderedEvent::class, ThemingDomainListener::class);
		$context->registerEventListener(BeforeTemplateRenderedEvent::class, WallpaperListener::class, WallpaperListener::PRIORITY);
	}

	#[\Override]
	public function boot(IBootContext $context): void {
	}
}
