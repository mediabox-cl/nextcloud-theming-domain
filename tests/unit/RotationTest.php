<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

use OCA\ThemingDomain\Service\Rotation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RotationTest extends TestCase {
	public static function imageLists(): array {
		return [
			[['a.jpg', 'b.jpg']],
			[['a.jpg', 'b.jpg', 'c.jpg']],
			[['a.jpg', 'b.jpg', 'c.jpg', 'd.jpg', 'e.jpg', 'f.jpg', 'g.jpg']],
		];
	}

	#[DataProvider('imageLists')]
	public function testShowsEveryImageOncePerRoundWithoutRepeating(array $images): void {
		$previous = null;
		for ($round = 1000; $round < 1200; $round++) {
			$shown = [];
			foreach (array_keys($images) as $i) {
				$image = Rotation::at($images, 60, ($round * count($images) + $i) * 60, 'example.com')['image'];
				$this->assertNotSame($previous, $image);
				$shown[] = $previous = $image;
			}
			$this->assertEqualsCanonicalizing($images, $shown);
		}
	}

	public function testKeepsTheImageUntilItExpires(): void {
		$images = ['a.jpg', 'b.jpg', 'c.jpg'];

		$first = Rotation::at($images, 3600, 7200, 'example.com');
		$this->assertSame(10800, $first['validUntil']);
		$this->assertSame($first, Rotation::at($images, 3600, 10799, 'example.com'));
		$this->assertNotSame($first['image'], Rotation::at($images, 3600, 10800, 'example.com')['image']);
	}

	public function testDoesNotDependOnTheOrderOfTheImages(): void {
		$this->assertSame(
			Rotation::at(['a.jpg', 'b.jpg', 'c.jpg'], 60, 123456, 'example.com'),
			Rotation::at(['c.jpg', 'a.jpg', 'b.jpg'], 60, 123456, 'example.com'),
		);
	}
}
