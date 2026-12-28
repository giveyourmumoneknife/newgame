extends RefCounted
## The caller owns the dialog border, close control and navigation.
## The preview replaces a slot in a separate gear dictionary, never in the live profile.

const PRIMARY := ["atk", "hp", "armor", "crit", "block", "speed", "crit_multi", "poison_res", "lightning_res"]
const DAMAGE := ["physical", "poison", "lightning", "spell", "attack", "minion", "hit", "dot", "counter", "projectile", "area", "melee"]
const SKILLS := ["skill.poison_arrow", "skill.chain_lightning", "skill.rapid_shot", "skill.shield_bash", "skill.summon", "skill.sweep"]
const MAIN_LABELS := {
	"atk":"攻击力", "hp":"生命", "armor":"护甲", "crit":"暴击率", "block":"格挡率",
	"speed":"速度", "crit_multi":"暴击伤害", "poison_res":"毒抗", "lightning_res":"雷抗",
}

func draw(ui, it: Dictionary) -> void:
	if it.is_empty():
		ui.text(800, 416, "这件装备已经不在背包中", 24, ui.MUTED, "c")
		ui.btn(410, 660, 208, 52, "返回背包", "close")
		return
	var current: Dictionary = ui.p.gear.get(it.slot, {})
	var slot_index: int = ui.SLOTS.find(it.slot)
	var part: String = ui.PARTS[slot_index] if slot_index >= 0 else "装备"
	_card(ui, 410, current, "已穿戴", part, false)
	_card(ui, 806, it, "背包候选", part, true)

	# stats() reads only profile fields and equipped items. Avoid copying a large
	# bag or battle history on each redraw.
	var preview: Dictionary = ui.p.duplicate()
	preview.gear = ui.p.gear.duplicate()
	preview.gear[it.slot] = it
	var before: Dictionary = ui.game.loot.stats(ui.p)
	var after: Dictionary = ui.game.loot.stats(preview)
	var changes := _changes(ui, before, after)
	ui.text(414, 509, "面板变化", 24, ui.GOLD)
	var extra := maxi(0, changes.size() - 6)
	var hint := "仅列面板数值，特殊效果见上方"
	if extra > 0:
		hint = "另有 %d 项变化，可在上方对照词缀" % extra
	ui.text(1182, 509, hint, 20, ui.MUTED, "r")
	if changes.is_empty():
		ui.rect(410, 534, 778, 103, "11222a")
		ui.text(799, 570, "装备前后面板数值相同", 24, ui.CREAM, "c")
		ui.text(799, 606, "触发条件与技能效果请对照两侧说明", 20, ui.MUTED, "c")
	else:
		for i in range(mini(6, changes.size())):
			var x := 410 + 396 * (i % 2)
			var y := 534 + 38 * floori(i / 2.0)
			_change_row(ui, x, y, changes[i])
	ui.btn(410, 660, 208, 52, "返回背包", "close")
	ui.text(791, 686, "下一局生效", 20, ui.MUTED, "c")
	ui.btn(964, 660, 224, 52, "装备并关闭", "wear:" + str(it.uid), 1)

func _card(ui, x: int, item: Dictionary, heading: String, part: String, candidate: bool) -> void:
	var accent: String = ui.AQUA if candidate else ui.GOLD
	ui.rect(x, 239, 382, 245, "10222b" if candidate else "111e26")
	ui.edge(x, 239, 382, 245, "497365" if candidate else "665637")
	ui.rect(x + 1, 240, 380, 33, "20403b" if candidate else "322e27")
	ui.text(x + 15, 256, heading, 20, accent)
	ui.text(x + 366, 256, part, 20, ui.MUTED, "r")
	if item.is_empty():
		ui.mini_slot(x + 161, 313, "", -1, false, 60)
		ui.text(x + 191, 411, "此部位尚未穿戴", 20, ui.MUTED, "c")
		return
	var tint: String = ui.QCOL[item.rarity]
	ui.mini_slot(x + 16, 283, ui.gear_art(item), item.rarity, false, 58)
	ui.text(x + 92, 296, ui.label_item(item), 24, tint)
	ui.text(x + 92, 326, "%s    物品等级 %d" % [ui.QUAL[item.rarity], item.ilvl], 20, ui.MUTED)
	if item.get("locked", false):
		ui.sym("lock", x + 352, 305, 24)
	var lines: Array = ui.game.loot.describe(item)
	ui.rect(x + 11, 350, 360, 27, "23353a")
	if not lines.is_empty():
		ui.text(x + 21, 363, lines[0], 20, ui.CREAM)
	if lines.size() == 1:
		ui.text(x + 21, 404, "无额外词缀", 20, ui.MUTED)
	for i in range(1, lines.size()):
		var two=lines.size()>5
		var dx=(i-1)%2 if two else 0
		var dy=floori((i-1)/2.0) if two else i-1
		ui.fit(x+9+182*dx,394+25*dy,lines[i],179 if two else 355,18 if two else 20,tint)

func _changes(ui, before: Dictionary, after: Dictionary) -> Array:
	var order := PRIMARY.duplicate()
	for key in before.skills:
		if key in SKILLS:
			order.append(key)
	order.append_array(DAMAGE)
	for key in SKILLS:
		if key not in order:
			order.append(key)
	var rows := []
	for key in order:
		var a := int(before.get(key, 0))
		var b := int(after.get(key, 0))
		if a == b:
			continue
		var label: String = MAIN_LABELS.get(key, ui.game.loot.LABELS.get(key, ""))
		if key in SKILLS:
			label = ui.nm(key) + "增伤"
		var suffix := "" if key in ["hp", "atk", "armor"] else "%"
		rows.append({"label":label, "a":a, "b":b, "delta":b-a, "suffix":suffix})
	# Keep the first gain and first loss visible even when the two items
	# change more than six attributes.
	if rows.size() > 6:
		for i in range(1, rows.size()):
			if int(rows[0].delta) * int(rows[i].delta) < 0:
				if i >= 6:
					rows.insert(5, rows.pop_at(i))
				break
	return rows

func _change_row(ui, x: int, y: int, row: Dictionary) -> void:
	var positive: bool = row.delta > 0
	var tint: String = ui.AQUA if positive else ui.RED
	ui.rect(x, y, 382, 34, "192e31" if positive else "342429")
	ui.rect(x, y, 3, 34, tint)
	ui.text(x + 12, y + 17, row.label, 20, ui.WHITE)
	ui.text(x + 191, y + 17, str(row.a) + row.suffix, 20, ui.MUTED, "r")
	ui.text(x + 209, y + 17, ">", 20, ui.GOLD, "c")
	ui.text(x + 277, y + 17, str(row.b) + row.suffix, 20, ui.CREAM, "r")
	var sign := "+" if positive else ""
	ui.text(x + 369, y + 17, sign + str(row.delta) + row.suffix, 20, tint, "r")
