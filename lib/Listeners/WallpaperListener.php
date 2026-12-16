<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Listeners;

use OCA\ThemingDomain\AppInfo\Application;
use OCA\ThemingDomain\Service\RotatingWallpapers;
use OCA\ThemingDomain\Service\WallpaperService;
use OCA\ThemingDomain\ThemingDomain;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Util;

/**
 * Makes the Rotating Wallpapers app show the wallpapers of the domain
 *
 * The script of that app reads the URLs of the image and of the rotation state from the first
 * matching <meta> tags. This listener has a higher priority than the one of that app, so its
 * tags come first.
 *
 * @template-implements IEventListener<BeforeLoginTemplateRenderedEvent|BeforeTemplateRenderedEvent>
 */
class WallpaperListener implements IEventListener {
	public const PRIORITY = 10;

	/** The elements the script of Rotating Wallpapers uses to fade between images */
	private const LAYERS = '#rotatingwallpapers-bg-a,#rotatingwallpapers-bg-b';

	public function __construct(
		private readonly ThemingDomain $themingDomain,
		private readonly WallpaperService $wallpaperService,
		private readonly RotatingWallpapers $rotatingWallpapers,
		private readonly IURLGenerator $urlGenerator,
		private readonly IUserSession $userSession,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if ($event instanceof BeforeTemplateRenderedEvent) {
			// These are the pages Rotating Wallpapers handles
			$renderAs = $event->getResponse()->getRenderAs();
			if ($renderAs !== TemplateResponse::RENDER_AS_USER && $renderAs !== TemplateResponse::RENDER_AS_GUEST) {
				return;
			}
		} elseif (!$event instanceof BeforeLoginTemplateRenderedEvent) {
			return;
		}

		if (!$this->rotatingWallpapers->isEnabled()) {
			return;
		}

		$host = $this->themingDomain->getHost();
		if ($this->wallpaperService->getSettings($host)['mode'] === WallpaperService::MODE_NONE) {
			$this->addThemeBackground();
			return;
		}

		$current = $this->wallpaperService->getCurrent($host, !$this->userSession->isLoggedIn());
		if ($current !== null) {
			$this->addWallpaper($this->rotatingWallpapers->getImageUrl($current['image']));
		}
	}

	private function addWallpaper(string $imageUrl): void {
		$this->addMeta($imageUrl);
		// "html body" is more specific than the selector Rotating Wallpapers uses.
		// The URL has no quotes because addHeader() would escape them, special characters are already encoded.
		Util::addHeader('style', [], 'html body{background-image:url(' . $imageUrl . ') !important}');
	}

	private function addThemeBackground(): void {
		$this->addMeta('data:,');
		Util::addHeader('style', [], 'html body,' . self::LAYERS . '{'
			. 'background-color:var(--color-background-plain) !important;'
			. 'background-image:var(--image-background) !important}');
	}

	private function addMeta(string $imageUrl): void {
		Util::addHeader('meta', [
			'name' => 'rotatingwallpapers-bg-url',
			'content' => $imageUrl,
		]);
		Util::addHeader('meta', [
			'name' => 'rotatingwallpapers-state-url',
			'content' => $this->urlGenerator->linkToRoute(Application::APP_ID . '.Wallpaper.state'),
		]);
	}
}
