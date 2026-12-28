extends RefCounted
## Stateless crafting rules. A preview never draws a random number or alters the
## profile. Only apply() commits an item, payment and possible donor removal.

var costs: Array[int] = []

func _init(catalog: Array) -> void:
	for entry in catalog:
		costs.append(int(entry.gold))

const TRANSMUTE := 0
const AUGMENT := 1
const ALTER := 2
const REGAL := 3
const REFORGE := 4
const SCOUR := 5
const EXALT := 6
const REMOVE := 7
const DIVINE := 8
const TARGET := 9
const CONVERT := 10
const GUARD := 11
const UPGRADE := 12
const FIX := 13
const FUSE := 14
const MUTATE := 15

func _protected(mod: Dictionary) -> bool:
	return mod.get("fixed", false) or mod.get("guard", false)

func _has_flag(item: Dictionary, flag: String) -> bool:
	for mod in item.affixes:
		if mod.get(flag, false):
			return true
	return false

func _reserved(item: Dictionary) -> Array:
	var result := []
	for mod in item.affixes:
		if _protected(mod):
			result.append(mod)
	return result

func _candidates(loot, item: Dictionary, op: int) -> Array[int]:
	var indices: Array[int] = []
	for i in item.affixes.size():
		var mod: Dictionary = item.affixes[i]
		if _protected(mod):
			continue
		if op == UPGRADE and int(mod.tier) <= loot.best_tier(item.ilvl):
			continue
		if op == DIVINE:
			var bounds: Array = loot.AFFIXES[mod.id]
			var offset := 1 + 2 * (8 - int(mod.tier))
			if bounds[offset] == bounds[offset + 1]:
				continue
		indices.append(i)
	return indices

func _item_error(loot, item: Dictionary) -> String:
	if not loot._known_item(item):
		return "装备数据不兼容"
	if item.get("locked", true):
		return "装备已锁定，请先解锁"
	if item.get("mutated", false):
		return "异变装备已封闭"
	if int(item.rarity) == 3:
		return "传世装备不可改制"
	return ""

# Inheritance uses only actual rolls. A high-level donor cannot move an
# otherwise inaccessible tier onto a low-level base.
func _transferable(loot, item: Dictionary, other: Dictionary) -> Array:
	var probe := {"rarity":2, "affixes":_reserved(item)}
	var pool: Array = loot.affix_pool(probe)
	var choices := []
	var limit: int = loot.best_tier(int(item.ilvl))
	for mod in other.affixes:
		if mod.id in pool and int(mod.tier) >= limit:
			choices.append(mod)
	return choices

func _donor_error(loot, p: Dictionary, item: Dictionary, donor: int) -> String:
	if donor == int(item.uid):
		return "主件与副件不能相同"
	var index: int = loot._find(p.bag, donor)
	if index < 0:
		return "请选择背包中的同基底稀有副件"
	var other: Dictionary = p.bag[index]
	var error := _item_error(loot, other)
	if error != "":
		return "副件·" + error
	if int(other.rarity) != 2 or other.base_id != item.base_id:
		return "副件必须是同基底的稀有装备"
	if not _reserved(other).is_empty():
		return "副件含固定或受保护的词缀"
	if _transferable(loot, item, other).is_empty():
		return "副件没有主件可继承的词缀"
	return ""

func eligible(loot, p: Dictionary, uid: int, op: int, choice: int = -1, donor: int = -1) -> String:
	if op < 0 or op >= costs.size():
		return "请选择改制方式"
	var index: int = loot._find(p.bag, uid)
	if index < 0:
		return "请先将装备放入背包"
	var item: Dictionary = p.bag[index]
	var error := _item_error(loot, item)
	if error != "":
		return error

	var rarity := int(item.rarity)
	if op == TRANSMUTE:
		return "" if rarity == 0 else "仅可用于普通装备"
	if op in [AUGMENT, ALTER, REGAL] and rarity != 1:
		return "仅可用于精制装备"
	if op in [REFORGE, EXALT, FUSE] and rarity != 2:
		return "仅可用于稀有装备"
	if rarity == 0:
		return "仅可用于精制或稀有装备"

	var cap := 2 if rarity == 1 else 6
	match op:
		AUGMENT, EXALT, TARGET:
			if item.affixes.size() >= cap:
				return "词缀已满"
			if op == TARGET:
				if choice not in [0, 1, 2]:
					return "请选择进攻、防御或技能"
				if loot.affix_pool(item, choice).is_empty():
					return "所选类别没有可用词缀位"
		ALTER, REFORGE:
			if _reserved(item).size() >= cap:
				return "全部词缀均已受保护"
		SCOUR:
			if not _reserved(item).is_empty():
				return "含固定或受保护词缀，不能洗白"
		REMOVE, DIVINE, UPGRADE, FIX:
			if op == FIX and _has_flag(item, "fixed"):
				return "已有永久固定词缀"
			if _candidates(loot, item, op).is_empty():
				if op == UPGRADE:
					return "当前物等没有可升阶的词缀"
				if op == DIVINE:
					return "没有可重抽的数值"
				return "没有可变更的词缀"
		CONVERT, GUARD:
			if choice < 0 or choice >= item.affixes.size():
				return "请选择一条词缀"
			if _protected(item.affixes[choice]):
				return "该词缀已固定或受保护"
			if op == GUARD and _has_flag(item, "guard"):
				return "已有临时保护词缀"
		FUSE:
			return _donor_error(loot, p, item, donor)
	return ""

func check(loot, p: Dictionary, uid: int, op: int, choice: int = -1, donor: int = -1) -> String:
	var error := eligible(loot, p, uid, op, choice, donor)
	if error != "":
		return error
	if not p.get("wallet") is Array or not p.get("used") is Array:
		return "通货记录缺失"
	if p.wallet.size() != costs.size() or p.used.size() != costs.size():
		return "通货记录不完整"
	if int(p.wallet[op]) < 1:
		return "对应通货不足"
	if int(p.get("gold", 0)) < costs[op]:
		return "需要 %d 金币" % costs[op]
	return ""

func _pick(rng: RandomNumberGenerator, indices: Array[int]) -> int:
	return indices[rng.randi_range(0, indices.size() - 1)]

func _upgrade(loot, mod: Dictionary, rng: RandomNumberGenerator) -> void:
	mod.tier = int(mod.tier) - 1
	mod.value = loot.roll_value(rng, mod.id, mod.tier)

func _replace(loot, item: Dictionary, index: int, rng: RandomNumberGenerator, same_tier: bool) -> void:
	var pool: Array[String] = loot.affix_pool(item, -1, index)
	if same_tier:
		var key := pool[rng.randi_range(0, pool.size() - 1)]
		var mod: Dictionary = item.affixes[index]
		mod.id = key
		mod.value = loot.roll_value(rng, key, int(mod.tier))
	else:
		item.affixes[index] = loot.make_affix(rng, item.ilvl, pool)

func _fuse(loot, item: Dictionary, other: Dictionary, rng: RandomNumberGenerator) -> void:
	var donor_mods := _transferable(loot, item, other)
	var original: Array = item.affixes
	item.affixes = _reserved(item)
	# Always inherit a compatible donor roll, then mix both pools without
	# replacement. Reserved primary rolls already occupy their own slots.
	var first: Dictionary = donor_mods.pop_at(rng.randi_range(0, donor_mods.size() - 1))
	item.affixes.append(first.duplicate(true))
	var parent_mods := []
	for mod in original:
		if not _protected(mod) and mod.id != first.id:
			parent_mods.append(mod)
	var target := rng.randi_range(3, 6)
	while item.affixes.size() < target and (not parent_mods.is_empty() or not donor_mods.is_empty()):
		# Give the primary the next pick when possible.
		var mod: Dictionary
		if not parent_mods.is_empty():
			mod = parent_mods.pop_at(rng.randi_range(0, parent_mods.size() - 1))
		else:
			mod = donor_mods.pop_at(rng.randi_range(0, donor_mods.size() - 1))
		if mod.id in loot.affix_pool(item):
			item.affixes.append(mod.duplicate(true))
		if not donor_mods.is_empty() and item.affixes.size() < target:
			mod = donor_mods.pop_at(rng.randi_range(0, donor_mods.size() - 1))
			if mod.id in loot.affix_pool(item):
				item.affixes.append(mod.duplicate(true))

func _mutate(loot, item: Dictionary, rng: RandomNumberGenerator) -> void:
	var draw := rng.randi_range(0, 99)
	item.mutated = true
	item.mutation = "属性保持"
	if draw < 25:
		var keys: Array = loot.MUTATIONS.keys()
		var stat: String = keys[rng.randi_range(0, keys.size() - 1)]
		item.mutation_stat = stat
		item.mutation = loot.MUTATIONS[stat]
	elif draw < 45:
		var upgrades := _candidates(loot, item, UPGRADE)
		if not upgrades.is_empty():
			_upgrade(loot, item.affixes[_pick(rng, upgrades)], rng)
			item.mutation = "一条词缀升阶"
	elif draw < 60:
		var value := int(item.implicit.value)
		item.implicit.value = value + maxi(1, value >> 1)
		item.mutation = "固有属性强化"
	elif draw >= 85:
		var changes := _candidates(loot, item, ALTER)
		if not changes.is_empty():
			var count := rng.randi_range(1, maxi(1, changes.size() - 1))
			for i in count:
				var index: int = changes.pop_at(rng.randi_range(0, changes.size() - 1))
				_replace(loot, item, index, rng, false)
			item.mutation = "部分词缀重洗"

func apply(loot, p: Dictionary, uid: int, op: int, choice: int = -1, donor: int = -1) -> String:
	var error := check(loot, p, uid, op, choice, donor)
	if error != "":
		return error

	var original: Dictionary = p.bag[loot._find(p.bag, uid)]
	var item := original.duplicate(true)
	var serial := int(item.get("rerolls", 0)) + 1
	var seed_key := "%s/%d/%d/%d" % [p.get("profile_id", ""), uid, serial, op]
	if op in [TARGET, CONVERT, GUARD]:
		seed_key += "/%d" % choice
	if op == FUSE:
		seed_key += "/%d" % donor
	var rng := RandomNumberGenerator.new()
	rng.seed = seed_key.hash()

	var donor_index := -1
	match op:
		TRANSMUTE, ALTER:
			item.rarity = 1
			item.affixes = _reserved(item)
			loot.fill_affixes(item, rng, rng.randi_range(item.affixes.size() + 1, 2))
		AUGMENT, REGAL, EXALT, TARGET:
			if op == REGAL:
				item.rarity = 2
			var pool: Array[String] = loot.affix_pool(item, choice if op == TARGET else -1)
			item.affixes.append(loot.make_affix(rng, item.ilvl, pool))
		REFORGE:
			item.affixes = _reserved(item)
			loot.fill_affixes(item, rng, rng.randi_range(maxi(3, item.affixes.size() + 1), 6))
		SCOUR:
			item.rarity = 0
			item.affixes.clear()
		REMOVE:
			item.affixes.remove_at(_pick(rng, _candidates(loot, item, op)))
		DIVINE:
			for index in _candidates(loot, item, op):
				var mod: Dictionary = item.affixes[index]
				mod.value = loot.roll_value(rng, mod.id, mod.tier)
		CONVERT:
			_replace(loot, item, choice, rng, true)
		GUARD:
			item.affixes[choice].guard = true
		UPGRADE:
			_upgrade(loot, item.affixes[_pick(rng, _candidates(loot, item, op))], rng)
		FIX:
			item.affixes[_pick(rng, _candidates(loot, item, op))].fixed = true
		FUSE:
			donor_index = loot._find(p.bag, donor)
			_fuse(loot, item, p.bag[donor_index], rng)
		MUTATE:
			_mutate(loot, item, rng)

	# Additions, directed changes to another slot and rejected commands do
	# not consume the one-use guard. Fixed rolls never expire.
	if op in [ALTER, REFORGE, REMOVE, DIVINE, FUSE, MUTATE]:
		for mod in item.affixes:
			if mod.get("guard", false):
				mod.guard = false
	if not loot._known_item(item):
		return "改制结果无效，未消耗材料"
	item.rerolls = serial
	original.merge(item, true)
	if donor_index >= 0:
		p.bag.remove_at(donor_index)
	p.wallet[op] = int(p.wallet[op]) - 1
	p.used[op] = int(p.used[op]) + 1
	p.gold = int(p.gold) - costs[op]
	return ""
