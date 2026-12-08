<?php

declare(strict_types=1);

namespace kostamax27\kiln\block\component;

use InvalidArgumentException;
use kostamax27\kiln\network\ProtocolVersions;
use kostamax27\kiln\util\Molang;
use kostamax27\kiln\util\TypeValidator;
use pocketmine\math\Axis;
use pocketmine\nbt\tag\CompoundTag;
use function count;
use function in_array;
use function str_contains;

final class GeometryComponent implements BlockComponent{

	public const NAME = "minecraft:geometry";

	public const FULL_BLOCK = "minecraft:geometry.full_block";
	public const CROSS = "minecraft:geometry.cross";

	public const DEFAULT_CULLING_LAYER = "minecraft:culling_layer.undefined";

	/**
	 * Geometry and {@see MaterialInstancesComponent} must be used together.
	 *
	 * @param string $identifier geometry identifier from the resource pack, e.g. "geometry.myplugin.lamp".
	 * @param array<string, string> $bone_visibility visibility of bones as a Molang expression, e.g. "true" or "query.block_state('myplugin:open')".
	 * @param string|null $culling identifier of a culling definition from the resource pack.
	 * @param bool $uv_lock whether UVs of every bone keep their orientation when the block is rotated.
	 * @param string|null $culling_layer layer that same_culling_layer culling rules compare, e.g. "myplugin:culling_layer.leaves".
	 * @param string|null $culling_shape voxel shape that culls faces of neighbouring blocks.
	 * @param array<Axis::X|Axis::Y|Axis::Z, string> $n_way_visual_rotation block states rotating the visuals around each axis.
	 */
	public function __construct(
		readonly public string $identifier = self::FULL_BLOCK,
		readonly public array $bone_visibility = [],
		readonly public ?string $culling = null,
		readonly public bool $uv_lock = false,
		readonly public ?string $culling_layer = null,
		readonly public ?string $culling_shape = null,
		readonly public array $n_way_visual_rotation = []
	){
		TypeValidator::validateTag("Geometry identifier", $identifier);
		foreach($bone_visibility as $bone => $visibility){
			TypeValidator::validateTag("Geometry bone name", $bone);
			TypeValidator::validateText("Geometry bone visibility expression", $visibility);
		}
		if($culling !== null){
			TypeValidator::validateTag("Geometry culling", $culling);
		}
		if($culling_layer !== null){
			TypeValidator::validateTag("Geometry culling layer", $culling_layer);
			str_contains($culling_layer, ":culling_layer.") || throw new InvalidArgumentException("Geometry culling layer must look like \"myplugin:culling_layer.name\", got \"{$culling_layer}\"");
		}
		if($culling_shape !== null){
			TypeValidator::validateTag("Geometry culling shape", $culling_shape);
		}
		foreach($n_way_visual_rotation as $axis => $state){
			in_array($axis, [Axis::X, Axis::Y, Axis::Z], true) || throw new InvalidArgumentException("Geometry rotation axis must be an " . Axis::class . " constant, got {$axis}");
			TypeValidator::validateTag("Geometry rotation state", $state);
		}
	}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, int $protocol_id) : void{
		$components->setTag(self::NAME, $this->encode($protocol_id));
	}

	/**
	 * Encodes the geometry description, which other components such as {@see ItemVisualComponent} embed.
	 *
	 * @param bool $embedded whether the geometry is part of {@see EmbeddedVisualComponent}, which leaves out the
	 * block shape flags.
	 */
	public function encode(int $protocol_id, bool $embedded = false) : CompoundTag{
		$bone_visibility = CompoundTag::create();
		foreach($this->bone_visibility as $bone => $visibility){
			$bone_visibility->setTag($bone, Molang::toTag($visibility, $protocol_id));
		}
		$nbt = CompoundTag::create()
			->setTag("bone_visibility", $bone_visibility)
			->setString("culling", $this->culling ?? "")
			->setString("identifier", $this->identifier);
		if($protocol_id >= ProtocolVersions::V1_21_90){
			$nbt->setString("culling_layer", $this->culling_layer ?? self::DEFAULT_CULLING_LAYER);
			$nbt->setByte("uv_lock", $this->uv_lock ? 1 : 0);
			if(!$embedded){
				$nbt->setByte("ignoreGeometryForIsSolid", 0);
				$nbt->setByte("needsLegacyTopRotation", 0);
				$nbt->setByte($protocol_id >= ProtocolVersions::V1_21_120 ? "useBlockTypeLightAbsorption" : "useLegacyBlockLightAbsorption", 0);
			}
		}
		if(!$embedded && $protocol_id >= ProtocolVersions::V1_26_0){
			$nbt->setByte("isV1Fullblock", 0);
		}
		if($protocol_id >= ProtocolVersions::V1_26_20){
			$nbt->setString("culling_shape", $protocol_id >= ProtocolVersions::V1_26_30 ? $this->culling_shape ?? "" : "");
		}
		if($protocol_id >= ProtocolVersions::V1_26_60 && count($this->n_way_visual_rotation) > 0){
			$rotation = CompoundTag::create();
			foreach($this->n_way_visual_rotation as $axis => $state){
				$rotation->setString(Axis::toString($axis), $state);
			}
			$nbt->setTag("n_way_visual_rotation", $rotation);
		}
		return $nbt;
	}
}
