<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Michael Epstein <mepstein@live.cl>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Listeners;

use OCA\ThemingDomain\AppInfo\Application;
use OCA\ThemingDomain\ThemingDomain;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IURLGenerator;
use OCP\Util;

/**
 * @template-implements IEventListener<BeforeLoginTemplateRenderedEvent|BeforeTemplateRenderedEvent>
 */
class ThemingDomainListener implements IEventListener {
	public function __construct(
		private readonly ThemingDomain $themingDomain,
		private readonly IURLGenerator $urlGenerator,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if (!$event instanceof BeforeTemplateRenderedEvent && !$event instanceof BeforeLoginTemplateRenderedEvent) {
			return;
		}

		$data = $this->themingDomain->getData();
		if ($data === []) {
			return;
		}

		$version = $data['version'] ?? 0;
		Util::addHeader('link', [
			'rel' => 'stylesheet',
			'href' => $this->urlGenerator->linkToRoute(
				Application::APP_ID . '.ThemingDomain.getStylesheet',
				['name' => md5($this->themingDomain->getHost() . $version)],
			),
		]);
	}
}
