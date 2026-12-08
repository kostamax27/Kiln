<?php

declare(strict_types=1);

namespace kostamax27\kiln\item\component\value;

use kostamax27\kiln\network\ProtocolVersions;
use kostamax27\kiln\util\Molang;
use kostamax27\kiln\util\TypeValidator;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\utils\AssumptionFailedError;
use function array_map;

final class RepairItem{

	/**
	 * Repairs a fixed amount of durability.
	 *
	 * @param non-empty-list<ItemDescriptor> $items items that repair the owning item.
	 * @param float $amount durability restored per item.
	 */
	public static function amount(array $items, float $amount) : self{
		return new self($items, TypeValidator::validateFloat("Repair amount", $amount, 0.0), null);
	}

	/**
	 * Repairs an amount computed by a Molang expression.
	 *
	 * @param non-empty-list<ItemDescriptor> $items items that repair the owning item.
	 * @param string $expression e.g. "query.max_durability * 0.25".
	 */
	public static function expression(array $items, string $expression) : self{
		return new self($items, null, TypeValidator::validateText("Repair amount expression", $expression));
	}

	/**
	 * @param non-empty-list<ItemDescriptor> $items
	 * @param float|null $amount fixed amount, or null when the expression decides it.
	 */
	private function __construct(
		readonly public array $items,
		readonly public ?float $amount,
		readonly public ?string $expression
	){
		TypeValidator::validateNonEmptyList("Repair items", $items);
	}

	public function toNbt(int $protocol_id) : CompoundTag{
		$nbt = CompoundTag::create()->setTag("items", new ListTag(array_map(static fn(ItemDescriptor $item) : CompoundTag => $item->toNbt(), $this->items), NBT::TAG_Compound));
		if($this->expression === null){
			return $nbt->setFloat("repair_amount", $this->amount ?? throw new AssumptionFailedError("A repair item has an amount or an expression"));
		}
		$version = $protocol_id >= ProtocolVersions::V1_26_30 && $protocol_id < ProtocolVersions::V1_26_40 ? 0 : null;
		return $nbt->setTag("repair_amount", Molang::toTag($this->expression, $protocol_id, $version));
	}
}
