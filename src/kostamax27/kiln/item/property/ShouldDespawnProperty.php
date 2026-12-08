<?php

declare(strict_types=1);

namespace kostamax27\kiln\item\property;

use kostamax27\kiln\network\ProtocolVersions;
use pocketmine\nbt\tag\CompoundTag;

final class ShouldDespawnProperty implements ItemProperty{

	public const NAME = "should_despawn";
	public const COMPONENT_NAME = "minecraft:should_despawn";

	/**
	 * @param bool $value whether the dropped item despawns after a while.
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
