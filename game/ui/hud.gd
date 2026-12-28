extends "res://ui/pixel_ui.gd"

func draw_header() -> void:
	text(375,29,"Lv.%d"%p.level,24,GOLD)
	var required=game.threshold(p.level)
	text(607,30,"已满级" if p.level==game.LEVEL_CAP else "%d / %d"%[p.xp,required],20,"ccdfca","r")
	gauge(375,48,232,14,1.0 if p.level==game.LEVEL_CAP else float(p.xp)/required,"5ad0b4","4c6259")
	zone(292,8,324,64,"role","查看角色与已装备物品")
	btn(703,15,156,49,"通货仓库","vault",1,21,"C  查询通货和兑换金币")
	for j in 2:
		var x=900+235*j
		rect(x,14,225,51,"142027")
		icon(["goods/copper","goods/gold"][j],x+24,39,36)
		text(x+50,39,["铜币","金币"][j],19,MUTED)
		fit(x+213,39,compact([p.copper,p.gold][j]),111,23,CREAM,"r")
		zone(x,14,225,51,"vault","查看通货与铜币兑换")
	zone(1427,16,45,46,"manage","待领 %d 件  ·  回收与过滤"%p.pending.size())
	zone(1480,16,45,46,"sound","音效开关")
	zone(1535,16,45,46,"settings","设置与存档")
	if not p.volume:
		draw_line(Vector2(1489,55),Vector2(1517,24),Color(RED),3)
	if not p.pending.is_empty():
		rect(1459,22,10,10,"eb5739")
	for i in 7:
		var y:=108+i*109
		if i==0:
			rect(21,y,86,101,"473927")
			edge(21,y,86,101,"b58545",2)
			rect(21,y+5,3,91,CREAM)
		elif i>1:
			rect(33,y-4,61,1,"4d4840")
		icon([123,4,93,377,266,p.pet,136][i],64,y+34,47)
		var t = ["远征","角色","背包","技能","天赋","灵宠","战报"][i]
		text(64,y+79,t,20,CREAM if i==0 else "d7dac9","c")
		zone(21,y,86,102,["map","role","bag","skill","talent","pet","report"][i],["地图和连刷设置","穿戴与属性","待领、过滤与批量回收","主动与辅助技能","分配或退回天赋点","切换出战灵宠","最近 50 局记录"][i])
		if (i==4 and game.points()>0) or (i==2 and not p.pending.is_empty()) or (i==5 and p.cleared==2 and p.pets.size()==1):
			rect(89,y+11,10,10,"ef6945")

func draw_stage() -> void:
	var stage = b.stage
	picture("units/map_"+stage.id.right(1),134,100,960,432)
	for j in range(0,105,3):
		rect(134,100+j,960,3,"071421",0.72*pow(1.0-j/105.0,1.6))
	arena.draw(self,b,time_ui)
	edge(133,99,962,434,"b4894f",2)
	rect(148,114,188,77,"0c1825",0.8)
	sym("map",172,139,32)
	text(199,139,nm(stage.id),24,CREAM)
	var waves=stage.waves.size()
	var is_boss=b.wave>=waves
	var phase="首领" if is_boss else "波次 %d/%d"%[b.wave+1,waves]
	text(161,170,phase,19,CREAM)
	text(322,170,"普通" if not p.tier else "%d 阶"%p.tier,18,AQUA,"r")
	zone(148,114,188,77,"map","切换地图与远征模式")
	if not b.enemies.is_empty():
		var enemy=b.enemies[0]
		var boss=is_boss
		if not boss:
			for e in b.enemies:
				if e.dist<enemy.dist: enemy=e
		var title=nm(enemy.id)
		if not boss and b.enemies.size()>1:
			title+="   ×%d"%b.enemies.size() if b.enemies.all(func(e):return e.id==enemy.id) else " 等 %d 名"%b.enemies.size()
		text(613,131,title,30,"fff1cd","c",2)
		var total:=0
		for e in b.enemies: total+=e.hp
		var maximum=enemy.max_hp if boss else b.get("wave_max",total)
		gauge(433,155,360,28,float(total)/maxi(1,maximum),"e45345","dba864",10)
		text(613,169,"%d / %d"%[total,maximum],20,"fff7d9","c",1)
		if not b.cast.is_empty():
			var cast=b.cast
			rect(712,466,256,51,"211b20",0.98)
			edge(716,470,248,43,"b37843")
			text(739,483,nm(cast.id),20,"ffd679")
			text(941,483,"%.1fs"%(cast.left/20.0),20,CREAM,"r")
			rect(738,500,204,7,"62432a")
			rect(738,500,roundi(204*(1.0-float(cast.left)/cast.total)),7,"ffab42")
			zone(710,461,260,62,"interrupt","按 R 或点击打断当前读条")
	btn(934,119,74,45,str(p.speed)+"×","speed",0,24,"切换 1 / 2 / 4 倍速")
	btn(1015,119,59,45,"","pause",0,20,"空格  暂停 / 继续")
	if p.paused:
		draw_colored_polygon(PackedVector2Array([Vector2(1037,130),Vector2(1056,142),Vector2(1037,154)]),Color(GOLD))
	else: sym("pause",1044,141,30)
	if b.result!="" or p.paused:
		rect(322,273,584,92,"091822",0.94)
		edge(322,273,584,92)
		var status="战斗暂停"
		if b.result!="":
			status="通关" if b.result=="win" else "战败" if b.result=="loss" else "超时"
			status+="    "+nm(stage.id)
		text(614,301,status,30,CREAM,"c")
		text(614,339,"点击继续  ·  暂停期间无离线收益" if p.paused else "重整中    %.1f 秒"%(p.rest/20.0),20,AQUA,"c")
		if p.paused:zone(322,273,584,92,"pause")
	if b.units>0:
		rect(151,476,161,36,DARK,0.85)
		text(162,493,"召唤  %d / %d"%[b.units,b.unit_cap],20,AQUA)
	if b.revision!=p.revision:
		rect(442,488,206,33,DARK,0.91)
		text(545,504,"新配装下局生效",20,CREAM,"c")
	if p.stop:
		btn(910,175,164,39,"取消本局后停","stop")

func draw_skills() -> void:
	sym("heart",173,562,36)
	sym("shield",173,602,36)
	gauge(201,548,239,28,float(b.hp)/b.max_hp,"e2574a","896248")
	gauge(201,588,239,28,float(b.shield)/maxi(1,int(b.stats.armor*0.2)),"469cd5","4c6671")
	text(321,562,"%d / %d"%[b.hp,b.max_hp],20,"fff4dd","c")
	text(321,602,"护盾 %d"%b.shield,20,"fff4dd","c")
	for i in 4:
		var xx = [518,603,688,793][i]
		var id = [b.stats.skills[0],b.stats.skills[1],b.stats.pet,"counter"][i]
		mini_slot(xx-32,551,id,[1,2,0,3][i] if id!="" else -1)
		var action=["slot:0","slot:1","pet","interrupt"][i]
		var cd=[b.cds[0],b.cds[1],0,b.interrupt_cd][i]
		var hint=nm(id)
		if i==3:
			hint="R  打断首领读条" if p.cleared>0 else "东海龙宫首胜后解锁打断"
		if id=="" or (i==3 and p.cleared==0):
			rect(xx-29,554,58,57,"08111e",0.79)
			if i==1 and p.level>=3: text(xx,582,"+",30,GOLD,"c")
			else: sym("lock",xx,582,26)
			if i==1: hint="3 级解锁副槽" if p.level<3 else "选择副槽技能"
		elif cd>0:
			rect(xx-29,554,58,57,"08111e",0.58)
			text(xx,582,"%.1f"%(cd/20.0),24,"fff3d4","c",1)
		if i!=2:
			rect(xx-36,595,22,23,DARK)
			edge(xx-36,595,22,23)
			text(xx-25,606,["1","2","","R"][i],20,CREAM,"c")
		zone(xx-35,548,70,72,action,hint)
	for i in 2:
		var y=565+38*i
		var enabled=not p.paused if i==0 else p.policy>0
		text(882,y,["自动战斗","自动打断"][i])
		rect(997,y-12,60,24,"317b68" if enabled else "35424a")
		rect(1030 if enabled else 1000,y-9,24,18,"99f3ca" if enabled else "85918f")
		if enabled:sym("check",1014,y,17)
		zone(879,y-17,187,35,["pause","auto"][i],"暂停 / 继续" if not i else "当前策略  "+POLICIES[p.policy])

func draw_records() -> void:
	for i in 2:
		var x=206+137*i
		text(x,682,["战斗记录","掉落记录"][i],20,CREAM if log_tab==i else MUTED,"c")
		if i==log_tab:rect(x-51,708,102,3,GOLD)
		zone(x-60,659,120,50,"tab:"+str(i))
	text(665,683,"详情",20,GOLD,"r")
	zone(606,660,78,46,"report")
	var lines:Array=p.drops if log_tab==1 else show_logs
	for i in mini(4,lines.size()):
		var row=lines[mini(4,lines.size())-1-i]
		var y=736+i*36
		if log_tab==0:
			text(155,y,row[0],20,MUTED)
			fit(226,y,row[1],449,20,row[2])
		else:
			text(154,y,"第%d局"%row[0],20,MUTED)
			text(271,y,nm(row[1]))
			fit(399,y,row[5] if row.size()>5 else nm(row[2]),167,20,QCOL[row[3]])
			text(672,y,"已回收" if row[4] else QUAL[row[3]],20,QCOL[row[3]],"r")
	if lines.is_empty(): text(405,785,"通关后记录掉落" if log_tab else "等待交战",20,MUTED,"c")
	text(772,683,"伤害占比",20,CREAM)
	text(1065,683,"本局",20,MUTED,"r")
	var ids = b.damage.keys()
	ids.sort_custom(func(a,d):return b.damage[a]>b.damage[d])
	for i in mini(ids.size(),3):
		var id=ids[i]
		var y=739+i*51
		var f=float(b.damage[id])/maxi(1,b.total_damage)
		var co=[GOLD,AQUA,"81aff0"][i]
		icon(id,748,y,31)
		text(777,y,nm(id))
		gauge(879,y-8,119,16,f,co,"101923")
		text(1066,y,"%d%%"%roundi(100*f),20,co,"r")
	if ids.is_empty(): text(892,785,"等待首次命中",20,MUTED,"c")


func draw_bag() -> void:
	icon(93,1156,136,32)
	text(1180,136,"背包",22,CREAM)
	text(1233,137,"%d/60"%p.bag.size(),19,MUTED)
	var filtered=bag_min>0 or bag_max<100 or bag_base>=0 or bag_q>=0 or bag_stat>=0 or bag_best<8
	btn(1307,115,78,43,"筛选","search",1 if filtered else 0)
	btn(1394,115,78,43,"整理","sort")
	btn(1481,115,78,43,"管理","manage",0,20,"领取、自动回收与保护")
	for k in 4:
		var x=1138+109*k
		if bag_tab==k:
			rect(x,187,96,38,"483e2c")
			edge(x,187,96,38,"917148")
			rect(x+14,223,68,2,GOLD)
		text(x+48,206,["全部","武器","防具","饰品"][k],20,CREAM if k==bag_tab else "bcc7bd","c")
		zone(x,186,98,42,"category:"+str(k))
	var items=bag_items()
	var pages=maxi(1,ceili(items.size()/24.0))
	bag_page=clampi(bag_page,0,pages-1)
	var shown=items.slice(bag_page*24,bag_page*24+24)
	if panel not in ["craft","auto_forge","confirm","materials","compare","vault"] and not shown.is_empty() and not shown.any(func(it):return it.uid==gear_uid):
		gear_uid=shown[0].uid
	for i in 24:
		var x=1138+72*(i%6)
		var y=243+72*floori(i/6.0)
		if i>=shown.size():
			mini_slot(x,y,"",-1)
			continue
		var it=shown[i]
		mini_slot(x,y,gear_art(it),it.rarity,gear_uid==it.uid)
		rect(x+2,y+43,32,19,"0b1217",0.95)
		text(x+18,y+52,str(it.ilvl),16,CREAM,"c")
		if it.locked:sym("lock",x+54,y+10,16)
		if it.get("mutated",false):text(x+52,y+51,"异",16,ORANGE,"c",1)
		zone(x,y,64,64,"item:"+str(it.uid),QUAL[it.rarity]+"  "+label_item(it)+"   Lv."+str(it.ilvl))
	if pages>1:
		rect(1260,528,180,32,DARK)
		btn(1265,528,40,32,"<","prev")
		text(1350,544,"%d / %d"%[bag_page+1,pages],20,CREAM,"c")
		btn(1395,528,40,32,">","next")
	if shown.is_empty():
		icon(93,1350,630,74)
		text(1350,704,"没有符合条件的装备" if filtered else "暂无装备" if bag_tab else "背包还是空的",24,CREAM,"c")
		text(1350,750,"筛选只影响显示，装备仍在背包中" if filtered else "通关后获得装备，首件自动上锁",20,MUTED,"c")
		btn(1200,806,300,52,"清空筛选" if filtered else "查看已装备","reset_search" if filtered else "role",1)
		return
	var it=item_for(gear_uid)
	if it.is_empty():return
	mini_slot(1142,567,gear_art(it),it.rarity,false,82)
	fit(1241,587,label_item(it),167,23,QCOL[it.rarity])
	text(1448,587,QUAL[it.rarity],20,QCOL[it.rarity],"c")
	text(1241,630,PARTS[SLOTS.find(it.slot)]+"   等级 "+str(it.ilvl),20,"c8ccc0")
	btn(1432,612,123,37,"装备对比","compare:"+str(it.uid))
	sym("lock" if it.locked else "openlock",1530,586,32)
	zone(1503,562,54,53,"lock:"+str(it.uid),"点击解锁" if it.locked else "锁定装备")
	var lines=game.loot.describe(it)
	rect(1140,660,418,34,"223438")
	text(1154,677,lines[0],20,CREAM)
	var current=p.gear.get(it.slot,{})
	if not current.is_empty() and current.implicit.stat==it.implicit.stat:
		var delta = it.implicit.value-current.implicit.value
		text(1542,677,"基底 %s%d"%["+" if delta>=0 else "",delta],20,AQUA if delta>0 else RED if delta<0 else MUTED,"r")
	if lines.size()>5:
		for j in range(1,lines.size()):
			var dx=(j-1)%2
			var dy=floori((j-1)/2.0)
			fit(1143+211*dx,710+25*dy,lines[j],206,18,ORANGE if j>6 else QCOL[it.rarity])
	else:
		for j in range(1,lines.size()):
			fit(1150,684+26*j,lines[j],402,20,ORANGE if it.rarity==3 else QCOL[it.rarity])
		if lines.size()==1:text(1150,729,"普通装备可用灵芝点化",20,MUTED)
		if not current.is_empty() and lines.size()<4:fit(1150,778,"已穿戴   "+label_item(current),393,20,MUTED)
	btn(1140,808,112,52,"回收","salvage:"+str(it.uid),3 if it.locked else 0)
	btn(1262,808,110,52,"改制","craft:"+str(it.uid),0 if it.rarity!=3 and not it.get("mutated",false) else 3)
	btn(1382,808,175,52,"装备","equip:"+str(it.uid),1,24,"换装在下一局生效")
