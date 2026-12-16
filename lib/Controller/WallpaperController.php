<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Controller;

use OCA\ThemingDomain\Service\RotatingWallpapers;
use OCA\ThemingDomain\Service\WallpaperService;
use OCA\ThemingDomain\ThemingDomain;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\NoTwoFactorRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

#[OpenAPI(scope: OpenAPI::SCOPE_IGNORE)]
class WallpaperController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly ThemingDomain $themingDomain,
		private readonly WallpaperService $wallpaperService,
		private readonly RotatingWallpapers $rotatingWallpapers,
		private readonly IUserSession $userSession,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get the current wallpaper of the domain the request was made to
	 *
	 * This is polled by the script of the Rotating Wallpapers app, which expects this format.
	 *
	 * @NoTwoFactorRequired Nextcloud 33 does not have the attribute yet
	 *
	 * @return JSONResponse<Http::STATUS_OK, array{hasImages: bool, imageUrl: string, validUntil: int, rotationMode: string}, array{}>
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[NoTwoFactorRequired]
	#[FrontpageRoute(verb: 'GET', url: '/wallpaper')]
	public function state(): JSONResponse {
		$current = $this->wallpaperService->getCurrent(
			$this->themingDomain->getHost(),
			!$this->userSession->isLoggedIn(),
		);

		return new JSONResponse([
			'hasImages' => $current !== null,
			'imageUrl' => $current !== null ? $this->rotatingWallpapers->getImageUrl($current['image']) : '',
			'validUntil' => $current['validUntil'] ?? 0,
			// The script stops polling if this is "static"
			'rotationMode' => ($current['validUntil'] ?? 0) === 0 ? 'static' : 'domain',
		]);
	}
}
