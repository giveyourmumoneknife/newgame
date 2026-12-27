extends SceneTree
## Run with the Godot 4 console executable, --headless --path game --script res://tests/combat_test.gd.
const Battle = preload("res://core/combat.gd")
var sim := Battle.new()
var maps: Array = []
var checks := 0
var failures := 0

func check(ok: bool, reason: String) -> void:
	checks += 1
	if not ok:
		failures += 1
		push_error(reason)

func fixture(skill: String, supports: Array = [], opts: Dictionary = {}, count: int = 1) -> Dictionary:
	var st := {"hp":10000,"atk":100,"armor":0,"crit":0,"crit_multi":150,"block":0,
		"speed":0,"skills":[skill,""], "supports":[supports,[]]}
	st.merge(opts,true)
	var enemies := []
	for i in count:
		enemies.append("enemy.n1")
	var b := sim.start({"id":"map.a","waves":[enemies],"boss":null},st,41)
	for foe in b.enemies:
		foe.dist = 150
		foe.max_hp = 1000000
		foe.hp = foe.max_hp
		foe.interval = 5000
	return b

func until(b: Dictionary, tick: int, policy: int = 1) -> void:
	while b.tick < tick and b.result == "":
		sim.step(b,policy)

func test_damage() -> void:
	var link := ["support.venom","support.focus"]
	for crit in [0,90]:
		var b := fixture(Battle.POISON,link,{"crit":crit,"poison":50,"spell":100})
		b.enemies[0].poison_res = 25
		b.rng = 5 # First draw 1355, below a 90% crit threshold.
		sim.step(b,0)
		check(b.total_damage == (607 if crit else 405),"poison direct scaling")
		b.gcd = 200
		until(b,61)
		check(b.damage.get("dot",0) == 270,"poison has three 90-damage ticks")
	var b := fixture(Battle.POISON,link)
	b.cooldowns[0] = 15
	until(b,21)
	check(b.damage.get("dot",0) == 48,"refresh preserves original tick")
	b = fixture(Battle.POISON,["support.venom","support.spread"],{},2)
	b.enemies[1].dist = 295
	b.enemies[1].range = 1000
	b.enemies[0].hp = 170
	until(b,21)
	check(b.enemies.size()==1 and b.enemies[0].dot.next == 40,"spread preserves next tick")
	check(not b.enemies[0].dot.spread,"spread does not propagate twice")
	b = fixture(Battle.ARROWS)
	until(b,40)
	check(b.hits == 6 and b.total_damage == 270,"first 40 frames of rapid shot")
	b = fixture(Battle.ARROWS,["support.recover"],{"hp":100})
	b.hp = 20
	until(b,6)
	check(b.hp == 23,"one action heal cap")
	b = fixture(Battle.SHIELD,["support.guard","support.rebound"],{"armor":100,"cores":["K04"]},5)
	sim.step(b,2)
	check(b.shield == 20 and b.stats.block == 15 and b.total_damage == 96,"guard shield and K04")
	b.stats.block = 65
	for foe in b.enemies:
		b.rng = 5
		sim._incoming(b,[],foe,foe.id,6,"physical")
	check(b.blocks == 5 and b.pending.size() == 1,"simultaneous counter deduplication")
	sim.step(b,0)
	check(not b.damage.has("counter"),"counter never resolves on block tick")
	sim.step(b,0)
	check(b.damage.get("counter",0) == 495,"counter cap and scaling")
	b = fixture(Battle.SWEEP,[],{"cores":["K06"]},6)
	b.hp = 4000
	sim.step(b,0)
	check(b.max_hp == 8500 and b.total_damage == 260,"K06 low HP melee, max five")
	b = fixture(Battle.LIGHTNING,["support.chain"],{},1)
	sim.step(b,0)
	check(b.hits == 1 and b.total_damage == 135,"single target no repeat")
	b = fixture(Battle.LIGHTNING,["support.chain","support.overload"],{"cores":["K02"]},6)
	sim.step(b,0)
	check(b.hits == 5 and b.log[1].amount == 151 and b.log[2].amount == 127,"K02 chain and overload")
	b = fixture(Battle.POISON,["support.venom"],{"cores":["K01"]})
	until(b,21)
	check(b.damage.get("dot",0) == 86 and b.damage[Battle.POISON] == 112,"K01 split")
	b = fixture(Battle.ARROWS,["support.quick","support.precision"],{"speed":20,"cores":["K03"]})
	check(b.stats.crit_multi == 250 and b.cooldowns[0] == 14,"speed ceiling and K03")
	b = fixture(Battle.SUMMON,["support.haste"],{"cores":["K05"]})
	until(b,17)
	check(b.hits == 2 and b.total_damage == 194 and b.summons[0].end == 150,"K05 and haste")

func test_gear() -> void:
	var b := fixture(Battle.SUMMON,["support.quick","support.extra_unit"],{"uniques":["U05"]})
	until(b,145)
	check(b.units == 4 and b.cooldowns[0]==48,"U05 fourth summon")
	until(b,181)
	check(b.units == 3 and b.full_ticks == 36,"U05 first expiry and 36 frames full")
	until(b,193)
	check(b.units == 4,"U05 replacement")
	b = fixture(Battle.LIGHTNING,[],{"uniques":["U02","U10"]},1)
	sim.step(b,1)
	check(b.total_damage == 202 and b.hits == 1,"U02 + U10 single target")
	b = fixture(Battle.LIGHTNING,[],{"uniques":["U02","U10"]},3)
	sim.step(b,1)
	check(b.total_damage == 303 and b.hits == 2,"U02 + U10 three targets")
	b = fixture(Battle.POISON,["support.venom"],{"uniques":["U01","U07"]})
	until(b,31)
	check(b.damage[Battle.POISON] == 352 and b.damage.dot == 79,"poison gear separates direct and DoT")
	b = fixture(Battle.ARROWS,[],{"uniques":["U03"]})
	until(b,45)
	check(b.total_damage == 456,"U03 every third action, all three arrows")
	b = fixture(Battle.SHIELD,[],{"uniques":["U04"]})
	sim.step(b,1)
	check(b.total_damage == 128 and not b.rebound,"U04 does not enable rebound")
	b = fixture(Battle.SWEEP,[],{"uniques":["U06","U08"],"armor":700})
	until(b,16)
	check(b.total_damage == 199 and b.stats.melee == 30,"U06 final segment plus capped U08")
	b = fixture(Battle.ARROWS,[],{"uniques":["U09"],"hp":100})
	b.hp = 50
	b.rng = 5
	sim._incoming(b,[],b.enemies[0], "enemy.n1",10,"physical")
	check(b.hp==40,"U09 strict below half")
	b.rng = 5
	sim._incoming(b,[],b.enemies[0], "enemy.n1",10,"physical")
	check(b.hp==36,"U09 low life bonus")

func test_bosses() -> void:
	var player := {"hp":10000,"atk":1,"skills":[Battle.ARROWS,""],"block":0}
	var stage := {"id":"map.b","waves":[],"boss":"boss.b"}
	var b := sim.start(stage,player,90)
	until(b,171)
	check(b.interrupts == 1 and b.dodged_casts[0].tick == 30 and b.taken == 213,"Yuan Hong interrupts first")
	b = sim.start(stage,player,90)
	until(b,171,2)
	check(b.interrupts == 1 and b.dodged_casts[0].tick == 130 and b.taken == 118,"Yuan Hong reserves heavy")
	b = sim.start(stage,player,90)
	until(b,170,0)
	sim.step(b,0,true)
	check(b.interrupts == 1 and b.taken == 118 and b.dodged_casts[0].tick == 170,"manual interrupt on last frame")
	b = sim.start({"id":"map.c","waves":[],"boss":"boss.c"},player,1)
	until(b,141)
	check(b.taken == 330 and b.last_hit.source == "cast.c.heavy","tiger boss poison and lightning")
	b = fixture(Battle.SHIELD,[],{"hp":1})
	b.enemies[0].next = 0
	b.enemies[0].hp = 1
	sim.step(b,0)
	check(b.result == "loss" and b.kills == 1,"simultaneous lethal attacks")
	b = fixture(Battle.ARROWS)
	until(b,3600)
	check(b.result == "timeout","timeout")
	b = fixture(Battle.ARROWS)
	b.enemies[0].hp = 1
	b.tick = 3599
	sim.step(b,0)
	check(b.result == "win","victory on final frame")

func test_maps() -> void:
	var s := {"hp":100,"atk":10,"skills":[Battle.SWEEP,""],"pet":Battle.DEER,
		"mods":["M01","M02","M03","M04","M05","M06","M07","M08"]}
	var b := sim.start(maps[2],s,999)
	check(b.enemies.size() == 5 and b.enemies[4].id=="enemy.n5","M06 reinforcements")
	var e: Dictionary = b.enemies[0]
	check(e.hp==357 and e.armor==180 and e.poison_res==45 and e.interval==48,"M01–04")
	check(b.stats.lightning_res == -20,"M05")
	b.hp = 20
	sim.step(b,1)
	check(b.healed == 4,"M07 rounds down")
	sim._incoming(b,[],e,e.id,10,"physical")
	check(b.taken == 13,"M08")
	var pre := [Battle.SHIELD,Battle.POISON,Battle.ARROWS]
	var loot = preload("res://core/loot.gd").new()
	for i in 3:
		for pet in [Battle.DOG,Battle.FERRET,Battle.DEER]:
			var p := {"preset":i,"skills":[pre[i],""],"pet":pet,"supports":[[],[]],
				"mods":[],"level":1,"gear":{},"talents":[],"next_uid":0,"seen":{}}
			loot.starter(p)
			var stats: Dictionary = loot.stats(p)
			for seed_index in 10:
				b = sim.start(maps[0],stats,816*seed_index+3)
				until(b,3600)
				check(b.result == "win" and b.kills == 7,"starter preset %d + %s" % [i,pet])

func test_restart() -> void:
	var s := {"hp":2500,"atk":66,"crit":65,"pet":Battle.DOG,
		"skills":[Battle.ARROWS,Battle.SUMMON],
		"supports":[["support.quick","support.precision"],["support.haste"]]}
	for map in maps:
		var b := sim.start(map,s,556)
		until(b,63)
		var resumed: Dictionary = bytes_to_var(var_to_bytes(b))
		while b.result == "":
			sim.step(b,2)
			sim.step(resumed,2,false,true)
		check(b.recursive_equal(resumed,20),"save / silent parity for %s" % map.id)
		check(b.result == "win" and b.damage.has(Battle.DOG),"assisted run %s" % map.id)
	var bench := Time.get_ticks_msec()
	var frames := 0
	for i in 90:
		var b := sim.start(maps[i%3],s,i+19)
		until(b,3600,2)
		frames += b.tick
	print("%d ticks in %d ms" % [frames,Time.get_ticks_msec()-bench])

func test_acceleration() -> void:
	var skills := [Battle.POISON,Battle.LIGHTNING,Battle.ARROWS,Battle.SHIELD,Battle.SUMMON,Battle.SWEEP]
	var links := [
		["support.venom","support.spread"],["support.chain","support.quick"],
		["support.precision","support.recover"],["support.guard","support.rebound"],
		["support.extra_unit","support.haste"],["support.focus","support.quick"]]
	var n := 0
	for i in skills.size():
		for j in 6:
			var st := {"skills":[skills[i],skills[j] if j!=i else ""],"supports":[links[i],links[j]],
				"atk":48+i*7,"hp":650,"armor":105,"block":28,"crit":35,"speed":10,
				"cores":["K%02d" % (i+1)], "pet":[Battle.DEER,Battle.FERRET,Battle.DOG][j%3],
				"mods":[["M06","M08"],["M01","M03"],["M02","M07"]][i%3]}
			for stage in maps:
				var real := sim.start(stage,st,400+n)
				var batched := real.duplicate(true)
				n += 1
				while real.result == "":
					var batch: int = 7 + ((real.tick*373+91) % 129)
					var before: int = real.tick
					until(real,real.tick+batch,n%3)
					var consumed := sim.fast_forward(batched,n%3,batch)
					if not real.recursive_equal(batched,20) or consumed != real.tick-before:
						for key in real:
							if real[key] != batched[key]:
								print("Difference: ", key, " ", str(real[key]).left(100), " vs ", str(batched[key]).left(100))
						check(false,"fast-forward mismatch for battle %d tick %d" % [n,real.tick])
						return
				check(batched.result == real.result, "fast-forward parity")
	print("Exact fast-forward at arbitrary checkpoints: ",n," battles")
	var st := {"hp":2500,"atk":66,"crit":65,"pet":Battle.DOG,
		"skills":[Battle.ARROWS,Battle.SUMMON],
		"supports":[["support.quick","support.precision"],["support.haste"]]}
	var bench := Time.get_ticks_msec()
	var frames := 0
	for i in 90:
		var b := sim.start(maps[i%3],st,i+19)
		frames += sim.fast_forward(b,2,3600)
	print("Fast-forward: %d ticks in %d ms" % [frames,Time.get_ticks_msec()-bench])

func test_progression() -> void:
	# Use the real session only in memory. Never instantiate the save layer.
	var run = preload("res://core/session.gd").new()
	run.create(1,2,20261227)
	var p: Dictionary = run.p
	var cleared_at := []
	var trial_level := -1
	for i in 100:
		if i > 0:
			p.policy = 2
			if p.level >= 3 and p.skills[1] == "":
				check(run.set_skill(1,Battle.LIGHTNING) == "","secondary unlock")
				check(run.toggle_support(1,"support.quick") == "","lightning speed")
			if p.supports[0].is_empty():
				check(run.toggle_support(0,"support.venom") == "","poison support")
			if p.level >= 5 and p.supports[0].size() < 2:
				check(run.toggle_support(0,"support.focus") == "","concentrate poison")
				check(run.toggle_support(1,"support.overload") == "","single target")
			p.talents = [mini(6,p.level-1),clampi(p.level-7,0,6),0,clampi(p.level-13,0,6),0,0]
			check(run.points() >= 0,"legal talent budget")
			for item in p.bag.duplicate():
				var old: Dictionary = p.gear.get(item.slot,{})
				if item.rarity == 3 or (item.slot == "offhand" and item.id != "base.focus"):
					continue
				if old.is_empty() or old.ilvl < item.ilvl or (old.ilvl == item.ilvl and old.rarity < item.rarity):
					check(run.loot.equip(p,item.uid) == "","equip valid upgrade")
			var stage: int = p.cleared
			if p.level == trial_level:
				stage -= 1
			else:
				trial_level = p.level
			run.depart(stage,[],0)
		var level: int = p.level
		var previous: int = p.cleared
		while run.b.result == "":
			run.step()
		if p.cleared > previous:
			cleared_at.append(level)
			print("First clear: map=",p.stage," entry level=",level," run=",p.runs," damage=",run.b.total_damage,
				" life=",run.b.hp,"/",run.b.max_hp," int=",run.b.interrupts," wins=",p.wins," losses=",p.losses,
				" combat seconds=",p.play_ticks/20.0," gear=",p.gear.size())
			trial_level = -1
		if p.cleared == 3:
			break
	check(p.cleared == 3,"progression reaches final map")

func _init() -> void:
	maps = JSON.parse_string(FileAccess.get_file_as_string("res://content/content.v01.json")).stages
	test_damage()
	test_gear()
	test_bosses()
	test_maps()
	test_restart()
	test_acceleration()
	test_progression()
	print("combat_test: %d checks, %d failures" % [checks,failures])
	quit(int(failures > 0))
