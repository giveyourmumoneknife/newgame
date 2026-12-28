extends "res://ui/details.gd"

var option_back:=""
var target_slot:=0
var donor_page:=0
var search_from:=""
var auto_summary:=""
var operation_uid:=-1
const CAT_NAMES=["进攻","防御","技能"]

func draw_panel() -> void:
	super.draw_panel()
	match panel:
		"vault":_vault()
		"craft":_bench()
		"map_forge":_map_settings()
		"search":_search()
		"protect":_protect()
		"materials":_donors()
		"targets":_targets()
		"auto_forge":_automatic()
		"rewards":_bill()

func _vault() -> void:
	var list=game.economy.list
	var def=list[vault_idx]
	icon("goods/copper",633,193,30)
	fit(663,193,str(p.copper),160,20,CREAM)
	icon("goods/gold",885,193,31)
	fit(913,193,str(p.gold),200,20,CREAM)
	for i in 16:
		var x=411+(i%4)*110
		var y=241+98*floori(i/4.0)
		rect(x,y,101,90,"30443e" if vault_idx==i else DARK)
		edge(x,y,101,90,GOLD if vault_idx==i else "455451",2 if vault_idx==i else 1)
		icon("goods/c"+str(i),x+31,y+30,43)
		fit(x+94,y+30,compact(p.wallet[i]),42,18,CREAM if p.wallet[i]>0 else MUTED,"r")
		fit(x+50,y+69,list[i].name,94,19,AQUA if i<6 else GOLD if i<11 else ORANGE,"c")
		zone(x,y,101,90,"vselect:"+str(i),list[i].action+" · "+list[i].effect)
	rect(862,241,326,385,DARK)
	icon("goods/c"+str(vault_idx),912,290,65)
	text(958,276,def.name,24,CREAM)
	text(959,313,def.action+"  ·  "+str(int(def.gold))+" 金币",19,AQUA)
	var desc=def.effect
	text(877,363,desc.left(14),20,WHITE)
	if desc.length()>14:text(877,396,desc.substr(14),20,WHITE)
	fit(877,445,"持有 %d     获得 %d     已用 %d"%[p.wallet[vault_idx],p.received[vault_idx],p.used[vault_idx]],293,19,GOLD)
	fit(877,490,"偏多   "+nm(game.MAPS[int(def.focus)])+("  ·  1 阶起" if vault_idx>=11 else ""),295,20,MUTED)
	btn(880,547,290,55,"前往选图","vmap:"+str(int(def.focus)),1)
	text(412,675,"1000 铜币换 1 金币",20,GOLD)
	for j in 3:
		var units=[1,10,floori(p.copper/1000.0)][j]
		btn(664+j*179,649,164,54,["兑换 1","兑换 10","全部兑换"][j],"exchange:"+str(units),0 if units>0 and p.copper>=units*1000 else 3)

func _selection() -> int:
	return group_id if selected_op==9 else selected_affix

func _bench() -> void:
	var it=item_for(forge_uid)
	if it.is_empty():
		text(800,438,"背包中找不到这件装备",23,RED,"c")
		return
	var info=game.economy.list[selected_op]
	fit(610,192,"金币 "+str(p.gold),230,20,CREAM)
	btn(881,172,232,41,"通货仓库","vault",0)
	mini_slot(414,244,gear_art(it),it.rarity,false,62)
	fit(492,259,label_item(it)+"  ·  "+QUAL[it.rarity],257,22,QCOL[it.rarity])
	text(492,293,"物等 %d   最高 T%d"%[it.ilvl,game.loot.best_tier(it.ilvl)],19,MUTED)
	var lines=game.loot.describe(it)
	fit(414,336,"基底  "+lines[0],344,20,CREAM)
	var selectable=selected_op in [10,11]
	for i in 6:
		var y=359+40*i
		rect(411,y,347,36,"33463d" if selectable and selected_affix==i else DARK)
		if i>=it.affixes.size():
			text(430,y+18,"空位" if it.rarity==2 or (i<2 and it.rarity==1) else "—",18,"829590")
			continue
		var a=it.affixes[i]
		text(423,y+18,"前" if a.id.begins_with("P") else "后",17,MUTED)
		fit(455,y+18,lines[i+1],292,19,AQUA if a.get("guard",false) else GOLD if a.get("fixed",false) else WHITE)
		if selectable:zone(411,y,347,36,"affix:"+str(i),"选择这条词缀")
	if it.get("mutated",false):fit(412,620,lines.back(),345,19,ORANGE)
	elif selectable:text(414,620,"请点击上方要处理的词缀",18,AQUA)
	else:text(414,620,"固  永久固定     护  单次保护",18,MUTED)
	btn(411,658,347,51,"自动重塑  ·  精制装备","auto_forge",0 if it.rarity==1 else 3)
	for i in 16:
		var x=780+(i%4)*104
		var y=239+49*floori(i/4.0)
		var q=game.economy.list[i]
		rect(x,y,96,43,"354a3d" if selected_op==i else DARK)
		edge(x,y,96,43,GOLD if selected_op==i else "52605b")
		icon("goods/c"+str(i),x+21,y+21,29)
		text(x+43,y+21,q.action,18,CREAM if p.wallet[i]>0 else MUTED)
		zone(x,y,96,43,"recipe:"+str(i),q.name+"  ·  "+q.effect)
	fit(782,466,"%s  ×1  /  持有 %d    手续费 %d 金币"%[info.name,p.wallet[selected_op],game.forge.costs[selected_op]],401,20,GOLD)
	fit(782,506,info.effect,404,20,WHITE)
	if selected_op==9:
		for i in 3:btn(781+138*i,538,126,43,CAT_NAMES[i],"pool:"+str(i),1 if i==group_id else 0)
	elif selected_op==14:
		var donor=item_for(donor_uid)
		btn(781,535,407,46,"选择消耗的稀有副件" if donor.is_empty() else "副件   %s  ·  物等 %d  ·  #%d"%[label_item(donor),donor.ilvl,donor.uid],"materials")
	elif selected_op==15:
		text(782,558,"异变后将永久关闭改制",20,RED)
	elif selected_op in [10,11] and selected_affix<it.affixes.size():
		fit(782,558,"选择   "+lines[selected_affix+1],401,19,AQUA)
	else:
		fit(782,558,auto_summary,402,18,AQUA)
	var reason=game.forge.check(game.loot,p,forge_uid,selected_op,_selection(),donor_uid)
	fit(782,616,reason if reason!="" else "可以改制，结果可能变差",408,19,RED if reason!="" else MUTED)
	btn(781,658,407,51,info.action+"   ·   "+str(game.forge.costs[selected_op])+" 金币","ask_forge",3 if reason!="" else 2 if selected_op>=11 else 1,21)

func _donors() -> void:
	var it=item_for(forge_uid)
	if it.is_empty():return
	var arr=p.bag.filter(func(a):return a.uid!=forge_uid and a.base_id==it.base_id and a.rarity==2)
	text(416,256,"选中的副件会在确认后消失。锁定、固定或已保护的副件不可使用。",19,MUTED)
	var pages=maxi(1,ceili(arr.size()/4.0))
	donor_page=clampi(donor_page,0,pages-1)
	if arr.is_empty():text(800,430,"需要另一件同基底的稀有装备",22,GOLD,"c")
	var subset=arr.slice(donor_page*4,donor_page*4+4)
	for i in subset.size():
		var d=subset[i]
		var y=293+86*i
		rect(411,y,777,79,DARK)
		icon(gear_art(d),453,y+40,55)
		fit(501,y+20,"%s   #%d   物等 %d"%[label_item(d),d.uid,d.ilvl],489,20,GOLD)
		var rows=game.loot.describe(d).slice(1)
		fit(501,y+55,"  ".join(rows),515,17,WHITE)
		btn(1037,y+16,135,48,"选为副件","donor:"+str(d.uid),1 if d.uid==donor_uid else 0)
		zone(410,y,610,75,"donor:"+str(d.uid),"  ".join(rows))
	btn(415,657,158,50,"上一页","dp:-1")
	text(800,682,"%d / %d"%[donor_page+1,pages],21,CREAM,"c")
	btn(1030,657,158,50,"下一页","dp:1")

func _targets() -> void:
	text(413,251,"前缀与后缀各占一侧。精制装备每侧最多一条。",20,MUTED)
	for i in 30:
		var x=411+156*(i%5)
		var y=279+59*floori(i/5.0)
		var id=attribute_key(i)
		var chosen=[bag_stat,auto_attr,auto_second][target_slot]
		btn(x,y,149,49,stat_name(id),"pick:"+str(i),1 if chosen==i else 0,18,("前缀" if i<15 else "后缀")+"  ·  "+stat_name(id))
	btn(411,658,232,50,"不限","pick:-1" if target_slot!=1 else "",0 if target_slot!=1 else 3)
	text(1178,684,"上三排为前缀，下三排为后缀",19,GOLD,"r")

func _automatic() -> void:
	var it=item_for(forge_uid)
	if it.is_empty():return
	fit(416,254,"%s    物等 %d    最高 T%d"%[label_item(it),it.ilvl,game.loot.best_tier(it.ilvl)],384,22,CREAM)
	fit(1181,254,"甘露 %d    金币 %d"%[p.wallet[2],p.gold],356,21,GOLD,"r")
	fit(414,301,"当前    "+"   ".join(game.loot.describe(it).slice(1)),759,20,WHITE)
	btn(411,334,247,52,"首选  "+stat_label(auto_attr),"targets:1")
	btn(673,334,247,52,"次选  "+stat_label(auto_second),"targets:2")
	btn(937,334,248,52,"至少 T%d"%auto_tier,"min_tier")
	btn(411,406,247,52,"同时满足" if auto_match_all else "满足任一","match_all")
	btn(673,406,247,52,"上限 %d 次"%auto_count,"roll_count")
	btn(937,406,248,52,"预算 %d 金币"%auto_money,"roll_gold")
	btn(411,478,361,52,"遇到 T1 / T2 停止   "+("开" if auto_safe else "关"),"roll_safe",1 if auto_safe else 0)
	text(1179,505,"每次消耗甘露 ×1 和 %d 金币"%game.forge.costs[game.forge.ALTER],20,MUTED,"r")
	fit(412,566,"命中条件、遇到保护词缀或花完预算即停。未命中将保留最后一次结果。",768,19,WHITE)
	fit(414,613,auto_summary,757,20,AQUA)
	btn(413,655,254,54,"返回改制","close")
	btn(694,655,491,54,"确认预算并重塑","ask_batch",2,22)

func _map_settings() -> void:
	var cap=game.economy.tier_cap(p,trial_stage)
	var id=game.MAPS[trial_stage]
	var reward=game.economy.rewards(game.loot,trial_stage,trial_tier,trial_mods.size()+trial_recipe)
	text(415,251,nm(id),24,CREAM)
	text(1184,251,"通关车迟国后开放一阶，每图逐阶挑战" if p.cleared<3 else "已通关 %d 阶    可挑战 %d 阶"%[p.beaten[trial_stage],cap],19,MUTED,"r")
	for j in 11:
		btn(411+71*j,283,64,43,"普通" if j==0 else str(j),"tier:"+str(j),1 if j==trial_tier else 3 if j>cap else 0)
	fit(414,358,"物等 %d   敌人生命 +%d%%   伤害 +%d%%   每胜 %d 金币、%d 铜币"%[reward.ilvl,26*trial_tier,10*trial_tier,reward.gold,reward.copper],770,20,CREAM)
	for j in 3:
		btn(411+262*j,392,250,52,["免费地图","精制 · 加一条词缀","稀有 · 加两条词缀"][j],"quality:"+str(j),1 if j==trial_recipe else 0)
	var cost=game.economy.cost_text(trial_recipe)
	fit(415,474,"每局   "+cost+"     额外基础通货 +%d    高级通货概率 +%d%%"%[trial_recipe,8*trial_recipe],765,19,GOLD)
	btn(412,505,246,50,"改制上限 %d 局"%trial_uses,"uses",0,19,"点击轮换 1、5、10、30、100 局")
	btn(675,505,245,50,"留 %d 金币"%trial_gold,"gold_floor")
	btn(937,505,250,50,"每种留 %d 个"%trial_units,"unit_floor")
	fit(414,588,"持有   灵芝 %d   三转丹 %d   金币 %d     出发时扣费，撤退与战败不退。"%[p.wallet[0],p.wallet[3],p.gold],759,19,MUTED)
	fit(414,626,"随机追加不同词缀。达到上限或余额不足转免费图。未通关阶级不能离线推进。",770,19,MUTED)
	btn(414,665,768,48,"返回选图   ·   "+("普通" if not trial_tier else "%d 阶"%trial_tier)+"   "+game.economy.BONUS_NAMES[trial_recipe],"close",1)

func _search() -> void:
	fit(412,256,"仅对当前背包列表生效，不影响自动回收和掉落。",762,21,AQUA)
	for i in 2:
		var x=410+i*398
		var v=bag_min if i==0 else bag_max
		var key="lo:" if i==0 else "hi:"
		btn(x,301,57,50,"−10",key+"-10")
		btn(x+60,301,44,50,"−",key+"-1")
		text(x+190,326,("最低物等 " if i==0 else "最高物等 ")+str(v),21,CREAM,"c")
		btn(x+275,301,44,50,"+",key+"1")
		btn(x+322,301,57,50,"+10",key+"10")
	for i in 5:
		btn(410+i*157,379,148,46,"全部品质" if not i else QUAL[i-1],"rarity:"+str(i-1),1 if bag_q==i-1 else 0)
	for i in 11:
		btn(411+(i%6)*131,448+51*floori(i/6.0),123,43,"全部基底" if not i else BASE_LABELS[i-1],"kind:"+str(i-1),1 if bag_base==i-1 else 0)
	btn(411,565,374,50,"属性   "+stat_label(bag_stat),"targets:0")
	btn(800,565,387,50,"词缀档位   "+("不限" if bag_best==8 else "T%d 或更好"%bag_best),"best")
	btn(411,654,274,55,"清空筛选","reset_search")
	btn(700,654,486,55,"查看符合条件的 %d 件装备"%bag_items().size(),"show_bag",1,21)

func _protect() -> void:
	fit(412,259,"符合任意一条即保留。批量回收立即采用，自动回收从下一局开始。",769,20,AQUA)
	var labels=["高物等普通装备","所有高物等装备","暴击率和速度同时出现的弓","召唤增伤或撒豆成兵增伤","至少一条 T1 或 T2 词缀","获得传世后停止远征"]
	for i in 6:
		var pos=320+i*61
		var value=[p.keep.white,p.keep.high,p.keep.bow,p.keep.summon,p.keep.good,p.auto_stop][i]
		text(418,pos,labels[i],20,WHITE)
		var current="关闭" if not value else "开启" if i>=2 else "物等 ≥ "+str(value)
		if i<2:
			btn(855,pos-23,63,46,"−","keep_down:"+str(i))
			btn(1120,pos-23,65,46,"+","keep:"+str(i))
			text(1019,pos,current,20,AQUA if value else MUTED,"c")
		else:
			btn(926,pos-23,259,46,current,"keep:"+str(i),1 if value else 0)
	btn(415,661,765,51,"返回背包管理","close",1)

func _bill() -> void:
	var r=report_run
	if r.is_empty():return
	var bill=r.get("bill",{"quality":0,"added":[],"cost":0,"reason":""})
	var goods=r.get("goods",{})
	fit(415,254,"第 %d 局   %s    %d 阶   ·   %s地图"%[r.run,nm(game.MAPS[r.stage]),r.get("tier",0),game.economy.BONUS_NAMES[bill.quality]],763,24,CREAM)
	fit(415,311,"通关金币 +%d     改制金币 -%d     净额 %+d"%[r.gold,bill.cost,r.gold-bill.cost],764,21,GOLD)
	fit(415,355,"通关铜币 +%d      自动回收 +%d     经验 +%d"%[r.copper,r.get("sales",0),r.xp],766,20,WHITE)
	fit(415,403,"地图消耗    "+game.economy.cost_text(bill.quality)+"   "+bill.reason,766,20,MUTED)
	var mod_names=[]
	for id in r.mods:mod_names.append(MOD_TEXT[int(id.right(2))-1])
	fit(415,445,"本局词缀    "+("无" if mod_names.is_empty() else "、".join(mod_names)),763,19,MUTED)
	text(417,489,"本局获得通货",21,GOLD)
	var j=0
	for idx in goods:
		var x=418+(j%4)*192
		var y=537+43*floori(j/4.0)
		icon("goods/c"+str(idx),x+18,y,36)
		fit(x+44,y,game.economy.list[idx].name+" ×"+str(goods[idx]),140,18,AQUA)
		j+=1
	if j==0:text(419,540,"未获得",19,MUTED)
	btn(415,666,762,46,"返回战报","close",1)

func auto_reason(it:Dictionary) -> String:
	if it.is_empty():return "装备已离开背包"
	if it.rarity!=1:return "仅限精制装备"
	if game.loot.best_tier(it.ilvl)>auto_tier:return "物等不足，无法获得所选档位"
	var a=attribute_key(auto_attr)
	var bkey=attribute_key(auto_second)
	if auto_match_all and auto_second>=0 and a.left(1)==bkey.left(1):
		return "精制装备最多一前一后，请改选另一侧词缀"
	var met_a=false
	var met_b=false
	var protected_roll=false
	for affix in it.affixes:
		if affix.tier<=auto_tier:
			if affix.id==a:met_a=true
			if affix.id==bkey:met_b=true
		if affix.tier<=2:protected_roll=true
		if affix.get("fixed",false) or affix.get("guard",false):
			return "含保护或固定词缀，请改用手动重塑"
	if (met_a and (auto_second<0 or met_b)) or (not auto_match_all and (met_a or met_b)):
		return "已满足目标"
	if auto_safe and protected_roll:return "出现 T1 / T2，已保护"
	return game.forge.check(game.loot,p,forge_uid,2)
