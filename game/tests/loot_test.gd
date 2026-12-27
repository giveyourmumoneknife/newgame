extends SceneTree
## No profile or user:// writes. Test only the loot domain and the saved data contract.
const Loot := preload("res://core/loot.gd")
var loot := Loot.new()
var checks := 0
var failures := 0

func check(ok: bool, message: String) -> void:
	checks += 1
	if not ok:
		failures += 1
		if failures < 12:
			push_error(message)

func profile() -> Dictionary:
	return {
		"level":20, "preset":1, "skills":["skill.poison_arrow", "skill.chain_lightning"],
		"supports":[["support.venom", "support.spread"], ["support.chain", "support.quick"]],
		"pet":"assist.b", "talents":[7,0,0,0,0,0], "mods":[],
		"bag":[], "gear":{}, "gold":60, "dust":3, "next_uid":1, "loot_seed":42,
		"pending":[], "filter":0, "seen":{}
	}

func _init() -> void:
	# A script exception before completion must not be reported as a successful run.
	quit(1)
	check(test_rolls(), "test_rolls incomplete")
	check(test_stats(), "test_stats incomplete")
	check(test_reroll(), "test_reroll incomplete")
	check(test_inventory(), "test_inventory incomplete")
	check(test_filter(), "test_filter incomplete")
	print("loot_test: %d checks, %d failures" % [checks, failures])
	quit(0 if failures == 0 else 1)

func test_rolls() -> bool:
	for example in [[5999,0],[6000,1],[9499,1],[9500,2],[9979,2],[9980,3],[-1,-1],[10000,-1]]:
		check(loot._quality("map.a",example[0]) == example[1], "quality boundary %s" % example[0])
	var p := profile()
	var pristine := p.duplicate(true)
	check(loot.roll(p,"map.unknown").is_empty() and p == pristine, "unknown map consumed state")
	check(is_equal_approx(loot.unique_chance("map.c","U02"), 0.01 * 3 / 18), "featured rate")
	check(is_equal_approx(loot.unique_chance("map.a","U02"), 0.002 / 16), "nonfeatured rate")
	var pairs := {}
	var bases := {}
	var seen_unique := {}
	var counts := [0,0,0,0]
	var valid_affixes := true
	var valid_drops := true
	for stage in ["map.a", "map.b", "map.c"]:
		var expected_level: int = {"map.a":5, "map.b":12, "map.c":20}[stage]
		var rng := RandomNumberGenerator.new()
		rng.seed = 99881
		var min_tier: int = {"map.a":3, "map.b":2, "map.c":1}[stage]
		for i in range(6000):
			var item := loot._drop_item(stage, i + 1, rng)
			var rarity: int = item.rarity
			counts[rarity] += 1
			bases[item.base_id] = true
			valid_drops = valid_drops and item.ilvl == expected_level and item.uid == i + 1
			valid_drops = valid_drops and item.affixes.size() == [0,2,4,0][rarity]
			if rarity == 3:
				seen_unique[item.id] = true
				valid_drops = valid_drops and item.id in Loot.UNIQUE_IDS
			var seen := {}
			var index := 0
			for mod in item.affixes:
				var spec: Array = Loot.AFFIXES[mod.id]
				var bound: int = 1 + 2 * (3 - int(mod.tier))
				var side := "P" if index < rarity else "S"
				valid_affixes = valid_affixes and mod.id.begins_with(side) and not seen.has(mod.id)
				valid_affixes = valid_affixes and mod.tier >= min_tier and mod.tier <= 3
				valid_affixes = valid_affixes and mod.value >= spec[bound] and mod.value <= spec[bound+1]
				seen[mod.id] = true
				pairs["%s:%d" % [mod.id,mod.tier]] = true
				index += 1
	check(valid_drops, "incorrect slot count, UID, unique or level in 18,000 drops")
	check(valid_affixes, "repeated/wrong-side affix or invalid tier/roll")
	check(bases.size() == 9 and seen_unique.size() == 10, "some items never generated")
	check(pairs.size() == 90, "not all 30 affixes appeared in each of the three tiers")
	check(counts.min() > 0, "not all qualities generated")
	var a := profile()
	var b := profile()
	for i in range(40):
		var stage: String = ["map.a","map.b","map.c"][i%3]
		var row := loot.roll(a,stage)
		if i == 21:
			b = bytes_to_var(var_to_bytes(b))
		check(row == loot.roll(b,stage), "seed drift after restore %d" % i)
	check(a == b and a.next_uid == 67, "sequence or inventory differs")
	check(a.bag.size() == 60 and a.pending.size() == 6, "overflow routing")
	check(a.gold == 60 and a.dust == 3, "roll wrote unrelated currencies")
	return true

func test_stats() -> bool:
	var p := profile()
	loot.starter(p)
	loot.starter(p)
	check(p.gear.blade.locked and p.seen.has("base.blade") and p.next_uid == 2, "starter duplicated")
	check(loot.describe(p.gear.blade) == ["攻击力 +4"], "starter tooltip")
	var s := loot.stats(p)
	check(s.hp == 770 and s.atk == 102 and s.armor == 125, "flat and talent stats")
	check(s.dot == 50 and s.spell == 28 and s.poison == 8, "talent and pet increases")
	check(s.poison_res == 15 and s.lightning_res == 10 and s.cores == ["K01"], "preset")
	s.supports[0].clear()
	check(p.supports[0].size() == 2, "combat snapshot must not mutate source")
	p.preset = 2
	p.pet = "assist.a"
	p.talents = [0,0,7,0,0,0]
	s = loot.stats(p)
	check(s.crit == 20 and s.crit_multi == 162 and s.speed == 20, "crit setup before combat-only effects")
	p.preset = 0
	p.pet = "assist.c"
	p.talents = [0,0,0,0,0,0]
	for key in Loot.UNIQUE_IDS:
		var item := loot._new_item(key, p.next_uid, 20, 3)
		p.next_uid += 1
		p.gear[item.slot] = item
		var result := loot.describe(item)
		check(result.size() in [3,4] and item.affixes.is_empty(), "unique tooltip %s" % key)
		check(key in loot.stats(p).uniques, "missing equipped unique %s" % key)
	s = loot.stats(p)
	check(s.speed == 1 and s.poison_res == -10 and s.hp == 855, "U07 U08 U09 passives")
	check(s.melee == 0, "U08 conditional damage must remain in combat")
	p.gear.offhand = loot._new_item("U04", 101, 20, 3)
	check(loot.stats(p).block == 26, "U04 and implicit block")
	p.gear = {}
	var offhand := loot._new_item("base.shield", 102, 12, 2)
	offhand.affixes = [
		{"id":"P03","tier":2,"value":15}, {"id":"P15","tier":2,"value":10},
		{"id":"S05","tier":2,"value":2}, {"id":"S13","tier":2,"value":12}]
	p.gear.offhand = offhand
	s = loot.stats(p)
	check(s.armor == 170 and s.block == 18 and s.counter == 10 and s["skill.shield_bash"] == 12, "3.4 example")
	check(loot.describe(offhand).size() == 5, "implicit plus four affixes")
	return true

func test_reroll() -> bool:
	var p := profile()
	var gear := loot._new_item("base.ring", 7, 20, 2)
	gear.affixes = [
		{"id":"P01","tier":1,"value":40}, {"id":"P02","tier":3,"value":2},
		{"id":"S01","tier":1,"value":3}, {"id":"S05","tier":1,"value":4}]
	p.bag = [gear]
	p.next_uid = 100
	for values in [[4,60,3,false,0],[5,59,3,false,1],[5,60,2,false,2],[5,60,3,true,3],
			[5,60,3,false,-1],[5,60,3,false,4]]:
		p.level = values[0]
		p.gold = values[1]
		p.dust = values[2]
		gear.locked = values[3]
		var before := p.duplicate(true)
		check(not loot.reroll(p,7,values[4]).is_empty() and before == p, "invalid reroll mutated state")
	var replay := p.duplicate(true)
	var unmodified := p.duplicate(true)
	var original: Array = gear.affixes.duplicate(true)
	check(loot.reroll(p,7,3).is_empty(), "valid reroll rejected")
	check(p.gold == 0 and p.dust == 0 and gear.rerolls == 1, "cost not deducted exactly once")
	check(gear.affixes.slice(0,3) == original.slice(0,3), "other slots changed")
	check(gear.affixes[3].id.begins_with("S") and gear.affixes[3].id not in ["S01","S05"], "invalid suffix")
	check(loot.reroll(replay,7,3).is_empty() and replay == p, "reroll not deterministic")
	check(loot.roll(unmodified,"map.c") == loot.roll(p,"map.c"), "reroll consumed the drop stream")
	check(loot.reroll(p,7,0) != "" and gear.rerolls == 1, "unfunded retry")
	p.gold = 60
	p.dust = 3
	check(loot.reroll(p,7,0) == "" and gear.affixes[0].id.begins_with("P"), "prefix reroll")
	check(gear.affixes[0].id not in ["P01","P02"] and gear.rerolls == 2 and gear.uid == 7, "prefix collision")
	p.gold = 60
	p.dust = 3
	p.bag.append(loot._new_item("U05",8,20,3))
	check(loot.reroll(p,8,0) != "" and p.gold == 60, "unique reroll")
	return true

func test_inventory() -> bool:
	var p := profile()
	loot.starter(p)
	for uid in range(2,62):
		p.bag.append(loot._new_item("base.blade",uid,12,0))
	check(loot.equip(p,31) == "" and p.gear.blade.uid == 31 and p.bag[29].uid == 1, "full bag swap")
	check(loot.unequip(p,"blade") != "" and p.bag.size() == 60, "full bag unequip")
	check(loot.salvage(p,31) != "" and loot.salvage(p,1) != "", "equipped or locked salvage")
	check(loot.lock_item(p,1) == "" and loot.salvage(p,1) == "" and p.dust == 4, "unlock and salvage")
	check(loot.salvage(p,1) != "" and p.dust == 4, "double salvage")
	p.pending = [loot._new_item("U05",62,20,3), loot._new_item("base.gloves",63,5,0)]
	check(loot.claim(p) == "" and p.bag.back().uid == 62 and p.pending[0].uid == 63, "partial pending")
	check(loot.claim(p) != "" and p.pending.size() == 1, "full bag claim")
	check(loot.equip(p,62) == "" and p.gear.offhand.id == "U05", "claimed item equip")
	check(loot.entries[p.gear.offhand.id].name == "招妖幡" and "U05" in loot.stats(p).uniques, "unique name")
	check(loot.unequip(p,"offhand") == "" and loot.salvage(p,62) == "" and p.dust == 19, "unique manual salvage")
	check(loot.claim(p) == "" and p.pending.is_empty() and loot.claim(p) != "", "claim once")
	return true

func test_filter() -> bool:
	var p := profile()
	p.filter = 3
	p.dust = 0
	var found := {}
	var expected := 0
	var correct := true
	for i in range(400):
		for item in loot.roll(p, "map.c"):
			var first := not found.has(item.base_id)
			found[item.base_id] = true
			var salvage: bool = not first and item.rarity < 3
			correct = correct and item.locked == first and item.salvaged == salvage
			if salvage:
				expected += [1,2,5][item.rarity]
	check(correct and found.size() == 9, "first drops and uniques must survive auto salvage")
	check(p.dust == expected, "automatic salvage dust total")
	p = profile()
	p.dust = 0
	for rarity in range(4):
		var key := "U09" if rarity == 3 else "base.coat"
		p.bag.append(loot._new_item(key,rarity+1,20,rarity))
	var locked := loot._new_item("base.coat",5,5,0)
	locked.locked = true
	var unknown := loot._new_item("base.blade",6,5,0)
	unknown.id = "skill.summon"
	p.pending = [locked,unknown,loot._new_item("base.blade",7,5,0)]
	check(loot.salvage_low(p,4) != "" and p.dust == 0, "invalid batch limit")
	check(loot.salvage_low(p,1) == "" and p.dust == 2, "normal bag and pending")
	check(loot.salvage_low(p,2) == "" and p.dust == 4, "magic salvage")
	check(loot.salvage_low(p,3) == "" and p.dust == 9, "rare salvage")
	check(loot.salvage_low(p,3) != "" and p.dust == 9, "no repeated salvage")
	check(p.pending == [locked,unknown] and p.bag.size() == 1 and p.bag[0].id == "U09", "protected inventory")
	return true
