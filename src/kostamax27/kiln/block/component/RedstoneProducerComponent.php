<?php

declare(strict_types=1);

namespace kostamax27\kiln\block\component;

use InvalidArgumentException;
use kostamax27\kiln\network\ProtocolVersions;
use kostamax27\kiln\util\TypeValidator;
use pocketmine\math\Facing;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use function in_array;

final class RedstoneProducerComponent implements BlockComponent{

	public const NAME = "minecraft:redstone_producer";

	/**
	 * Tells clients the block powers redstone, so wire connects to it. The power itself comes from the server-side block.
	 *
	 * @param int $power signal strength, [0, 15].
	 * @param list<Facing::DOWN|Facing::UP|Facing::NORTH|Facing::SOUTH|Facing::WEST|Facing::EAST> $connected_faces faces that power neighbouring blocks.
	 * @param (Facing::DOWN|Facing::UP|Facing::NORTH|Facing::SOUTH|Facing::WEST|Facing::EAST)|null $strongly_powered_face face that strongly powers the block it touches.
	 * @param bool $transform_relative whether the faces turn with {@see TransformationComponent}.
	 */
	public function __construct(
		readonly public int $power,
		readonly public array $connected_faces = Facing::ALL,
		readonly public ?int $strongly_powered_face = null,
		readonly public bool $transform_relative = true
	){
		TypeValidator::validateInt("Redstone power", $power, 0, 15);
		foreach($connected_faces as $face){
			in_array($face, Facing::ALL, true) || throw new InvalidArgumentException("Redstone connected face must be a " . Facing::class . " constant, got {$face}");
		}
		$strongly_powered_face === null || in_array($strongly_powered_face, Facing::ALL, true) || throw new InvalidArgumentException("Strongly powered face must be a " . Facing::class . " constant, got {$strongly_powered_face}");
	}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, int $protocol_id) : void{
		if($protocol_id < ProtocolVersions::V1_21_120){
			return;
		}
		$faces = [];
		foreach(Facing::ALL as $face){
			if(in_array($face, $this->connected_faces, true)){
				$faces[] = new StringTag(Facing::toString($face));
			}
		}
		$nbt = CompoundTag::create()
			->setByte("allowPowerDown", 1)
			->setByte("allowPowerUp", 0)
			->setTag("connected_faces", new ListTag($faces, NBT::TAG_String))
			->setByte("power", $this->power);
		if($this->strongly_powered_face !== null){
			$nbt->setString("strongly_powered_face", Facing::toString($this->strongly_powered_face));
		}elseif($protocol_id < ProtocolVersions::V1_26_20){
			$nbt->setString("strongly_powered_face", "unknown facing");
		}
		$components->setTag(self::NAME, $nbt->setByte("transform_relative", $this->transform_relative ? 1 : 0));
	}
}
