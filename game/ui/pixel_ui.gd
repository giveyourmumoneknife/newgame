extends Control
## Fixed 1600x900 design coordinates. Godot's viewport scales both clicks and pixels.
const F10 = preload("res://art/p10.ttf")
const F12 = preload("res://art/p12.ttf")
const GOLD = "efc57d"
const CREAM = "ffe6aa"
const MUTED = "9eb0ab"
const WHITE = "ebe5d5"
const AQUA = "75e7bb"
const ORANGE = "ffaf57"
const RED = "ff9376"
const DARK = "101c24"
const QUAL = ["普通","精制","稀有","传世"]
const QCOL = ["bcc5c0","84c2ec","f4d473","ffaa4b"]
const SLOTS = ["blade","offhand","helm","coat","gloves","boots","ring","amulet"]
const PARTS = ["武器","副手","头部","胸部","手部","脚部","法环","宝珠"]
const ART = {
	"base.blade":475,"base.shield":"umbrella","base.focus":124,"base.helm":29,
	"base.coat":6,"base.gloves":106,"base.boots":13,"base.ring":"ring","base.amulet":17,
	"U01":135,"U02":204,"U03":383,"U04":35,"U05":"banner","U06":"staff","U07":"ring","U08":30,"U09":4,"U10":11,
	"skill.poison_arrow":299,"skill.chain_lightning":343,"skill.rapid_shot":223,"skill.shield_bash":35,"skill.summon":226,"skill.sweep":336,
	"dot":301,"counter":291,"minion":226,"assist.a":"dog","assist.b":"fox","assist.c":"deer"
}
const SKILL_TEXT = ["击中近敌，获得护盾","毒雾覆盖附近目标","连续发射三箭","基础最多命中四个敌人","召唤单位持续攻击","四段近身范围攻击"]
const SUP_TEXT = ["格挡 +15%，直击 ×80%","中毒，每秒造成持续伤害","速度 +25%，伤害 ×90%","目标 +2，伤害 ×90%",
	"格挡后反击","暴击率 +15%","上限 +1，伤害 ×90%","范围减半，直击 ×135%",
	"中毒目标倒下后传播","首击 ×140%，目标 -1","攻击间隔缩短，存续缩短","吸取伤害的 5%"]
const CORE_TEXT = ["中毒 ×180%，毒雾直击 ×70%","跳跃伤害保留 95%，多跳一次","暴伤 +100%，未暴击箭伤 ×80%","格挡反击 ×150%，主动直击 ×75%","召唤 ×150%，主动直击 ×50%","半血以下近身直击 ×150%，生命 ×85%"]
const PET_TEXT = ["主动暴击后追击，暴击率 +3%","每三秒攻击两名敌人，中毒增伤 +15%","每秒回血，半血时额外治疗"]
const MOD_TEXT = ["敌方生命 +35%","普攻间隔 ×80%","敌方护甲 +90","敌方毒抗 +25%","自身雷抗 -20%","每波增援 2 个","治疗量 ×60%","物理直击 ×130%"]
const POLICIES = ["手动打断","见读条就用","只打断重击"]
const MODES = ["单次","重复","推进"]
const FILTERS = ["保留全部","回收普通","回收至精制","回收至稀有"]
var game = preload("res://core/session.gd").new()
var store = preload("res://core/save_store.gd").new()
var arena = preload("res://ui/arena.gd").new()
var p: Dictionary:
	get: return game.p
var b: Dictionary:
	get: return game.b
var reading_font:=SystemFont.new()
var textures := {}
var trial_tier:=0
var trial_recipe:=0
var trial_uses:=1
var trial_gold:=0
var trial_units:=0
var selected_op:=0
var selected_affix:=0
var group_id:=0
var donor_uid:=-1
var forge_uid:=-1
var forge_report:=""
var vault_back:=""
var bag_min:=0
var bag_max:=100
var bag_q:=-1
var bag_base:=-1
var bag_stat:=-1
var bag_best:=8
var auto_attr:=1
var auto_second:=-1
var auto_tier:=8
var auto_count:=10
var auto_money:=20
var auto_safe:=true
var auto_match_all:=true
var chosen_tab:=0
var vault_idx:=0
const BASE_KEYS=["blade","bow","shield","focus","helm","coat","gloves","boots","ring","amulet"]
const BASE_LABELS=["剑","弓","防御副手","术法副手","头部","胸部","手部","脚部","法环","宝珠"]
const KEEP_STEPS=[0,5,12,20,30,40,55,70,85,95]

func _init() -> void:
	reading_font.font_names=PackedStringArray(["Microsoft YaHei UI","Microsoft YaHei","Noto Sans CJK SC","Source Han Sans SC","PingFang SC"])
	reading_font.antialiasing=TextServer.FONT_ANTIALIASING_GRAY
	var backups:Array[Font]=[F12]
	reading_font.fallbacks=backups

func label_item(it:Dictionary) -> String:
	return game.economy.item_name(game.loot,it)

func gear_art(it:Dictionary) -> String:
	if it.is_empty():return ""
	if it.rarity==3:return it.id
	return "goods/"+it.base_id.trim_prefix("base.")+str(game.economy.rank_for(it.ilvl))

func stat_name(id:String) -> String:
	var stat=game.loot.AFFIXES[id][0]
	return nm(stat)+"增伤" if stat.begins_with("skill.") else game.loot.LABELS.get(stat,stat)

func attribute_key(index:int) -> String:
	if index<0:return ""
	return ("P" if index<15 else "S")+("%02d"%(index%15+1))

func stat_label(index:int) -> String:
	return "不限" if index<0 else stat_name(attribute_key(index))

func step_option(arr:Array,current:int,step:int) -> int:
	return arr[posmod(arr.find(current)+step,arr.size())]

func compact(n:int) -> String:
	return "%.1f万"%(n/10000.0) if n>=1000000 else str(n)

func fit(x:float,y:float,t:String,width:float,sz:int=20,c:String=WHITE,align:String="l") -> void:
	if p.get("large",false) and sz>=19:sz+=2
	while sz>14 and reading_font.get_string_size(t,HORIZONTAL_ALIGNMENT_LEFT,-1,sz).x>width:sz-=1
	text(x,y,t,sz,c,align)

var zones: Array = []
var panel := ""
var toast := ""
var toast_time := 0.0
var tooltip := ""
var cursor := Vector2.ZERO
var gear_uid := -1
var bag_marker := -1
var bag_tab := 0
var bag_page := 0
var log_tab := 0
var report_index := 0
var skill_slot := 0
var trial_stage := 0
var trial_mode := 1
var trial_mods := []
var trial_count := -1
var chosen_class := 0
var chosen_pet := 0
var selected_slot := "blade"
var comparison=preload("res://ui/compare.gd").new()
var target_item:=0
var timeline_page:=0
var plan_index:=0
var report_run:={}
var focus_action:=""
var focus_panel:=""
var keyboard_mode:=false
var saved_cursor:=Vector2.ZERO
var last_panel:=""
var detail_back:=""
var pending_action := ""
var confirm_text := ""
var confirm_back := ""
var talent_index := 0
var off := {}
var time_ui := 0.0
var is_new := true
var error_text := ""
var clock_carry := 0.0
var show_logs := []
var last_run := 0

func nm(id) -> String:
	return game.title(id)

func tex(path: String) -> Texture2D:
	if not textures.has(path):
		textures[path] = load("res://art/" + path + ".png")
	return textures[path]

func picture(path: String,x,y,w,h,col:Color=Color.WHITE) -> void:
	draw_texture_rect(tex(path),Rect2(x,y,w,h),false,col)

func icon(id,x,y,side=36) -> void:
	var key = str(ART.get(id,id))
	var path = key if key.begins_with("goods/") else "icons/i"+key
	if key in ["fox","deer"]:
		path = "units/" + key
	var t := tex(path)
	var size_ := t.get_size()
	size_ = (size_ * (float(side) / maxf(size_.x,size_.y))).round()
	var pos = Vector2(x,y) - (size_*0.5).round()
	draw_texture_rect(t,Rect2(pos+Vector2(2,2),size_),false,Color(0.01,0.02,0.03,0.8))
	draw_texture_rect(t,Rect2(pos,size_),false)

func sym(key,x,y,s=32,opacity=1.0) -> void:
	picture("symbols/"+key,x-s/2.0,y-s/2.0,s,s,Color(1,1,1,opacity))

func text(x:float,y:float,t:String,sz:int=20,c:String="ebe5d5",align:String="l",stroke:int=0) -> void:
	var f:Font=reading_font
	var content := t.replace("−","-")
	var width := f.get_string_size(content,HORIZONTAL_ALIGNMENT_LEFT,-1,sz).x
	var px := roundf(x-(width*0.5 if align=="c" else width if align=="r" else 0.0))
	var pos := Vector2(px,roundf(y+(f.get_ascent(sz)-f.get_descent(sz))*0.5))
	if stroke>0:
		draw_string_outline(f,pos,content,HORIZONTAL_ALIGNMENT_LEFT,-1,sz,stroke,Color("10121a"))
	draw_string(f,pos,content,HORIZONTAL_ALIGNMENT_LEFT,-1,sz,Color(c))

func rect(x,y,w,h,col,a=1.0) -> void:
	if w>0 and h>0:
		draw_rect(Rect2(x,y,w,h),Color(Color(col),a))

func edge(x,y,w,h,c="876d48",weight=1) -> void:
	draw_rect(Rect2(x,y,w,h),Color(c),false,weight)

func gauge(x,y,w,h,amount,co,dim="564939",split=0) -> void:
	rect(x-2,y-2,w+4,h+4,"08111a")
	rect(x,y,w,h,dim)
	rect(x+2,y+2,w-4,h-4,"0c141c")
	var extent = roundi((w-8)*clampf(amount,0,1))
	if extent<1: return
	var cc := Color(co)
	for j in h-8:
		draw_line(Vector2(x+4,y+4+j),Vector2(x+4+extent,y+4+j),cc.darkened(0.37*j/(h-8.0)))
	draw_line(Vector2(x+4,y+4),Vector2(x+4+extent,y+4),cc.lightened(0.4),2)
	for j in range(1,split):
		rect(x+roundi(float(j)*w/split),y+4,2,h-8,"20131b",0.55)

func zone(x,y,w,h,action:String,tip:String="",light:=true) -> bool:
	var r := Rect2(x,y,w,h)
	zones.append([r,action,tip])
	var hover = r.has_point(cursor)
	if hover and light:
		draw_rect(r,Color(1,0.84,0.48,0.09))
	return hover

func btn(x,y,w,h,t:String,action:String,style:=0,sz=20,tip="") -> void:
	picture("symbols/button%d" % style,x,y,w,h)
	fit(x+w*0.5,y+h*0.5,t,w-12,sz,[GOLD,"d6ffd9",CREAM,"98aaa8"][style],"c")
	if action!="":
		zone(x,y,w,h,action,tip)

func mini_slot(x,y,id,quality=0,selected=false,sz=64) -> void:
	var pad = 5.0*sz/64.0
	picture("symbols/slot%d" % (quality+1),x-pad,y-pad,sz+2*pad,sz+2*pad)
	if quality>=0 and id!="":
		icon(id,x+sz*0.5,y+sz*0.5,sz-16)
	if selected:
		edge(x-1,y-1,sz+2,sz+2,"ffcd68",2)
		for dx in [0,1]:
			for dy in [0,1]:
				rect(x-2+dx*(sz-10),y-2+dy*sz,12,4,"fff0a6")
				rect(x-2+dx*sz,y-2+dy*(sz-10),4,12,"fff0a6")

func item_for(uid:int) -> Dictionary:
	for item in p.bag:
		if item.uid == uid:
			return item
	return {}

func bag_items() -> Array:
	var arr := []
	for item in p.bag:
		var category = 1 if item.slot in ["blade","offhand"] else (3 if item.slot in ["ring","amulet"] else 2)
		if bag_tab!=0 and bag_tab!=category:continue
		if item.ilvl<bag_min or item.ilvl>bag_max:continue
		if bag_q>=0 and item.rarity!=bag_q:continue
		if bag_base>=0 and item.base_id!="base."+BASE_KEYS[bag_base]:continue
		if (bag_stat>=0 or bag_best<8) and not item.affixes.any(func(a):return (bag_stat<0 or a.id==attribute_key(bag_stat)) and a.tier<=bag_best):continue
		arr.append(item)
	return arr

func message(t:String,seconds=2.5) -> void:
	toast=t
	toast_time=seconds

func show_tooltip() -> void:
	var target = ""
	var hovered = false
	var anchor=cursor
	for z in zones:
		if keyboard_mode and focus_action!="" and z[1]==focus_action:
			target=z[2]
			anchor=z[0].get_center()
			draw_rect(z[0],Color(CREAM),false,2)
		elif not keyboard_mode and z[0].has_point(cursor):
			target=z[2]
			hovered=true
	mouse_default_cursor_shape=Control.CURSOR_POINTING_HAND if hovered else Control.CURSOR_ARROW
	if target=="" or toast_time>0:
		return
	var width = reading_font.get_string_size(target,HORIZONTAL_ALIGNMENT_LEFT,-1,20).x+28
	var x = clampf(anchor.x-width*0.5,4,1596-width)
	var y = anchor.y-53 if anchor.y>65 else anchor.y+30
	rect(x,y,width,39,"0b1620",0.97)
	edge(x,y,width,39)
	text(x+14,y+19,target,20,CREAM)
