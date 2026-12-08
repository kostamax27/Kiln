<?php

declare(strict_types=1);

namespace kostamax27\kiln\item\property;

use kostamax27\kiln\network\ProtocolVersions;
use pocketmine\nbt\tag\CompoundTag;

final class HiddenInCommandsProperty implements ItemProperty{

	public const NAME = "hidden_in_commands";

	/**
	 * @param bool $value whether the item is hidden from client-side command suggestions.
	 */
	public function __construct(
		readonly public bool $value = true
	){}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, CompoundTag $properties, int $protocol_id) : void{
		if($protocol_id >= ProtocolVersions::V1_21_120){
			$properties->setByte(self::NAME, $this->value ? 1 : 0);
		}
	}
}
