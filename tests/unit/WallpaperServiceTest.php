<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

use OCA\ThemingDomain\Service\RotatingWallpapers;
use OCA\ThemingDomain\Service\WallpaperService;
use OCP\AppFramework\Services\IAppConfig;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WallpaperServiceTest extends TestCase {
	private array $stored = [];
	private WallpaperService $service;

	protected function setUp(): void {
		$appConfig = $this->createStub(IAppConfig::class);
		$appConfig->method('getAppValueArray')->willReturnCallback(fn (): array => $this->stored);
		$appConfig->method('setAppValueArray')->willReturnCallback(function (string $key, array $value): bool {
			$this->stored = $value;
			return true;
		});

		$config = $this->createStub(IConfig::class);
		$config->method('getSystemValue')->willReturnMap([
			['trusted_domains', [], ['one.example', '*.example', 'two.example:8443']],
			['theming_domain', [], ['one.example' => [], 'three.example' => []]],
		]);

		$wallpapers = $this->createStub(RotatingWallpapers::class);
		$wallpapers->method('getImages')->willReturn(['a.jpg', 'b.jpg', 'c.jpg']);

		$time = $this->createStub(ITimeFactory::class);
		$time->method('getTime')->willReturn(100000);

		$this->service = new WallpaperService($appConfig, $config, $wallpapers, $time);
	}

	public function testGetDomains(): void {
		$this->assertSame(['one.example', 'two.example:8443', 'three.example'], $this->service->getDomains());
	}

	public function testDomainsAreGlobalByDefault(): void {
		$this->assertSame('global', $this->service->getSettings('one.example')['mode']);
		$this->assertNull($this->service->getCurrent('one.example', false));
	}

	public function testDomainsAreIndependent(): void {
		$this->service->setSettings('one.example', 'selection', ['a.jpg'], '', 60);
		$this->service->setSettings('two.example:8443', 'selection', ['b.jpg'], '', 60);

		$this->assertSame(['image' => 'a.jpg', 'validUntil' => 0], $this->service->getCurrent('one.example', false));
		$this->assertSame(['image' => 'b.jpg', 'validUntil' => 0], $this->service->getCurrent('two.example:8443', false));
		$this->assertNull($this->service->getCurrent('three.example', false));
	}

	public function testGuestImage(): void {
		$this->service->setSettings('one.example', 'selection', ['a.jpg', 'b.jpg'], 'c.jpg', 60);

		$this->assertSame(['image' => 'c.jpg', 'validUntil' => 0], $this->service->getCurrent('one.example', true));
		$current = $this->service->getCurrent('one.example', false);
		$this->assertContains($current['image'], ['a.jpg', 'b.jpg']);
		$this->assertSame(100020, $current['validUntil']);
	}

	public function testUnknownImagesAreNotSaved(): void {
		$this->service->setSettings('one.example', 'selection', ['a.jpg', '../config.php'], 'deleted.jpg', 60);

		$this->assertSame(['a.jpg'], $this->stored['one.example']['images']);
		$this->assertSame('', $this->stored['one.example']['guestImage']);
	}

	public function testDeletedImagesAreIgnored(): void {
		$this->stored = ['one.example' => ['mode' => 'selection', 'images' => ['deleted.jpg'], 'guestImage' => 'deleted.jpg', 'interval' => 60]];

		$this->assertNull($this->service->getCurrent('one.example', true));
	}

	public static function invalidSettings(): array {
		return [
			'unknown domain' => ['other.example', 'selection', 60],
			'unknown mode' => ['one.example', 'other', 60],
			'zero interval' => ['one.example', 'selection', 0],
			'long interval' => ['one.example', 'selection', 604801],
		];
	}

	#[DataProvider('invalidSettings')]
	public function testInvalidSettings(string $domain, string $mode, int $interval): void {
		$this->expectException(\InvalidArgumentException::class);
		$this->service->setSettings($domain, $mode, [], '', $interval);
	}
}
