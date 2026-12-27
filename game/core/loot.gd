extends RefCounted
## Numerical item rules. UI and persistence own confirmations, save commits and rollback.
## Values sent to combat are integers. For a percentage, 5 means 5%.

const BAG_SIZE := 60
const DUST := [1, 2, 5, 15]
const SLOTS := ["blade", "offhand", "helm", "coat", "gloves", "boots", "ring", "amulet"]
const LEVELS := {"map.a": 5, "map.b": 12, "map.c": 20}
const UNIQUE_IDS := ["U01", "U02", "U03", "U04", "U05", "U06", "U07", "U08", "U09", "U10"]
const BASES := {
	"base.blade": ["blade", "atk", 4, 9, 15],
	"base.shield": ["offhand", "block", 4, 6, 8],
	"base.focus": ["offhand", "spell", 8, 12, 16],
	"base.helm": ["helm", "armor", 8, 18, 30],
	"base.coat": ["coat", "hp", 20, 45, 75],
	"base.gloves": ["gloves", "atk", 2, 4, 7],
	"base.boots": ["boots", "speed", 2, 4, 6],
	"base.ring": ["ring", "crit", 1, 2, 3],
	"base.amulet": ["amulet", "hp", 12, 27, 45],
}
const UNIQUE_TEXT := {
	"U01": ["毒雾化形中毒增伤 +65%", "直击增伤 −15%"],
	"U02": ["五雷正法至多命中两人", "仅剩一敌时首击增伤 +45%"],
	"U03": ["射日神箭每第三次增伤 +60%", "其余两次增伤 −10%"],
	"U04": ["格挡率 +8%", "反击增伤 +35%", "干戚之舞直击增伤 −20%"],
	"U05": ["召唤上限 +1（最多四个）", "召唤增伤 −15%"],
	"U06": ["三头六臂第四段增伤 +80%", "前三段增伤 −10%"],
	"U07": ["每波首次毒雾化形", "直击增伤 +50%", "毒抗 −10%"],
	"U08": ["每20护甲近战增伤 +2%", "最多 +30%，速度 −5%"],
	"U09": ["低于半血格挡率 +15%", "最大生命加成 −8%"],
	"U10": ["五雷正法首击增伤 −10%", "后续跳跃增伤 +40%"],
}

# ID -> stat, inclusive T3 / T2 / T1 intervals. A side cannot roll the same ID twice.
const AFFIXES := {
	"P01": ["hp", 8,15, 16,29, 30,45],
	"P02": ["atk", 1,2, 3,4, 5,7],
	"P03": ["armor", 5,10, 11,20, 21,32],
	"P04": ["hp_pct", 2,3, 4,5, 6,8],
	"P05": ["atk_pct", 2,3, 4,5, 6,8],
	"P06": ["armor_pct", 2,3, 4,5, 6,8],
	"P07": ["physical", 4,7, 8,12, 13,18],
	"P08": ["poison", 4,7, 8,12, 13,18],
	"P09": ["lightning", 4,7, 8,12, 13,18],
	"P10": ["spell", 3,5, 6,9, 10,14],
	"P11": ["attack", 3,5, 6,9, 10,14],
	"P12": ["minion", 3,5, 6,9, 10,14],
	"P13": ["hit", 4,7, 8,12, 13,18],
	"P14": ["dot", 4,7, 8,12, 13,18],
	"P15": ["counter", 4,7, 8,12, 13,18],
	"S01": ["crit", 1,1, 2,2, 3,3],
	"S02": ["crit_multi", 4,6, 7,10, 11,16],
	"S03": ["poison_res", 3,5, 6,8, 9,12],
	"S04": ["lightning_res", 3,5, 6,8, 9,12],
	"S05": ["block", 1,1, 2,2, 3,4],
	"S06": ["speed", 1,2, 3,4, 5,6],
	"S07": ["projectile", 4,7, 8,12, 13,18],
	"S08": ["area", 4,7, 8,12, 13,18],
	"S09": ["melee", 4,7, 8,12, 13,18],
	"S10": ["skill.poison_arrow", 5,9, 10,16, 17,24],
	"S11": ["skill.chain_lightning", 5,9, 10,16, 17,24],
	"S12": ["skill.rapid_shot", 5,9, 10,16, 17,24],
	"S13": ["skill.shield_bash", 5,9, 10,16, 17,24],
	"S14": ["skill.summon", 5,9, 10,16, 17,24],
	"S15": ["skill.sweep", 5,9, 10,16, 17,24],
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
	var content: Dictionary = JSON.parse_string(FileAccess.get_file_as_string("res://content/content.v01.json"))
	var rules: Dictionary = JSON.parse_string(FileAccess.get_file_as_string("res://content/rules.v01.json"))
	maps = rules.maps
	for row in content.entries:
		entries[row.id] = row
	for stage in content.stages:
		stages[stage.id] = stage

func _new_item(item_id: String, uid: int, ilvl: int, rarity: int) -> Dictionary:
	var base_id: String = entries[item_id].get("base_id", item_id)
	var data: Array = BASES[base_id]
	var tier := 2 if ilvl == 5 else (3 if ilvl == 12 else 4)
	return {"uid":uid, "id":item_id, "base_id":base_id, "slot":data[0], "rarity":rarity,
		"ilvl":ilvl, "implicit":{"stat":data[1], "value":data[tier]}, "locked":false,
		"affixes":[], "salvaged":false, "rerolls":0}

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

func _affix(rng: RandomNumberGenerator, ilvl: int, side: String, current: Array) -> Dictionary:
	var pool: Array[String] = []
	for i in range(1, 16):
		pool.append(side + "%02d" % i)
	for mod in current:
		pool.erase(mod.id)
	var key := pool[rng.randi_range(0, pool.size() - 1)]
	var tier := 3
	if ilvl >= 12:
		var r := rng.randi_range(0, 9999)
		if ilvl == 12:
			tier = 3 if r < 6500 else 2
		else:
			tier = 3 if r < 4000 else (2 if r < 8500 else 1)
	var definition: Array = AFFIXES[key]
	var idx := 1 + 2 * (3 - tier)
	var value := rng.randi_range(int(definition[idx]), int(definition[idx + 1]))
	return {"id":key, "tier":tier, "value":value}

func _drop_item(map_id: String, uid: int, rng: RandomNumberGenerator) -> Dictionary:
	var rarity := _quality(map_id, rng.randi_range(0, 9999))
	var ilvl: int = LEVELS[map_id]
	if rarity == 3:
		return _new_item(_pick_unique(map_id, rng), uid, ilvl, rarity)
	var base_key: String = SLOTS[rng.randi_range(0, 7)]
	if base_key == "offhand":
		base_key = "shield" if rng.randi_range(0, 1) == 0 else "focus"
	var item := _new_item("base." + base_key, uid, ilvl, rarity)
	for side in ["P", "S"]:
		for i in range(rarity):
			item.affixes.append(_affix(rng, ilvl, side, item.affixes))
	return item

func roll(p: Dictionary, map_id: String) -> Array:
	var drops := []
	if not maps.has(map_id):
		return drops
	var rng := RandomNumberGenerator.new()
	rng.seed = int(p.loot_seed)
	# Advance the map stream once per win. Rerolls never consume its seed.
	p.loot_seed = (int(p.loot_seed) + 2654435769) & 0xffffffff
	for i in range(int(maps[map_id].items)):
		var item := _drop_item(map_id, int(p.next_uid), rng)
		p.next_uid = int(p.next_uid) + 1
		if not p.seen.has(item.base_id):
			item.locked = true
			p.seen[item.base_id] = true
		if _can_auto_salvage(item, int(p.filter)):
			item.salvaged = true
			p.dust = int(p.dust) + int(DUST[item.rarity])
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
	for affix in item.affixes:
		if not affix is Dictionary or not AFFIXES.has(affix.get("id", "")):
			return false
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
		return "只可分解背包内的装备"
	var item: Dictionary = p.bag[i]
	if item.locked:
		return "装备已锁定，请先解锁"
	if not _known_item(item):
		return "未知装备已保留"
	p.bag.remove_at(i)
	p.dust = int(p.dust) + int(DUST[int(item.rarity)])
	return ""

func _can_auto_salvage(item: Dictionary, limit: int) -> bool:
	return (limit >= 1 and limit <= 3 and not item.get("locked", true)
		and int(item.get("rarity", 3)) < limit and _known_item(item))

func salvage_low(p: Dictionary, limit: int, before_uid: int = -1) -> String:
	if limit < 1 or limit > 3:
		return "请选择要分解的品质"
	var gained := 0
	for store in ["bag", "pending"]:
		var kept := []
		for item in p[store]:
			# Exclude any rewards collected while the confirmation dialog was open.
			if (before_uid < 0 or item.uid < before_uid) and _can_auto_salvage(item, limit):
				gained += int(DUST[int(item.rarity)])
			else:
				kept.append(item)
		if kept.size() != p[store].size():
			p[store] = kept
	if gained == 0:
		return "没有符合条件的未锁定装备"
	p.dust = int(p.dust) + gained
	return ""

func reroll(p: Dictionary, uid: int, index: int) -> String:
	if int(p.level) < 5:
		return "达到 5 级后开放改制"
	var i := _find(p.bag, uid)
	if i < 0:
		return "请先将装备放入背包"
	var item: Dictionary = p.bag[i]
	if item.locked:
		return "装备已锁定，请先解锁"
	if not _known_item(item) or int(item.rarity) not in [1, 2]:
		return "只能改制精制或稀有装备"
	if index < 0 or index >= item.affixes.size():
		return "请选择要改制的词缀"
	if int(p.gold) < 60 or int(p.dust) < 3:
		return "需要 60 铜钱与 3 份碎料"
	var old_id: String = item.affixes[index].id
	if not AFFIXES.has(old_id):
		return "该词缀暂不支持改制"
	var rng := RandomNumberGenerator.new()
	var serial := int(item.get("rerolls", 0)) + 1
	rng.seed = ("%s/%d/%d/%d" % [p.get("profile_id", ""), uid, serial, index]).hash()
	var next := _affix(rng, int(item.ilvl), old_id.left(1), item.affixes)
	item.affixes[index] = next
	item.rerolls = serial
	p.gold = int(p.gold) - 60
	p.dust = int(p.dust) - 3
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
		result.append("T%d %s" % [int(mod.tier), stat_text(stat, int(mod.value))])
	for line in UNIQUE_TEXT.get(item.id, []):
		result.append(line)
	return result

func _add(st: Dictionary, stat: String, amount: int) -> void:
	st[stat] = int(st.get(stat, 0)) + amount

func stats(p: Dictionary) -> Dictionary:
	var n := clampi(int(p.level), 1, 20) - 1
	var st := {
		"hp":200 + 30*n, "atk":20 + 4*n, "armor":30 + 5*n,
		"crit":5, "crit_multi":150, "block":5, "speed":0, "poison_res":0, "lightning_res":0,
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
