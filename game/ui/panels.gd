extends "res://ui/hud.gd"

func draw_panel() -> void:
	zones.clear()
	rect(0,0,1600,900,"010711",0.69)
	picture("modal",372,154,856,592)
	var heads={"new":"初入远征","map":"远征地图","role":"角色装备","skill":"技能搭配","talent":"天赋","pet":"出战灵宠",
		"report":"远征战报","manage":"背包管理","settings":"设置","confirm":"确认操作","craft":"装备改制",
		"first":"东海龙宫  ·  首次通关","catch":"正在结算离线收益","offline":"离线战报","failed":"存档提示","help":"操作说明",
		"vault":"通货仓库","auto_forge":"自动重塑","search":"背包筛选","map_forge":"阶级与地图改制",
		"protect":"回收保护","materials":"选择融合副件","targets":"选择目标词缀","rewards":"远征收支",
		"compare":"装备对比","plans":"技能方案","atlas":"传世装备","timeline":"战斗回顾"}
	text(409,192,heads.get(panel,panel),24,CREAM)
	if panel not in ["new","first","catch","failed","confirm"]:
		btn(1144,173,53,38,"×","close",0,24)
	if panel in ["skill","pet","talent","role"]:
		text(1108,192,"修改在下局生效",20,MUTED,"r")
	match panel:
		"new": creation()
		"compare":comparison.draw(self,item_for(gear_uid))
		"map": expedition()
		"role": equipment()
		"skill": skills_panel()
		"talent": talents_panel()
		"pet": pets_panel()
		"report": report()
		"manage": manage()
		"settings": settings()
		"help": help()
		"first": introduction()
		"offline","catch": offline_panel()
		"confirm":
			fit(800,352,confirm_text,740,24,CREAM,"c")
			if pending_action.begins_with("depart"):
				text(800,421,"立即出发会放弃未完成的战斗，已付费用不退。",20,MUTED,"c")
				if trial_recipe>0:
					fit(800,475,"每局   "+game.economy.cost_text(trial_recipe)+"   ·   未达保留额时改用免费图",743,20,GOLD,"c")
			elif pending_action.begins_with("untalent") or pending_action=="reset_all":
				text(800,421,"点数全部返还，可以重新分配。",20,MUTED,"c")
			elif pending_action.begins_with("rare_check"):
				var unique=item_for(gear_uid)
				if not unique.is_empty():
					for i in game.loot.UNIQUE_TEXT[unique.id].size():
						text(800,414+i*36,game.loot.UNIQUE_TEXT[unique.id][i],20,ORANGE,"c")
			elif pending_action in ["forge_once","forge_risk","forge_batch"]:
				fit(800,402,forge_report,740,20,GOLD,"c")
				if selected_op==15:
					text(800,450,"附加 25%   升阶 20%   改基底 15%   不变 25%   重抽 15%",20,WHITE,"c")
					text(800,495,"所有结果都会永久关闭这件装备的改制功能。",20,RED,"c")
				elif selected_op==14:
					text(800,459,"副件将永久消失，主件保留编号，词缀会重新组合。",20,RED,"c")
				else:
					text(800,456,"结果可能变差，确认后无法撤销。",20,MUTED,"c")
			else:
				text(800,421,"操作完成后无法撤销。",20,MUTED,"c")
			btn(546,557,230,60,"取消","cancel")
			btn(824,557,230,60,"确认","yes",2)
		"failed":
			text(800,342,error_text,20,RED,"c")
			text(800,410,"为避免覆盖进度，已暂停写入。",20,MUTED,"c")
			btn(674,527,252,50,"打开存档目录","folder")
			btn(674,591,252,48,"退出","quit")

func creation() -> void:
	text(1183,192,"第一站  ·  东海龙宫",20,AQUA,"r")
	text(414,253,"选择初始招式。首胜后可自由更换，基础属性保留。",20,MUTED)
	for i in 3:
		var x=415+263*i
		rect(x,283,242,176,"283d39" if chosen_class==i else "101c23")
		edge(x,283,242,176,GOLD if chosen_class==i else "445356",2)
		icon(game.SKILLS[i],x+121,323,54)
		text(x+121,378,nm(game.SKILLS[i]),24,CREAM,"c")
		text(x+121,427,["防御  ·  护盾反击","术法  ·  范围毒伤","速攻  ·  连射暴击"][i],20,AQUA if chosen_class==i else MUTED,"c")
		zone(x,283,242,176,"class:"+str(i))
	text(416,503,"选择灵宠",20,GOLD)
	for i in 3:
		var x=542+i*218
		var pet=game.PETS[i]
		btn(x,475,206,62,"     "+nm(pet),"starter:"+str(i),1 if i==chosen_pet else 0)
		icon(pet,x+46,506,48)
	text(800,576,PET_TEXT[chosen_pet]+"   ·   自动攻击，通关结算掉落",20,WHITE,"c")
	btn(525,637,550,61,"携松枝木剑出发","create",1,24)

func expedition() -> void:
	var stage=game.loot.stages[game.MAPS[trial_stage]]
	var spec=game.loot.maps[stage.id]
	var maxmods=clampi(p.cleared-1,0,2) if trial_stage<p.cleared else 0
	for i in 3:
		var x=407+265*i
		picture("units/map_"+["a","b","c"][i],x,243,253,105)
		rect(x,243,253,105,"07131b",0.31 if i==trial_stage else 0.65)
		text(x+126,278,nm(game.MAPS[i]),24,CREAM,"c",1)
		text(x+126,317,("已通关 %d 次"%p.wins[i]) if i<p.cleared else "首次挑战" if i==p.cleared else "通关前一关解锁",20,AQUA if i<p.cleared else WHITE,"c",1)
		edge(x,243,253,105,GOLD if i==trial_stage else "566164",2)
		zone(x,243,253,105,"stage:"+str(i))
	text(415,380,"首领  "+nm(stage.boss),20,GOLD)
	var pay=game.economy.rewards(game.loot,trial_stage,trial_tier,trial_mods.size()+trial_recipe)
	fit(1180,380,"每胜 %d 经验   %d 铜币   %d 金币   %d 件装备   物等 %d"%[pay.xp,pay.copper,pay.gold,spec.items,pay.ilvl],580,20,WHITE,"r")
	btn(411,399,106,38,"查掉率","atlas",0,20,"查看所有传世装备和各地图掉率")
	fit(526,419,"、".join(stage.featured.map(func(id):return nm(id))),427,20,ORANGE)
	btn(958,399,229,40,("%d 阶"%trial_tier if trial_tier else "普通")+" · "+("地图改制" if trial_recipe==0 else game.economy.BONUS_NAMES[trial_recipe]+" ×"+str(trial_uses)),"map_forge",1)
	text(416,458,"地图词缀   %d / %d"%[trial_mods.size(),maxmods],20,GOLD)
	text(1180,458,"通关梅山开放首条，车迟国开放第二条。每条铜币 +25%",20,MUTED,"r")
	for i in 8:
		var key="M%02d"%(i+1)
		var allowed=maxmods>0 and (trial_stage==2 or i!=4)
		btn(411+(i%4)*196,482+floori(i/4.0)*47,185,39,MOD_TEXT[i],"mod:"+key,1 if key in trial_mods else (0 if allowed else 3))
	for i in 3:
		btn(410+i*141,589,128,46,MODES[i],"mode:"+str(i),1 if trial_mode==i else 0)
	btn(837,589,349,46,"次数  "+("1" if trial_mode==0 else "不限" if trial_count<0 else str(trial_count)),"tries",0,20,"点击切换不限、5、10、30 次")
	btn(410,659,281,52,"取消停战" if p.stop else "本局后停","stop",0)
	btn(710,659,476,52,"出发  ·  "+nm(stage.id)+("   %d 阶"%trial_tier if trial_tier else ""),"depart",1,24)

func equipment() -> void:
	var stats=game.loot.stats(p)
	for i in 8:
		var slot=SLOTS[i]
		var x=406+201*(i%2)
		var y=247+86*floori(i/2.0)
		rect(x,y,191,75,DARK)
		var it=p.gear.get(slot,{})
		mini_slot(x+7,y+10,gear_art(it),it.get("rarity",-1),slot==selected_slot,54)
		text(x+71,y+20,PARTS[i],20,MUTED)
		fit(x+71,y+51,label_item(it),114,20,QCOL[it.get("rarity",0)])
		zone(x,y,191,75,"gear:"+slot)
	var gear=p.gear.get(selected_slot,{})
	fit(836,263,label_item(gear),340,24,CREAM)
	if not gear.is_empty():
		var j:=0
		for info in game.loot.describe(gear):
			fit(836,299+j*30,info,344,19)
			j+=1
		btn(836,543,344,47,"卸下到背包","unequip")
	rect(409,603,775,1,"62523d")
	text(416,636,"%s   等级 %d      生命 %d      攻击 %d      护甲 %d      暴击率 %d%%"%[game.PRESETS[p.preset],p.level,stats.hp,stats.atk,stats.armor,stats.crit],20,CREAM)
	text(416,677,"装备面板    格挡 %d%%     速度 +%d%%     毒抗 %d%%     雷抗 %d%%"%[stats.block,stats.speed,stats.poison_res,stats.lightning_res],20,AQUA)
	text(416,710,"此处显示基础与配装属性，辅助、核心和地图修正在开战时结算。",20,MUTED)

func skills_panel() -> void:
	for j in 2:
		var title=("主槽   " if j==0 else "副槽   ")+nm(p.skills[j])
		if j==1 and p.level<3:title="副槽   3 级解锁"
		btn(407+399*j,246,385,49,title,"slot:"+str(j),1 if skill_slot==j else 0)
	for i in 6:
		var key=game.SKILLS[i]
		var x=410+i*131
		mini_slot(x+32,316,key,1 if p.cleared else 0,p.skills[skill_slot]==key,60)
		text(x+62,398,nm(key),20,CREAM if p.skills[skill_slot]==key else WHITE,"c")
		zone(x,312,124,100,"skill:"+str(i),SKILL_TEXT[i])
	var j=game.SKILLS.find(p.skills[skill_slot])
	text(414,445,"选择主动技能" if j<0 else SKILL_TEXT[j],20,CREAM)
	text(1180,445,"辅助   %d / %d"%[p.supports[skill_slot].size(),0 if not p.cleared else (2 if p.level>=5 else 1)],20,MUTED,"r")
	for i in 12:
		var id=game.SUPPORTS[i]
		var ok=game.enable_support(id,p.skills[skill_slot])
		var style=1 if id in p.supports[skill_slot] else 0 if ok else 3
		var tip=SUP_TEXT[i]
		if not ok:tip="未解锁或不兼容  ·  "+tip
		btn(410+196*(i%4),481+floori(i/4.0)*54,183,46,nm(id),"link:"+str(i),style,20,tip)
	text(415,659,"更换主动会卸下该槽辅助。再点一次副槽技能可以清空。",20,WHITE)
	btn(1017,638,168,43,"技能方案","plans",1)
	text(415,705,"首胜开放主动和首个辅助槽，3 级开放副槽，5 级开放第二辅助槽。",20,MUTED)

func talents_panel() -> void:
	text(410,253,"可用天赋点   %d"%game.points(),24,AQUA)
	text(1185,253,"点击加点或退点，第三列上下相连，首尾相接",20,MUTED,"r")
	rect(748,311,3,265,"766343")
	for i in 6:
		var y=292+53*i
		text(414,y+19,nm("K%02d"%(i+1)),20,GOLD if i==talent_index else WHITE)
		zone(405,y,146,40,"branch:"+str(i))
		rect(615,y+18,470,3,"665640")
		for j in 7:
			var x=556+j*81
			var lit=game.loot.tree.active(p,i,j)
			rect(x,y+2,62,36,"916e40" if lit else "0f1c23")
			edge(x,y+2,62,36,GOLD if lit or j==6 else "50736a" if j==2 else "455356")
			text(x+31,y+20,"核心" if j==6 else str(j+1),20,CREAM if lit else MUTED,"c")
			zone(x,y,63,40,"node:"+str(i*7+j),node_text(i,j))
		text(1174,y+20,"%d/7"%p.talents[i],20,AQUA,"r")
	text(412,636,nm("K%02d"%(talent_index+1))+"    升级获得 1 点，点亮第七格激活核心",20,CREAM)
	text(412,688,CORE_TEXT[talent_index],20,MUTED)
	btn(1010,666,172,44,"全部退点","refund")

func node_text(branch:int, index:int) -> String:
	if index>=6: return CORE_TEXT[branch]
	var spec=game.loot.TALENTS[branch][index]
	return game.loot.stat_text(spec[0],spec[1])

func pets_panel() -> void:
	for i in 3:
		var pet=game.PETS[i]
		var y=252+135*i
		rect(409,y,778,119,"223438" if p.pet==pet else DARK)
		var key=["dog","fox","deer"][i]
		picture("units/"+key,425,y+9,156,102)
		text(610,y+39,nm(pet),24,CREAM)
		text(610,y+82,PET_TEXT[i],20,MUTED)
		var label="出战中" if pet==p.pet else "出战" if pet in p.pets else "选取" if p.cleared==2 and p.pets.size()==1 else "未解锁"
		btn(1041,y+32,126,47,label,"pet:"+str(i),1 if pet==p.pet else 0)
	text(413,688,"梅山首次通关后可再选一只，车迟国首次通关解锁全部。",20,GOLD)


func report() -> void:
	var count=p.history.size()
	report_index=clampi(report_index,0,maxi(0,count-1))
	text(414,263,"累计胜负",20,MUTED)
	for i in 3:
		text(415,316+i*59,nm(game.MAPS[i]),20,GOLD)
		text(548,316+i*59,"%d 胜   %d 败"%[p.wins[i],p.losses[i]])
	text(413,528,"通关金币   "+str(p.earned_gold),20,CREAM)
	text(413,573,"掉落装备   %d 件"%p.found,20,CREAM)
	text(413,618,"累计经验   "+str(p.earned_xp),20,CREAM)
	btn(412,645,307,56,"查看本局最后 10 秒","timeline" if count>0 else "",1 if count>0 else 3)
	rect(749,250,2,451,"47453a")
	if count==0:
		text(960,430,"第一局结束后可查看",20,MUTED,"c")
		return
	var r=p.history[report_index]
	text(780,263,"第 %d 局    %s"%[r.run,nm(game.MAPS[r.stage])],24,CREAM)
	text(1183,263,"通关" if r.result=="win" else "战败" if r.result=="loss" else "超时",24,AQUA if r.result=="win" else RED,"r")
	text(780,309,"等级 %d    %.1f 秒    %s    秒伤 %d"%[r.level,r.tick/20.0,nm(r.pet),roundi(r.get("sum",0)*20.0/maxi(1,r.tick))])
	text(780,350,nm(r.skills[0])+"    "+nm(r.skills[1]),20,GOLD)
	text(780,392,"承伤 %d   格挡 %d   打断 %d"%[r.taken,r.blocks,r.interrupts])
	if r.result=="win":
		fit(780,439,"铜币 +%d   金币 +%d   经验 +%d"%[r.copper,r.gold,r.xp],395,20,AQUA)
		fit(780,479,"、".join(r.get("names",r["items"].map(func(id):return nm(id)))),395,20,GOLD)
	else:
		text(780,439,"最后一击   "+nm(r.hit.get("source","")),20,RED)
		text(780,479,"尝试换装或保留打断应对重击",20,MUTED)
	var keys=r.damage.keys()
	keys.sort_custom(func(a,d):return r.damage[a]>r.damage[d])
	for i in mini(3,keys.size()):
		text(781,514+i*33,nm(keys[i]))
		text(1165,514+i*33,str(r.damage[keys[i]]),20,AQUA,"r")
	btn(779,609,398,40,"通货掉落与改制开销","rewards",1)
	btn(779,655,113,50,"较新","newer")
	text(982,680,"%d / %d"%[report_index+1,count],20,MUTED,"c")
	btn(1069,655,113,50,"较早","older")

func manage() -> void:
	text(410,269,"背包 %d / 60     待领 %d 件"%[p.bag.size(),p.pending.size()],24,CREAM)
	btn(767,245,184,48,"传世图鉴","atlas")
	btn(971,245,217,48,"领取到背包","claim",1)
	text(412,337,"自动回收   ·   从下一局开始",20,GOLD)
	btn(914,311,273,46,"回收保护与停刷条件","protect",1)
	for i in 4:
		btn(410+i*196,374,182,50,FILTERS[i],"filter:"+str(i),1 if p.filter==i else 0)
	fit(410,457,"首次基底自动上锁。锁定、传世、保护、固定和异变装备不参与批量或自动回收。",772,20,MUTED)
	rect(410,490,770,1,"61513b")
	text(410,530,"批量回收背包和待领装备",20,GOLD)
	btn(983,504,205,46,"背包筛选","search")
	for i in 3:
		btn(410+i*259,566,245,50,FILTERS[i+1],"batch:"+str(i+1))
	fit(410,661,"每物等回收铜币    普通 0.5    精制 1.5    稀有 5    传世 20（仅手动）",765,20,AQUA)
	text(410,699,"回收只给铜币。打开通货仓库可兑换金币。",19,MUTED)

func settings() -> void:
	for i in 3:
		var current=[p.offline,p.volume,p.reduced][i]
		text(420,273+69*i,["离线连刷","战斗音效","减少画面特效"][i],24,WHITE)
		btn(979,248+69*i,198,48,"开启" if current else "关闭",["offline_toggle","sound","reduced"][i],1 if current else 0)
	text(420,472,"自动打断策略",20,GOLD)
	btn(627,447,263,45,"只显示暴击飘字  "+("开" if p.crits_only else "关"),"crits",1 if p.crits_only else 0)
	btn(904,447,272,45,"放大按钮和详情  "+("开" if p.large else "关"),"large",1 if p.large else 0)
	for i in 3:
		btn(420+i*254,505,238,48,POLICIES[i],"policy:"+str(i),1 if p.policy==i else 0)
	text(419,589,"仅已通关地图可离线重复。暂停不计时，手动打断离线时只断重击。",20,MUTED)
	btn(420,642,164,58,"操作说明","help")
	btn(604,642,174,58,"存档目录","folder")
	btn(798,642,163,58,"立即保存","save",1)
	btn(981,642,188,58,"保存并退出","quit")

func introduction() -> void:
	icon(93,800,293,76)
	text(800,368,"已解锁梅山、六门主动技能和第一个辅助槽",24,CREAM,"c")
	if not p.history.is_empty() and not p.history[0]["items"].is_empty():
		fit(800,421,"首次掉落   "+p.history[0].get("names",[nm(p.history[0]["items"][0])])[0]+"   ·   已获入门通货与金币",706,23,AQUA,"c")
	text(800,470,"先在右侧背包选择装备，或到技能页调整招式。新方案下局生效。",20,WHITE,"c")
	text(800,515,"关闭游戏后可按当前倍率重复已通关地图。之后可在设置里调整。",20,MUTED,"c")
	btn(539,557,522,49,"离线连刷     "+("开启" if p.offline else "关闭"),"offline_toggle",1 if p.offline else 0)
	btn(442,647,330,59,"查看背包","first_bag")
	btn(807,647,339,59,"继续远征","first_go",1)

func offline_panel() -> void:
	text(800,293,"离开 %d 分 %d 秒    按 %d 倍速计算"%[int(off.seconds/60.0),int(off.seconds)%60,off.speed],24,CREAM,"c")
	gauge(480,353,640,23,1.0-float(off.left)/maxi(1,off.total),AQUA)
	text(800,430,"胜利 %d 局      战败 %d 局"%[p.wins.reduce(_sum,0)-off.wins,p.losses.reduce(_sum,0)-off.losses],24,WHITE,"c")
	fit(800,481,"铜币 +%d   金币净额 %+d   经验 +%d   装备 +%d"%[p.copper-off.copper,p.gold-off.gold,p.earned_xp-off.xp,p.found-off.found],735,23,AQUA,"c")
	fit(800,529,"通货获得 %d   消耗 %d   回收 %d 铜币   待领 %d 件"%[p.received.reduce(_sum,0)-off.received,p.used.reduce(_sum,0)-off.used,p.recycle_total-off.recycle,p.pending.size()],725,20,MUTED,"c")
	if panel=="offline":
		if off.left>0:text(800,586,"远征已停止，剩余时间没有产生收益。",20,ORANGE,"c")
		btn(555,630,490,58,"查看已入账收益","close",1)
	else:
		text(800,644,"正在逐局结算，退出后可续算",20,GOLD,"c")

func _sum(a,b_value):
	return a+b_value

func help() -> void:
	var lines=[
		"点击左侧远征选图，重复刷装备或自动推进。选择新图会重新开局。",
		"装备和技能调整在下一局生效。点击背包里的锁可解除首件保护。",
		"首领读条时按 R 打断。设置里可以让角色把打断留给重击。",
		"空格暂停或继续，1 / 2 / 4 调整速度，Esc 关闭当前面板。",
		"M 远征   I 管理   C 通货   F 筛选   K 技能   T 天赋   L 战报   F11 全屏",
		"存档每隔一段时间及正常退出时自动写入，离线连刷需要主动开启。"
	]
	for i in lines.size():text(413,271+55*i,lines[i])
	text(414,630,"像素界面    Kenney    /    7Soul1     ·     缝合像素字体    TakWolf",20,GOLD)
	text(414,682,"Godot 4.8     ·     万象深渊  0.2.0-alpha.1",20,MUTED)
