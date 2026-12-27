"""可独立执行的 V0.1 配表与公式核对样例。仅使用 Python 标准库。"""
import json
from fractions import Fraction
from pathlib import Path
from typing import NamedTuple

BP = 10_000
RULES_PATH = Path(__file__).resolve().parents[1] / "examples" / "rules.v01.json"


class Reward(NamedTuple):
    xp: int
    gold: int
    items: int


class Progress(NamedTuple):
    level: int
    remaining_xp: int
    talent_points: int


def integer(value, label, low=0, high=None):
    if type(value) is not int or value < low or (high is not None and value > high):
        limit = f"{low}..{high}" if high is not None else f">= {low}"
        raise ValueError(f"{label} must be an integer {limit}, got {value!r}")
    return value


def load_rules(path=RULES_PATH):
    data = json.loads(Path(path).read_text(encoding="utf-8-sig"))
    if data["version"] != "0.1" or data["rarities"] != ["normal", "magic", "rare", "unique"]:
        raise ValueError("Expected rules v0.1 and normal/magic/rare/unique in order")
    if set(data["maps"]) != {"map.tongbai", "map.huai_ferry", "map.guishan"}:
        raise ValueError("Expected map.tongbai, map.huai_ferry and map.guishan")
    for key in ("max_level", "xp_base", "xp_per_level"):
        integer(data["progression"][key], key, 1)
    if len(data["affix_gold_bonus_bp"]) != 3:
        raise ValueError("Expected gold bonuses for 0, 1 and 2 map affixes")
    for bonus in data["affix_gold_bonus_bp"]:
        integer(bonus, "affix_gold_bonus_bp")
    for name, spec in data["maps"].items():
        for key in Reward._fields:
            integer(spec[key], f"{name}.{key}", 1)
        weights = spec["weights"]
        if len(weights) != 4 or sum(integer(w, name, 0, BP) for w in weights) != BP:
            raise ValueError(f"{name}: four nonnegative weights must sum to {BP}")
    return data


RULES = load_rules()


def map_spec(map_id):
    if not isinstance(map_id, str) or map_id not in RULES["maps"]:
        raise ValueError(f"Unknown map {map_id!r}")
    return RULES["maps"][map_id]


def reward(map_id, affixes=0, won=True):
    """只计算一局的原始产出。满级截断在 progress 中完成。"""
    spec = map_spec(map_id)
    bonus = RULES["affix_gold_bonus_bp"][integer(affixes, "affixes", 0, 2)]
    if type(won) is not bool:
        raise ValueError("won must be True or False")
    gold = spec["gold"] * (BP + bonus) // BP
    return Reward(spec["xp"], gold, spec["items"]) if won else Reward(0, 0, 0)


def progress(total_xp):
    xp = integer(total_xp, "total_xp")
    p = RULES["progression"]
    for level in range(1, p["max_level"]):
        cost = p["xp_base"] + p["xp_per_level"] * level
        if xp < cost:
            return Progress(level, xp, level - 1)
        xp -= cost
    return Progress(p["max_level"], 0, p["max_level"] - 1)


def rarity(map_id, draw):
    value = integer(draw, "draw", 0, BP - 1)
    for label, weight in zip(RULES["rarities"], map_spec(map_id)["weights"]):
        if value < weight:
            return label
        value -= weight
    raise ValueError("Invalid rarity weights")


def unique_chance(map_id, wins):
    """独立抽取，无保底。返回至少一件传世的概率。"""
    spec = map_spec(map_id)
    count = integer(wins, "wins") * spec["items"]
    return 1 - (1 - spec["weights"][3] / BP) ** count


def poison_arrow_example():
    """第 2 章指定靶子。返回普通直击、暴击、每次毒伤及毒伤总计。"""
    f = RULES["poison_arrow_example"]
    for key in ("atk", "skill_bp", "focus_bp", "crit_multi_bp", "dot_bp", "ticks"):
        integer(f[key], key, 1)
    amp = max(0, BP + integer(f["poison_bp"], "poison_bp") + integer(f["spell_bp"], "spell_bp"))
    res = BP - integer(f["target_poison_res_bp"], "target_poison_res_bp", -5000, 7500)
    base = f["atk"] * f["skill_bp"] // BP
    hit = base * amp // BP * f["focus_bp"] // BP
    crit = hit * f["crit_multi_bp"] // BP
    dot = base * f["dot_bp"] // BP * amp // BP * res // BP
    return hit * res // BP, crit * res // BP, dot, dot * f["ticks"]


def ferry_example(heavy_only):
    """固定长右撑过第一轮读条，返回被打断的动作、树是否倒下和推树开始时的冷却。"""
    if type(heavy_only) is not bool:
        raise ValueError("heavy_only must be True or False")
    f = RULES["ferry_example"]
    ready = 0
    cancelled = None
    for name in ("stone", "tree"):
        start = f[name + "_start"]
        end = start + f[name + "_cast"]
        if name == "tree":
            remaining = max(ready - start, 0)
        if (not heavy_only or name == "tree") and ready <= end:
            cancelled = name
            ready = max(ready, start) + f["interrupt_cd"]
    return cancelled, cancelled != "tree", remaining


def crossing(previous, won, tree_fell, rehearsal=False):
    """主图只接受第一次正式胜利的结果，不使用角色承受的伤害判定树是否倒下。"""
    if previous not in ("unknown", "mulberry", "shallows"):
        raise ValueError("Unknown landing")
    if not all(type(v) is bool for v in (won, tree_fell, rehearsal)):
        raise ValueError("crossing flags must be bool")
    if previous != "unknown" or rehearsal or not won:
        return previous
    return "shallows" if tree_fell else "mulberry"


def verify():
    count = 0

    def check(actual, expected, name):
        nonlocal count
        if actual != expected:
            raise AssertionError(f"{name}: expected {expected!r}, got {actual!r}")
        count += 1

    tongbai, ferry, guishan = "map.tongbai", "map.huai_ferry", "map.guishan"
    for key, expected in [(tongbai, (16, 20, 1)), (ferry, (32, 40, 2)), (guishan, (48, 60, 2))]:
        check(reward(key), expected, key)
        check(reward(key, 2, False), (0, 0, 0), key + " loss")
    check(reward(ferry, 1), (32, 50, 2), "one affix")
    check(reward(ferry, 2), (32, 60, 2), "two affixes")
    route = [reward(tongbai)] * 5 + [reward(ferry)] * 2
    check(tuple(map(sum, zip(*route))), (144, 180, 9), "sample route")
    for xp, expected in [(0, (1, 0, 0)), (31, (1, 31, 0)), (32, (2, 0, 1)),
                         (76, (3, 0, 2)), (144, (4, 12, 3)), (2659, (19, 247, 18)),
                         (2660, (20, 0, 19)), (9999, (20, 0, 19))]:
        check(progress(xp), expected, f"xp {xp}")
    for key, cuts in [(tongbai, [6000, 9500, 9980]), (ferry, [3500, 8500, 9950]),
                      (guishan, [2000, 6900, 9900])]:
        bounds = [0] + cuts + [BP]
        for index, label in enumerate(RULES["rarities"]):
            for draw in (bounds[index], bounds[index + 1] - 1):
                check(rarity(key, draw), label, f"{key} draw {draw}")
    check(poison_arrow_example(), (405, 607, 90, 270), "poison_arrow")
    check(unique_chance(guishan, 0), 0, "zero wins")
    check(round(unique_chance(guishan, 20) * 100, 2), 33.10, "unique percent")
    weights = map_spec(guishan)["weights"]
    check([Fraction(w * 40, BP) for w in weights[2:]], [12, Fraction(2, 5)], "expected items")
    for fn, args in [(rarity, (tongbai, -1)), (rarity, (tongbai, BP)), (reward, (tongbai, 3)),
                     (reward, ("map.unknown",)), (reward, (tongbai, True)), (progress, (-1,)),
                     (progress, (5.0,)), (unique_chance, (guishan, -1))]:
        try:
            fn(*args)
        except ValueError:
            count += 1
        else:
            raise AssertionError(f"{fn.__name__}{args} should raise ValueError")
    check(ferry_example(False), ("stone", True, 140), "spend early")
    check(ferry_example(True), ("tree", False, 0), "reserve for the tree")
    check(crossing("unknown", True, False), "mulberry", "tree retained")
    check(crossing("unknown", True, True), "shallows", "tree fell even if blocked")
    check(crossing("unknown", False, True), "unknown", "failed attempt")
    check(crossing("unknown", True, False, True), "unknown", "rehearsal")
    check(crossing("mulberry", True, True), "mulberry", "preserve first landing")
    return count


if __name__ == "__main__":
    print(f"v0.1: {verify()} checks passed")
