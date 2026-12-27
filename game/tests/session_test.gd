extends SceneTree
## Standalone regression of Session + SaveStore. Never use a default save prefix.
const Session := preload("res://core/session.gd")
const Storage := preload("res://core/save_store.gd")
var checks := 0
var errors := 0
var test_prefix := ""

func check(ok: bool, description: String) -> void:
	checks += 1
	if not ok:
		errors += 1
		push_error(description)

func _init() -> void:
	quit(1)
	var folder := ProjectSettings.globalize_path("user://session_test_%d_%d" % [OS.get_process_id(), Time.get_ticks_usec()])
	if DirAccess.make_dir_absolute(folder) != OK:
		push_error("Cannot create isolated save fixture")
		return
	test_prefix = folder.path_join("sandbox")
	check(test_start(), "start scenario finished")
	check(test_skills(), "skill scenario finished")
	check(test_equipment(), "equipment scenario finished")
	check(test_parity(), "online/offline parity scenario finished")
	check(test_route(), "route scenario finished")
	check(test_fast_sim(), "fast simulation scenario finished")
	check(test_new_combinations(), "starter matrix finished")
	check(test_filter_snapshot(), "filter snapshot scenario finished")
	check(test_catch_up(), "fast-forward session scenario finished")
	for slot in [".a.dat", ".b.dat", ".a.dat.tmp", ".b.dat.tmp"]:
		var path: String = test_prefix + slot
		if FileAccess.file_exists(path):
			DirAccess.remove_absolute(path)
	check(DirAccess.remove_absolute(folder) == OK, "test fixture cleanup")
	print("session_test: %d checks, %d failures" % [checks, errors])
	quit(1 if errors > 0 else 0)

func run_to_result(s: Session, silent := false) -> bool:
	for i in range(3601):
		if s.b.result != "":
			return true
		if s.p.paused:
			break
		s.step(silent)
	return false

func advance(s: Session, count: int, silent := false) -> void:
	for i in range(count):
		s.step(silent)

func persist(s: Session, timestamp: int) -> Session:
	var store := Storage.new()
	store.prefix = test_prefix
	check(store.write({"p":s.p, "b":s.b, "unix_ms":timestamp}), "write session")
	var reader := Storage.new()
	reader.prefix = test_prefix
	var saved := reader.read()
	var copy := Session.new()
	if not saved.is_empty():
		check(saved.unix_ms == timestamp and reader.message == "", "wrong save generation")
		copy.p = saved.p
		copy.b = saved.b
		check(copy.p.recursive_equal(s.p, 50) and copy.b.recursive_equal(s.b, 50), "save round trip")
	return copy

func test_start() -> bool:
	var s := Session.new()
	check(not s.can_catch_up(), "empty session cannot catch up")
	s.create(1, 1, 991)
	check(s.p.level == 1 and s.p.xp == 0 and s.points() == 0, "new progression")
	check(s.p.gear.blade.id == "base.blade" and s.b.stats.atk == 24, "equipped starter")
	check(s.p.runs == 1 and s.b.tick == 0 and s.p.stage == 0, "initial battle starts")
	check(not s.can_catch_up(), "offline is opt-in")
	s.p.offline = true
	check(not s.can_catch_up(), "unverified map cannot be repeated offline")
	s.depart(1, [], 1)
	check(s.p.runs == 1 and s.p.stage == 0, "locked map")
	check(s.set_skill(0,"skill.summon") != "", "locked skill")
	check(s.toggle_support(0, "support.venom") != "", "locked support")
	check(run_to_result(s) and s.b.result == "win", "first win")
	check(s.p.tutorial and s.first_clear and s.p.paused and s.p.rest == 40, "first-clear pause")
	check(s.p.gold == 20 and s.total_xp() == 16 and s.p.bag.size() == 1, "first rewards")
	check(s.p.cleared == 1 and s.p.wins == [1,0,0], "first map unlocked")
	var restored := persist(s, 1000)
	check(not restored.can_catch_up(), "paused save cannot accrue progress")
	advance(restored, 100, true)
	check(restored.p == s.p and restored.b == s.b, "paused frames changed state")
	restored.resume()
	check(restored.can_catch_up() and not restored.p.tutorial, "offline enabled after resume")
	advance(restored, 39)
	check(restored.p.rest == 1 and restored.p.runs == 1, "rest boundary")
	restored.step()
	check(restored.p.runs == 2 and restored.b.tick == 0, "automatic repeat")
	check(run_to_result(restored) and restored.b.result == "win", "second win")
	check(not restored.p.paused and not restored.p.tutorial, "no second tutorial")
	check(restored.p.level == 2 and restored.p.xp == 0 and restored.points() == 1, "level boundary")
	check(restored.p.gold == 40 and restored.p.found == 2 and restored.p.history.size() == 2, "no duplicate rewards")
	restored.add_xp(99999)
	check(restored.p.level == 20 and restored.p.xp == 0 and restored.total_xp() == 2660, "XP cap")
	return true

func test_skills() -> bool:
	var s := Session.new()
	s.create(1, 0, 1357)
	check(run_to_result(s) and s.p.paused, "first clear to unlock skills")
	check(s.toggle_support(0,"support.guard") != "", "wrong skill rejected")
	check(s.toggle_support(0,"support.venom") == "", "venom unlocked")
	check(s.toggle_support(0,"support.quick") != "", "only one support before level 5")
	check(s.set_skill(1,"skill.chain_lightning") != "", "second slot level gate")
	s.add_xp(60)
	check(s.p.level == 3 and s.set_skill(1,"skill.poison_arrow") != "", "duplicate skill rejected")
	check(s.set_skill(1,"skill.chain_lightning") == "", "second slot level 3")
	check(s.toggle_support(1,"support.chain") == "", "chain enabled")
	check(s.toggle_support(0,"support.spread") != "", "spread level gate")
	s.add_xp(124)
	check(s.p.level == 5 and s.toggle_support(0,"support.spread") == "", "dual link")
	check(s.toggle_support(0,"support.quick") != "", "third support rejected")
	check(s.toggle_support(0,"support.venom") == "" and s.p.supports[0] == [], "dependency cascade")
	check(s.toggle_support(0,"support.spread") != "", "spread needs venom")
	check(s.set_skill(0,"skill.chain_lightning") == "", "swap occupied slots")
	check(s.p.supports == [["support.chain"],[]], "supports stay with skill")
	check(s.set_skill(0,"skill.summon") == "" and s.p.supports[0].is_empty(), "new skill clears links")
	check(s.toggle_support(0,"support.extra_unit") == "" and s.toggle_support(0,"support.haste") == "", "summon links")
	check(s.set_skill(1,"skill.poison_arrow") == "" and s.p.skills[1] == "", "remove secondary")
	check(s.set_skill(0,"skill.summon") != "" and s.p.skills[0] != "", "cannot remove primary")
	return true

func test_equipment() -> bool:
	var s := Session.new()
	s.create(0, 2, 101)
	advance(s, 10)
	var saved_stats: Dictionary = s.b.stats.duplicate(true)
	var uid: int = s.p.next_uid
	s.p.next_uid += 1
	s.p.bag.append(s.loot._new_item("base.blade",uid,20,0))
	check(s.loot.equip(s.p,uid).is_empty(), "equip in battle")
	s.changed()
	check(s.b.stats == saved_stats and s.b.revision != s.p.revision, "current snapshot changed")
	check(s.loot.stats(s.p).atk == 35 and s.b.stats.atk == 24, "preview differs by 11 ATK")
	var r := persist(s, 1500)
	check(run_to_result(r) and r.p.paused, "win after restoring mid-battle")
	r.resume()
	advance(r, 40)
	check(r.b.stats.atk == 35 and r.b.revision == r.p.revision, "new weapon active next battle")
	check(r.p.bag[0].uid == 1 and r.p.gear.blade.uid == uid, "equipment ownership after swap")
	return true

func test_parity() -> bool:
	var live := Session.new()
	live.create(1,1,424242)
	check(run_to_result(live), "parity fixture first win")
	live.add_xp(2644)
	live.p.cleared = 3
	live.p.offline = true
	live.p.policy = 2
	live.p.filter = 2
	live.p.talents = [7,0,0,0,7,0]
	live.p.skills = ["skill.poison_arrow","skill.summon"]
	live.p.supports = [["support.venom","support.spread"],["support.extra_unit","support.quick"]]
	live.depart(1,["M06"],1,3)
	advance(live, 47)
	var away := persist(live, 10000)
	check(away.can_catch_up(), "cleared active map should qualify for offline")
	var compared := 0
	while not live.p.paused and compared < 12000:
		live.step(false)
		away.step(true)
		compared += 1
		if not live.p.recursive_equal(away.p, 50) or not live.b.recursive_equal(away.b, 50):
			check(false, "online / silent difference at frame %d" % compared)
			break
		if compared == 137:
			away = persist(away, 16850)
	check(compared > 180 and live.p.paused and away.p.paused, "three runs end after rest")
	check(away.p.tries == 0 and away.p.wins[1] == 3 and away.p.runs == 4, "attempts and wins")
	check(away.p.gold == 170 and away.p.earned_gold == 170 and away.p.found == 7, "25% gold and loot")
	check(not away.can_catch_up() and away.p.history.size() == 4, "no extra run")
	print("Compared every frame of %d online and offline ticks" % compared)
	return true

func test_route() -> bool:
	var s := Session.new()
	s.create(2,0,88)
	s.p.cleared = 3
	s.p.offline = true
	s.depart(2,["M05","M07"],1)
	for attempt in range(4):
		check(run_to_result(s,true) and s.b.result == "loss", "underleveled defeat %d" % attempt)
		check(s.p.rest == 100, "defeat downtime")
		advance(s,100,true)
		if attempt == 2:
			check(s.p.stage == 2 and s.p.safe and s.p.mods == [], "remove modifiers first")
	check(s.p.paused and s.p.losses == [0,0,4], "safe run fails and stops")
	check(s.p.gold == 0 and s.p.xp == 0 and s.p.bag.is_empty(), "loss granted a reward")
	s.depart(2,[],1)
	for attempt in range(3):
		check(run_to_result(s,true), "clear no-mod attempt")
		advance(s,100,true)
	check(s.p.stage == 1 and s.p.safe and not s.p.paused, "retreat to lower map")
	s.p.cleared = 1
	s.depart(0,[],2)
	check(run_to_result(s,true) and s.b.result == "win", "progression mode success")
	advance(s,40,true)
	check(s.p.stage == 0 and not s.p.paused, "offline refuses unverified next map")
	return true

func test_fast_sim() -> bool:
	# Three pre-approved scenarios compare fast-forward checkpoints to exact silent stepping.
	var setups := [
		[1,1,["skill.poison_arrow","skill.chain_lightning"],[["support.venom","support.spread"],["support.chain","support.quick"]]],
		[2,0,["skill.rapid_shot","skill.sweep"],[["support.quick","support.precision"],["support.focus","support.recover"]]],
		[0,2,["skill.shield_bash","skill.summon"],[["support.guard","support.rebound"],["support.extra_unit","support.haste"]]],
	]
	for config in setups:
		var session := Session.new()
		session.create(config[0], config[1], 9191)
		session.p.cleared = 3
		session.add_xp(2660)
		session.p.skills = config[2]
		session.p.supports = config[3]
		for stage in range(3):
			session.depart(stage,["M06"],1)
			var precise: Dictionary = session.b.duplicate(true)
			var fast: Dictionary = session.b.duplicate(true)
			for chunk in [1,13,39,110,201,399,605,1850,3600]:
				var actual: int = session.sim.fast_forward(fast,2,chunk)
				for i in range(chunk):
					if not precise.result.is_empty():
						break
					session.sim.step(precise,2,false,true)
				if precise != fast or actual < 0 or actual > chunk:
					var diff := []
					for key in precise:
						if precise[key] != fast.get(key):
							diff.append(key)
					check(false, "fast simulation diverged stage %d preset %d tick %d: %s" % [stage,config[0],precise.tick,str(diff)])
					break
				if precise.result != "":
					break
			check(precise.result != "" and fast.result == precise.result, "full fast-forward battle result")
	return true

func test_new_combinations() -> bool:
	# New profiles use the public Session entry point including unlock and grant logic.
	var s := Session.new()
	var played := 0
	for preset in 3:
		for pet in 3:
			for initial_seed in range(1,31):
				s.create(preset,pet,initial_seed)
				if not run_to_result(s) or s.b.result != "win" or not s.p.paused:
					check(false,"starter loss: preset %d pet %d seed %d" % [preset,pet,initial_seed])
					return false
				played += 1
	check(played == 270, "incomplete starter matrix")
	return true

func test_filter_snapshot() -> bool:
	var s := Session.new()
	s.create(1,1,311)
	# A previously seen base is eligible for dismantling. An edit mid-battle
	# must not change the already agreed first reward.
	for key in s.loot.BASES:
		s.p.seen[key] = true
	s.p.filter = 3
	s.changed()
	check(run_to_result(s) and s.p.bag.size() == 1 and s.p.dust == 0, "first battle used changed filter")
	check(s.p.filter == 3, "future filter discarded")
	s.resume()
	advance(s,40)
	check(s.b.filter == 3, "next battle still uses previous filter")
	check(run_to_result(s) and s.p.bag.size() == 1 and s.p.dust > 0, "new filter not applied")
	check(s.p.drops[0][4] and not s.p.drops[1][4], "salvage flag differs in report")
	return true

func test_catch_up() -> bool:
	var precise := Session.new()
	precise.create(1, 1, 7665)
	precise.p.offline = true
	check(precise.catch_up(9000) == 0, "unverified map fast-forward")
	check(run_to_result(precise,true), "offline fixture first win")
	check(precise.catch_up(9000) == 0 and precise.p.rest == 40, "tutorial fast-forward")
	precise.resume()
	precise.p.offline = false
	check(precise.catch_up(9000) == 0, "disabled fast-forward")
	precise.p.offline = true
	precise.p.tries = 13
	var fast := persist(precise, 25000)
	check(fast.catch_up(0) == 0, "zero-tick catch-up")
	var sum := 0
	for request in [39,1,17,721,300,1000,4000,20000]:
		var used := fast.catch_up(request)
		var exact := 0
		for i in range(request):
			if not precise.can_catch_up():
				break
			precise.step(true)
			exact += 1
		sum += exact
		check(used == exact, "consumed %d/%d ticks instead of %d" % [used,request,exact])
		check(fast.p.recursive_equal(precise.p,50), "catch-up progression, rewards or report drift")
		check(fast.b.recursive_equal(precise.b,50), "catch-up battle drift after %d ticks" % sum)
		if request == 721:
			fast = persist(fast, 25000 + sum * 50)
		if not precise.can_catch_up():
			break
	check(fast.p.paused and fast.p.wins == [13,0,0] and fast.p.gold == 260, "attempt stop or payout")
	check(fast.catch_up(4000) == 0 and fast.p.found == 13, "fast-forward after stop")
	print("Compared %d catch-up ticks through a mid-run save and restore" % sum)
	return true
