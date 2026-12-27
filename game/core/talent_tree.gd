extends RefCounted
## Each branch occupies seven bits, from the first ordinary node to the core.
## The free central node is implicit. Keep the bit mask as an int64 in saves.

const BRANCHES := 6
const WIDTH := 7
const RING_NODE := 2
const CORE := WIDTH - 1
const VALID_MASK := (1 << (BRANCHES * WIDTH)) - 1
const BRANCH_MASK := (1 << WIDTH) - 1

func _bit(branch: int, idx: int) -> int:
	return 1 << (branch * WIDTH + idx)

func _valid(branch: int, idx: int) -> bool:
	return branch >= 0 and branch < BRANCHES and idx >= 0 and idx < WIDTH

func _count_bits(mask: int) -> int:
	var n := 0
	while mask != 0:
		mask &= mask - 1
		n += 1
	return n

func _current(p: Dictionary) -> int:
	if p.has("talent_mask"):
		return int(p.talent_mask) & VALID_MASK
	# Legacy saves have a prefix length per branch. Until the first commit
	# derive the mask without mutating the player's configuration on preview.
	var lengths: Array = p.get("talents", [])
	var mask := 0
	for branch in mini(BRANCHES, lengths.size()):
		var n := clampi(int(lengths[branch]), 0, WIDTH)
		mask |= ((1 << n) - 1) << (branch * WIDTH)
	return mask

func active(p: Dictionary, branch: int, idx: int) -> bool:
	return _valid(branch, idx) and (_current(p) & _bit(branch, idx)) != 0

func count(p: Dictionary) -> int:
	return _count_bits(_current(p))

func _neighbors(branch: int, idx: int) -> int:
	var links := 0
	if idx > 0:
		links |= _bit(branch, idx - 1)
	if idx < CORE:
		links |= _bit(branch, idx + 1)
	if idx == RING_NODE:
		links |= _bit((branch + BRANCHES - 1) % BRANCHES, RING_NODE)
		links |= _bit((branch + 1) % BRANCHES, RING_NODE)
	return links

func _connected(mask: int) -> int:
	# Flood from every lit first node, including paths that travel backwards
	# down another branch after crossing the ring. A branch need not be a prefix.
	var reached := 0
	for branch in BRANCHES:
		reached |= mask & _bit(branch, 0)
	var frontier := reached
	while frontier != 0:
		var next := 0
		for branch in BRANCHES:
			if (frontier & (BRANCH_MASK << (branch * WIDTH))) == 0:
				continue
			for idx in WIDTH:
				if (frontier & _bit(branch, idx)) != 0:
					next |= _neighbors(branch, idx)
		frontier = next & mask & ~reached
		reached |= frontier
	return reached

func preview(p: Dictionary, branch: int, idx: int) -> Dictionary:
	var current := _current(p)
	var result := {"ok":false, "reason":"", "removed":0, "mask":current}
	if not _valid(branch, idx):
		result.reason = "无效的天赋节点"
		return result
	var selected := _bit(branch, idx)
	if (current & selected) != 0:
		var kept := _connected(current & ~selected)
		result.ok = true
		result.mask = kept
		result.removed = _count_bits(current & ~kept)
		return result
	var available := clampi(int(p.get("level", 1)), 1, 20) - 1
	if _count_bits(current) >= available:
		result.reason = "没有可用的天赋点"
		return result
	if idx != 0 and (_neighbors(branch, idx) & current) == 0:
		result.reason = "先点亮相邻节点。各分支的第三点可以横向相连"
		return result
	result.ok = true
	result.mask = current | selected
	return result

func commit(p: Dictionary, mask: int) -> void:
	var next_mask := mask & VALID_MASK
	# The caller may be confirming a preview created before a profile change.
	if _count_bits(next_mask) > clampi(int(p.get("level", 1)), 1, 20) - 1:
		return
	if _connected(next_mask) != next_mask:
		return
	var totals := []
	for branch in BRANCHES:
		totals.append(_count_bits((next_mask >> (branch * WIDTH)) & BRANCH_MASK))
	p.talent_mask = next_mask
	p.talents = totals

func reset(p: Dictionary) -> void:
	commit(p, 0)
