extends "res://ui/panels.gd"

func draw_panel() -> void:
	super.draw_panel()
	match panel:
		"timeline":draw_timeline()
		"atlas":draw_atlas()
		"plans":draw_plans()
	if panel in ["skill","role","talent","pet","manage","craft","report","plans","compare","map","atlas","timeline","settings","vault","materials","auto_forge","search","targets","protect","rewards","map_forge"]:
		var banner="暂停中" if p.paused else (MODES[p.mode]+"中" if p.mode>0 else "战斗中")
		btn(380,776,179,46,banner+"  "+str(p.speed)+"×","pause",0,20,"空格  暂停或继续")
		if not b.cast.is_empty():
			var state="已预约" if game.manual else "冷却中" if b.interrupt_cd>0 else "按 R 打断"
			btn(586,776,630,46,"%s   %.1f 秒     %s"%[nm(b.cast.id),b.cast.left/20.0,state],"interrupt",2,20)
		else:
			text(593,798,"第 %d 局    %s    生命 %d / %d"%[p.runs,nm(b.stage.id),b.hp,b.max_hp],20,WHITE)

func draw_plans() -> void:
	text(414,256,"保存主动、辅助、天赋和灵宠。载入后保留当前装备。",20,MUTED)
	var plans=p.get("plans",[{}, {}, {}])
	for i in 3:
		var config=plans[i]
		var y=295+136*i
		rect(409,y,778,119,DARK)
		text(425,y+27,"方案 %d"%(i+1),20,GOLD)
		if config.is_empty():
			text(537,y+57,"尚未保存",20,MUTED)
		else:
			text(429,y+75,nm(config.pet),20,AQUA)
			for j in 2:
				var skill=config.skills[j]
				if skill=="":continue
				var pos=y+36+j*45
				icon(skill,560,pos,32)
				text(588,pos,nm(skill),20,CREAM)
				var supps=config.supports[j].map(func(id):return nm(id))
				text(710,pos,"、".join(supps) if supps.size()>0 else "无辅助",20,MUTED)
		btn(944,y+34,108,52,"覆盖" if not config.is_empty() else "保存","plan_save:"+str(i))
		btn(1063,y+34,108,52,"载入","recall:"+str(i) if not config.is_empty() else "",1 if not config.is_empty() else 3)

func draw_atlas() -> void:
	var unique_ids=game.loot.UNIQUE_IDS
	for i in 10:
		var x=419+i*77
		mini_slot(x,251,unique_ids[i],3,target_item==i,60)
		zone(x,251,60,60,"target:"+str(i),nm(unique_ids[i]))
	var id=unique_ids[target_item]
	text(417,362,nm(id),24,ORANGE)
	text(417,407,game.loot.entries[id].get("role",""),20,MUTED)
	for i in game.loot.UNIQUE_TEXT[id].size():
		text(417,460+i*39,game.loot.UNIQUE_TEXT[id][i],20,CREAM)
	rect(769,340,1,293,"60523b")
	text(794,362,"每件掉落为该装备的概率",20,GOLD)
	for i in 3:
		var map_id=game.MAPS[i]
		var rate=game.loot.unique_chance(map_id,id)
		var special=id in game.loot.stages[map_id].featured
		var pos=422+i*78
		text(793,pos,nm(map_id),20,AQUA if special else WHITE)
		text(931,pos,"%.4f%%"%(rate*100.0),20,CREAM)
		btn(1047,pos-24,137,48,"选地图" if i<=p.cleared else "未解锁","travel:"+str(i),1 if i<=p.cleared else 3)
	text(418,686,"青色地图中，该装备的权重为普通权重的三倍。选图后需确认出发。",20,MUTED)

func draw_timeline() -> void:
	var r=report_run
	if r.is_empty():return
	var recorded=r.get("hits_log",[])
	var pages=maxi(1,ceili(recorded.size()/7.0))
	timeline_page=clampi(timeline_page,0,pages-1)
	text(414,255,"第 %d 局   %s    %s"%[r.run,nm(game.MAPS[r.stage]),"通关" if r.result=="win" else "战败" if r.result=="loss" else "超时"],24,CREAM)
	text(1182,255,"治疗 %d    护盾吸收 %d    打断 %d"%[r.get("healed",0),r.get("absorbed",0),r.interrupts],20,AQUA,"r")
	var resists=r.get("resists",[0,0])
	var headline="毒抗 %d%%    雷抗 %d%%"%[resists[0],resists[1]]
	if not r.hit.is_empty():
		headline+="     末次承伤   %s   -%d    打断冷却 %.1f 秒"%[nm(r.hit.source),r.hit.amount,r.hit.interrupt_cd/20.0]
	text(414,305,headline,20,MUTED)
	var verbs={"hurt":"受击","block":"格挡","heal":"恢复","shield":"护盾","interrupt":"打断","cast":"读条"}
	for i in 7:
		var idx=timeline_page*7+i
		if idx>=recorded.size():break
		var line=recorded[idx]
		var y=359+i*39
		if i%2==0:rect(410,y-17,778,35,"14242c")
		text(425,y,"%.2f 秒"%(line[0]/20.0),20,MUTED)
		text(575,y,verbs[line[1]],20,RED if line[1]=="hurt" else GOLD if line[1]=="cast" else AQUA)
		text(703,y,nm(line[2]),20,WHITE)
		var value="成功" if line[1]=="interrupt" else "%.1f 秒"%(line[3]/20.0) if line[1]=="cast" else str(line[3])
		text(963,y,value,20,CREAM,"r")
		if line[4]>=0:text(1176,y,"余血 %d"%line[4],20,MUTED,"r")
	if recorded.is_empty():text(798,475,"最后 10 秒没有受击、治疗或首领读条记录",20,MUTED,"c")
	btn(410,651,185,57,"返回战报","close")
	btn(736,651,136,57,"较新","page:-1")
	text(960,681,"%d / %d"%[timeline_page+1,pages],20,CREAM,"c")
	btn(1051,651,136,57,"较早","page:1")
