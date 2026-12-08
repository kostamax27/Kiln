<?php

declare(strict_types=1);

namespace kostamax27\kiln\network;

use InvalidArgumentException;
use pocketmine\data\bedrock\item\BlockItemIdMap;
use pocketmine\network\mcpe\convert\TypeConverter;
use ReflectionProperty;
use RuntimeException;
use function get_debug_type;
use function is_array;

final class BlockItemIdMapInjector{

	private function __construct(){
	}

	public static function inject(BlockItemIdMap $map, string $identifier) : void{
		$item_id = $map->lookupItemId($identifier);
		$block_id = $map->lookupBlockId($identifier);
		if($item_id === $identifier && $block_id === $identifier){
			return;
		}
		$item_id === null || throw new InvalidArgumentException("Block \"{$identifier}\" is already mapped to item \"{$item_id}\"");
		$block_id === null || throw new InvalidArgumentException("Item \"{$identifier}\" is already mapped to block \"{$block_id}\"");
		foreach(["blockToItemId", "itemToBlockId"] as $name){
			$property = new ReflectionProperty(BlockItemIdMap::class, $name);
			$value = $property->getValue($map);
			is_array($value) || throw new RuntimeException("Expected BlockItemIdMap::\${$name} to be an array, got " . get_debug_type($value));
			$value[$identifier] = $identifier;
			$property->setValue($map, $value);
		}
	}

	public static function getMap(TypeConverter $converter) : BlockItemIdMap{
		$map = (new ReflectionProperty(TypeConverter::class, "blockItemIdMap"))->getValue($converter);
		$map instanceof BlockItemIdMap || throw new RuntimeException("Expected TypeConverter::\$blockItemIdMap to be a " . BlockItemIdMap::class . ", got " . get_debug_type($map));
		return $map;
	}
}
