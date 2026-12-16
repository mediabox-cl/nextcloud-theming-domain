<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCP\App\IAppManager;
use OCP\IURLGenerator;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * The only place that knows about the code of the Rotating Wallpapers app
 *
 * That app is optional, so nothing in here may fail when it is missing or changed.
 */
class RotatingWallpapers {
	public const APP_ID = 'rotatingwallpapers';

	private const STATE_SERVICE = 'OCA\RotatingWallpapers\Service\WallpaperStateService';

	/** @var list<string>|null */
	private ?array $images = null;

	public function __construct(
		private readonly IAppManager $appManager,
		private readonly ContainerInterface $container,
		private readonly IURLGenerator $urlGenerator,
		private readonly LoggerInterface $logger,
	) {
	}

	public function isEnabled(): bool {
		return $this->appManager->isEnabledForAnyone(self::APP_ID);
	}

	/**
	 * Get the file names of all uploaded wallpapers
	 *
	 * @return list<string>
	 */
	public function getImages(): array {
		return $this->images ??= $this->loadImages();
	}

	public function getImageUrl(string $image): string {
		return $this->urlGenerator->linkToRoute(
			self::APP_ID . '.wallpaper.serveWallpaper',
			['filename' => $image],
		);
	}

	/**
	 * @return list<string>
	 */
	private function loadImages(): array {
		if (!$this->isEnabled()) {
			return [];
		}

		try {
			$images = $this->container->get(self::STATE_SERVICE)->getImageList();
			return array_values(array_filter($images, is_string(...)));
		} catch (\Throwable $e) {
			$this->logger->warning('Could not get the images of the Rotating Wallpapers app', ['exception' => $e]);
			return [];
		}
	}
}
