extends SceneTree
## Run with --headless --path game --script res://tests/save_test.gd
## All files are created in a new test-only folder and are individually removed.
const Store := preload("res://core/save_store.gd")
var count := 0
var failures := 0

func check(condition: bool, description: String) -> void:
	count += 1
	if not condition:
		failures += 1
		push_error(description)

func sample(step: int) -> Dictionary:
	return {
		"p":{"gold":step, "bag":[{"uid":9223372036854775806}], "skills":["skill.summon",""]},
		"b":{"rng":-9007199254740995, "queue":{12:["状态", true]}},
		"unix_ms":1700000000000 - step,
	}

func write_bytes(path: String, bytes: PackedByteArray) -> void:
	var file := FileAccess.open(path, FileAccess.WRITE)
	if file == null:
		check(false, "could not create test fixture")
		return
	check(file.store_buffer(bytes), "could not write test fixture")
	file.close()

func _init() -> void:
	var folder := ProjectSettings.globalize_path("user://save_test_%d_%d" % [OS.get_process_id(), Time.get_ticks_usec()])
	if DirAccess.make_dir_absolute(folder) != OK:
		push_error("could not create isolated test directory")
		quit(1)
		return
	var store = Store.new()
	store.prefix = folder.path_join("fixture")
	var a: String = store.prefix + ".a.dat"
	var b: String = store.prefix + ".b.dat"
	check(store.read().is_empty() and store.message.is_empty(), "empty slot")
	for i in range(1, 6):
		var snap := sample(i)
		check(store.write(snap), "write %d: %s" % [i, store.message])
		snap.p.gold = 0
		var reader = Store.new()
		reader.prefix = store.prefix
		var loaded: Dictionary = reader.read()
		check(loaded == sample(i), "restart lost data or precision for save %d" % i)
		if loaded.has("p"):
			loaded.p.bag.clear()
			check(reader.read() == sample(i), "read leaked references")
	check(FileAccess.file_exists(a) and FileAccess.file_exists(b), "missing second slot")
	var clean_a := FileAccess.get_file_as_bytes(a)
	var clean_b := FileAccess.get_file_as_bytes(b)
	if clean_a.size() > 56 and clean_b.size() > 56:
		check(not store.write({"p":{}, "b":{}, "unix_ms":2.0}), "invalid timestamp accepted")
		var invalid := sample(99)
		invalid.b.object = RefCounted.new()
		check(not store.write(invalid), "accepted a live object")
		check(store.read() == sample(5), "rejected write changed latest data")
		write_bytes(b + ".tmp", clean_a.slice(0, 27))
		check(store.read() == sample(5), "partial temporary file was loaded")
		# Damage a non-header byte while preserving the original file length.
		var damaged := clean_a.duplicate()
		damaged[damaged.size() - 1] ^= 1
		write_bytes(a, damaged)
		check(store.read() == sample(4) and not store.message.is_empty(), "checksum fallback")
		check(store.write(sample(6)) and store.message.is_empty(), "could not repair failed slot")
		check(store.read() == sample(6), "failed to load repaired snapshot")
		check(FileAccess.get_file_as_bytes(b) == clean_b, "repair overwrote confirmed backup")
		write_bytes(a, clean_a.slice(0, 28))
		check(store.read() == sample(4) and not store.message.is_empty(), "truncated file fallback")
		write_bytes(b, clean_b.slice(0, 7))
		check(store.read().is_empty() and not store.message.is_empty(), "unrecoverable slots were ignored")
		check(not store.write(sample(7)), "overwrote damaged-only slots")
		check(FileAccess.get_file_as_bytes(b) == clean_b.slice(0, 7), "damaged data was lost")
		# Simulate a future format with a valid checksum; it must remain read-only.
		var header := clean_a.slice(0, Store.HEADER_SIZE)
		header.encode_u32(4, Store.FORMAT + 1)
		var payload := clean_a.slice(Store.HEADER_SIZE + Store.DIGEST_SIZE)
		var future: PackedByteArray = header + store._digest(header, payload) + payload
		write_bytes(a, future)
		write_bytes(b, clean_b)
		check(store.read().is_empty() and not store.message.is_empty(), "future version not detected")
		check(not store.write(sample(8)), "future format overwrite permitted")
		check(FileAccess.get_file_as_bytes(a) == future, "future file modified")
		write_bytes(a, clean_a)
		# A directory in place of the inactive temp path provokes a failed commit.
		if FileAccess.file_exists(b + ".tmp"):
			DirAccess.remove_absolute(b + ".tmp")
		check(DirAccess.make_dir_absolute(b + ".tmp") == OK, "could not block temp path")
		check(not store.write(sample(9)), "blocked temporary write succeeded")
		check(store.read() == sample(5), "lost last good save on failed write")
		DirAccess.remove_absolute(b + ".tmp")
	for path in [a, b, a + ".tmp", b + ".tmp"]:
		if FileAccess.file_exists(path):
			DirAccess.remove_absolute(path)
	check(DirAccess.remove_absolute(folder) == OK, "test fixture cleanup")
	print("save_test: %d checks, %d failures" % [count, failures])
	quit(1 if failures > 0 else 0)
