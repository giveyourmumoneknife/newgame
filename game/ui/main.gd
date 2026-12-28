extends "res://ui/transactions.gd"

var batch_end := -1
var quit_retry_until := 0
var next_save := 5.0
var stamp := 0
var closed := false
var sounds:Dictionary = {}
var audio_pool:Array = []
var audio_next := 0
var last_sound := {}
var lock_dir := ""
var test_mode := false

func _ready() -> void:
	store.prefix="user://v02"
	test_mode = "--isolated" in OS.get_cmdline_user_args()
	if test_mode:
		store.prefix="user://qa_%d"%OS.get_process_id()
	else:
		if not _acquire_save_lock():
			error_text="无法取得存档写入权。请检查是否已有游戏在运行。"
			panel="failed"
			return
	get_tree().auto_accept_quit=false
	get_window().min_size=Vector2i(960,540)
	if DisplayServer.get_name()!="headless" and not test_mode:
		var available=DisplayServer.screen_get_usable_rect(get_window().current_screen)
		var ratio=minf(1.0,minf(available.size.x/1600.0,(available.size.y-66)/900.0))
		get_window().size=Vector2i(1600*ratio,900*ratio)
		get_window().move_to_center()
	_audio_init()
	var saved=store.read()
	var legacy=false
	if not test_mode and saved.is_empty() and store.message.is_empty():
		var old=preload("res://core/save_store.gd").new()
		saved=old.read()
		if saved.is_empty() and not old.message.is_empty():store.message=old.message
		else:legacy=not saved.is_empty()
	if saved.is_empty():
		if not store.message.is_empty():
			error_text="未能安全读取存档，请保留原文件并检查备份。"
			panel="failed"
			return
		game.create(0,0,1)
		panel="new"
	else:
		if saved.get("schema",0)!=(1 if legacy else 2) or not saved.p.has("runs") or not saved.b.has("stage"):
			error_text="当前版本不支持这份存档，请保留原文件。"
			panel="failed"
			return
		if legacy:
			game.upgrade(saved.p,saved.b)
			is_new=false
			stamp=_now()
			last_run=p.runs
			arena.reduced=p.reduced
			if p.tutorial:panel="first"
			if save_game():message("旧存档已保留。已转换铜币并补发首胜通货，本局暂停，旧版离线时间未补算。",9.0)
			queue_redraw()
			return
		game.p=saved.p
		game.b=saved.b
		is_new=false
		clock_carry=saved.get("carry",0.0)
		game.manual=saved.get("manual",false)
		show_logs=saved.get("logs",[])
		off=saved.get("away",{})
		stamp=saved.unix_ms
		if p.tutorial: panel="first"
		_prepare_return(maxi(0,_now()-stamp))
		if stamp>_now()+1000:message("系统时间早于存档，离线时长按零计算",4)
		elif not store.message.is_empty():message("已恢复最近的可用存档",4)
	last_run=p.runs
	arena.reduced=p.reduced
	arena.crits_only=p.crits_only
	set_process(true)
	queue_redraw()

func _acquire_save_lock() -> bool:
	# Directory creation is exclusive. A lock left by a crashed game can be reclaimed.
	var path=ProjectSettings.globalize_path("user://session.lock")
	var owner_path=path.path_join("pid")
	if DirAccess.dir_exists_absolute(path):
		if FileAccess.file_exists(owner_path):
			var pid=int(FileAccess.get_file_as_string(owner_path))
			if pid>0 and OS.is_process_running(pid):return false
			if DirAccess.remove_absolute(owner_path)!=OK:return false
		elif Time.get_unix_time_from_system()-FileAccess.get_modified_time(path)<5:
			return false
		if DirAccess.remove_absolute(path)!=OK:return false
	if DirAccess.make_dir_absolute(path)!=OK:return false
	var file=FileAccess.open(owner_path,FileAccess.WRITE)
	if file==null:
		DirAccess.remove_absolute(path)
		return false
	file.store_string(str(OS.get_process_id()))
	file.close()
	lock_dir=path
	return true

func _exit_tree() -> void:
	if lock_dir.is_empty():return
	var owner_path=lock_dir.path_join("pid")
	if FileAccess.file_exists(owner_path) and int(FileAccess.get_file_as_string(owner_path))==OS.get_process_id():
		DirAccess.remove_absolute(owner_path)
		DirAccess.remove_absolute(lock_dir)

func _now() -> int:
	return int(Time.get_unix_time_from_system()*1000.0)

func _prepare_return(delta_ms:int) -> void:
	if not game.can_catch_up():
		return
	var frames = floori((delta_ms*p.speed+clock_carry)/50.0)
	clock_carry=fmod(delta_ms*p.speed+clock_carry,50.0)
	if off.is_empty():
		if frames<1:return
		off={"left":0,"total":0,"seconds":0.0,"wins":p.wins.reduce(_sum,0),"losses":p.losses.reduce(_sum,0),
			"gold":p.gold,"copper":p.copper,"recycle":p.recycle_total,"received":p.received.reduce(_sum,0),
			"used":p.used.reduce(_sum,0),"xp":p.earned_xp,"found":p.found,"speed":p.speed}
	off.left+=frames
	off.total+=frames
	off.seconds+=delta_ms*0.001
	panel="catch"
	save_game()

func save_order() -> bool:
	return save_game()

func save_game() -> bool:
	if is_new or panel=="failed":
		return false
	stamp=maxi(stamp,_now())
	var ok=store.write({"schema":2,"p":p,"b":b,"unix_ms":stamp,"carry":clock_carry,
		"manual":game.manual,"logs":show_logs,"away":off if panel=="catch" else {}})
	if ok:
		game.dirty=false
		next_save=5.0
	else:
		game.dirty=false
		p.paused=true
		message("存档失败，远征已暂停。请检查磁盘后重试。",6)
		next_save=5.0
	return ok

func _notification(what: int) -> void:
	if what==NOTIFICATION_WM_CLOSE_REQUEST:
		_leave()

func _leave() -> void:
	if closed:return
	if not is_new and panel!="failed" and not save_game() and Time.get_ticks_msec()>=quit_retry_until:
		quit_retry_until=Time.get_ticks_msec()+6000
		message("写入失败。6 秒内再次退出将放弃尚未保存的进度。",6.0)
		return
	closed=true
	get_tree().quit()

func _process(dt:float) -> void:
	if closed:return
	cursor=get_local_mouse_position()
	toast_time=maxf(0,toast_time-dt)
	if panel=="failed":
		queue_redraw()
		return
	next_save-=dt
	if panel=="catch":
		_compute()
	elif not is_new and panel!="offline" and not p.paused:
		var elapsed=dt*p.speed
		time_ui+=elapsed
		arena.advance(elapsed)
		clock_carry+=elapsed*1000.0
		while clock_carry>=50.0 and not p.paused:
			clock_carry-=50.0
			_advance()
		if p.paused:clock_carry=fmod(clock_carry,50.0)
	if not is_new and (next_save<=0.0 or (game.dirty and panel!="catch")):
		save_game()
	queue_redraw()

func _compute() -> void:
	var cutoff = Time.get_ticks_usec()+12000
	while off.left>0 and game.can_catch_up() and Time.get_ticks_usec()<cutoff:
		var used=0
		if game.manual:
			game.step(true)
			used=1
		else:
			used=game.catch_up(mini(500,off.left))
		if used<=0:
			break
		off.left-=used
	if off.left<=0 or not game.can_catch_up():
		arena.reset()
		last_run=p.runs
		panel="offline" if off.total>=200 else ""
		game.note=""
		show_logs.clear()
		_log("离线收益已入账",AQUA)
		save_game()

func _advance() -> void:
	var events=game.step()
	if p.runs!=last_run:
		last_run=p.runs
		arena.reset()
		_log("第 %d 局    %s"%( [p.runs,nm(b.stage.id)]),GOLD)
	if not events.is_empty():
		arena.ingest(events,b)
		for event in events:
			_record(event)
	if not game.note.is_empty():
		_log(game.note,GOLD)
		game.note=""
	if b.result!="" and b.get("logged",false)==false:
		b.logged=true
		if b.result=="win":
			_sound("drop")
			if bag_marker==-1 and panel=="" and p.bag.size()>0:gear_uid=p.bag.back().uid
			if not p.history.is_empty():
				_log("通货   "+game.economy.summary(p.history[0].goods),AQUA)
		else:
			_sound("loss")
	if p.tutorial:
		panel="first"
		game.first_clear=false

func _log(t:String,col:String=WHITE) -> void:
	var secs=int(b.tick/20)
	show_logs.push_front(["%02d:%02d"%[int(secs/60),secs%60],t,col])
	if show_logs.size()>15:show_logs.pop_back()

func _record(e:Dictionary) -> void:
	var t=nm(e.source)
	match e.kind:
		"hit":
			_log(t+(" 暴击造成 " if e.crit else " 命中，造成 ")+str(e.amount)+" 点伤害",GOLD if e.crit else WHITE)
			_sound("crit" if e.crit else "hit")
		"heal": _log(t+" 恢复了 %d 点生命"%e.amount,AQUA)
		"block": _log("格挡 "+t+"，抵消 %d 点伤害"%e.amount,AQUA)
		"hurt":
			if e.amount>0:_log(t+" 造成 %d 点伤害"%e.amount,RED)
		"wave": _log("迎战首领" if b.wave>=b.stage.waves.size() else "第 %d 波"%e.amount,GOLD)
		"cast":
			if e.source.begins_with("cast."):
				_log("首领开始施放 "+t,ORANGE)
				_sound("warn")
		"interrupt":
			_log("成功打断 "+t,AQUA)
			_sound("block")
		"shield": _log(t+" 获得 %d 点护盾"%e.amount,AQUA)
		"summon": _log(t+"    在场 %d 个召唤单位"%e.amount,AQUA)

func _draw() -> void:
	zones.clear()
	if panel!=focus_panel:
		focus_panel=panel
		focus_action="cancel" if panel=="confirm" else ""
	picture("frame",0,0,1600,900)
	if not p.is_empty():
		draw_header()
		draw_stage()
		draw_skills()
		draw_records()
		draw_bag()
	if not panel.is_empty():draw_panel()
	if toast_time>0:
		var w=clampi(int(reading_font.get_string_size(toast,HORIZONTAL_ALIGNMENT_LEFT,-1,20).x)+70,380,1450)
		rect(800-w*0.5,90,w,49,"09141c",0.98)
		edge(800-w*0.5,90,w,49,GOLD)
		text(800,113,toast,20,CREAM,"c")
	show_tooltip()

func _gui_input(e:InputEvent) -> void:
	if e is InputEventMouseMotion:
		keyboard_mode=false
	if e is InputEventMouseButton and e.pressed:
		keyboard_mode=false
		if e.button_index==MOUSE_BUTTON_RIGHT:
			_act("close")
			zones.clear()
			return
		if e.button_index!=MOUSE_BUTTON_LEFT:return
		for i in range(zones.size()-1,-1,-1):
			if zones[i][0].has_point(e.position):
				_act(zones[i][1])
				zones.clear()
				accept_event()
				return

func _navigate(e:InputEventKey) -> void:
	if zones.is_empty() or panel!=focus_panel:return
	var index=-1
	for i in zones.size():
		if zones[i][1]==focus_action:
			index=i
			break
	var forward=e.keycode in [KEY_DOWN,KEY_RIGHT] or (e.keycode==KEY_TAB and not e.shift_pressed)
	if e.keycode in [KEY_ENTER,KEY_KP_ENTER]:
		if index>=0 and keyboard_mode:
			_act(focus_action)
			zones.clear()
			return
	elif index>=0:
		index=posmod(index+(1 if forward else -1),zones.size())
	keyboard_mode=true
	focus_action=zones[maxi(0,index)][1]

func _unhandled_key_input(e: InputEvent) -> void:
	if not e is InputEventKey or not e.pressed or e.echo:return
	if e.keycode==KEY_F11:
		get_window().mode=Window.MODE_WINDOWED if get_window().mode==Window.MODE_FULLSCREEN else Window.MODE_FULLSCREEN
		return
	if e.keycode in [KEY_TAB,KEY_RIGHT,KEY_LEFT,KEY_DOWN,KEY_UP,KEY_ENTER,KEY_KP_ENTER]:
		_navigate(e)
		return
	if panel in ["catch","failed","first","new"]:return
	if e.keycode==KEY_ESCAPE:
		_act("settings" if panel=="" else "close")
		return
	if panel in ["confirm","offline"]:return
	var keys={KEY_SPACE:"pause",KEY_R:"interrupt",KEY_M:"map",KEY_I:"manage",KEY_C:"vault",KEY_F:"search",KEY_K:"skill",KEY_T:"talent",KEY_L:"report",KEY_1:"rate:1",KEY_2:"rate:2",KEY_4:"rate:4"}
	if e.keycode in keys:
		_act("close" if panel==keys[e.keycode] else keys[e.keycode])

func _confirm(action:String,t:String) -> void:
	prompt(action,t)

func _operation(result:String,ok_text:String,build:=false) -> bool:
	if result!="":
		message(result)
		return false
	if build:game.changed()
	message(ok_text)
	game.dirty=true
	return true

func _act(code:String) -> void:
	if code.is_empty():return
	var cmd=code.get_slice(":",0)
	var param=code.get_slice(":",1)
	var arg=param.to_int() if param.is_valid_int() else 0
	if not is_new:_sound("click")
	if cmd=="close" or cmd=="cancel":
		if panel in ["catch","first","new","failed"]:return
		panel={"confirm":confirm_back,"timeline":"report","plans":"skill","atlas":detail_back,"help":"settings",
			"materials":"craft","auto_forge":"craft","vault":vault_back,"targets":option_back,
			"map_forge":"map","protect":"manage","search":search_from,"rewards":"report"}.get(panel,"")
		zones.clear()
		return
	if cmd=="yes":
		panel=confirm_back
		var action=pending_action
		pending_action=""
		_act(action)
		return
	if cmd in ["stop","speed","rate","auto","offline_toggle","policy","sound","reduced","interrupt"]:
		game.dirty=true
	match cmd:
		"class":chosen_class=arg
		"starter":chosen_pet=arg
		"create":
			is_new=false
			game.create(chosen_class,chosen_pet,randi())
			arena.reset()
			time_ui=0.0
			show_logs=[]
			_log("东海龙宫    第 1 波",GOLD)
			panel=""
			save_game()
		"settings","manage","role","help","talent","pet","skill","report":
			panel=cmd
			if panel=="report":report_index=0
		"bag":panel="manage"
		"map":
			trial_tier=p.tier
			trial_recipe=0
			trial_uses=1
			trial_gold=p.reserve_gold
			trial_units=p.reserve_units
			trial_stage=p.stage
			trial_mods=p.mods.duplicate()
			trial_mode=p.mode
			trial_count= -1 if p.tries<1 else p.tries
			panel="map"
		"stage":
			if arg>p.cleared:message("请先通关"+nm(game.MAPS[arg-1]))
			else:
				if trial_stage!=arg:
					trial_tier=0
					trial_recipe=0
				trial_stage=arg
				trial_mods=p.mods.duplicate() if arg==p.stage else []
		"mod":
			if param in trial_mods:trial_mods.erase(param)
			elif param=="M05" and trial_stage!=2:message("该地图没有雷伤")
			elif trial_stage>=p.cleared or trial_mods.size()>=p.cleared-1:message("未开放更多地图词缀")
			else:trial_mods.append(param)
		"tries":
			trial_count={-1:5,5:10,10:30,30:-1}.get(trial_count,-1)
			if trial_mode==0:trial_mode=1
		"mode":
			trial_mode=arg
			if arg!=0 and trial_count==1:trial_count=-1
		"stop":
			p.stop=not p.stop
			panel=""
			message("本局结束后停止" if p.stop else "已取消停止")
		"depart":
			if trial_recipe>0:
				_confirm("depart_now","前往%s，最多付费改制 %d 局？"%[nm(game.MAPS[trial_stage]),trial_uses])
			elif b.result=="" and b.tick>0:_confirm("depart_now","立即前往"+nm(game.MAPS[trial_stage])+"？")
			else:_act("depart_now")
		"depart_now":
			var old_p=game.p.duplicate(true)
			var old_b=game.b
			var old_carry=clock_carry
			var old_manual=game.manual
			game.depart(trial_stage,trial_mods,trial_mode,trial_count,trial_tier,trial_recipe,trial_uses,trial_gold,trial_units)
			clock_carry=0.0
			if save_game():
				arena.reset()
				panel=""
				if b.bill.reason!="":message(b.bill.reason)
				elif b.bill.quality>0:message("本局消耗   "+game.economy.cost_text(b.bill.quality))
			else:
				game.p=old_p
				game.b=old_b
				p.paused=true
				game.manual=old_manual
				clock_carry=old_carry
				message("存档失败，已取消出发并还原费用",5)
		"first_bag","first_go":
			p.tutorial=false
			p.paused=cmd=="first_bag"
			panel=""
			if p.paused:message("点击右侧装备进行换装，空格继续",4)
			save_game()
		"pause":
			if p.paused: game.resume()
			else:p.paused=true
			save_game()
		"speed","rate":p.speed=arg if cmd=="rate" else {1:2,2:4,4:1}[p.speed]
		"interrupt":
			if b.cast.is_empty():message("当前没有可打断的读条")
			elif b.interrupt_cd>0:message("打断冷却中")
			else:
				game.manual=true
				if p.paused:message("已预约打断，继续后生效")
		"auto":
			p.policy=2 if p.policy==0 else 0
			message(POLICIES[p.policy])
		"offline_toggle":p.offline=not p.offline
		"policy":p.policy=arg
		"sound":
			p.volume=not p.volume
			message("音效已开启" if p.volume else "音效已关闭")
		"reduced":
			p.reduced=not p.reduced
			arena.reduced=p.reduced
		"folder":OS.shell_open(ProjectSettings.globalize_path("user://"))
		"save":
			if save_game():message("已保存")
		"quit":_leave()
		"slot":
			panel="skill"
			if arg==1 and p.level<3:message("3 级解锁副槽")
			else:skill_slot=arg
		"link":_operation(game.toggle_support(skill_slot,game.SUPPORTS[arg]),"辅助已更新")
		"tab":log_tab=arg
		"older":report_index+=1
		"newer":report_index-=1
		_:_other(cmd,arg,param)
	if cmd=="skill" and not param.is_empty():
		_operation(game.set_skill(skill_slot,game.SKILLS[arg]),"招式已更新")
	if cmd=="pet" and not param.is_empty():
		var id=game.PETS[arg]
		if id not in p.pets and p.cleared==2 and p.pets.size()==1:
			p.pets.append(id)
		if id not in p.pets:message("该灵宠尚未解锁")
		elif p.pet!=id:
			p.pet=id
			game.changed()
			message("下一局出战  "+nm(id))
	queue_redraw()

func _other(cmd:String,arg:int,param:String) -> void:
	match cmd:
		"branch":talent_index=arg
		"node","untalent":
			talent_index=floori(arg/7.0)
			var preview=game.loot.tree.preview(p,talent_index,arg%7)
			if not preview.ok:
				message(preview.reason)
				return
			if cmd=="node" and preview.removed>1:
				_confirm("untalent:"+param,"这会同时断开其他天赋，共退回 %d 点，继续吗？"%preview.removed)
				return
			game.loot.tree.commit(p,preview.mask)
			game.changed()
		"refund":
			if game.loot.tree.count(p)>0:_confirm("reset_all","退回已分配的所有天赋点？")
		"reset_all":
			game.loot.tree.reset(p)
			game.changed()
			message("已退回全部天赋点")
		"timeline":
			if not p.history.is_empty():
				report_run=p.history[clampi(report_index,0,p.history.size()-1)]
				timeline_page=0
				panel="timeline"
		"page":timeline_page+=arg
		"plans":panel="plans"
		"plan_save":
			if p.has("plans") and not p.plans[arg].is_empty():
				_confirm("store_plan:"+param,"覆盖已保存的方案 %d？"%(arg+1))
			else:_act("store_plan:"+param)
		"store_plan":
			game.store_build(arg)
			message("方案 %d 已保存"%(arg+1))
		"recall":
			game.recall_build(arg)
			panel="skill"
			message("方案 %d 下局生效"%(arg+1))
		"atlas":
			detail_back=panel
			if panel=="map":target_item=game.loot.UNIQUE_IDS.find(game.loot.stages[game.MAPS[trial_stage]].featured[0])
			panel="atlas"
		"target":target_item=arg
		"travel":
			if arg>p.cleared:
				message("请先通关"+nm(game.MAPS[arg-1]))
				return
			_act("map")
			_act("stage:"+param)
		"compare":
			gear_uid=arg
			bag_marker=arg
			panel="compare"
		"wear":
			_act("equip:"+param)
			panel=""
		"gear":selected_slot=param
		"unequip":_operation(game.loot.unequip(p,selected_slot),"已卸下，下局生效",true)
		"category":
			bag_tab=arg
			bag_page=0
			gear_uid=-1
		"prev":bag_page=maxi(0,bag_page-1)
		"next":bag_page+=1
		"item":
			gear_uid=arg
			bag_marker=arg
		"sort":
			p.bag.sort_custom(func(a,d):
				if a.rarity!=d.rarity:return a.rarity>d.rarity
				if a.ilvl!=d.ilvl:return a.ilvl>d.ilvl
				return a.uid>d.uid)
			gear_uid=-1
			bag_page=0
			game.dirty=true
			message("已按品质和等级整理")
		"lock":
			var it=item_for(arg)
			if it.is_empty():return
			_operation(game.loot.lock_item(p,arg),"装备已锁定" if it.locked else "装备已解锁")
		"equip":
			var it=item_for(arg)
			if it.is_empty():return
			var old=p.gear.get(it.slot,{}).get("uid",-1)
			if _operation(game.loot.equip(p,arg),"已装备 "+label_item(it)+"，下局生效",true):
				gear_uid=old
				bag_marker=old
				selected_slot=it.slot
		"salvage":
			var it=item_for(arg)
			if it.is_empty():return
			if it.locked:
				message("已锁定，点击装备名称右侧的锁即可解锁")
				return
			var detail=QUAL[it.rarity]+" · "+label_item(it)
			var action="rare_check:" if it.rarity==3 else "scrap:"
			operation_uid=arg
			_confirm(action+param,"回收%s，获得 %d 铜币？"%[detail,game.loot.price(it)])
		"rare_check":
			var it=item_for(arg)
			if not it.is_empty():_confirm("scrap:"+param,"这是传世装备，确定永久回收"+label_item(it)+"？")
		"scrap":
			if arg!=operation_uid:return
			var old=_checkpoint(["bag","copper"])
			var err=game.loot.salvage(p,arg)
			_finish_order(old,err,"回收铜币 +%d"%(p.copper-old.copper))
		"claim":
			var prev=p.bag.size()
			var err=game.loot.claim(p)
			_operation(err,"已领取 %d 件装备"%(p.bag.size()-prev))
		"filter":
			p.filter=arg
			game.dirty=true
			message("下一局开始"+FILTERS[arg])
		"batch":
			var count=0
			var value=0
			for group in [p.bag,p.pending]:
				for it in group:
					if game.loot._can_auto_salvage(it,arg,p.keep):
						count+=1
						value+=game.loot.price(it)
			if count==0:
				message("没有符合条件的未锁定装备")
				return
			batch_end=p.next_uid
			_confirm("salvage_low:"+param,"回收 %d 件未锁定装备，获得 %d 铜币？"%[count,value])
		"salvage_low":
			var old=_checkpoint(["bag","pending","copper"])
			var err=game.loot.salvage_low(p,arg,batch_end)
			_finish_order(old,err,"批量回收铜币 +%d"%(p.copper-old.copper))
		_:_work(cmd,arg)

# Generate short one-shot UI and action sound effects. The audio never feeds back into simulation.
func _audio_init() -> void:
	for i in 8:
		var player=AudioStreamPlayer.new()
		add_child(player)
		audio_pool.append(player)
	var rng=RandomNumberGenerator.new()
	rng.seed=7364
	for key in ["click","hit","crit","block","drop","warn","loss"]:
		var duration={"click":0.055,"hit":0.095,"crit":0.14,"block":0.15,"drop":0.21,"warn":0.19,"loss":0.25}[key]
		var stream=AudioStreamWAV.new()
		stream.format=AudioStreamWAV.FORMAT_16_BITS
		stream.stereo=false
		stream.mix_rate=22050
		var length=roundi(duration*stream.mix_rate)
		var samples=PackedByteArray()
		samples.resize(length*2)
		var low=0.0
		for i in length:
			var t=float(i)/stream.mix_rate
			var u=float(i)/length
			var noise=rng.randf_range(-1.0,1.0)
			low=lerpf(low,noise,0.32)
			var v=0.0
			match key:
				"click":v=0.2*sin(TAU*t*970.0)+0.7*low
				"hit":v=0.42*sin(TAU*t*(180.0-88.0*u))+low
				"crit":v=0.6*sin(TAU*t*(175.0-80.0*u))+0.5*noise
				"block":v=0.31*sin(TAU*t*1680.0)+0.22*sin(TAU*t*2212.0)+low*0.4
				"warn":v=0.37*sin(TAU*t*(260.0+108.0*u))+0.15*sin(TAU*t*490.0)
				"drop":v=0.3*sin(TAU*t*1280.0)+0.18*sin(TAU*t*1817.0)
				"loss":v=0.56*sin(TAU*t*(138.0-64.0*u))+0.38*low
			var env=minf(1.0,800.0*t)*pow(1.0-u,2.2)
			samples.encode_s16(i*2,roundi(clampf(v*env,-1.0,1.0)*16600.0))
		stream.data=samples
		sounds[key]=stream

func _sound(key:String) -> void:
	if not p.get("volume",false) or not sounds.has(key):return
	var ms=Time.get_ticks_msec()
	if ms-last_sound.get(key,-1000)<80:return
	last_sound[key]=ms
	var player=audio_pool[audio_next]
	audio_next=(audio_next+1)%audio_pool.size()
	player.stream=sounds[key]
	player.volume_db=-6.0 if key in ["hit","click"] else -3.0
	player.play()
