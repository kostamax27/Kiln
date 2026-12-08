<?php

declare(strict_types=1);

namespace kostamax27\kiln\block\component;

use InvalidArgumentException;
use kostamax27\kiln\block\component\value\MaterialInstance;
use kostamax27\kiln\network\ProtocolVersions;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\CompoundTag;
use function array_map;
use function in_array;
use function preg_match;

final class MaterialInstancesComponent implements BlockComponent{

	public const NAME = "minecraft:material_instances";

	public const ALL_FACES = "*";
	public const NAME_PATTERN = "/^[a-z0-9_]+$/";

	/**
	 * Uses one material for every face.
	 */
	public static function all(MaterialInstance $material) : self{
		return new self($material);
	}

	/**
	 * Uses a material per face.
	 *
	 * @param MaterialInstance $default material of faces that are not listed.
	 * @param array<Facing::DOWN|Facing::UP|Facing::NORTH|Facing::SOUTH|Facing::WEST|Facing::EAST, MaterialInstance> $faces
	 */
	public static function faces(MaterialInstance $default, array $faces) : self{
		return new self($default, $faces);
	}

	/**
	 * Geometry and {@see GeometryComponent} must be used together.
	 *
	 * @param MaterialInstance $default material of faces without one of their own.
	 * @param array<Facing::DOWN|Facing::UP|Facing::NORTH|Facing::SOUTH|Facing::WEST|Facing::EAST, MaterialInstance> $faces
	 * @param array<string, MaterialInstance> $named materials the geometry refers to by name.
	 * @param array<Facing::DOWN|Facing::UP|Facing::NORTH|Facing::SOUTH|Facing::WEST|Facing::EAST, string> $face_names names of the materials faces use.
	 */
	public function __construct(
		readonly public MaterialInstance $default,
		readonly public array $faces = [],
		readonly public array $named = [],
		readonly public array $face_names = []
	){
		foreach($faces as $face => $_){
			in_array($face, Facing::ALL, true) || throw new InvalidArgumentException("Material face must be a " . Facing::class . " constant, got {$face}");
		}
		foreach($named as $name => $_){
			preg_match(self::NAME_PATTERN, $name) === 1 || throw new InvalidArgumentException("Material name must match " . self::NAME_PATTERN . ", got \"{$name}\"");
			!in_array($name, self::faceNames(), true) || throw new InvalidArgumentException("Material name \"{$name}\" is a face, give face materials by Facing constant");
		}
		foreach($face_names as $face => $name){
			in_array($face, Facing::ALL, true) || throw new InvalidArgumentException("Material face must be a " . Facing::class . " constant, got {$face}");
			!isset($faces[$face]) || throw new InvalidArgumentException("Face " . Facing::toString($face) . " cannot have both a material and a material name");
			isset($named[$name]) || throw new InvalidArgumentException("Face " . Facing::toString($face) . " uses material \"{$name}\", which is not a named material of this component");
		}
	}

	/**
	 * @return list<string>
	 */
	private static function faceNames() : array{
		return array_map(Facing::toString(...), Facing::ALL);
	}

	/**
	 * Returns every material keyed as clients expect: "*", face names and material names.
	 *
	 * @return array<string, MaterialInstance>
	 */
	private function getMaterials() : array{
		$materials = [self::ALL_FACES => $this->default];
		foreach($this->faces as $face => $material){
			$materials[Facing::toString($face)] = $material;
		}
		foreach($this->named as $name => $material){
			$materials[$name] = $material;
		}
		return $materials;
	}

	public function getName() : string{
		return self::NAME;
	}

	public function write(CompoundTag $components, int $protocol_id) : void{
		$components->setTag(self::NAME, $this->encode($protocol_id));
	}

	/**
	 * Encodes the material instances, which {@see ItemVisualComponent} embeds too.
	 *
	 * @param bool $item_visual whether the materials are part of {@see ItemVisualComponent}.
	 */
	public function encode(int $protocol_id, bool $item_visual = false) : CompoundTag{
		$mappings = CompoundTag::create();
		foreach($this->face_names as $face => $name){
			$mappings->setTag(Facing::toString($face), CompoundTag::create()->setString("value", $name));
		}
		$materials = CompoundTag::create();
		foreach($this->getMaterials() as $key => $material){
			$nbt = CompoundTag::create()
				->setString("render_method", $material->render_method)
				->setString("texture", $material->texture)
				->setString("tint_method", $material->tint_method);
			if($protocol_id >= ProtocolVersions::V1_21_60){
				$nbt->setFloat("ambient_occlusion", $material->ambient_occlusion);
			}else{
				$nbt->setByte("ambient_occlusion", $material->ambient_occlusion > 0.0 ? 1 : 0);
			}
			if($protocol_id >= ProtocolVersions::V1_21_120){
				$nbt->setByte("packed_bools", ($material->face_dimming ? 0x1 : 0) | ($material->isotropic ? 0x2 : 0) |
					(!$item_visual || $protocol_id >= ProtocolVersions::V1_26_20 ? 0x4 : 0) |
					($material->alpha_masked_tint && $protocol_id >= ProtocolVersions::V1_26_0 ? 0x8 : 0));
			}else{
				$nbt->setByte("face_dimming", $material->face_dimming ? 1 : 0);
				if($protocol_id >= ProtocolVersions::V1_21_70){
					$nbt->setByte("isotropic", $material->isotropic ? 1 : 0);
				}
			}
			$materials->setTag($key, $nbt);
		}
		return CompoundTag::create()
			->setTag("mappings", $mappings)
			->setTag("materials", $materials);
	}

	/**
	 * Encodes the material instances the way {@see EmbeddedVisualComponent} carries them: one compound per key,
	 * with the flags spelled out.
	 */
	public function encodeEmbedded(int $protocol_id) : CompoundTag{
		$nbt = CompoundTag::create();
		$materials = $this->getMaterials();
		foreach($this->face_names as $face => $name){
			$materials[Facing::toString($face)] = $this->named[$name];
		}
		foreach($materials as $key => $material){
			$entry = CompoundTag::create()
				->setByte("alpha_masked_tint", $material->alpha_masked_tint ? 1 : 0)
				->setFloat("ambient_occlusion", $material->ambient_occlusion)
				->setByte("face_dimming", $material->face_dimming ? 1 : 0)
				->setByte("isotropic", $material->isotropic ? 1 : 0)
				->setString("render_method", $material->render_method)
				->setString("texture", $material->texture)
				->setString("tint_method", $material->tint_method);
			if($protocol_id < ProtocolVersions::V1_21_130){
				$entry->setByte("emissive", 0);
			}
			$nbt->setTag($key, $entry);
		}
		return $nbt;
	}
}
