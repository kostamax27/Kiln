<?php

declare(strict_types=1);

namespace kostamax27\kiln\block\component;

use kostamax27\kiln\network\ProtocolVersions;
use kostamax27\kiln\util\TypeValidator;
use pocketmine\nbt\tag\CompoundTag;

final class SoundComponent implements BlockComponent{

	public const NAME = "minecraft:sound";

	/**
	 * @param string $sound sound type clients play when the block is stepped on, placed or broken, e.g. "stone" or "wood".
	 */
	public function __construct(
		readonly public string $sound
	){
		TypeValidator::validateTag("Block sound", $sound);
	}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, int $protocol_id) : void{
		if($protocol_id >= ProtocolVersions::V1_26_50){
			$components->setTag(self::NAME, CompoundTag::create()->setString("sound", $this->sound));
		}
	}
}
