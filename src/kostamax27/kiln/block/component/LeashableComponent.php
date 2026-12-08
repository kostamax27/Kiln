<?php

declare(strict_types=1);

namespace kostamax27\kiln\block\component;

use kostamax27\kiln\network\ProtocolVersions;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\ListTag;

final class LeashableComponent implements BlockComponent{

	public const NAME = "minecraft:leashable";

	/**
	 * Lets leads be attached to the block, like fences.
	 *
	 * @param Vector3 $offset position of the leash knot relative to the centre of the bottom of the block, in blocks.
	 */
	public function __construct(
		readonly public Vector3 $offset = new Vector3(0, 0.5, 0)
	){}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, int $protocol_id) : void{
		if($protocol_id >= ProtocolVersions::V1_26_0){
			$components->setTag(self::NAME, CompoundTag::create()->setTag("offset", new ListTag([
				new FloatTag((float) $this->offset->x),
				new FloatTag((float) $this->offset->y),
				new FloatTag((float) $this->offset->z)
			], NBT::TAG_Float)));
		}
	}
}
