<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCA\ThemingDomain\AppInfo\Application;
use OCP\AppFramework\Services\IAppConfig;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IConfig;

/**
 * The wallpaper settings per domain
 *
 * @psalm-type WallpaperSettings = array{mode: string, images: list<string>, guestImage: string, interval: positive-int}
 */
class WallpaperService {
	/** Leave everything to the Rotating Wallpapers app */
	public const MODE_GLOBAL = 'global';
	/** Rotate a selection of the wallpapers */
	public const MODE_SELECTION = 'selection';
	/** No wallpapers, show the background of the theme */
	public const MODE_NONE = 'none';

	public const MODES = [self::MODE_GLOBAL, self::MODE_SELECTION, self::MODE_NONE];

	public const MIN_INTERVAL = 10;
	public const MAX_INTERVAL = 604800;

	private const CONFIG_KEY = 'wallpapers';
	private const DEFAULT_INTERVAL = 3600;

	public function __construct(
		private readonly IAppConfig $appConfig,
		private readonly IConfig $config,
		private readonly RotatingWallpapers $rotatingWallpapers,
		private readonly ITimeFactory $time,
	) {
	}

	/**
	 * Get all domains that can have their own wallpapers
	 *
	 * @return list<string>
	 */
	public function getDomains(): array {
		$trusted = (array)$this->config->getSystemValue('trusted_domains', []);
		$themed = array_keys((array)$this->config->getSystemValue(Application::APP_ID, []));

		$domains = array_filter(
			array_map(strval(...), [...array_values($trusted), ...$themed]),
			static fn (string $domain): bool => $domain !== '' && !str_contains($domain, '*'),
		);

		return array_values(array_unique($domains));
	}

	/**
	 * @return WallpaperSettings
	 */
	public function getSettings(string $domain): array {
		$settings = $this->appConfig->getAppValueArray(self::CONFIG_KEY, lazy: true)[$domain] ?? [];

		return [
			'mode' => (string)($settings['mode'] ?? self::MODE_GLOBAL),
			'images' => array_values(array_filter((array)($settings['images'] ?? []), is_string(...))),
			'guestImage' => (string)($settings['guestImage'] ?? ''),
			'interval' => max(self::MIN_INTERVAL, (int)($settings['interval'] ?? self::DEFAULT_INTERVAL)),
		];
	}

	/**
	 * @param string[] $images
	 * @throws \InvalidArgumentException
	 */
	public function setSettings(string $domain, string $mode, array $images, string $guestImage, int $interval): void {
		if (!in_array($domain, $this->getDomains(), true)) {
			throw new \InvalidArgumentException('Unknown domain');
		}
		if (!in_array($mode, self::MODES, true)) {
			throw new \InvalidArgumentException('Unknown mode');
		}
		if ($interval < self::MIN_INTERVAL || $interval > self::MAX_INTERVAL) {
			throw new \InvalidArgumentException('Invalid interval');
		}

		// Also drops images that have been deleted in the meantime
		$available = $this->rotatingWallpapers->getImages();
		$all = $this->appConfig->getAppValueArray(self::CONFIG_KEY, lazy: true);
		$all[$domain] = [
			'mode' => $mode,
			'images' => array_values(array_intersect($available, $images)),
			'guestImage' => in_array($guestImage, $available, true) ? $guestImage : '',
			'interval' => $interval,
		];
		$this->appConfig->setAppValueArray(self::CONFIG_KEY, $all, lazy: true);
	}

	/**
	 * Get the wallpaper to show now
	 *
	 * @return array{image: string, validUntil: int}|null validUntil is 0 if the image does not change,
	 *                                                    null if the domain has no own wallpapers
	 */
	public function getCurrent(string $domain, bool $isGuest): ?array {
		$settings = $this->getSettings($domain);
		if ($settings['mode'] !== self::MODE_SELECTION) {
			return null;
		}

		$available = $this->rotatingWallpapers->getImages();
		if ($isGuest && in_array($settings['guestImage'], $available, true)) {
			return ['image' => $settings['guestImage'], 'validUntil' => 0];
		}

		$images = array_values(array_intersect($settings['images'], $available));
		if ($images === []) {
			return null;
		}
		if (count($images) === 1) {
			return ['image' => $images[0], 'validUntil' => 0];
		}

		return Rotation::at($images, $settings['interval'], $this->time->getTime(), $domain);
	}
}
