extends RefCounted
## Only victory draws from the currency stream. Each attempt has a separate cost snapshot.
const BONUS_NAMES = ["免费","精制","稀有"]
const FIRST_KITS = [[4,3,8,2,1,2,0,0,0,0,0,0,0,0,0,0],[2,2,5,2,1,1,1,1,1,1,1,0,0,0,0,0],[0,0,5,3,2,1,1,1,1,1,1,1,1,0,0,0]]
const BASIC = [0,1,2,2,2,3,4,5]
const ADVANCED = [6,7,8,9,10]
const SPECIAL = [11,12,13,14,15]
var list:Array = JSON.parse_string(FileAccess.get_file_as_string("res://content/currency.v02.json")).items
var bases:Dictionary = JSON.parse_string(FileAccess.get_file_as_string("res://content/bases.v02.json"))

func initialize(p:Dictionary) -> void:
	for key in ["wallet","used","received"]:
		p[key]=[]
		p[key].resize(16)
		p[key].fill(0)
	p.keep={"white":0,"high":0,"bow":false,"summon":false,"good":false}
	p.copper=0
	p.tier=0
	p.beaten=[0,0,0]
	p.recipe=0
	p.reserve_gold=0
	p.reserve_units=0
	p.recipe_uses=0
	p.gross_copper=0
	p.currency_seed=(int(p.loot_seed)^0x24d15a91)&0xffffffff
	p.recycle_total=0
	p.auto_stop=false
	p.large=false
	p.crits_only=false

func rank_for(level:int) -> int:
	return 3 if level>=40 else 2 if level>=20 else 1 if level>=12 else 0

func item_name(loot,it:Dictionary) -> String:
	if it.is_empty():return "未穿戴"
	if it.rarity==3 or not bases.has(it.id):return loot.entries.get(it.id,{}).get("name","未知装备")
	return bases[it.id][rank_for(it.ilvl)].name

func convert(p:Dictionary,amount:int) -> String:
	if amount<=0 or p.copper<amount*1000:return "每兑换 1 金币需要 1000 铜币"
	p.copper-=amount*1000
	p.gold+=amount
	return ""

func _add(p:Dictionary,idx:int,n:int,record:Dictionary) -> void:
	if n<=0:return
	p.wallet[idx]+=n
	p.received[idx]+=n
	record[idx]=record.get(idx,0)+n

func starter_kit(p:Dictionary,stage:int,record:Dictionary) -> void:
	for i in 16:_add(p,i,FIRST_KITS[stage][i],record)
	var bonus=[12,40,100][stage]
	p.gold+=bonus
	p.earned_gold+=bonus

func migrate(profile:Dictionary) -> void:
	var copper=profile.gold+20*profile.get("dust",0)
	initialize(profile)
	profile.copper=copper
	profile.gross_copper=profile.earned_gold
	profile.gold=0
	profile.earned_gold=0
	profile.erase("dust")
	# Preserve actual rolls on all equipment, including overflowing bags.
	for group in [profile.gear.values(),profile.bag,profile.pending]:
		for it in group:
			for affix in it.affixes:affix.tier=clampi(int(affix.tier)+5,6,8)
	for row in profile.history:
		row.copper=row.gold
		row.gold=0
	for i in mini(profile.cleared,3):starter_kit(profile,i,{})
	profile.filter=0

func _draw(p:Dictionary,rng:RandomNumberGenerator,pool:Array,record:Dictionary) -> void:
	var preferred=[]
	for i in pool:
		if int(list[i].focus)==p.stage:preferred.append(i)
	var source=preferred if not preferred.is_empty() and rng.randi_range(0,3)==0 else pool
	_add(p,source[rng.randi_range(0,source.size()-1)],1,record)

func reward(p:Dictionary,record:Dictionary,recipe:int,first:bool) -> void:
	var rng=RandomNumberGenerator.new()
	rng.seed=p.currency_seed
	p.currency_seed=(p.currency_seed+0x9e3779b9)&0xffffffff
	if first:starter_kit(p,p.stage,record)
	for j in 1+recipe+int(p.tier>=5):
		_draw(p,rng,BASIC,record)
	if rng.randi_range(0,99)<8+9*p.stage+3*p.tier+8*recipe:
		_draw(p,rng,ADVANCED,record)
	if p.tier>0 and rng.randi_range(0,999)<5+4*p.tier+5*recipe:
		_draw(p,rng,SPECIAL,record)

func summary(record:Dictionary,limit:int=3) -> String:
	var names=[]
	for i in record:
		if names.size()==limit:break
		names.append(list[i].name+"×"+str(record[i]))
	return "  ".join(names)+(" 等%d种"%record.size() if record.size()>limit else "")

func tier_cap(p:Dictionary,stage:int) -> int:
	return mini(10,p.beaten[stage]+1) if p.cleared==3 else 0

func fee(recipe:int) -> int:
	return [0,1,6][recipe]

func cost_text(recipe:int) -> String:
	return ["不消耗通货","灵芝 ×1  ·  1 金币","灵芝、三转丹各 1  ·  6 金币"][recipe]

func annotate_map(p:Dictionary,st:Dictionary,run_seed:int) -> Dictionary:
	var r={"quality":0,"cost":0,"added":[],"reason":""}
	var q=p.recipe
	if q<=0 or p.recipe_uses<=0:return r
	if p.stage>=p.cleared:r.reason="地图尚未通关"
	elif p.gold-fee(q)<p.reserve_gold:r.reason="可用金币不足"
	elif p.wallet[0]<=p.reserve_units:r.reason="可用灵芝不足"
	elif q==2 and p.wallet[3]<=p.reserve_units:r.reason="可用三转丹不足"
	if r.reason!="":
		r.reason+="，本局改刷免费图，未扣费"
		return r
	var pool=[]
	for j in 8:
		var k="M%02d"%(j+1)
		if (k!="M05" or p.stage==2) and k not in st.mods:pool.append(k)
	var rng=RandomNumberGenerator.new()
	rng.seed=run_seed^0x183ee184
	for j in q:
		var k=pool.pop_at(rng.randi_range(0,pool.size()-1))
		r.added.append(k)
		st.mods.append(k)
	p.gold-=fee(q)
	for i in ([0,3] if q==2 else [0]):
		p.wallet[i]-=1
		p.used[i]+=1
	p.recipe_uses-=1
	r.quality=q
	r.cost=fee(q)
	if p.recipe_uses<=0:p.recipe=0
	return r

func rewards(loot,stage:int,tier:int,mods:int) -> Dictionary:
	var spec=loot.maps[["map.a","map.b","map.c"][stage]]
	return {"xp":int(spec.xp*(1.0+0.18*tier)),
		"copper":floori(int(spec.copper)*(100+25*mods+15*tier)/100.0),
		"gold":int(spec.gold)+tier,"ilvl":mini(100,[5,12,20][stage]+8*tier)}
