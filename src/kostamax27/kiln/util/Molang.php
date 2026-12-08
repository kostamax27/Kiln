<?php

declare(strict_types=1);

namespace kostamax27\kiln\util;

use kostamax27\kiln\network\ProtocolVersions;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\nbt\tag\Tag;
use RuntimeException;
use function array_map;
use function implode;
use function preg_replace;

final class Molang{

	private const BLOCK_STATE_QUERY_PATTERN = "/\\b(query|q)\\.(has_)?block_state\\b/i";

	private function __construct(){
	}

	/**
	 * @param list<string> $tags
	 */
	public static function anyTag(string $key, array $tags) : string{
		TypeValidator::validateNonEmptyList($key, $tags);
		return "query.any_tag(" . implode(", ", array_map(static fn(string $tag) : string => "'" . TypeValidator::validateTag("{$key} tag", $tag) . "'", $tags)) . ")";
	}

	public static function versionForProtocol(int $protocol_id) : int{
		return match(true){
			$protocol_id >= ProtocolVersions::V1_21_120 => 13,
			$protocol_id >= ProtocolVersions::V1_20_70 => 12,
			$protocol_id >= ProtocolVersions::V1_20_50 => 11,
			$protocol_id >= ProtocolVersions::V1_20_40 => 10,
			$protocol_id >= ProtocolVersions::V1_20_10 => 9,
			default => 8
		};
	}

	/**
	 * Adapts an expression to the Molang understood by clients of the given protocol. Clients before 1.20.10
	 * only know query.block_property() and query.has_block_property(), which were renamed to
	 * query.block_state() and query.has_block_state() afterwards.
	 *
	 * @param string $expression expression written against the current Molang, e.g. "query.block_state('myplugin:lit')".
	 */
	public static function forProtocol(string $expression, int $protocol_id) : string{
		if($protocol_id >= ProtocolVersions::V1_20_10){
			return $expression;
		}
		return preg_replace(self::BLOCK_STATE_QUERY_PATTERN, "\$1.\$2block_property", $expression) ?? throw new RuntimeException("Failed to rewrite Molang expression \"{$expression}\"");
	}

	public static function toTag(string $expression, int $protocol_id, ?int $version = null) : Tag{
		$expression = self::forProtocol($expression, $protocol_id);
		if($protocol_id >= ProtocolVersions::V1_26_40){
			return new StringTag($expression);
		}
		return CompoundTag::create()
			->setString("expression", $expression)
			->setShort("version", $version ?? self::versionForProtocol($protocol_id));
	}
}
