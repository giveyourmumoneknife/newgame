extends RefCounted
## Everything below this boundary is independent of the scene tree and wall clock.
const MAPS = ["map.a","map.b","map.c"]
const SKILLS = ["skill.shield_bash","skill.poison_arrow","skill.rapid_shot","skill.chain_lightning","skill.summon","skill.sweep"]
const PETS = ["assist.a","assist.b","assist.c"]
const PRESETS = ["防御","术法","速攻"]
const SUPPORTS = [
	"support.guard","support.venom","support.quick","support.chain",
	"support.rebound","support.precision","support.extra_unit","support.focus",
	"support.spread","support.overload","support.haste","support.recover"
]
const VALID = [[0],[1],[0,1,2,3,4,5],[3],[0],[0,2,5],[4],[1,5],[1],[3],[4],[0,2,5]]
const EXTRA_NAMES = {"counter":"反击","dot":"中毒","minion":"召唤单位","wave":"波间休整","":"空位"}
const LEVEL_CAP = 35
var economy = preload("res://core/economy.gd").new()
var forge = preload("res://core/forge.gd").new(economy.list)
var loot = preload("res://core/loot.gd").new()
var sim = preload("res://core/combat.gd").new()
var p := {}
var b := {}
var manual := false
var dirty := false
var first_clear := false
var note := ""

func title(id) -> String:
	if id == null:
		return "无"
	return loot.entries[id].name if loot.entries.has(id) else EXTRA_NAMES.get(id, str(id))

func create(preset: int, pet: int, run_seed: int) -> void:
	p = {
		"preset":preset, "level":1, "xp":0, "gold":0, "plans":[{}, {}, {}],
		"profile_id":str(run_seed),
		"gear":{}, "bag":[], "pending":[], "next_uid":1, "seen":{}, "filter":0,
		"loot_seed":run_seed & 0xffffffff, "combat_seed":run_seed & 0x7fffffff,
		"skills":[SKILLS[preset],""], "supports":[[],[]], "talents":[0,0,0,0,0,0],
		"pet":PETS[pet], "pets":[PETS[pet]], "mods":[], "stage":0, "cleared":0,
		"paused":false, "offline":false, "mode":1, "policy":1, "speed":1, "volume":true,
		"reduced":false, "wins":[0,0,0], "losses":[0,0,0], "streak":0, "safe":false,
		"rest":0, "stop":false, "history":[], "drops":[], "revision":1, "tutorial":false,
		"tries":-1, "runs":0, "play_ticks":0, "earned_xp":0, "earned_gold":0, "found":0
	}
	economy.initialize(p)
	loot.starter(p)
	start()
	first_clear = false

func upgrade(old_p:Dictionary,old_b:Dictionary) -> void:
	p=old_p
	economy.migrate(p)
	p.paused=true
	p.stop=false
	p.rest=0
	if old_b.get("result","")=="":
		p.runs=maxi(0,p.runs-1)
	start()

func threshold(level:int) -> int:
	return 20+12*level+maxi(0,level-5)*maxi(0,level-5)*3

func add_xp(xp: int) -> void:
	p.xp+=xp
	while p.level<LEVEL_CAP and p.xp>=threshold(p.level):
		p.xp-=threshold(p.level)
		p.level+=1
	if p.level>=LEVEL_CAP:p.xp=0

func points() -> int:
	return p.level-1-loot.tree.count(p)

func store_build(index:int) -> void:
	if not p.has("plans"):p.plans=[{}, {}, {}]
	p.plans[index]={"skills":p.skills.duplicate(),"supports":p.supports.duplicate(true),
		"pet":p.pet,"talents":p.talents.duplicate(),"mask":p.get("talent_mask",0)}
	dirty=true

func recall_build(index:int) -> void:
	if not p.has("plans") or p.plans[index].is_empty():return
	var plan=p.plans[index]
	p.skills=plan.skills.duplicate()
	p.supports=plan.supports.duplicate(true)
	p.pet=plan.pet
	loot.tree.commit(p,plan.mask)
	changed()

func enable_support(id: String, skill: String) -> bool:
	var idx = SUPPORTS.find(id)
	return p.cleared > 0 and idx >= 0 and SKILLS.find(skill) in VALID[idx] and (idx < 4 or (idx < 8 and p.level >= 3) or p.level >= 5)

func set_skill(slot: int, skill: String) -> String:
	if not skill in SKILLS or slot not in [0,1]:
		return "请选择技能"
	if slot == 1 and p.level < 3:
		return "3 级解锁副槽"
	if p.cleared == 0:
		return "首次通关东海龙宫解锁"
	if p.skills[slot] == skill:
		if slot == 0:
			return "主槽必须保留技能"
		p.skills[slot] = ""
		p.supports[slot] = []
	elif p.skills[1-slot] == skill:
		if p.skills[0] == "" or p.skills[1] == "":
			return "两槽不能使用相同技能"
		p.skills.reverse()
		p.supports.reverse()
	else:
		p.skills[slot] = skill
		p.supports[slot] = []
	changed()
	return ""

func toggle_support(slot: int, id: String) -> String:
	var links: Array = p.supports[slot]
	if not enable_support(id,p.skills[slot]):
		return "未解锁或与当前主动不兼容"
	if id in links:
		links.erase(id)
		if id == "support.venom":
			links.erase("support.spread")
	else:
		if id == "support.spread" and "support.venom" not in links:
			return "布雾需要先装备瘟毒"
		if links.size() >= (2 if p.level >= 5 else 1):
			return "请先点击已装备的辅助将它卸下"
		links.append(id)
	changed()
	return ""

func changed() -> void:
	p.streak = 0
	p.safe = false
	p.revision += 1
	dirty = true

func start() -> void:
	manual = false
	p.rest = 0
	p.combat_seed = (int(p.combat_seed) * 48271 + 83) % 2147483647
	var stats=loot.stats(p)
	stats.tier=p.tier
	var map_bill=economy.annotate_map(p,stats,p.combat_seed)
	b=sim.start(loot.stages[MAPS[p.stage]],stats,p.combat_seed)
	b.bill=map_bill
	b.keep=p.keep.duplicate()
	b.auto_stop=p.auto_stop
	if not map_bill.reason.is_empty():note=map_bill.reason
	b.revision = p.revision
	b.filter = p.filter
	p.runs += 1
	dirty = true

func depart(stage: int, mods: Array, mode: int, attempts: int = -1, tier:int=0, recipe:int=0, uses:int=0, gold_floor:int=0, unit_floor:int=0) -> void:
	if stage < 0 or stage > mini(p.cleared,2):
		return
	p.tier=clampi(tier,0,economy.tier_cap(p,stage))
	p.recipe=clampi(recipe,0,2) if stage<p.cleared else 0
	p.recipe_uses=maxi(0,uses)
	p.reserve_gold=maxi(0,gold_floor)
	p.reserve_units=maxi(0,unit_floor)
	p.stage = stage
	p.mods = mods.duplicate()
	p.mode = mode
	p.stop = false
	p.tries = 1 if mode == 0 else attempts
	p.paused = false
	p.tutorial = false
	changed()
	start()

func step(silent: bool=false) -> Array:
	if p.paused:
		return []
	p.play_ticks += 1
	if p.rest > 0:
		p.rest -= 1
		if p.rest == 0:
			_next(silent)
		return []
	var events = sim.step(b,2 if silent and p.policy == 0 else p.policy,manual,silent)
	manual = false
	if b.result != "":
		_settle(silent)
	return events

func _settle(silent: bool) -> void:
	var idx: int = p.stage
	var id: String = MAPS[idx]
	var won: bool = b.result == "win"
	var xp := 0
	var gold := 0
	var items := []
	var old_level:int=p.level
	var goods={}
	var copper=0
	var returned=0
	if won:
		p.wins[idx]+=1
		p.beaten[idx]=maxi(p.beaten[idx],p.tier)
		p.streak=0
		var payment=economy.rewards(loot,idx,p.tier,b.stats.mods.size())
		var before_gold=p.gold
		p.gold+=payment.gold
		p.earned_gold+=payment.gold
		copper=payment.copper
		p.gross_copper+=copper
		p.copper+=copper
		economy.reward(p,goods,b.bill.quality,p.cleared==idx)
		gold=p.gold-before_gold
		var old_points=total_xp()
		add_xp(payment.xp)
		xp=total_xp()-old_points
		p.earned_xp+=xp
		var future_filter=p.filter
		var future_keep=p.keep
		p.filter=b.filter
		p.keep=b.keep
		var before_sale=p.copper
		items=loot.roll(p,id)
		returned=p.copper-before_sale
		p.recycle_total+=returned
		p.filter=future_filter
		p.keep=future_keep
		p.found+=items.size()
		for item in items:
			p.drops.push_front([p.runs,id,item.id,item.rarity,item.salvaged,economy.item_name(loot,item),item.ilvl])
			if p.drops.size()>60:p.drops.pop_back()
		if b.get("auto_stop",false) and items.any(func(it):return it.rarity==3):
			p.stop=true
		if p.cleared == idx:
			p.cleared += 1
			if idx == 0:
				p.tutorial = true
				p.paused = true
				first_clear = true
			if idx == 2:
				p.pets = PETS.duplicate()
	else:
		p.losses[idx] += 1
		if p.revision == b.revision:
			p.streak += 1
	var row = {"run":p.runs, "stage":idx, "result":b.result, "tick":b.tick, "damage":b.damage.duplicate(),
		"gold":gold,"xp":xp,"copper":copper,"sales":returned,"tier":p.tier,"goods":goods,"bill":b.bill,
		"names":items.map(func(it):return economy.item_name(loot,it)), "hp":b.hp, "hits":b.hits,"taken":b.taken,"blocks":b.blocks, "interrupts":b.interrupts,
		"hit":b.last_hit.duplicate(true),"mods":b.stats.mods.duplicate(),"skills":b.stats.skills.duplicate(),
		"pet":b.stats.pet, "level":old_level, "items":items.map(func(it): return it.id),
		"avoided":b.dodged_casts.duplicate(true),"healed":b.healed,"absorbed":b.absorbed,
		"hits_log":[],"cooldowns":b.cooldowns.duplicate(),"sum":b.total_damage,
		"resists":[b.stats.poison_res,b.stats.lightning_res],"supports":b.stats.supports.duplicate(true)}
	for e in b.log:
		if e.kind in ["hurt","block","heal","shield","interrupt"] or (e.kind=="cast" and e.source.begins_with("cast.")):
			row.hits_log.push_front([e.tick,e.kind,e.source,e.amount,e.get("hp",-1)])
	p.history.push_front(row)
	if p.history.size()>50:
		p.history.pop_back()
	p.rest = 40 if won else 100
	if not silent:
		note = "通关  +%d 经验  +%d 金币" % [xp,gold] if won else ("战斗超时" if b.result=="timeout" else "战败  请查看战报调整装备")
		if old_level != p.level:
			note += "    升至 %d 级" % p.level
	dirty = true

func total_xp() -> int:
	var total=p.xp
	for i in range(1,p.level):total+=threshold(i)
	return total

func _next(away: bool) -> void:
	var won: bool = b.result=="win"
	if p.tries>0:
		p.tries-=1
	if p.stop or p.mode==0 or p.tries==0 or (p.safe and not won):
		p.paused=true
		p.stop=false
		note = "本次远征已结束"
		dirty=true
		return
	if p.streak>=3:
		p.streak=0
		p.mode=1
		if not p.mods.is_empty() or b.bill.quality>0 or p.recipe>0:
			p.mods=[]
			p.recipe=0
			note="连续失败，改刷无词缀地图"
		elif p.tier>0:
			p.tier-=1
			note="连续失败，降低一阶"
		elif p.stage>0:
			p.stage-=1
			p.safe=true
			note="退回"+title(MAPS[p.stage])+"安全重复"
		else:
			p.paused=true
			dirty=true
			note="已连续失败三次，远征暂停"
			return
	elif won and p.mode==2:
		if p.tier>0:
			if p.tier>=10:p.mode=1
			elif not away or p.beaten[p.stage]>p.tier:p.tier+=1
		elif p.stage==2:
			p.mode=1
		elif not away or p.cleared>p.stage+1:
			p.stage+=1
			p.mods=[]
			p.recipe=0
	start()

func resume() -> void:
	p.tutorial=false
	p.paused=false
	if p.rest==0 and b.result!="":
		p.tries=1 if p.mode==0 else -1
		p.safe=false
		p.streak=0
		start()
	dirty=true

func can_catch_up() -> bool:
	return not p.is_empty() and p.offline and not p.paused and p.stage<p.cleared and p.tier<=p.beaten[p.stage]


func catch_up(limit: int) -> int:
	var used := 0
	while used < limit and can_catch_up():
		if p.rest > 0:
			var skip := mini(limit-used,p.rest)
			used += skip
			p.rest -= skip
			p.play_ticks += skip
			if p.rest==0:
				_next(true)
			continue
		var n:int = sim.fast_forward(b,2 if p.policy==0 else p.policy,limit-used)
		p.play_ticks += n
		used += n
		if b.result!="":
			_settle(true)
		if n==0:
			break
	return used
