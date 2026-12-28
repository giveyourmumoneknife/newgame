extends RefCounted
## Numerical item rules. UI and persistence own confirmations, save commits and rollback.
## Values sent to combat are integers. For a percentage, 5 means 5%.

const BAG_SIZE := 60
const PRICE_HALVES := [1, 3, 10, 40]
const SLOTS := ["blade", "offhand", "helm", "coat", "gloves", "boots", "ring", "amulet"]
const LEVELS := {"map.a": 5, "map.b": 12, "map.c": 20}
const UNIQUE_IDS := ["U01", "U02", "U03", "U04", "U05", "U06", "U07", "U08", "U09", "U10"]
const BASES := {
	"base.blade": ["blade", "atk", 4, 9, 15, 25],
	"base.bow": ["blade", "projectile", 12, 18, 24, 36],
	"base.shield": ["offhand", "block", 4, 6, 8, 12],
	"base.focus": ["offhand", "spell", 8, 12, 16, 25],
	"base.helm": ["helm", "armor", 8, 18, 30, 55],
	"base.coat": ["coat", "hp", 20, 45, 75, 130],
	"base.gloves": ["gloves", "atk", 2, 4, 7, 12],
	"base.boots": ["boots", "speed", 2, 4, 6, 10],
	"base.ring": ["ring", "crit", 1, 2, 3, 5],
	"base.amulet": ["amulet", "hp", 12, 27, 45, 80],
}
const UNIQUE_TEXT := {
	"U01": ["毒雾化形中毒增伤 +65%", "直击增伤 −15%"],
	"U02": ["五雷正法至多命中两人", "仅剩一敌时首击增伤 +45%"],
	"U03": ["射日神箭每第三次增伤 +60%", "其余两次增伤 −10%"],
	"U04": ["格挡率 +8%", "反击增伤 +35%", "干戚之舞直击增伤 −20%"],
	"U05": ["召唤上限 +1（含异变最多五个）", "召唤增伤 −15%"],
	"U06": ["三头六臂第四段增伤 +80%", "前三段增伤 −10%"],
	"U07": ["每波首次毒雾化形", "直击增伤 +50%", "毒抗 −10%"],
	"U08": ["每20护甲近战增伤 +2%", "最多 +30%，速度 −5%"],
	"U09": ["低于半血格挡率 +15%", "最大生命加成 −8%"],
	"U10": ["五雷正法首击增伤 −10%", "后续跳跃增伤 +40%"],
}

# Each row lists the relative weights from T8 to the best unlocked tier.
# The original three brackets retain their old values and probabilities.
const TIER_LEVELS := [1, 10, 20, 30, 40, 55, 70, 85]
const TIER_WEIGHTS := [
	[100],
	[65,35],
	[40,45,15],
	[25,35,25,15],
	[16,24,30,20,10],
	[10,18,24,24,16,8],
	[6,12,18,24,20,14,6],
	[4,8,13,19,20,18,13,5],
]
# ID -> stat, then inclusive min/max pairs for T8, T7, ... T1.
const AFFIXES := {
	"P01": ["hp", 8,15, 16,29, 30,45, 46,62, 63,80, 81,100, 101,125, 126,150],
	"P02": ["atk", 1,2, 3,4, 5,7, 8,10, 11,13, 14,17, 18,21, 22,25],
	"P03": ["armor", 5,10, 11,20, 21,32, 33,45, 46,60, 61,78, 79,98, 99,120],
	"P04": ["hp_pct", 2,3, 4,5, 6,8, 9,10, 11,13, 14,16, 17,19, 20,22],
	"P05": ["atk_pct", 2,3, 4,5, 6,8, 9,10, 11,13, 14,16, 17,19, 20,22],
	"P06": ["armor_pct", 2,3, 4,5, 6,8, 9,10, 11,13, 14,16, 17,19, 20,22],
	"P07": ["physical", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"P08": ["poison", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"P09": ["lightning", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"P10": ["spell", 3,5, 6,9, 10,14, 15,19, 20,25, 26,31, 32,38, 39,45],
	"P11": ["attack", 3,5, 6,9, 10,14, 15,19, 20,25, 26,31, 32,38, 39,45],
	"P12": ["minion", 3,5, 6,9, 10,14, 15,19, 20,25, 26,31, 32,38, 39,45],
	"P13": ["hit", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"P14": ["dot", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"P15": ["counter", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"S01": ["crit", 1,1, 2,2, 3,3, 4,4, 5,5, 6,6, 7,7, 8,8],
	"S02": ["crit_multi", 4,6, 7,10, 11,16, 17,22, 23,28, 29,35, 36,42, 43,50],
	"S03": ["poison_res", 3,5, 6,8, 9,12, 13,16, 17,21, 22,26, 27,31, 32,38],
	"S04": ["lightning_res", 3,5, 6,8, 9,12, 13,16, 17,21, 22,26, 27,31, 32,38],
	"S05": ["block", 1,1, 2,2, 3,4, 5,5, 6,6, 7,7, 8,9, 10,11],
	"S06": ["speed", 1,2, 3,4, 5,6, 7,8, 9,10, 11,12, 13,14, 15,16],
	"S07": ["projectile", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"S08": ["area", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"S09": ["melee", 4,7, 8,12, 13,18, 19,24, 25,30, 31,37, 38,45, 46,55],
	"S10": ["skill.poison_arrow", 5,9, 10,16, 17,24, 25,32, 33,40, 41,49, 50,58, 59,70],
	"S11": ["skill.chain_lightning", 5,9, 10,16, 17,24, 25,32, 33,40, 41,49, 50,58, 59,70],
	"S12": ["skill.rapid_shot", 5,9, 10,16, 17,24, 25,32, 33,40, 41,49, 50,58, 59,70],
	"S13": ["skill.shield_bash", 5,9, 10,16, 17,24, 25,32, 33,40, 41,49, 50,58, 59,70],
	"S14": ["skill.summon", 5,9, 10,16, 17,24, 25,32, 33,40, 41,49, 50,58, 59,70],
	"S15": ["skill.sweep", 5,9, 10,16, 17,24, 25,32, 33,40, 41,49, 50,58, 59,70],
}
const DEFENSIVE := ["P01","P03","P04","P06","S03","S04","S05"]
const MUTATIONS := {
	"extra_arrow":"额外投射 +1", "extra_chain":"连锁目标 +2", "extra_unit":"召唤上限 +1",
}
const LABELS := {
	"hp":"生命", "hp_pct":"生命提高", "atk":"攻击力", "atk_pct":"攻击力提高",
	"armor":"护甲", "armor_pct":"护甲提高", "crit":"暴击率", "crit_multi":"暴击伤害",
	"block":"格挡率", "speed":"速度", "poison_res":"毒抗", "lightning_res":"雷抗",
	"physical":"物理增伤", "poison":"毒伤提高", "lightning":"雷伤提高", "spell":"法术增伤",
	"attack":"攻击技能增伤", "minion":"召唤增伤", "hit":"直击增伤", "dot":"中毒增伤",
	"counter":"反击增伤", "projectile":"投射增伤", "area":"范围增伤", "melee":"近战增伤",
}
const TALENTS := [
	[["poison",8],["atk",2],["spell",8],["dot",15],["poison_res",5],["dot",20]],
	[["lightning",8],["speed",4],["spell",8],["lightning_res",5],["lightning",10],["atk",3]],
	[["speed",4],["crit",3],["projectile",8],["crit_multi",12],["speed",6],["crit",4]],
	[["armor",20],["block",4],["hp",30],["armor_pct",12],["counter",15],["block",5]],
	[["minion",10],["hp",20],["minion",10],["atk",3],["hp_pct",5],["minion",15]],
	[["hp",20],["melee",8],["physical",8],["armor",20],["hp_pct",8],["area",10]],
]
const PRESETS := [
	{"hp":40, "armor":30, "block":5},
	{"spell":20, "poison_res":10, "lightning_res":10},
	{"speed":10, "crit":5},
]
const EQUIP_BONUS := {
	"U04":{"block":8}, "U07":{"poison_res":-10}, "U08":{"speed":-5}, "U09":{"hp_pct":-8},
}

var entries := {}
var stages := {}
var maps := {}
var tree = preload("res://core/talent_tree.gd").new()

func _init() -> void:
	var content: Dictionary = JSON.parse_string(FileAccess.get_file_as_string("res://content/content.v02.json"))
	var rules: Dictionary = JSON.parse_string(FileAccess.get_file_as_string("res://content/rules.v02.json"))
	maps = rules.maps
	for row in content.entries:
		entries[row.id] = row
	if not entries.has("base.bow"):
		entries["base.bow"] = {"id":"base.bow", "name":"弹弓", "role":"武器"}
	for stage in content.stages:
		stages[stage.id] = stage

func base_level(ilvl: int) -> int:
	if ilvl >= 40:
		return 40
	if ilvl >= 20:
		return 20
	return 12 if ilvl >= 12 else 5

func first_key(base_id: String, ilvl: int) -> String:
	var rank := base_level(ilvl)
	return base_id if rank == 5 else "%s@%d" % [base_id, rank]

func _new_item(item_id: String, uid: int, ilvl: int, rarity: int) -> Dictionary:
	var base_id: String = entries[item_id].get("base_id", item_id)
	var data: Array = BASES[base_id]
	var tier := 2 + [5,12,20,40].find(base_level(ilvl))
	return {"uid":uid, "id":item_id, "base_id":base_id, "slot":data[0], "rarity":rarity,
		"ilvl":ilvl, "implicit":{"stat":data[1], "value":data[tier]}, "locked":false,
		"affixes":[], "salvaged":false, "rerolls":0, "mutated":false, "mutation":""}

func starter(p: Dictionary) -> void:
	if p.seen.has("base.blade") or p.gear.has("blade"):
		return
	var item := _new_item("base.blade", int(p.next_uid), 5, 0)
	item.locked = true
	p.gear.blade = item
	p.seen[item.base_id] = true
	p.next_uid = int(p.next_uid) + 1

func _quality(map_id: String, draw: int) -> int:
	if draw < 0 or draw >= 10000 or not maps.has(map_id):
		return -1
	for i in range(4):
		draw -= int(maps[map_id].weights[i])
		if draw < 0:
			return i
	return -1

func _pick_unique(map_id: String, rng: RandomNumberGenerator) -> String:
	var featured: Array = stages[map_id].featured
	var r := rng.randi_range(0, UNIQUE_IDS.size() + 2 * featured.size() - 1)
	for key in UNIQUE_IDS:
		r -= 3 if key in featured else 1
		if r < 0:
			return key
	return ""

func unique_chance(map_id: String, item_id: String) -> float:
	if not stages.has(map_id) or item_id not in UNIQUE_IDS:
		return 0.0
	var featured: Array = stages[map_id].featured
	var weight := 3 if item_id in featured else 1
	return float(maps[map_id].weights[3]) / 10000.0 * weight / (10 + 2 * featured.size())

func best_tier(ilvl: int) -> int:
	for i in range(TIER_LEVELS.size() - 1, -1, -1):
		if ilvl >= int(TIER_LEVELS[i]):
			return 8 - i
	return 8

func _roll_tier(rng: RandomNumberGenerator, ilvl: int) -> int:
	var weights: Array = TIER_WEIGHTS[8 - best_tier(ilvl)]
	var draw := rng.randi_range(0, 99)
	for i in weights.size():
		draw -= int(weights[i])
		if draw < 0:
			return 8 - i
	return 8

func roll_value(rng: RandomNumberGenerator, key: String, tier: int) -> int:
	var definition: Array = AFFIXES[key]
	var idx := 1 + 2 * (8 - tier)
	return rng.randi_range(int(definition[idx]), int(definition[idx + 1]))

# Category -1 includes all, 0 offensive, 1 defensive, 2 skill-specific.
# A replacement frees one slot but deliberately keeps the old ID excluded.
func affix_pool(item: Dictionary, category: int = -1, replace_index: int = -1) -> Array[String]:
	var pool: Array[String] = []
	var cap := 1 if int(item.rarity) == 1 else 3
	var left := {"P":cap, "S":cap}
	var taken := {}
	var side := ""
	for i in item.affixes.size():
		var key: String = item.affixes[i].id
		taken[key] = true
		if i == replace_index:
			side = key.left(1)
		else:
			left[key.left(1)] -= 1
	for key in AFFIXES:
		if taken.has(key) or left[key.left(1)] <= 0 or (side != "" and not key.begins_with(side)):
			continue
		if category != -1:
			var group := 1 if key in DEFENSIVE else (2 if AFFIXES[key][0].begins_with("skill.") else 0)
			if group != category:
				continue
		pool.append(key)
	return pool

func make_affix(rng: RandomNumberGenerator, ilvl: int, pool: Array[String]) -> Dictionary:
	var key: String = pool[rng.randi_range(0, pool.size() - 1)]
	var tier := _roll_tier(rng, ilvl)
	return {"id":key, "tier":tier, "value":roll_value(rng, key, tier), "fixed":false, "guard":false}

func fill_affixes(item: Dictionary, rng: RandomNumberGenerator, target: int) -> void:
	while item.affixes.size() < target:
		var pool := affix_pool(item)
		if pool.is_empty():
			break
		item.affixes.append(make_affix(rng, int(item.ilvl), pool))

func _drop_item(map_id: String, uid: int, rng: RandomNumberGenerator, tier: int = 0) -> Dictionary:
	var rarity := _quality(map_id, rng.randi_range(0, 9999))
	var ilvl := mini(100, int(LEVELS[map_id]) + clampi(tier, 0, 10) * 8)
	if rarity == 3:
		return _new_item(_pick_unique(map_id, rng), uid, ilvl, rarity)
	var base_key: String = SLOTS[rng.randi_range(0, SLOTS.size() - 1)]
	if base_key == "offhand":
		base_key = "shield" if rng.randi_range(0, 1) == 0 else "focus"
	elif base_key == "blade" and rng.randi_range(0, 1) == 1:
		base_key = "bow"
	var item := _new_item("base." + base_key, uid, ilvl, rarity)
	if rarity == 1:
		fill_affixes(item, rng, rng.randi_range(1, 2))
	elif rarity == 2:
		fill_affixes(item, rng, rng.randi_range(3, 6))
	return item

func price(item: Dictionary) -> int:
	var rarity := clampi(int(item.get("rarity", 0)), 0, 3)
	return maxi(1, (int(item.get("ilvl", 1)) * int(PRICE_HALVES[rarity])) >> 1)

func roll(p: Dictionary, map_id: String) -> Array:
	var drops := []
	if not maps.has(map_id):
		return drops
	var rng := RandomNumberGenerator.new()
	rng.seed = int(p.loot_seed)
	# Advance the map stream once per win. Rerolls never consume its seed.
	p.loot_seed = (int(p.loot_seed) + 2654435769) & 0xffffffff
	for i in range(int(maps[map_id].items)):
		var item := _drop_item(map_id, int(p.next_uid), rng, int(p.get("tier", 0)))
		p.next_uid = int(p.next_uid) + 1
		var first := first_key(item.base_id, item.ilvl)
		if not p.seen.has(first):
			item.locked = true
			p.seen[first] = true
		if _can_auto_salvage(item, int(p.filter), p.get("keep", {})):
			item.salvaged = true
			p.copper = int(p.get("copper", 0)) + price(item)
		elif p.bag.size() < BAG_SIZE:
			p.bag.append(item)
		else:
			p.pending.append(item)
		drops.append(item)
	return drops

func _find(items: Array, uid: int) -> int:
	for index in range(items.size()):
		if int(items[index].uid) == uid:
			return index
	return -1

# Other content IDs (skills, enemies, etc.) must never qualify as equipment.
func _known_item(item: Dictionary) -> bool:
	var key: String = item.get("id", "")
	var rarity := int(item.get("rarity", -1))
	if not entries.has(key) or rarity < 0 or rarity > 3:
		return false
	if (rarity == 3 and key not in UNIQUE_IDS) or (rarity < 3 and not BASES.has(key)):
		return false
	var base: String = entries[key].get("base_id", key)
	if not BASES.has(base) or item.get("slot") != BASES[base][0] or item.get("base_id") != base:
		return false
	if not item.get("implicit") is Dictionary or item.implicit.get("stat") != BASES[base][1]:
		return false
	if not item.implicit.has("value") or not item.get("affixes") is Array:
		return false
	if int(item.get("ilvl", 0)) < 1 or int(item.ilvl) > 100 or item.get("salvaged", false):
		return false
	var used := {}
	var remaining := {"P":0, "S":0}
	if rarity in [1, 2]:
		remaining = {"P":1 if rarity == 1 else 3, "S":1 if rarity == 1 else 3}
	for affix in item.affixes:
		if not affix is Dictionary or not AFFIXES.has(affix.get("id", "")):
			return false
		var side: String = affix.id.left(1)
		if used.has(affix.id) or remaining[side] <= 0 or not affix.has("value"):
			return false
		if int(affix.get("tier", 0)) < 1 or int(affix.tier) > 8:
			return false
		used[affix.id] = true
		remaining[side] -= 1
	return true

func equip(p: Dictionary, uid: int) -> String:
	var i := _find(p.bag, uid)
	if i < 0:
		return "背包里已没有这件装备"
	var item: Dictionary = p.bag[i]
	if not _known_item(item):
		return "装备数据不兼容"
	if p.gear.has(item.slot):
		p.bag[i] = p.gear[item.slot]
	else:
		p.bag.remove_at(i)
	p.gear[item.slot] = item
	return ""

func unequip(p: Dictionary, slot: String) -> String:
	if not p.gear.has(slot):
		return "该部位没有装备"
	if p.bag.size() >= BAG_SIZE:
		return "背包已满，请先腾出一格"
	p.bag.append(p.gear[slot])
	p.gear.erase(slot)
	return ""

func lock_item(p: Dictionary, uid: int) -> String:
	var i := _find(p.bag, uid)
	if i >= 0:
		p.bag[i].locked = not p.bag[i].locked
		return ""
	for item in p.gear.values():
		if int(item.uid) == uid:
			item.locked = not item.locked
			return ""
	return "请先把装备领入背包"

func salvage(p: Dictionary, uid: int) -> String:
	# Only the explicit, user-confirmed command accepts a unique.
	var i := _find(p.bag, uid)
	if i < 0:
		return "只可出售背包内的装备"
	var item: Dictionary = p.bag[i]
	if item.get("locked", true):
		return "装备已锁定，请先解锁"
	if not _known_item(item):
		return "未知装备已保留"
	p.bag.remove_at(i)
	p.copper = int(p.get("copper", 0)) + price(item)
	return ""

func _can_auto_salvage(item: Dictionary, limit: int, keep: Dictionary = {}) -> bool:
	if limit < 1 or limit > 3 or item.get("locked", true) or item.get("mutated", false):
		return false
	if int(item.get("rarity", 3)) >= limit or not _known_item(item):
		return false
	var high := int(keep.get("high", 0))
	var white := int(keep.get("white", 0))
	if (high > 0 and item.ilvl >= high) or (item.rarity == 0 and white > 0 and item.ilvl >= white):
		return false
	var crit := false
	var speed := false
	for mod in item.affixes:
		if mod.get("fixed", false) or mod.get("guard", false):
			return false
		if keep.get("good", false) and int(mod.tier) <= 2:
			return false
		if keep.get("summon", false) and mod.id in ["P12", "S14"]:
			return false
		crit = crit or mod.id == "S01"
		speed = speed or mod.id == "S06"
	return not (keep.get("bow", false) and item.base_id == "base.bow" and crit and speed)

func salvage_low(p: Dictionary, limit: int, before_uid: int = -1) -> String:
	if limit < 1 or limit > 3:
		return "请选择要出售的品质"
	var gained := 0
	for store in ["bag", "pending"]:
		var kept := []
		for item in p[store]:
			# Exclude rewards collected while the confirmation dialog was open.
			if (before_uid < 0 or item.uid < before_uid) and _can_auto_salvage(item, limit, p.get("keep", {})):
				gained += price(item)
			else:
				kept.append(item)
		if kept.size() != p[store].size():
			p[store] = kept
	if gained == 0:
		return "没有符合条件的未锁定装备"
	p.copper = int(p.get("copper", 0)) + gained
	return ""

func claim(p: Dictionary) -> String:
	if p.pending.is_empty():
		return "没有待领装备"
	var count := mini(BAG_SIZE - p.bag.size(), p.pending.size())
	if count <= 0:
		return "背包已满，请先整理"
	p.bag.append_array(p.pending.slice(0, count))
	p.pending = p.pending.slice(count)
	return ""

func stat_text(stat: String, amount: int) -> String:
	var label: String = LABELS.get(stat, "")
	if stat.begins_with("skill.") and entries.has(stat):
		label = entries[stat].name + "增伤"
	var suffix := "" if stat in ["hp","atk","armor"] else "%"
	return "%s +%d%s" % [label, amount, suffix]

func describe(item: Dictionary) -> Array[String]:
	var result: Array[String] = []
	if not item.has("implicit"):
		result.append("未知装备")
		return result
	result.append(stat_text(item.implicit.stat, int(item.implicit.value)))
	for mod in item.affixes:
		if not AFFIXES.has(mod.id):
			result.append("未知词缀")
			continue
		var stat: String = AFFIXES[mod.id][0]
		var tag := "固 " if mod.get("fixed", false) else ("护 " if mod.get("guard", false) else "")
		result.append("%sT%d %s" % [tag, int(mod.tier), stat_text(stat, int(mod.value))])
	for line in UNIQUE_TEXT.get(item.id, []):
		result.append(line)
	if item.get("mutated", false):
		result.append("异变·" + str(item.get("mutation", "已封闭")))
	return result

func _add(st: Dictionary, stat: String, amount: int) -> void:
	st[stat] = int(st.get(stat, 0)) + amount

func stats(p: Dictionary) -> Dictionary:
	var n := clampi(int(p.level), 1, 35) - 1
	var st := {
		"hp":200 + 30*n, "atk":20 + 4*n, "armor":30 + 5*n,
		"crit":5, "crit_multi":150, "block":5, "speed":0, "poison_res":0, "lightning_res":0,
		"tier":clampi(int(p.get("tier", 0)), 0, 10),
		"extra_arrow":0, "extra_chain":0, "extra_unit":0,
		"skills":p.skills.duplicate(), "supports":p.supports.duplicate(true),
		"pet":p.pet, "cores":[], "uniques":[], "mods":p.mods.duplicate()
	}
	for mod in AFFIXES.values():
		if not st.has(mod[0]):
			st[mod[0]] = 0
	var preset: Dictionary = PRESETS[clampi(int(p.preset), 0, 2)]
	for prop in preset:
		_add(st, prop, preset[prop])
	if p.pet == "assist.a":
		st.crit += 3
	elif p.pet == "assist.b":
		st.dot += 15
	# Core abilities, temporary buffs, supports and map conditions belong to combat.
	for branch in range(mini(p.talents.size(), TALENTS.size())):
		for j in 6:
			if not tree.active(p,branch,j):
				continue
			var node: Array = TALENTS[branch][j]
			_add(st, node[0], node[1])
		if tree.active(p,branch,6):
			st.cores.append("K%02d" % (branch + 1))
	for slot in SLOTS:
		if not p.gear.has(slot):
			continue
		var item: Dictionary = p.gear[slot]
		if not _known_item(item):
			continue
		_add(st, item.implicit.stat, int(item.implicit.value))
		var extra: String = item.get("mutation_stat", "")
		if item.get("mutated", false) and MUTATIONS.has(extra):
			_add(st, extra, 1)
		for mod in item.affixes:
			if AFFIXES.has(mod.id):
				_add(st, AFFIXES[mod.id][0], int(mod.value))
		if item.id in UNIQUE_IDS:
			st.uniques.append(item.id)
			var bonus: Dictionary = EQUIP_BONUS.get(item.id, {})
			for prop in bonus:
				_add(st, prop, bonus[prop])
	for stat in ["hp", "atk", "armor"]:
		var flat := int(st[stat])
		var percent := int(st[stat + "_pct"])
		@warning_ignore("integer_division")
		st[stat] = maxi(0 if stat == "armor" else 1, flat * (100 + percent) / 100)
	return st
