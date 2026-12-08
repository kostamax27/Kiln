<?php

declare(strict_types=1);

namespace kostamax27\kiln\creative;

use InvalidArgumentException;
use kostamax27\kiln\network\ProtocolVersions;
use kostamax27\kiln\util\TypeValidator;
use pocketmine\inventory\CreativeCategory;
use pocketmine\inventory\CreativeInventory;
use pocketmine\item\Item;
use function is_string;
use function str_starts_with;

final class CreativeInfo{

	public const GROUP_ARROW = "itemGroup.name.arrow";
	public const GROUP_AXE = "itemGroup.name.axe";
	public const GROUP_BOOTS = "itemGroup.name.boots";
	public const GROUP_CHESTPLATE = "itemGroup.name.chestplate";
	public const GROUP_COOKED_FOOD = "itemGroup.name.cookedFood";
	public const GROUP_CROP = "itemGroup.name.crop";
	public const GROUP_DYE = "itemGroup.name.dye";
	public const GROUP_HELMET = "itemGroup.name.helmet";
	public const GROUP_HOE = "itemGroup.name.hoe";
	public const GROUP_LEGGINGS = "itemGroup.name.leggings";
	public const GROUP_MISC_FOOD = "itemGroup.name.miscFood";
	public const GROUP_ORE = "itemGroup.name.ore";
	public const GROUP_PICKAXE = "itemGroup.name.pickaxe";
	public const GROUP_POTION = "itemGroup.name.potion";
	public const GROUP_RAW_FOOD = "itemGroup.name.rawFood";
	public const GROUP_RECORD = "itemGroup.name.record";
	public const GROUP_SEED = "itemGroup.name.seed";
	public const GROUP_SHOVEL = "itemGroup.name.shovel";
	public const GROUP_SPEAR = "itemGroup.name.spear";
	public const GROUP_SWORD = "itemGroup.name.sword";

	/**
	 * Registers the item without listing it in the creative inventory.
	 *
	 * @return self / Returns the category and group the item currently has in the creative inventory, or {@see self::none()} if it is not listed.
	 */
	public static function fromInventory(CreativeInventory $inventory, Item $item) : self{
		$entry = $inventory->getEntry($inventory->getItemIndex($item));
		if($entry === null){
			return self::none();
		}
		$group = $entry->getGroup()?->getName();
		return new self($entry->getCategory(), $group === null ? null : (is_string($group) ? $group : $group->getText()));
	}

	/**
	 * Registers the item without listing it in the creative inventory.
	 */
	public static function none() : self{
		return new self(null);
	}

	/**
	 * Lists the item in the "Items" tab.
	 *
	 * @param string|null $group vanilla group translation key (self::GROUP_*) or a custom group name.
	 */
	public static function items(?string $group = null) : self{
		return new self(CreativeCategory::ITEMS, $group);
	}

	/**
	 * Lists the item in the "Equipment" tab.
	 *
	 * @param string|null $group vanilla group translation key (self::GROUP_*) or a custom group name.
	 */
	public static function equipment(?string $group = null) : self{
		return new self(CreativeCategory::EQUIPMENT, $group);
	}

	/**
	 * Lists the item in the "Nature" tab.
	 *
	 * @param string|null $group vanilla group translation key (self::GROUP_*) or a custom group name.
	 */
	public static function nature(?string $group = null) : self{
		return new self(CreativeCategory::NATURE, $group);
	}

	/**
	 * Lists the item in the "Construction" tab.
	 *
	 * @param string|null $group vanilla group translation key (self::GROUP_*) or a custom group name.
	 */
	public static function construction(?string $group = null) : self{
		return new self(CreativeCategory::CONSTRUCTION, $group);
	}

	/**
	 * @param CreativeCategory|null $category tab of the creative inventory, or null to leave the item out of it.
	 * @param string|null $group vanilla group translation key (self::GROUP_*) or a custom group name.
	 */
	public function __construct(
		readonly public ?CreativeCategory $category,
		readonly public ?string $group = null
	){
		if($group !== null){
			TypeValidator::validateText("Creative group", $group);
		}
		$group === null || $category !== null || throw new InvalidArgumentException("Items hidden from the creative inventory cannot belong to a group");
	}

	/**
	 * Returns the creative_category item definitions carry for clients of the given protocol.
	 */
	public function toItemCategory(int $protocol_id) : int{
		return match($this->category){
			CreativeCategory::CONSTRUCTION => 1,
			CreativeCategory::NATURE => 2,
			CreativeCategory::EQUIPMENT => 3,
			CreativeCategory::ITEMS => 4,
			null => $protocol_id >= ProtocolVersions::V1_21_120 ? 5 : 6
		};
	}

	/**
	 * Returns the category name used in block definitions ("menu_category").
	 */
	public function toMenuCategory() : string{
		return match($this->category){
			CreativeCategory::CONSTRUCTION => "construction",
			CreativeCategory::NATURE => "nature",
			CreativeCategory::EQUIPMENT => "equipment",
			CreativeCategory::ITEMS => "items",
			null => "none"
		};
	}

	/**
	 * Returns the group name used in block definitions ("menu_category"), where vanilla groups carry the
	 * "minecraft:" namespace.
	 */
	public function toMenuGroup() : string{
		return match(true){
			$this->group === null => "",
			str_starts_with($this->group, "itemGroup.") => "minecraft:{$this->group}",
			default => $this->group
		};
	}

}
