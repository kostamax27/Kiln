<?php

declare(strict_types=1);

namespace kostamax27\kiln\item\component;

use kostamax27\kiln\network\ProtocolVersions;
use kostamax27\kiln\util\TypeValidator;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use function hexdec;
use function substr;

final class DyeableComponent implements ItemComponent{

	public const NAME = "minecraft:dyeable";

	/**
	 * Once dyed, the item shows the "dyed" texture of {@see IconComponent}.
	 *
	 * @param string $default_color hex color such as "#47ff5a".
	 */
	public function __construct(
		readonly public string $default_color = "#ffffff"
	){
		TypeValidator::validateHexColor("Dyeable default color", $default_color);
	}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, CompoundTag $properties, int $protocol_id) : void{
		if($protocol_id >= ProtocolVersions::V1_21_30){
			$rgb = (int) hexdec(substr($this->default_color, 1));
			$components->setTag(self::NAME, CompoundTag::create()->setTag("default_color", new ListTag([
				new IntTag(($rgb >> 16) & 0xff),
				new IntTag(($rgb >> 8) & 0xff),
				new IntTag($rgb & 0xff)
			], NBT::TAG_Int)));
		}
	}
}
