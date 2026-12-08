<?php

declare(strict_types=1);

namespace kostamax27\kiln\item\component;

use InvalidArgumentException;
use kostamax27\kiln\network\ProtocolVersions;
use kostamax27\kiln\util\TypeValidator;
use pocketmine\nbt\tag\CompoundTag;

final class IconComponent implements ItemComponent{

	public const NAME = "minecraft:icon";

	/**
	 * @param string $texture key of the texture in resource_pack/textures/item_texture.json.
	 * @param string|null $dyed texture shown once the item is dyed.
	 * @param string|null $trim armor trim palette texture.
	 * @param string|null $bundle_open_front front of the open bundle, drawn over its contents.
	 * @param string|null $bundle_open_back back of the open bundle, drawn behind its contents.
	 */
	public function __construct(
		readonly public string $texture,
		readonly public ?string $dyed = null,
		readonly public ?string $trim = null,
		readonly public ?string $bundle_open_front = null,
		readonly public ?string $bundle_open_back = null
	){
		TypeValidator::validateTexture("Icon texture", $texture);
		if($dyed !== null){
			TypeValidator::validateTexture("Icon dyed texture", $dyed);
		}
		if($trim !== null){
			TypeValidator::validateTexture("Icon trim texture", $trim);
		}
		($bundle_open_front === null) === ($bundle_open_back === null) || throw new InvalidArgumentException("Icon needs both open bundle textures or neither");
		if($bundle_open_front !== null && $bundle_open_back !== null){
			TypeValidator::validateTexture("Icon open bundle front texture", $bundle_open_front);
			TypeValidator::validateTexture("Icon open bundle back texture", $bundle_open_back);
		}
	}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, CompoundTag $properties, int $protocol_id) : void{
		if($protocol_id >= ProtocolVersions::V1_20_60){
			$textures = CompoundTag::create()->setString("default", $this->texture);
			if($this->dyed !== null){
				$textures->setString("dyed", $this->dyed);
			}
			if($this->trim !== null){
				$textures->setString("icon_trim", $this->trim);
			}
			if($this->bundle_open_front !== null && $this->bundle_open_back !== null && $protocol_id >= ProtocolVersions::V1_21_60){
				$textures->setString("bundle_open_back", $this->bundle_open_back);
				$textures->setString("bundle_open_front", $this->bundle_open_front);
			}
			$properties->setTag(self::NAME, CompoundTag::create()->setTag("textures", $textures));
		}else{
			$properties->setTag(self::NAME, CompoundTag::create()->setString("texture", $this->texture));
		}
	}
}
