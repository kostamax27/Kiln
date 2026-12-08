<?php

declare(strict_types=1);

namespace kostamax27\kiln\item\component\value;

use kostamax27\kiln\util\Molang;
use kostamax27\kiln\util\TypeValidator;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\nbt\tag\Tag;
use function count;

final class BlockDescriptor{

	private const FILTER_STATE_STRING = 1;
	private const FILTER_STATE_INT = 2;

	/**
	 * Describes a block by its identifier and, optionally, a subset of its states.
	 *
	 * @param string $name block identifier such as "minecraft:farmland".
	 * @param array<string, ByteTag|IntTag|StringTag> $states block states that must match, e.g. ["moisturized_amount" => new IntTag(7)].
	 */
	public static function name(string $name, array $states = []) : self{
		TypeValidator::validateIdentifier("Block descriptor name", $name);
		foreach($states as $state => $_){
			TypeValidator::validateTag("Block descriptor state name", $state);
		}
		return new self($name, $states, null);
	}

	/**
	 * Describes every block carrying any of the given block tags.
	 *
	 * @param list<string> $tags block tags such as "stone" or "minecraft:is_pickaxe_item_destructible".
	 */
	public static function tags(array $tags) : self{
		return new self(null, [], Molang::anyTag("Block descriptor tags", $tags));
	}

	/**
	 * @param array<string, Tag> $states
	 */
	private function __construct(
		readonly private ?string $name,
		readonly private array $states,
		readonly private ?string $tags
	){}

	public function toNbt() : CompoundTag{
		$states = CompoundTag::create();
		foreach($this->states as $state => $value){
			$states->setTag($state, $value instanceof ByteTag ? new IntTag($value->getValue()) : $value);
		}
		return CompoundTag::create()
			->setString("name", $this->name ?? "")
			->setTag("states", $states)
			->setString("tags", $this->tags ?? "");
	}

	public function toFilterNbt(int $protocol_id) : CompoundTag{
		if($this->tags !== null){
			return CompoundTag::create()
				->setString("tags", $this->tags)
				->setInt("tags_version", Molang::versionForProtocol($protocol_id));
		}
		$nbt = CompoundTag::create()->setString("name", $this->name ?? "");
		if(count($this->states) > 0){
			$states = [];
			foreach($this->states as $state => $value){
				$states[] = CompoundTag::create()
					->setString("state", $state)
					->setInt("type", $value instanceof StringTag ? self::FILTER_STATE_STRING : self::FILTER_STATE_INT)
					->setTag("value", $value instanceof ByteTag ? new IntTag($value->getValue()) : $value);
			}
			$nbt->setTag("states", new ListTag($states, NBT::TAG_Compound));
		}
		return $nbt;
	}
}
