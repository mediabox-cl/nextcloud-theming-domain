<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

/**
 * Decides which image is shown at a given time
 *
 * The result only depends on the input. So all web servers and all visitors agree
 * on the current image, and nothing has to be stored when it changes.
 */
class Rotation {
	/**
	 * @param non-empty-list<string> $images
	 * @param positive-int $interval seconds an image is shown
	 * @param string $seed gives domains with the same images a different order
	 * @return array{image: string, validUntil: int}
	 */
	public static function at(array $images, int $interval, int $time, string $seed): array {
		$slot = intdiv($time, $interval);
		$count = count($images);

		$order = self::shuffle($images, intdiv($slot, $count), $seed);

		return [
			'image' => $order[$slot % $count],
			'validUntil' => ($slot + 1) * $interval,
		];
	}

	/**
	 * Every round shows all images once, in a new order
	 *
	 * @param non-empty-list<string> $images
	 * @return non-empty-list<string>
	 */
	private static function shuffle(array $images, int $round, string $seed): array {
		sort($images);
		if (count($images) < 3) {
			return $images;
		}

		$order = self::sortByHash($images, $round, $seed);
		$previous = self::sortByHash($images, $round - 1, $seed);
		// Do not start with the image the previous round ended with.
		// This never changes the last image, so $previous is right without this step.
		if ($order[0] === $previous[count($previous) - 1]) {
			return [$order[1], $order[0], ...array_slice($order, 2)];
		}

		return $order;
	}

	/**
	 * @param non-empty-list<string> $images
	 * @return non-empty-list<string>
	 */
	private static function sortByHash(array $images, int $round, string $seed): array {
		$hash = static fn (string $image): string => hash('xxh128', $seed . '|' . $round . '|' . $image);
		usort($images, static fn (string $a, string $b): int => strcmp($hash($a), $hash($b)));

		return $images;
	}
}
