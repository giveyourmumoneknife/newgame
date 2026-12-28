extends RefCounted
## Presentation only. State snapshots are read-only, even on killing blows.
## Visual time comes only from advance(), so pausing also stops the particles.
const DIR := "res://art/units/"
const HERO := Vector2(430, 464)
const PET := Vector2(240, 477)
const BOSS := Vector2(834, 464)
const PETS := {"assist.a":"dog", "assist.b":"fox", "assist.c":"deer"}
const AURA := Color("75fff0")
const SUN := Color("ffe698")
const BLOOD := Color("ff8060")
const MIST := Color("9cec74")
const BOLT := Color("95caff")
const WHITE := Color("fffde0")
const DIGITS := "0123456789!+-"
const MAX_UNITS := 5
const ROW_GAP := [0, 0, 119, 99, 77]
const ROW_SCALE := [0.0, 2.5, 2.1, 1.8, 1.4]

var reduced: bool = false
var crits_only: bool = false
var _elapsed := 0.0
var _fx: Array[Dictionary] = []
var _figures := {}
var _tex := {}
var _masks := {}
var _wave := -1
var _last_tick := -1
var _swing := 10.0
var _pet_leap := 10.0
var _recoil := 10.0

func reset() -> void:
	_figures.clear()
	_fx.clear()
	_wave = -1
	_last_tick = -1
	_elapsed = 0.0
	_swing = 10.0
	_pet_leap = 10.0
	_recoil = 10.0

func _art(key: String) -> Texture2D:
	if not _tex.has(key):
		_tex[key] = load(DIR + key + ".png")
	return _tex[key]

func _flash(key: String) -> Texture2D:
	if not _masks.has(key):
		var src := _art(key).get_image()
		if src.is_compressed():
			src.decompress()
		src.convert(Image.FORMAT_RGBA8)
		for y in src.get_height():
			for x in src.get_width():
				if src.get_pixel(x, y).a > 0.0:
					src.set_pixel(x, y, Color.WHITE)
		_masks[key] = ImageTexture.create_from_image(src)
	return _masks[key]

func advance(dt: float) -> void:
	if dt <= 0.0:
		return
	_elapsed += dt
	_swing += dt
	_pet_leap += dt
	_recoil += dt
	for i in range(_fx.size() - 1, -1, -1):
		var f := _fx[i]
		f.t += dt
		if f.t > f.life:
			_fx.remove_at(i)
	for uid in _figures.keys():
		var actor: Dictionary = _figures[uid]
		actor.hurt += dt
		actor.attack += dt
		actor.spawn += dt
		if actor.down >= 0.0 and actor.hurt >= 0.0:
			actor.down += dt
			if actor.down > 0.35:
				_figures.erase(uid)
				continue
		var dest: Vector2 = actor.dest
		var pos: Vector2 = actor.pos
		actor.pos = pos.lerp(dest, 1.0 - exp(-11.0 * dt))

# Rows and sprite sizes stay fixed for the whole wave. Survivors can advance
# into an empty space in their own row without jumping across the field.
func _place(actor: Dictionary, column: int, dist: float) -> Vector2:
	if actor.boss:
		return BOSS
	var x := 623.0 + float(actor.stride) * column + 18.0 * (int(actor.row) % 2)
	x += clampf((dist - 150.0) * 0.18, 0.0, 62.0)
	return Vector2(x, actor.y)

func _formation(line: Array, visible_ids: Dictionary) -> void:
	_figures.clear()
	var rows := 1 if line.size() <= 3 else (2 if line.size() <= 8 else (3 if line.size() <= 12 else 4))
	var columns := ceili(float(line.size()) / rows)
	var stride := minf(138.0, 320.0 / maxi(1, columns - 1))
	for i in line.size():
		var foe: Dictionary = line[i]
		var uid := int(foe.uid)
		if not visible_ids.has(uid):
			continue
		var id := str(foe.id)
		var boss := id.begins_with("boss.")
		var art := id.replace(".", "_") if boss else id.get_slice(".", 1)
		var row := i % rows
		var y := 465.0 if rows == 1 else 497.0 - row * int(ROW_GAP[rows])
		var zoom := 3.0
		if not boss:
			var size := _art(art).get_size()
			var height := 138.0 if rows == 1 else float(ROW_GAP[rows]) - 15.0
			zoom = minf(ROW_SCALE[rows], minf(height / size.y, (stride - 6.0) / size.x))
		var actor := {
			"boss":boss, "uid":uid, "art":art, "row":row, "y":y,
			"zoom":zoom, "stride":stride, "life":1.0, "moving":false,
			"spawn":0.0, "down":-1.0, "hurt":10.0, "attack":10.0
		}
		actor.pos = _place(actor, floori(float(i) / rows), float(foe.get("dist", 150)))
		actor.dest = actor.pos
		_figures[uid] = actor

func _sync(b: Dictionary, events: Array = []) -> void:
	_last_tick = int(b.get("tick", 0))
	var wave := int(b.get("wave", 0))
	var enemies: Array = b.get("enemies", [])
	var living := {}
	var rebuild := wave != _wave
	for foe in enemies:
		living[int(foe.uid)] = true
		if not _figures.has(int(foe.uid)):
			rebuild = true
	if rebuild:
		_wave = wave
		# Include lethal hits on the spawn tick, but omit prior deaths when
		# loading a mid-wave save. Older saves have no formation snapshot.
		var visible_ids := living.duplicate()
		for e in events:
			if e.get("kind") == "hit":
				visible_ids[int(e.target)] = true
		_formation(b.get("formation", enemies), visible_ids)
	var next_column := [0, 0, 0, 0]
	for foe in enemies:
		var uid := int(foe.uid)
		if not _figures.has(uid):
			continue
		var actor: Dictionary = _figures[uid]
		var dist := float(foe.get("dist", 150))
		actor.moving = not actor.boss and dist > 150.0 and int(foe.get("range", 150)) == 150
		actor.dest = _place(actor, next_column[actor.row], dist)
		next_column[actor.row] += 1
		actor.life = clampf(float(foe.hp) / maxf(1, foe.max_hp), 0.0, 1.0)
	for actor in _figures.values():
		if not living.has(actor.uid) and actor.down < 0:
			actor.down = 0.0

func _unit_pos(index: int) -> Vector2:
	return Vector2(327 + 61 * index, 489 + (index % 2) * 10)

func _effect(kind: String, start: Vector2, finish: Vector2, color: Color, secs: float, delay: float = 0.0) -> Dictionary:
	var effect := {"kind":kind, "start":start, "end":finish, "color":color, "life":secs, "t":-delay}
	_fx.append(effect)
	while _fx.size() > 100:
		_fx.pop_front()
	return effect

func _number(pos: Vector2, label: String, color: Color, big: bool, delay: float = 0.0, critical: bool = false) -> void:
	if crits_only and not critical:
		return
	var width := (24.0 if big else 18.0) * label.length()
	var p := pos
	var side := -1.0 if p.x > 580.0 else 1.0
	for i in 12:
		var lane := (i + 1) >> 1
		var sign_x := -1.0 if i % 2 == 0 else 1.0
		p.x = clampf(pos.x + lane * 73.0 * side * sign_x, 164 + width / 2, 1065 - width / 2)
		p.y = maxf(235, pos.y - (i % 3) * 34)
		var clear := true
		for other in _fx:
			if other.kind != "number" or other.t > 0.57:
				continue
			if absf(other.start.x - p.x) < 7.0 + (other.width + width) / 2 and absf(other.start.y - maxf(other.t, 0) * 56 - p.y) < 34:
				clear = false
				break
		if clear:
			break
	var f := _effect("number", p, p, color, 0.67, delay)
	f.label = label
	f.width = width
	f.big = big
	f.critical = critical

func _group_id(e: Dictionary) -> String:
	return "%d/%s/%d/%d" % [int(e.get("tick", 0)), str(e.get("source", "")), int(e.get("action", 0)), int(e.get("crit", false))]

# Suppress overlapping labels for multi-target attacks without merging combat
# events. Critical and ordinary hits always have separate subtotals.
func _hit_groups(events: Array) -> Dictionary:
	var groups := {}
	for e in events:
		if e.get("kind") != "hit":
			continue
		var key := _group_id(e)
		if not groups.has(key):
			groups[key] = {"count":0, "total":0, "shown":false}
		groups[key].count += 1
		groups[key].total += int(e.get("amount", 0))
	return groups

func ingest(events: Array, b: Dictionary) -> void:
	_sync(b, events)
	var groups := _hit_groups(events)
	var arc := false
	var origin := HERO + Vector2(125, -126)
	var last_lightning := origin
	var count := 0
	for e in events:
		var src := str(e.get("source", ""))
		var kind := str(e.get("kind", ""))
		var amount := int(e.get("amount", 0))
		var uid := int(e.get("uid", -1) if kind == "hurt" else e.get("target", -1))
		var actor: Dictionary = _figures.get(uid, {})
		var boss := bool(actor.get("boss", false))
		var feet: Vector2 = actor.get("pos", Vector2(756, 464))
		var zoom := float(actor.get("zoom", 2.0))
		var hit := feet - (Vector2(66, 139) if boss else Vector2(4, 23) * zoom)
		var aim := HERO + Vector2(27, -93)
		var pop := feet - (Vector2(106, 220) if boss else Vector2(2, 46 * zoom + 15))
		match kind:
			"cast":
				if src.begins_with("skill."):
					_swing = 0.0
			"hit":
				var color := AURA
				var delay := 0.07
				match src:
					"skill.rapid_shot", "skill.poison_arrow", "assist.a", "assist.b", "minion":
						var from := origin
						color = SUN
						if src.begins_with("assist."):
							_pet_leap = 0.0
							from = PET + Vector2(87, -80)
							color = BOLT if src == "assist.a" else MIST
						elif src == "minion":
							var index := 0
							for unit in b.get("summons", []):
								if unit.get("action", 0) == e.get("action", 0):
									break
								index += 1
							from = _unit_pos(index % MAX_UNITS) + Vector2(24, -43)
						elif src == "skill.poison_arrow":
							color = MIST
						delay = 0.135
						_effect("shot", from, hit, color, delay)
					"skill.chain_lightning":
						color = BOLT
						delay = 0.04 + count * 0.03
						_effect("bolt", last_lightning, hit, color, 0.17, delay * 0.7)
						last_lightning = hit
						count += 1
					"dot":
						color = MIST
						delay = 0.0
					_:
						if src != "skill.sweep":
							color = SUN
						if not arc:
							_swing = 0.0
							var f := _effect("slash", HERO, hit, color, 0.27)
							f.reverse = int(e.get("segment", 0)) % 2 == 1
							arc = true
				if not actor.is_empty():
					actor.hurt = -delay
					if int(e.get("hp", 1)) <= 0:
						actor.down = 0.0
				var crit := bool(e.get("crit", false))
				var group: Dictionary = groups[_group_id(e)]
				var multi: bool = group.count >= 3
				_effect("spark" if multi else "burst", hit, hit, color, 0.23 if multi else 0.28, delay)
				if multi and group.shown:
					continue
				group.shown = true
				var label := str(amount) + ("!" if crit else "")
				if multi:
					label = ("暴击 " if crit else "群伤 ") + str(group.total)
				_number(pop, label, SUN if crit else (WHITE if color == AURA else color), crit, delay, crit)
			"hurt":
				var color := BLOOD
				if e.get("element") == "poison":
					color = MIST
				if e.get("element") == "lightning":
					color = BOLT
				if not actor.is_empty():
					actor.attack = 0.0
				if src.begins_with("cast.c"):
					_effect("bolt", aim - Vector2(55, 166), aim, BOLT, 0.23, 0.04)
				else:
					_effect("shot", hit, aim, color, 0.14)
				_effect("burst", aim, aim, color, 0.25, 0.13)
				if amount > 0:
					_recoil = -0.13
					_number(HERO - Vector2(0, 188), "-" + str(amount), BLOOD, src.ends_with("heavy"), 0.13)
				elif int(e.get("absorbed", 0)) > 0:
					_number(HERO - Vector2(0, 188), "吸收", BOLT, false, 0.13)
			"heal":
				if src == "assist.c":
					_pet_leap = 0.0
				_number(HERO - Vector2(48, 174), "+" + str(amount), AURA, false)
				_effect("rise", aim, aim, AURA, 0.49)
			"block", "shield":
				_effect("guard", aim, aim, BOLT, 0.31)
				if kind == "block":
					_number(HERO - Vector2(40, 193), "格挡", BOLT, false)
			"interrupt":
				_effect("bolt", origin, hit, SUN, 0.19)
				_effect("burst", hit, hit, SUN, 0.38)
				_number(pop, "打断", SUN, true)
				if not actor.is_empty():
					actor.hurt = 0.0
			"summon":
				_effect("rise", _unit_pos(maxi(0, amount - 1)), aim, SUN, 0.45)

func _shadow(c: Control, feet: Vector2, width: float) -> void:
	for i in range(-3, 4):
		var span := roundf(width * (1 - float(i * i) / 13))
		c.draw_rect(Rect2(feet.x - span / 2, feet.y + i * 3, span, 3), Color(0.06, 0.04, 0.1, 0.48))
	c.draw_rect(Rect2(feet.x - width * 0.32, feet.y - 2, width * 0.64, 5), Color(0.05, 0.04, 0.08, 0.44))

func _star(c: Control, center: Vector2, color: Color, radius: float) -> void:
	var r := roundf(radius)
	var pos := center.round()
	c.draw_rect(Rect2(pos - Vector2(r, 1), Vector2(2*r, 3)), color)
	c.draw_rect(Rect2(pos - Vector2(1, r), Vector2(3, 2*r)), color)
	if r > 6:
		c.draw_rect(Rect2(pos - Vector2(3, 3), Vector2(7, 7)), color)

func _hero(c: Control) -> void:
	var frame := [0,1,0,2][int(_elapsed * 4.3) % 4] as int
	var lunge := 0.0
	if _swing < 0.31 and not reduced:
		frame = [3,4,5,6,7,7,0][mini(6, int(_swing / 0.043))]
		lunge = 33.0 * sin(_swing * PI / 0.31)
	if _recoil >= 0 and _recoil < 0.16 and not reduced:
		frame = 8
		lunge -= 16.0 * sin(_recoil * PI / 0.16)
	var pt := HERO + Vector2(roundf(lunge / 3) * 3, 0)
	_shadow(c, pt, 178)
	var src := Rect2(frame * 99, 0, 99, 80)
	var dest := Rect2(pt + Vector2(-121, -240), Vector2(297, 240))
	c.draw_texture_rect_region(_art("swordsman"), dest, src)
	if not reduced and _recoil >= 0 and _recoil < 0.09:
		c.draw_texture_rect_region(_flash("swordsman"), dest, src, Color(1.0, 0.6, 0.42, 0.6))

# Torso and planted feet use separate strips. Overlap the seam when the
# upper body drops, instead of resampling the face or scaling the silhouette.
func _sprite(c: Control, key: String, feet: Vector2, move: int, opacity: float, flash: bool, zoom: float = 3.0) -> void:
	var tex := _art(key)
	var size := tex.get_size()
	var pos := (feet - Vector2(size.x * 0.5, size.y) * zoom).round()
	var split := floorf(size.y * 0.77)
	var body := Rect2(0, 0, size.x, split)
	var legs := Rect2(0, split, size.x, size.y - split)
	var dst_top := Rect2(pos + Vector2(0, roundf(move * zoom)), (body.size * zoom).round())
	var dst_bottom := Rect2(pos + (legs.position * zoom).round(), (legs.size * zoom).round())
	var tint := Color(1, 1, 1, opacity)
	c.draw_texture_rect_region(tex, dst_bottom, legs, tint)
	c.draw_texture_rect_region(tex, dst_top, body, tint)
	if flash and not reduced:
		var bright := Color(1, 0.97, 0.8, opacity * 0.65)
		c.draw_texture_rect_region(_flash(key), dst_bottom, legs, bright)
		c.draw_texture_rect_region(_flash(key), dst_top, body, bright)

func _monster(c: Control, actor: Dictionary, cast: Dictionary) -> void:
	var feet: Vector2 = actor.pos
	var boss := bool(actor.boss)
	var zoom := float(actor.zoom)
	var phase := _elapsed * 3.9 + int(actor.uid) * 1.76
	var step := int(sin(phase) > 0.25)
	var opacity := 1.0
	if not reduced:
		if actor.moving:
			feet.y -= roundf(absf(sin(phase * 3)) * 2.0 * zoom)
		if actor.hurt >= 0 and actor.hurt < 0.17:
			feet.x += 6 * roundf(sin(actor.hurt * 62))
		if actor.attack < 0.29:
			feet.x -= roundf(11 * sin(PI * actor.attack / 0.29) * zoom)
			step = 2
		if actor.down >= 0.14:
			opacity = clampf((0.35 - actor.down) / 0.21, 0.0, 1.0)
			feet.y += (1.0 - opacity) * 18
			feet.x += (1.0 - opacity) * 12
	if boss and not cast.is_empty() and not reduced:
		var pct := 1.0 - float(cast.left) / maxf(1.0, cast.total)
		var color := BLOOD if cast.get("heavy", false) else SUN
		for i in 14:
			var t := fposmod(_elapsed * 0.9 + 0.618 * i, 1)
			var pt := feet + Vector2(cos(i * 2.4 + _elapsed) * 153, -t * 225)
			_star(c, pt, Color(color, sin(t * PI)), 3 + pct * 5)
	_shadow(c, Vector2(feet.x + (14 if boss else 0), actor.pos.y), 224.0 if boss else 39.0 * zoom)
	_sprite(c, actor.art, feet, step, opacity, actor.hurt >= 0 and actor.hurt < 0.08, zoom)

func _health(c: Control, a: Dictionary) -> void:
	var width := roundf(16.0 * float(a.zoom)) * 2.0
	var p: Vector2 = a.pos.round() + Vector2(-width / 2, 4)
	c.draw_rect(Rect2(p - Vector2(2, 2), Vector2(width + 4, 9)), Color("161529"))
	c.draw_rect(Rect2(p - Vector2(1, 1), Vector2(width + 2, 7)), Color("b28350"))
	c.draw_rect(Rect2(p, Vector2(width, 5)), Color("431e2a"))
	var span := ceilf(a.life * width)
	c.draw_rect(Rect2(p, Vector2(span, 5)), Color("bc343d"))
	c.draw_rect(Rect2(p, Vector2(span, 2)), Color("ff8960"))

func _trail(c: Control, f: Dictionary, t: float, tint: Color) -> void:
	var start: Vector2 = f.start
	var to: Vector2 = f.end
	if f.kind == "shot":
		var p := start.lerp(to, t)
		var v := (to - start).normalized()
		var ortho := v.orthogonal()
		for i in 7:
			var tail := p - v * i * 10
			var radius := float(7 - i)
			c.draw_line(tail.round(), (tail - v * 14).round(), Color(tint, (7 - i) * 0.12), radius * 2)
		c.draw_line((p - v * 41).round(), p.round(), WHITE, 3)
		c.draw_colored_polygon(PackedVector2Array([p + v * 10, p - v * 9 + ortho * 8, p - v * 5, p - v * 9 - ortho * 8]), WHITE)
		return
	var v := (to - start).normalized().orthogonal()
	var points := PackedVector2Array([start])
	for i in range(1, 13):
		var p := start.lerp(to, i / 13.0)
		var jitter := cos(20.5 * i + floorf(f.t * 34.0)) * 13 + sin(i * 5) * 9
		var q := p + v * jitter
		points.append(q.snapped(Vector2(3, 3)))
		if i % 4 == 1:
			c.draw_polyline(PackedVector2Array([q, p + v * 30, p + v * 44 + Vector2(18, -9)]), tint, 2)
	c.draw_polyline(points + PackedVector2Array([to]), Color(tint, 0.47), 12)
	c.draw_polyline(points + PackedVector2Array([to]), tint, 7)
	c.draw_polyline(points + PackedVector2Array([to]), WHITE, 3)

func _effect_draw(c: Control, f: Dictionary) -> void:
	var t := clampf(f.t / f.life, 0, 1)
	var tint: Color = f.color
	var base: Vector2 = f.end
	var fade := 1.0 - t
	match f.kind:
		"guard":
			c.draw_arc(base, 76 + t * 17, -1.3, 1.3, 17, Color(tint, fade), 6)
			c.draw_arc(base, 88 + t * 17, -1.1, 1.1, 17, Color(WHITE, fade), 3)
		"shot", "bolt":
			_trail(c, f, t, tint)
		"rise":
			for i in 8:
				var center: Vector2 = f.start + Vector2(cos(i * 4) * 48, -t * 85 + 31 * sin(i * 7))
				_star(c, center, Color(tint, fade), 8)
		"slash":
			var pivot := Vector2(434, 201)
			var w := clampf(base.x + 18 - pivot.x, 249, 480) / 354.0
			pivot.x += 84 * (t - 0.4)
			pivot.y += 21 * (0.5 - t)
			var dst := Rect2(pivot, Vector2(432 * w, 273))
			if f.reverse:
				dst.position.y += 8
				dst.size.y *= -1
			var col := Color(1, 1, 1) if tint == AURA else Color(1.0, 0.78, 0.38)
			col.a = minf(1, fade * 1.95)
			c.draw_texture_rect(_art("crescent"), dst, false, col)
			for i in 31:
				var u := fposmod(i * 0.618 + t * 0.23, 1.0)
				var x := 75.0 + 263.0 * u
				var y := 224.0 - u * u * 164 + 33 * sin(i * 36.421)
				var p := pivot + Vector2(x * w, 273 - y if f.reverse else y)
				if i % 6 == 0:
					_star(c, p, Color(WHITE, col.a), 9 * fade + 3)
				else:
					c.draw_rect(Rect2(p.round(), Vector2(6, 3)), Color(tint, col.a))
		"spark":
			_star(c, base, Color(tint, fade), 17 * fade)
			for i in 4:
				var offset := Vector2.from_angle(i * PI * 0.5 + 0.7) * sqrt(t) * 29.0
				_star(c, base + offset, Color(WHITE, fade), 5 * fade)
		"burst":
			for i in 12:
				var v := Vector2.from_angle(i * 2.4)
				var length := 42.0 + (i % 5) * 11
				var offset := v * length * sqrt(t)
				var p := base + offset + Vector2(0, t * t * 27)
				c.draw_line(p.round(), (p - v * fade * 24).round(), Color(tint if i % 2 else WHITE, fade), 3.0)
			_star(c, base, Color(WHITE, fade), 26 * fade)

func _float_label(c: Control, f: Dictionary) -> void:
	var t := clampf(f.t / f.life, 0.0, 1.0)
	var p: Vector2 = f.start
	p.y -= 9 if reduced else roundf(42.0 * sqrt(t))
	var tint: Color = f.color
	var label: String = f.label
	if not DIGITS.contains(label.left(1)):
		c.call("text", p.x, p.y, label, 30 if f.big else 24, tint.to_html(false), "c", 1)
		return
	var scale := 2.0 if f.big else 1.5
	if t < 0.11 and not reduced:
		scale += 0.25
	var stride := 12.0 * scale
	p.x -= stride * (label.length() - 1) / 2
	tint.a = minf(1, (1 - t) * 6)
	var size := Vector2(26, 27) * scale
	for i in label.length():
		var index := DIGITS.find(label[i])
		var pos := p - size / 2 + Vector2(stride * i, 0)
		c.draw_texture_rect_region(_art("numbers"), Rect2(pos.round(), size), Rect2(index * 26, 0, 26, 27), tint)

func draw(canvas: Control, b: Dictionary, _time: float) -> void:
	# A tick with no combat event can still change melee positions.
	if _wave != int(b.get("wave", 0)) or _last_tick != int(b.get("tick", 0)):
		_sync(b)
	var cast: Dictionary = b.get("cast", {})
	var pet := str(b.get("stats", {}).get("pet", ""))
	if PETS.has(pet):
		var p := PET
		if _pet_leap < 0.32 and not reduced:
			var t := _pet_leap / 0.32
			p += Vector2(66 * sin(PI * t), -117 * t * (1 - t))
		_shadow(canvas, Vector2(p.x, PET.y), 119)
		if pet == "assist.a":
			p.y += 6
		_sprite(canvas, PETS[pet], p, int(sin(_elapsed * 5) > 0.2), 1.0, false)
	_hero(canvas)
	var actors: Array = _figures.values()
	actors.sort_custom(func(a, d): return a.pos.y < d.pos.y)
	for actor in actors:
		_monster(canvas, actor, cast)
	for actor in actors:
		if not actor.boss and actor.down < 0:
			_health(canvas, actor)
	for i in mini(int(b.get("units", 0)), MAX_UNITS):
		var unit := _unit_pos(i)
		_shadow(canvas, unit, 40)
		var bob := 0.0 if reduced else 4.0 * sin(_elapsed * 7 + i)
		canvas.draw_texture_rect(_art("soldier"), Rect2(unit.x - 27, unit.y - 60 + roundf(bob), 54, 60), false)
	if not reduced:
		for f in _fx:
			if f.t >= 0.0 and f.kind != "number":
				_effect_draw(canvas, f)
	for f in _fx:
		if f.t >= 0.0 and f.kind == "number" and (not crits_only or f.critical):
			_float_label(canvas, f)
