<?php

declare(strict_types=1);

namespace kostamax27\kiln\util;

use function str_contains;

final class ActorIdentifier{

	private function __construct(){
	}

	/**
	 * Appends the empty spawn event bds writes after entity identifiers ("minecraft:pig<>") unless the
	 * identifier names one.
	 */
	public static function withEvent(string $identifier) : string{
		return str_contains($identifier, "<") ? $identifier : "{$identifier}<>";
	}
}
