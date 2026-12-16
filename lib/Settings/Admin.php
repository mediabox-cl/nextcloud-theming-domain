<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Settings;

use OCA\ThemingDomain\AppInfo\Application;
use OCA\ThemingDomain\Service\RotatingWallpapers;
use OCA\ThemingDomain\Service\WallpaperService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\Settings\ISettings;
use OCP\Util;

class Admin implements ISettings {
	public function __construct(
		private readonly IInitialState $initialState,
		private readonly WallpaperService $wallpaperService,
		private readonly RotatingWallpapers $rotatingWallpapers,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$this->initialState->provideInitialState('wallpapers', [
			'enabled' => $this->rotatingWallpapers->isEnabled(),
			'images' => array_map(
				fn (string $image): array => ['name' => $image, 'url' => $this->rotatingWallpapers->getImageUrl($image)],
				$this->rotatingWallpapers->getImages(),
			),
			'domains' => array_map(
				fn (string $domain): array => ['domain' => $domain, ...$this->wallpaperService->getSettings($domain)],
				$this->wallpaperService->getDomains(),
			),
		]);
		Util::addScript(Application::APP_ID, Application::APP_ID . '-admin');

		return new TemplateResponse(Application::APP_ID, 'admin', renderAs: TemplateResponse::RENDER_AS_BLANK);
	}

	#[\Override]
	public function getSection(): string {
		return 'theming';
	}

	#[\Override]
	public function getPriority(): int {
		return 50;
	}
}
