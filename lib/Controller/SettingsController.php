<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Controller;

use OCA\ThemingDomain\Service\WallpaperService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

#[OpenAPI(scope: OpenAPI::SCOPE_ADMINISTRATION)]
class SettingsController extends OCSController {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly WallpaperService $wallpaperService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Set the wallpapers of a domain
	 *
	 * @param string $domain Domain to set the wallpapers for
	 * @param string $mode One of global, selection or none
	 * @param list<string> $images File names of the wallpapers to rotate
	 * @param string $guestImage File name of the wallpaper for guests, empty to show them the rotation
	 * @param int $interval Seconds a wallpaper is shown
	 * @return DataResponse<Http::STATUS_OK, list<empty>, array{}>|DataResponse<Http::STATUS_BAD_REQUEST, array{error: string}, array{}>
	 *
	 * 200: Wallpapers set
	 * 400: Invalid settings
	 */
	#[ApiRoute(verb: 'PUT', url: '/api/v1/wallpapers')]
	public function setWallpapers(
		string $domain,
		string $mode,
		array $images = [],
		string $guestImage = '',
		int $interval = 3600,
	): DataResponse {
		try {
			$this->wallpaperService->setSettings($domain, $mode, array_filter($images, is_string(...)), $guestImage, $interval);
		} catch (\InvalidArgumentException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}

		return new DataResponse([]);
	}
}
