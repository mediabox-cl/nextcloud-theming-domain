<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Michael Epstein <mepstein@live.cl>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Controller;

use OCA\ThemingDomain\ThemingDomain;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\NoTwoFactorRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\IRequest;

#[OpenAPI(scope: OpenAPI::SCOPE_IGNORE)]
class ThemingDomainController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly ThemingDomain $themingDomain,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get the stylesheet of the domain the request was made to
	 *
	 * The name in the URL is only a cache buster.
	 *
	 * @NoTwoFactorRequired Nextcloud 33 does not have the attribute yet
	 *
	 * @return DataDisplayResponse<Http::STATUS_OK, array{Content-Type: 'text/css'}>
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[NoTwoFactorRequired]
	#[FrontpageRoute(verb: 'GET', url: '/css/{name}.css')]
	public function getStylesheet(): DataDisplayResponse {
		$response = new DataDisplayResponse(
			$this->themingDomain->getCss(),
			Http::STATUS_OK,
			['Content-Type' => 'text/css'],
		);
		$response->cacheFor(86400);
		return $response;
	}
}
