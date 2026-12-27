extends RefCounted
## A and B are self-contained snapshots. Only a verified, renamed file is committed.
## The two generation counters order saves even when the wall clock goes backwards.

const MAGIC := 0x56535857 # WXSV (little endian)
const FORMAT := 1
const HEADER_SIZE := 24 # magic:u32, format:u32, generation:s64, payload size:s64
const DIGEST_SIZE := 32
const MAX_BYTES := 512 * 1024 * 1024
const SLOTS := [".a.dat", ".b.dat"]

var prefix: String = "user://run"
var message: String = ""

func _valid_data(value: Variant) -> bool:
	return value is Dictionary and value.get("p") is Dictionary \
		and value.get("b") is Dictionary and value.get("unix_ms") is int

# Reject references before serialization. var_to_bytes and bytes_to_var also
# intentionally use the non-object variants of Godot's binary codec.
func _plain(value: Variant, depth := 0) -> bool:
	if depth > 64:
		return false
	match typeof(value):
		TYPE_OBJECT, TYPE_CALLABLE, TYPE_SIGNAL, TYPE_RID:
			return false
		TYPE_ARRAY:
			for child in value:
				if not _plain(child, depth + 1):
					return false
		TYPE_DICTIONARY:
			for key in value:
				if key is not String and key is not int and key is not StringName:
					return false
				if not _plain(value[key], depth + 1):
					return false
	return true

func _digest(header: PackedByteArray, payload: PackedByteArray) -> PackedByteArray:
	var ctx := HashingContext.new()
	ctx.start(HashingContext.HASH_SHA256)
	ctx.update(header)
	ctx.update(payload)
	return ctx.finish()

func _read_slot(path: String) -> Dictionary:
	if not FileAccess.file_exists(path):
		return {"status":"absent"}
	var file := FileAccess.open(path, FileAccess.READ)
	if file == null:
		return {"status":"unreadable"}
	var bad := {"status":"bad"}
	var length := file.get_length()
	if length <= HEADER_SIZE + DIGEST_SIZE or length > MAX_BYTES + HEADER_SIZE + DIGEST_SIZE:
		return bad
	var header := file.get_buffer(HEADER_SIZE)
	if header.size() != HEADER_SIZE or header.decode_u32(0) != MAGIC:
		return bad
	var generation := header.decode_s64(8)
	var size := header.decode_s64(16)
	if generation < 1 or size != length - HEADER_SIZE - DIGEST_SIZE:
		return bad
	var signature := file.get_buffer(DIGEST_SIZE)
	var payload := file.get_buffer(size)
	file.close()
	if payload.size() != size or signature != _digest(header, payload):
		return bad
	if header.decode_u32(4) != FORMAT:
		return {"status":"incompatible"}
	if not payload.has_encoded_var(0, false):
		return bad
	var data: Variant = bytes_to_var(payload)
	if not _valid_data(data):
		return bad
	return {"status":"ok", "generation":generation, "data":data, "digest":signature}

func _latest() -> Dictionary:
	var best := {"slot":-1, "generation":0, "data":{}, "blocked":false}
	var damaged := false
	for i in range(SLOTS.size()):
		var snap := _read_slot(prefix + SLOTS[i])
		match snap.status:
			"ok":
				if snap.generation > best.generation:
					best.slot = i
					best.generation = snap.generation
					best.data = snap.data
			"bad":
				damaged = true
			"incompatible":
				message = "存档版本不兼容，已停止写入并保留原文件。"
				return {"data":{}, "blocked":true}
			"unreadable":
				message = "无法读取存档，请检查文件权限或占用情况。"
				return {"data":{}, "blocked":true}
	if damaged:
		if best.slot < 0:
			message = "没有可用的完整存档，已保留原文件，请从备份恢复。"
			best.blocked = true
		else:
			message = "一个存档未通过校验，已读取另一份完整存档。"
	return best

func read() -> Dictionary:
	message = ""
	return _latest().data

func write(data: Dictionary) -> bool:
	message = ""
	if not _valid_data(data) or not _plain(data):
		message = "存档字段不完整或包含无法保存的对象。"
		return false
	var previous := _latest()
	if previous.blocked:
		return false
	var generation: int = previous.generation + 1
	if generation <= 0:
		message = "存档序号超出范围，已保留原文件。"
		return false
	var slot := 1 if previous.slot == 0 else 0
	previous.clear()
	var target := ProjectSettings.globalize_path(prefix + SLOTS[slot])
	var temp := target + ".tmp"
	if DirAccess.make_dir_recursive_absolute(target.get_base_dir()) != OK:
		message = "无法创建存档目录。"
		return false
	var payload := var_to_bytes(data)
	if payload.is_empty() or payload.size() > MAX_BYTES:
		message = "存档编码失败或容量超出限制。"
		return false
	var header := PackedByteArray()
	header.resize(HEADER_SIZE)
	header.encode_u32(0, MAGIC)
	header.encode_u32(4, FORMAT)
	header.encode_s64(8, generation)
	header.encode_s64(16, payload.size())
	var digest := _digest(header, payload)
	var file := FileAccess.open(temp, FileAccess.WRITE)
	if file == null:
		message = "无法创建临时存档，请检查目录权限。"
		return false
	var complete := file.store_buffer(header) and file.store_buffer(digest) and file.store_buffer(payload)
	file.flush()
	var err := file.get_error()
	file.close()
	if not complete or err != OK:
		message = "写入失败，请检查磁盘剩余空间。"
		return false
	# Validate the on-disk bytes and schema, not just the in-memory payload.
	var check := _read_slot(temp)
	if check.status != "ok" or check.digest != digest:
		message = "临时存档校验失败，原档未替换。"
		return false
	# On Windows the inactive target may be replaced by rename. The latest
	# confirmed slot is a different file and is never removed by this commit.
	if DirAccess.rename_absolute(temp, target) != OK:
		message = "存档提交失败，请检查文件是否被占用。"
		return false
	message = ""
	return true
