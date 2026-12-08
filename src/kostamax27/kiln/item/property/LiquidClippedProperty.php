<?php

declare(strict_types=1);

namespace kostamax27\kiln\item\property;

use kostamax27\kiln\network\ProtocolVersions;
use pocketmine\nbt\tag\CompoundTag;

final class LiquidClippedProperty implements ItemProperty{

	public const NAME = "liquid_clipped";
	public const COMPONENT_NAME = "minecraft:liquid_clipped";

	/**
	 * @param bool $value whether using the item interacts with liquid blocks.
	 */
	public function __construct(
		readonly public bool $value = true
	){}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, CompoundTag $properties, int $protocol_id) : void{
		$properties->setByte(self::NAME, $this->value ? 1 : 0);
		if($protocol_id >= ProtocolVersions::V1_21_60){
			$components->setTag(self::COMPONENT_NAME, CompoundTag::create()->setByte("value", $this->value ? 1 : 0));
		}
	}
}
