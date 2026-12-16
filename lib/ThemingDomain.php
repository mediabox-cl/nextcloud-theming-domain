<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Michael Epstein <mepstein@live.cl>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain;

use OCA\ThemingDomain\AppInfo\Application;
use OCP\IConfig;
use OCP\IRequest;

/**
 * The theme configured for the domain of the current request
 */
class ThemingDomain {
	private readonly string $host;

	/** @var array<string, mixed> */
	private readonly array $data;

	public function __construct(
		IRequest $request,
		IConfig $config,
	) {
		$this->host = $request->getServerHost();

		$domains = $config->getSystemValue(Application::APP_ID, []);
		$data = is_array($domains) ? ($domains[$this->host] ?? []) : [];
		$this->data = is_array($data) ? $data : [];
	}

	public function getHost(): string {
		return $this->host;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getData(): array {
		return $this->data;
	}

	/**
	 * Get the CSS for the domain
	 */
	public function getCss(): string {
		$parts = [];

		$variables = '';
		if (is_array($this->data['variables'] ?? null)) {
			foreach ($this->data['variables'] as $key => $value) {
				if (is_string($value)) {
					$variables .= "\t$key: $value;\n";
				}
			}
		}
		if ($variables !== '') {
			$parts[] = ":root {\n$variables}\n";
		}

		if (is_string($this->data['css'] ?? null)) {
			$file = dirname(__DIR__) . '/css/' . ltrim($this->data['css'], '/');
			$css = is_file($file) ? file_get_contents($file) : false;
			if ($css !== false && $css !== '') {
				$parts[] = $css;
			}
		}

		return implode("\n", $parts);
	}
}
