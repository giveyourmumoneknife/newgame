extends "res://ui/workshop.gd"
## Snapshot the fields changed by the order. Nothing else can advance while
## an order is applied; either the entire order is saved or its changes revert.

var confirmed_rolls:=0

func _checkpoint(keys:Array) -> Dictionary:
	var old={}
	for key in keys:
		var value=p[key]
		old[key]=value.duplicate(true) if value is Array or value is Dictionary else value
	return old

func _finish_order(snapshot:Dictionary,err:String,notice:String) -> bool:
	if err.is_empty() and save_order():
		message(notice,3.3)
		return true
	for key in snapshot:p[key]=snapshot[key]
	message(err if err!="" else "保存失败，已还原物品与费用。请检查磁盘。",5.0)
	return false

func save_order() -> bool:
	return false

func _apply_order(batch:bool) -> void:
	var item=item_for(forge_uid)
	if item.is_empty() or operation_uid!=forge_uid or p.level<5:
		message("当前物品已变化，请重新选择")
		return
	var before=_checkpoint(["bag","gold","wallet","used"])
	if not batch:
		var err=game.forge.apply(game.loot,p,forge_uid,selected_op,_selection(),donor_uid)
		var result=game.economy.list[selected_op].action+"完成   ·   -%d 金币"%game.forge.costs[selected_op]
		if selected_op==15:result="异变完成    "+item.get("mutation","")
		if _finish_order(before,err,result):
			auto_summary=result
			selected_affix=0
			donor_uid=-1
			if item.get("mutated",false):panel=""
		return
	var times=0
	var fee:int=game.forge.costs[game.forge.ALTER]
	var limit=mini(confirmed_rolls,mini(auto_count,floori(auto_money/float(fee))))
	confirmed_rolls=0
	var reason=auto_reason(item)
	while times<limit and reason.is_empty():
		reason=game.forge.apply(game.loot,p,forge_uid,2)
		if not reason.is_empty():break
		times+=1
		reason=auto_reason(item)
	if times==0:
		message(reason if reason!="" else "预算不足")
		return
	if reason.is_empty():reason="达到次数或预算上限"
	var receipt="%s   ·   甘露 ×%d   ·   消耗 %d 金币"%[reason,times,times*fee]
	if _finish_order(before,"",receipt):auto_summary=receipt

func _ask_order(batch:bool) -> void:
	var item=item_for(forge_uid)
	if item.is_empty() or p.level<5:return
	operation_uid=forge_uid
	if batch:
		var stop=auto_reason(item)
		if stop!="":
			auto_summary=stop
			message(stop)
			return
		var fee:int=game.forge.costs[game.forge.ALTER]
		var n=mini(mini(p.wallet[2],auto_count),floori(mini(auto_money,p.gold)/float(fee)))
		if n<1:
			message("本次预算不足以重塑一次")
			return
		confirmed_rolls=n
		selected_op=2
		forge_report="最多消耗甘露 ×%d、金币 %d。未命中保留末次结果。"%[n,n*fee]
		prompt("forge_batch","对"+label_item(item)+"自动重塑，最多 %d 次？"%n)
		return
	var err=game.forge.check(game.loot,p,forge_uid,selected_op,_selection(),donor_uid)
	if not err.is_empty():
		message(err)
		return
	var detail=game.economy.list[selected_op]
	forge_report=detail.effect
	if selected_op in [10,11]:
		forge_report="选中   "+game.loot.describe(item)[selected_affix+1]+"   ·   "+("同侧换词，保留档位" if selected_op==10 else "保护一次")
	if selected_op==14:
		var donor=item_for(donor_uid)
		forge_report="主件 #%d   消耗 %s #%d（物等 %d）"%[forge_uid,label_item(donor),donor.uid,donor.ilvl]
	if selected_op==9:forge_report="定向增加  ·  "+CAT_NAMES[group_id]+"类词缀"
	if selected_op==7:
		var options=item.affixes.filter(func(a):return not a.get("fixed",false) and not a.get("guard",false))
		forge_report="随机移除一条，每条可变词缀的移除率为 1/%d"%options.size()
	prompt("forge_risk" if selected_op in [14,15] else "forge_once","%s %s，消耗%s ×1 和 %d 金币？"%[detail.action,label_item(item),detail.name,game.forge.costs[selected_op]])

func prompt(action:String,description:String) -> void:
	pending_action=action
	confirm_back=panel
	confirm_text=description
	panel="confirm"

func _work(cmd:String,arg:int) -> void:
	match cmd:
		"vault":
			vault_back="craft" if panel=="craft" else ""
			if vault_back=="craft":vault_idx=selected_op
			panel="vault"
		"vselect":vault_idx=arg
		"vmap":
			if arg>p.cleared:message("请先通关上一张地图")
			else:
				trial_stage=arg
				trial_tier=0
				trial_mods=[]
				trial_recipe=0
				trial_uses=1
				trial_gold=p.reserve_gold
				trial_units=p.reserve_units
				trial_count=-1
				trial_mode=1
				panel="map"
		"exchange":
			if arg<1 or p.copper<1000*arg:message("铜币不足，1000 铜币可兑换 1 枚金币")
			else:prompt("convert:"+str(arg),"消耗 %d 铜币，兑换 %d 金币？"%[1000*arg,arg])
		"convert":
			var snap=_checkpoint(["copper","gold"])
			_finish_order(snap,game.economy.convert(p,arg),"已兑换 %d 金币"%arg)
		"craft":
			var it=item_for(arg)
			if it.is_empty():return
			if p.level<5:message("改制在 5 级开放")
			elif it.locked:message("请先点击名称右侧的锁，解除装备保护")
			elif it.get("mutated",false):message("已异变，不能继续改制")
			elif it.rarity==3:message("传世装备的效果固定，无法改制")
			else:
				gear_uid=arg
				forge_uid=arg
				bag_marker=arg
				selected_op=[0,2,4][it.rarity]
				selected_affix=0
				auto_summary=""
				donor_uid=-1
				panel="craft"
		"recipe":selected_op=arg
		"pool":group_id=arg
		"affix":selected_affix=arg
		"ask_forge":_ask_order(false)
		"ask_batch":_ask_order(true)
		"forge_risk":prompt("forge_once","最终确认   ·   "+("融合将消耗副件" if selected_op==14 else "异变结果无法撤回"))
		"forge_once","forge_batch":_apply_order(cmd=="forge_batch")
		"materials":
			donor_page=0
			panel="materials"
		"dp":donor_page+=arg
		"donor":
			var err=game.forge.eligible(game.loot,p,forge_uid,14,-1,arg)
			if err!="":message(err)
			else:
				donor_uid=arg
				panel="craft"
		"auto_forge":
			var it=item_for(forge_uid)
			if it.get("rarity",-1)!=1:message("自动重塑仅用于精制装备")
			else:
				selected_op=2
				auto_summary=""
				panel="auto_forge"
		"targets":
			target_slot=arg
			option_back=panel
			panel="targets"
		"pick":
			if target_slot==0:bag_stat=arg
			elif target_slot==1:auto_attr=arg
			else:auto_second=arg
			panel=option_back
		"min_tier":auto_tier=8 if auto_tier==1 else auto_tier-1
		"match_all":auto_match_all=not auto_match_all
		"roll_count":auto_count=step_option([1,5,10,20,50,100,500],auto_count,1)
		"roll_gold":auto_money=step_option([2,4,8,16,20,50,100,200,500,1000],auto_money,1)
		"roll_safe":auto_safe=not auto_safe
		"map_forge":panel="map_forge"
		"tier":
			if arg>game.economy.tier_cap(p,trial_stage):message("先通关车迟国，再逐阶挑战")
			else:trial_tier=arg
		"quality":
			if trial_stage>=p.cleared and arg>0:message("请先打通该地图的普通难度")
			else:trial_recipe=arg
		"uses":trial_uses=step_option([1,5,10,30,100],trial_uses,1)
		"gold_floor":trial_gold=step_option([0,10,50,100,500,1000,5000],trial_gold,1)
		"unit_floor":trial_units=step_option([0,1,5,10,20,50,100],trial_units,1)
		"protect":panel="protect"
		"keep","keep_down":
			if arg==5:p.auto_stop=not p.auto_stop
			else:
				var k=["white","high","bow","summon","good"][arg]
				if arg<2:p.keep[k]=step_option(KEEP_STEPS,p.keep[k],-1 if cmd=="keep_down" else 1)
				else:p.keep[k]=not p.keep[k]
			game.dirty=true
		"crits":
			p.crits_only=not p.crits_only
			arena.crits_only=p.crits_only
			game.dirty=true
		"large":
			p.large=not p.large
			game.dirty=true
		"search":
			search_from="manage" if panel=="manage" else ""
			bag_tab=0
			panel="search"
		"lo":bag_min=clampi(bag_min+arg,0,bag_max)
		"hi":bag_max=clampi(bag_max+arg,bag_min,100)
		"rarity":bag_q=arg
		"kind":bag_base=arg
		"best":bag_best=8 if bag_best==1 else bag_best-1
		"reset_search":
			bag_min=0
			bag_max=100
			bag_q=-1
			bag_base=-1
			bag_tab=0
			bag_best=8
			bag_stat=-1
			bag_page=0
		"show_bag":
			bag_page=0
			gear_uid=-1
			panel=""
		"rewards":
			if p.history.is_empty():return
			report_run=p.history[clampi(report_index,0,p.history.size()-1)]
			panel="rewards"
