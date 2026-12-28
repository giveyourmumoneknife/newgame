extends RefCounted
## Deterministic 20 Hz battle. All mutable state, including the random stream and
## delayed hits, belongs to the dictionary returned by start(). No Node or timer.
@warning_ignore_start("integer_division")

const POISON := "skill.poison_arrow"
const LIGHTNING := "skill.chain_lightning"
const ARROWS := "skill.rapid_shot"
const SHIELD := "skill.shield_bash"
const SUMMON := "skill.summon"
const SWEEP := "skill.sweep"
const DOG := "assist.a"
const FERRET := "assist.b"
const DEER := "assist.c"
const BATTLE_TICKS := 3600
const WAVE_RECOVERY := 12
const SHIELD_REACH := 180
const SWEEP_REACH := 240
const BASE_CD := {POISON:30, LIGHTNING:30, ARROWS:20, SHIELD:30, SUMMON:60, SWEEP:30}
const TAGS := {
	POISON:["poison","spell","projectile","area","hit"],
	LIGHTNING:["lightning","spell","hit"],
	ARROWS:["physical","attack","projectile","hit"],
	SHIELD:["physical","attack","melee","hit"],
	SUMMON:["physical","minion","melee","hit"],
	SWEEP:["physical","attack","melee","area","hit"],
	"dot":["poison","spell","dot"],
	"counter":["physical","counter","hit","area"]
}
# HP, armor, range, damage, interval, damage type, poison resistance, lightning resistance
const FOES := {
	"enemy.n1":[24,0,150,4,54,"physical",0,0],
	"enemy.n2":[28,0,1000,3,76,"poison",10,0],
	"enemy.n3":[102,75,150,8,62,"physical",0,0],
	"enemy.n4":[78,10,1000,5,68,"physical",0,0],
	"enemy.n5":[165,20,1000,8,74,"lightning",0,15],
	"enemy.n6":[210,90,150,13,70,"physical",20,0],
	"boss.b":[1520,90,1000,22,40,"physical",0,0],
	"boss.c":[4500,45,1000,30,36,"poison",10,10]
}
const REINFORCEMENTS := {"map.a":"enemy.n1","map.b":"enemy.n4","map.c":"enemy.n5"}
const SPELLS := {
	"boss.b":[["cast.b.light",30,300,30,30,"physical"],["cast.b.heavy",130,300,40,125,"physical"]],
	"boss.c":[["cast.c.light",20,260,30,55,"lightning"],["cast.c.heavy",100,260,40,240,"lightning"]]
}

func start(stage: Dictionary, stats: Dictionary, rng_seed: int) -> Dictionary:
	var s := stats.duplicate(true)
	for key in ["mods","uniques","cores","skills","supports"]:
		if not s.has(key):
			s[key] = []
	while s.skills.size() < 2:
		s.skills.append("")
	while s.supports.size() < 2:
		s.supports.append([])
	for key in ["armor","crit","block","speed","poison_res","lightning_res","melee"]:
		s[key] = int(s.get(key,0))
	s.pet = str(s.get("pet",""))
	s.tier = clampi(int(s.get("tier",0)),0,10)
	s.hp = maxi(1, int(s.get("hp",200)))
	s.atk = maxi(1, int(s.get("atk",20)))
	s.crit_multi = maxi(100,int(s.get("crit_multi",150)))
	if "K06" in s.cores:
		s.hp = maxi(1, s.hp * 85 / 100)
	if "K03" in s.cores:
		s.crit_multi += 100
	if "M05" in s.mods:
		s.lightning_res -= 20
	if "U08" in s.uniques:
		s.melee += mini(30, (s.armor / 20) * 2)
	var links := {}
	var cooldowns := [0,0]
	for slot in 2:
		var skill: String = s.skills[slot]
		if not BASE_CD.has(skill):
			continue
		var supports: Array = s.supports[slot]
		links[skill] = supports
		var speed := clampi(s.speed + (25 if "support.quick" in supports else 0), -50, 150)
		cooldowns[slot] = maxi(8,(BASE_CD[skill] * 100 + 99 + speed) / (100 + speed))
	var shield_links: Array = links.get(SHIELD,[])
	if "support.guard" in shield_links:
		s.block += 15
	var extra := int("support.extra_unit" in links.get(SUMMON,[]))
	extra += int(int(s.get("extra_unit",0)) > 0)
	var b := {
		"tick":0,"stage":stage.duplicate(true),"wave":0,"wave_tick":0,"next_wave":-1,
		"stats":s,"hp":s.hp,"max_hp":s.hp,"shield":0,"shield_until":0,
		"rng":posmod(rng_seed,2147483646)+1,"rolls":0,"result":"",
		"enemies":[],"uid":0,"action":0,"casts":{},"cast":{},"interrupt_cd":0,
		"links":links,"cooldowns":cooldowns,"cds":[0,0],"gcd":0,
		"close":SHIELD in links or SWEEP in links,"first_poison":true,
		"rebound":SHIELD in links and ("K04" in s.cores or "support.rebound" in shield_links),
		"counter_at":0,"pet_at":60 if s.pet == FERRET else 0,
		"units":0,"unit_cap":mini(5,2+extra+int("U05" in s.uniques)),
		"full_ticks":0,"summons":[],"pending":[],
		"damage":{},"total_damage":0,"hits":0,"crits":0,"kills":0,"taken":0,
		"healed":0,"absorbed":0,"blocked":0,"blocks":0,"interrupts":0,
		"overkill":0,"dodged_casts":[],"log":[],"last_hit":{}
	}
	_spawn(b)
	return b

func _spawn(b: Dictionary) -> void:
	var names: Array
	if b.wave < b.stage.waves.size():
		names = b.stage.waves[b.wave].duplicate()
		if "M06" in b.stats.mods:
			var add: String = REINFORCEMENTS[b.stage.id]
			names.append_array([add,add])
	else:
		names = [b.stage.boss]
	b.wave_max = 0
	b.wave_tick = b.tick
	b.next_wave = -1
	b.first_poison = true
	b.cast = {}
	# A wave can lose multiple enemies before its first rendered frame.
	b.formation = []
	var hp_percent := 100 + 26 * int(b.stats.get("tier",0))
	for i in names.size():
		var id: String = names[i]
		var data: Array = FOES[id]
		var mods: Array = b.stats.mods
		var boss := SPELLS.has(id)
		var life: int = data[0] * hp_percent / 100
		if "M01" in mods:
			life = life * 135 / 100
		b.wave_max += life
		var interval: int = (data[4]*4+4)/5 if "M02" in mods else data[4]
		b.uid += 1
		var distance := 160 if boss else 360 + 32*i
		b.formation.append({"id":id,"uid":b.uid,"dist":distance})
		b.enemies.append({
			"id":id,"uid":b.uid,"hp":life,"max_hp":life,"dist":distance,
			"armor":data[1]+(90 if "M03" in mods else 0),
			"range":data[2],"power":data[3],"interval":interval,"element":data[5],
			"poison_res":data[6]+(25 if "M04" in mods else 0),"lightning_res":data[7],
			"attacks":0,"next":-1,"stagger":0 if boss else (i*7)%23,"dot":{},"boss":boss
		})

# The 31-bit state stays lossless even if a snapshot is inspected through JSON.
func _roll(b: Dictionary, percent: int) -> bool:
	b.rng = (b.rng * 48271) % 2147483647
	b.rolls += 1
	return b.rng % 10000 < percent * 100

func _event(b: Dictionary, events: Array, kind: String, source: String, target: int, amount: int = 0, crit: bool = false) -> Dictionary:
	var e := {"tick":b.tick,"kind":kind,"source":source,"target":target,"amount":amount,"crit":crit}
	events.append(e)
	b.log.append(e)
	return e

func _nearer(a: Dictionary, d: Dictionary) -> bool:
	return a.dist < d.dist or (a.dist == d.dist and a.uid < d.uid)

func _advance(b: Dictionary, events: Array, policy: int, manual: bool) -> void:
	if b.next_wave == b.tick:
		b.wave += 1
		_spawn(b)
		_event(b,events,"wave",b.stage.id,-1,b.wave+1)
	if b.enemies.is_empty():
		return
	if b.enemies[0].boss:
		var boss: Dictionary = b.enemies[0]
		var local: int = b.tick-b.wave_tick
		for spec in SPELLS[boss.id]:
			if local >= spec[1] and (local-spec[1]) % spec[2] == 0:
				b.cast = {"id":spec[0],"left":spec[3],"total":spec[3],"due":b.tick+spec[3],
					"heavy":spec[3] == 40,"power":spec[4],"element":spec[5]}
				var e := _event(b,events,"cast",spec[0],-1,spec[3])
				e.due = b.cast.due
				e.uid = boss.uid
		if not b.cast.is_empty():
			b.cast.left = b.cast.due-b.tick
			if b.interrupt_cd == 0 and (manual or policy == 1 or (policy == 2 and b.cast.heavy)):
				var event := _event(b,events,"interrupt",b.cast.id,boss.uid)
				event.due = b.cast.due
				event.cancelled = true
				b.interrupts += 1
				b.dodged_casts.append({"tick":b.tick,"id":b.cast.id,"due":b.cast.due})
				b.interrupt_cd = 240
				b.cast = {}
	else:
		var swap := false
		var last: Dictionary = {}
		for enemy in b.enemies:
			if enemy.range == 150 and enemy.dist > 150:
				enemy.dist = maxi(150,enemy.dist-8)
			if not last.is_empty() and _nearer(enemy,last):
				swap = true
			last = enemy
		if swap:
			b.enemies.sort_custom(_nearer)
		# Moving the hero shortens the whole line, including the back ranks.
		if b.close and b.enemies[0].dist > SHIELD_REACH:
			var pursuit := mini(10,b.enemies[0].dist-SHIELD_REACH)
			for enemy in b.enemies:
				enemy.dist -= pursuit

func _heal(b: Dictionary, events: Array, source: String, amount: int) -> void:
	if b.hp <= 0 or b.hp >= b.max_hp:
		return
	if "M07" in b.stats.mods:
		amount = amount * 60 / 100
	amount = mini(amount,b.max_hp-b.hp)
	if amount > 0:
		b.hp += amount
		b.healed += amount
		_event(b,events,"heal",source,-1,amount)

func _mitigate(target: Dictionary, element: String, raw: int) -> int:
	if raw <= 0:
		return 0
	if element == "physical":
		return maxi(1,raw * 300 / (300 + clampi(target.armor,0,900)))
	var resist := clampi(target[element+"_res"],-50,75)
	return maxi(1,raw * (100-resist) / 100)

func _incoming(b: Dictionary, events: Array, enemy: Dictionary, source: String, raw: int, element: String) -> void:
	if b.hp <= 0:
		return
	var s: Dictionary = b.stats
	raw = (raw * (100 + 10 * int(s.get("tier",0))) + 50) / 100
	if element == "physical" and "M08" in s.mods:
		raw = raw * 130 / 100
	var power := _mitigate(s,element,raw)
	var chance: int = s.block
	if "U09" in s.uniques and b.hp*2 < b.max_hp:
		chance += 15
	var blocked := _roll(b,clampi(chance,0,65))
	if blocked:
		var reduced := maxi(1,power*40/100)
		b.blocks += 1
		b.blocked += power-reduced
		_event(b,events,"block",source,-1,power-reduced)
		power = reduced
		if b.rebound and b.tick >= b.counter_at:
			b.counter_at = b.tick+10
			b.pending.append({"due":b.tick+1,"kind":"counter","action":b.action})
	var absorbed := mini(power,b.shield)
	b.shield -= absorbed
	b.absorbed += absorbed
	var lost := mini(power-absorbed,b.hp)
	b.hp -= lost
	b.taken += lost
	var e := _event(b,events,"hurt",source,-1,lost)
	e.merge({"uid":enemy.uid,"base":raw,"element":element,"blocked":blocked,"absorbed":absorbed,
		"hp":b.hp,"interrupt_cd":b.interrupt_cd,"roll":b.rolls,"actual":power})
	b.last_hit = e

func _expire(b: Dictionary) -> void:
	if b.shield > 0 and b.tick >= b.shield_until:
		b.shield = 0
	for i in range(b.summons.size()-1,-1,-1):
		if b.summons[i].end <= b.tick:
			b.summons.remove_at(i)
	b.units = b.summons.size()
	if b.interrupt_cd > 0:
		b.interrupt_cd -= 1
	if b.gcd > 0:
		b.gcd -= 1
	for i in 2:
		if b.cds[i] > 0:
			b.cds[i] -= 1
	while not b.log.is_empty() and b.log[0].tick <= b.tick-200:
		b.log.pop_front()

# Select the skill before dealing any damage. Locked hits keep their original
# target for this tick. Subsequent arrow and sweep segments retarget on arrival.
func _choose(b: Dictionary) -> int:
	if b.gcd > 0 or b.enemies.is_empty():
		return -1
	for slot in 2:
		var id: String = b.stats.skills[slot]
		if b.cds[slot] > 0 or not BASE_CD.has(id):
			continue
		if id == SUMMON and b.units >= b.unit_cap:
			continue
		if id == SHIELD and b.enemies[0].dist > SHIELD_REACH:
			continue
		if id == SWEEP and b.enemies[0].dist > SWEEP_REACH:
			continue
		return slot
	return -1

func _cast(b: Dictionary, events: Array, slot: int) -> void:
	var skill: String = b.stats.skills[slot]
	var supports: Array = b.links[skill]
	b.action += 1
	b.casts[skill] = b.casts.get(skill,0)+1
	b.gcd = 8
	b.cds[slot] = b.cooldowns[slot]
	var action := {"action":b.action,"kind":skill,"count":b.casts[skill],"segment":0,"drain":0}
	var e := _event(b,events,"cast",skill,b.enemies[0].uid)
	e.action = b.action
	if skill == SUMMON:
		var fast := "support.haste" in supports
		b.summons.append({"end":b.tick+(150 if fast else 180),"next":b.tick+1,
			"period":15 if fast else 20,"action":b.action})
		b.units = b.summons.size()
		_event(b,events,"summon",skill,-1,b.units)
		return
	if skill == SHIELD:
		var shield := maxi(b.shield,b.stats.armor/5)
		_event(b,events,"shield",skill,-1,shield-b.shield)
		b.shield = shield
		b.shield_until = b.tick+30
	_attack(b,events,action)
	if skill == ARROWS or skill == SWEEP:
		action.segment = 1
		action.due = b.tick+(2 if skill == ARROWS else 5)
		b.pending.append(action)

func _attack(b: Dictionary, events: Array, action: Dictionary) -> void:
	if b.enemies.is_empty():
		return
	var skill: String = action.kind
	var s: Dictionary = b.stats
	var primary: Dictionary = b.enemies[0]
	var links: Array = b.links.get(skill,[])
	var focus := "support.focus" in links
	var attack: int = s.atk
	match skill:
		POISON:
			var count := 0
			for enemy in b.enemies:
				if enemy.dist-primary.dist > (90 if focus else 180) or count == 5:
					break
				_deal(b,events,action,enemy,attack*160/100)
				count += 1
			b.first_poison = false
		LIGHTNING:
			var count := 4+2*int("support.chain" in links)-int("support.overload" in links)+int("K02" in s.cores)
			count += 2*int(int(s.get("extra_chain",0)) > 0)
			count = clampi(count,1,2 if "U02" in s.uniques else 9)
			var raw := attack*150/100
			var keep := 95 if "K02" in s.cores else 80
			# Distances are sorted, so the nearest unvisited target is next.
			for i in mini(count,b.enemies.size()):
				action.segment = i
				_deal(b,events,action,b.enemies[i],raw)
				raw = raw*keep/100
		ARROWS:
			_deal(b,events,action,primary,attack*60/100)
		SHIELD:
			_deal(b,events,action,primary,attack*160/100)
		SWEEP:
			for i in mini(8,b.enemies.size()):
				var enemy: Dictionary = b.enemies[i]
				if enemy.dist > SWEEP_REACH or (focus and enemy.dist-primary.dist > 120):
					break
				_deal(b,events,action,enemy,attack*35/100)
		"counter":
			for i in mini(3,b.enemies.size()):
				if b.enemies[i].dist > SHIELD_REACH:
					break
				_deal(b,events,action,b.enemies[i],(attack*80+s.armor*30)/100)
		DOG:
			_direct(b,events,action,primary,attack*45/100,"physical")
		FERRET:
			for i in mini(2,b.enemies.size()):
				_direct(b,events,action,b.enemies[i],attack*35/100,"poison")

# Outgoing damage is calculated in integer percentages. Conditional increases
# are additive, then independent support and core factors apply in ID order.
func _bonus(b: Dictionary, skill: String, source: String, action: Dictionary) -> int:
	var s: Dictionary = b.stats
	var unique: Array = s.uniques
	var amount: int = s.get(skill,0)
	for tag in TAGS[source]:
		amount += s.get(tag,0)
	match source:
		POISON:
			if "U01" in unique:
				amount -= 15
			if "U07" in unique and b.first_poison:
				amount += 50
		"dot":
			if "U01" in unique:
				amount += 65
		LIGHTNING:
			if "U02" in unique and b.enemies.size() == 1 and action.segment == 0:
				amount += 45
			if "U10" in unique:
				amount += -10 if action.segment == 0 else 40
		ARROWS:
			if "U03" in unique:
				amount += 60 if action.count % 3 == 0 else -10
		SHIELD:
			if "U04" in unique:
				amount -= 20
		"counter":
			if "U04" in unique:
				amount += 35
		SUMMON:
			if "U05" in unique:
				amount -= 15
		SWEEP:
			if "U06" in unique:
				amount += 80 if action.segment == 3 else -10
	return maxi(0,100+amount)

func _outgoing(b: Dictionary, skill: String, source: String, action: Dictionary, base: int, crit: bool) -> int:
	var s: Dictionary = b.stats
	var cores: Array = s.cores
	var links: Array = b.links.get(skill,[])
	var v := base*_bonus(b,skill,source,action)/100
	if "support.chain" in links:
		v = v*90/100
	if "support.extra_unit" in links:
		v = v*90/100
	if "support.focus" in links and source == skill:
		v = v*135/100
	if "support.guard" in links and source == SHIELD:
		v = v*80/100
	if "support.overload" in links and action.segment == 0:
		v = v*140/100
	if "support.quick" in links:
		v = v*90/100
	if "K01" in cores:
		if source == POISON:
			v = v*70/100
		elif source == "dot":
			v = v*180/100
	if source == LIGHTNING and action.segment == 0 and "K02" in cores:
		v = v*80/100
	if source == ARROWS and not crit and "K03" in cores:
		v = v*80/100
	var active := source == skill and source != SUMMON
	if "K04" in cores:
		if source == "counter":
			v = v*150/100
		elif active:
			v = v*75/100
	if "K05" in cores:
		if source == SUMMON:
			v = v*150/100
		elif active:
			v = v*50/100
	if "K06" in cores and "melee" in TAGS[source] and b.hp*2 < b.max_hp:
		v = v*150/100
	if crit:
		v = v*s.crit_multi/100
	return v

func _deal(b: Dictionary, events: Array, action: Dictionary, target: Dictionary, base: int) -> void:
	if target.hp <= 0:
		return
	var source: String = action.kind
	var skill: String = SHIELD if source == "counter" else source
	var links: Array = b.links.get(skill,[])
	var chance: int = b.stats.crit + (15 if "support.precision" in links else 0)
	var crit := source != "counter" and _roll(b,clampi(chance,0,90))
	var raw := _outgoing(b,skill,source,action,base,crit)
	var element: String = TAGS[source][0]
	var lost := _direct(b,events,action,target,raw,element,crit,base)
	if source == "counter" or source == SUMMON:
		return
	if crit and b.stats.pet == DOG and b.tick >= b.pet_at:
		b.pet_at = b.tick+40
		b.pending.append({"due":b.tick+1,"kind":DOG,"action":action.action})
	if "support.recover" in links:
		var limit: int = b.max_hp*3/100
		var old := mini(limit,action.drain*5/100)
		action.drain += lost
		_heal(b,events,skill,mini(limit,action.drain*5/100)-old)
	if source == POISON and "support.venom" in links and target.hp > 0:
		var tick_base := base*30/100
		var power := _outgoing(b,skill,"dot",action,tick_base,false)
		var dot: Dictionary = target.dot
		target.dot = {"kind":"dot","action":action.action,"next":dot.get("next",b.tick+20),
			"end":b.tick+60,"power":maxi(dot.get("power",0),power),"spread":"support.spread" in links}

func _direct(b: Dictionary, events: Array, action: Dictionary, target: Dictionary, raw: int, element: String, crit: bool = false, base: int = -1) -> int:
	if target.hp <= 0:
		return 0
	var source: String = action.kind
	if source == SUMMON:
		source = "minion"
	var amount := _mitigate(target,element,raw)
	var lost := mini(target.hp,amount)
	target.hp -= lost
	b.overkill += amount-lost
	b.hits += 1
	b.crits += int(crit)
	b.total_damage += lost
	b.damage[source] = b.damage.get(source,0)+lost
	var e := _event(b,events,"hit",source,target.uid,lost,crit)
	e.merge({"hp":target.hp,"action":action.get("action",0),"segment":action.get("segment",0),
		"roll":b.rolls,"base":raw if base == -1 else base,"raw":raw,"element":element})
	return lost

func _dots(b: Dictionary, events: Array) -> void:
	for enemy in b.enemies:
		if enemy.dot.is_empty():
			continue
		var dot: Dictionary = enemy.dot
		if dot.next == b.tick:
			_direct(b,events,dot,enemy,dot.power,"poison")
			dot.next += 20
		if dot.end <= b.tick:
			enemy.dot = {}

func _delayed(b: Dictionary, events: Array) -> void:
	if b.pending.is_empty():
		return
	var rest: Array = []
	var pending: Array = b.pending
	b.pending = []
	for action in pending:
		if action.due > b.tick:
			rest.append(action)
			continue
		_attack(b,events,action)
		if action.kind == ARROWS or action.kind == SWEEP:
			action.segment += 1
			var shots: bool = action.kind == ARROWS
			var segments := 4 if not shots or int(b.stats.get("extra_arrow",0)) > 0 else 3
			if action.segment < segments:
				action.due = b.tick+(2 if shots else 5)
				rest.append(action)
	rest.append_array(b.pending)
	b.pending = rest

func _assist(b: Dictionary, events: Array) -> void:
	if b.stats.pet == DEER:
		if b.hp*2 <= b.max_hp and b.tick >= b.pet_at:
			_heal(b,events,DEER,b.max_hp*8/100)
			b.pet_at = b.tick+160
		if b.tick > 0 and b.tick % 20 == 0:
			_heal(b,events,DEER,b.max_hp/100)
	if b.enemies.is_empty():
		return
	if b.stats.pet == FERRET and b.tick >= b.pet_at:
		_attack(b,events,{"kind":FERRET})
		b.pet_at = b.tick+60
	for unit in b.summons:
		if unit.next <= b.tick:
			_deal(b,events,{"kind":SUMMON,"action":unit.action},b.enemies[0],b.stats.atk*65/100)
			unit.next = b.tick+unit.period

func _enemy_turn(b: Dictionary, events: Array) -> void:
	# Units killed during this tick already locked their actions at its start.
	for enemy in b.enemies:
		if enemy.dist > enemy.range:
			continue
		if enemy.next == -1:
			enemy.next = b.tick+enemy.interval+int(enemy.get("stagger",0))
		if enemy.next <= b.tick:
			enemy.attacks += 1
			enemy.next = b.tick+enemy.interval
			var raw: int = enemy.power
			var element: String = enemy.element
			if enemy.attacks % 3 == 0:
				if enemy.id == "enemy.n4":
					raw = 9
				elif enemy.id == "enemy.n6":
					element = "poison"
			_incoming(b,events,enemy,enemy.id,raw,element)
		if enemy.boss and not b.cast.is_empty() and b.cast.due == b.tick:
			_incoming(b,events,enemy,b.cast.id,b.cast.power,b.cast.element)
			b.cast = {}

func _spread(b: Dictionary, dead: Dictionary) -> void:
	if dead.dot.is_empty() or not dead.dot.spread or dead.dot.next > dead.dot.end:
		return
	var closest := 201
	var pick: Dictionary = {}
	for enemy in b.enemies:
		if enemy.hp <= 0 or not enemy.dot.is_empty():
			continue
		var distance := absi(enemy.dist-dead.dist)
		if distance < closest or (distance == closest and not pick.is_empty() and enemy.uid < pick.uid):
			pick = enemy
			closest = distance
	if not pick.is_empty():
		pick.dot = dead.dot.duplicate()
		pick.dot.spread = false

func _finish_tick(b: Dictionary, events: Array) -> void:
	for i in range(b.enemies.size()-1,-1,-1):
		var enemy: Dictionary = b.enemies[i]
		if enemy.hp <= 0:
			_spread(b,enemy)
			b.enemies.remove_at(i)
			b.kills += 1
	if b.units == b.unit_cap:
		b.full_ticks += 1
	if b.hp <= 0:
		b.result = "loss"
	elif b.enemies.is_empty() and b.next_wave == -1:
		var count: int = b.stage.waves.size()+int(b.stage.get("boss") != null and b.stage.boss != "")
		if b.wave+1 >= count:
			b.result = "win"
		else:
			_heal(b,events,"wave",b.max_hp*WAVE_RECOVERY/100)
			b.next_wave = b.tick+21
	b.tick += 1
	if b.result == "" and b.tick >= BATTLE_TICKS:
		b.result = "timeout"
	if b.result != "":
		b.cast = {}
		b.pending.clear()

func step(b: Dictionary, policy: int, manual: bool = false, silent: bool = false) -> Array:
	if b.result != "":
		return []
	var events: Array = []
	_expire(b)
	_advance(b,events,policy,manual)
	var slot := _choose(b)
	_dots(b,events)
	_delayed(b,events)
	if slot != -1:
		_cast(b,events,slot)
	_assist(b,events)
	_enemy_turn(b,events)
	_finish_tick(b,events)
	return [] if silent else events

## Consume up to max_ticks of a battle without rendering. Advance in bulk
## only until the next possibly observable action. No time or reward estimate.
func fast_forward(b: Dictionary, policy: int, max_ticks: int) -> int:
	var begin: int = b.tick
	var limit := mini(BATTLE_TICKS,begin+maxi(0,max_ticks))
	while b.tick < limit and b.result == "":
		var n := _quiet_frames(b,policy,mini(limit,BATTLE_TICKS-1))
		if n > 0:
			_skip_quiet(b,n)
		if b.tick < limit:
			step(b,policy,false,true)
	return b.tick-begin

func _quiet_frames(b: Dictionary, policy: int, deadline: int) -> int:
	var t: int = b.tick
	var active: bool = not b.enemies.is_empty()
	if deadline <= t:
		return 0
	if b.shield > 0:
		deadline = mini(deadline,b.shield_until)
	if active:
		# While pursuing a distant target, step normally to preserve tie breaks.
		if b.close and b.enemies[0].dist > SHIELD_REACH:
			return 0
		for i in 2:
			var id: String = b.stats.skills[i]
			if id == "" or (id == SUMMON and b.units == b.unit_cap):
				continue
			deadline = mini(deadline,t+maxi(b.gcd,b.cds[i])-1)
		for enemy in b.enemies:
			if enemy.next < 0:
				if enemy.dist <= enemy.range:
					return 0
				deadline = mini(deadline,t+(enemy.dist-151)/8)
			else:
				deadline = mini(deadline,enemy.next)
			if not enemy.dot.is_empty():
				deadline = mini(deadline,mini(enemy.dot.next,enemy.dot.end))
			if enemy.boss:
				var local: int = t-b.wave_tick
				for spell in SPELLS[enemy.id]:
					deadline = mini(deadline,t+posmod(spell[1]-local,spell[2]))
				if not b.cast.is_empty():
					deadline = mini(deadline,b.cast.due)
					if policy == 1 or (policy == 2 and b.cast.heavy):
						deadline = mini(deadline,t+b.interrupt_cd-1)
	else:
		deadline = mini(deadline,b.next_wave)
	if deadline <= t:
		return 0
	for action in b.pending:
		deadline = mini(deadline,action.due)
	for unit in b.summons:
		deadline = mini(deadline,unit.end)
		if active:
			deadline = mini(deadline,unit.next)
	if b.stats.pet == FERRET and active:
		deadline = mini(deadline,b.pet_at)
	if b.stats.pet == DEER and b.hp < b.max_hp:
		if b.hp*2 <= b.max_hp:
			deadline = mini(deadline,b.pet_at)
		deadline = mini(deadline,t+posmod(-t,20))
	return maxi(0,deadline-t)

func _skip_quiet(b: Dictionary, n: int) -> void:
	b.tick += n
	b.gcd = maxi(0,b.gcd-n)
	b.interrupt_cd = maxi(0,b.interrupt_cd-n)
	for i in 2:
		b.cds[i] = maxi(0,b.cds[i]-n)
	if b.units == b.unit_cap:
		b.full_ticks += n
	if not b.cast.is_empty():
		b.cast.left = b.cast.due-b.tick+1
	var moved := false
	for enemy in b.enemies:
		if enemy.range == 150 and enemy.dist > 150:
			enemy.dist -= n*8
			moved = true
	if moved and b.enemies.size() > 1:
		b.enemies.sort_custom(_nearer)
	while not b.log.is_empty() and b.log[0].tick < b.tick-200:
		b.log.pop_front()
