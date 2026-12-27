"""核对名称原文与首版场景引用。只读本地数据，不推断剧情或技能效果。"""
import argparse
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


def require(condition, message):
    if not condition:
        raise ValueError(message)


def index(rows, label):
    result = {}
    for row in rows:
        key = row["id"]
        require(isinstance(key, str) and key.strip(), f"{label} 中的 ID 为空")
        require(key not in result, f"{label} 中的 ID 重复：{key}")
        result[key] = row
    return result


def verify(source_root=ROOT / "honghuang-main"):
    library = Path(source_root).resolve()
    require(library.is_dir(), f"找不到本地资料目录：{library}")
    data = json.loads((ROOT / "examples/content.v01.json").read_text(encoding="utf-8-sig"))
    rules = json.loads((ROOT / "examples/rules.v01.json").read_text(encoding="utf-8-sig"))
    require(data["version"] == rules["version"], "名称表和数值表版本不一致")
    entries = index(data["entries"], "entries")
    stages = index(data["stages"], "stages")
    files = {}
    for key, row in entries.items():
        name, ref = row["name"], Path(row["source"])
        path = (library / ref).resolve()
        require(not ref.anchor and path.is_relative_to(library) and path.suffix == ".md",
                f"{key} 的来源必须是库内 Markdown 相对路径：{ref}")
        require(path.is_file(), f"{key} 缺少来源文件：{ref}")
        if path not in files:
            files[path] = path.read_text(encoding="utf-8-sig")
        require(isinstance(name, str) and name.strip() and name in files[path],
                f"{key} 在 {ref} 中找不到原名：{name!r}")

    def keys(prefix):
        return {key for key in entries if key.startswith(prefix + ".")}

    require(keys("map") == set(stages) == set(rules["maps"]), "场景 ID 与数值表不一致")
    require(len(keys("base")) == 9 and len(keys("boss")) == 2, "应有九种基底和两名首领")
    uniques = {key for key in entries if re.fullmatch(r"U\d+", key)}
    require(uniques == {f"U{i:02}" for i in range(1, 11)}, "应包含 U01 至 U10")
    for item in sorted(uniques):
        base = entries[item]["base_id"]
        require(base in keys("base"), f"{item} 引用未知基底：{base}")
        require(entries[item]["role"] == entries[base]["role"], f"{item} 与 {base} 部位不符")

    enemies, bosses, casts, drops = set(), set(), set(), set()
    for map_id, stage in stages.items():
        waves, boss, featured = stage["waves"], stage["boss"], stage["featured"]
        require(isinstance(waves, list) and len(waves) == 3, f"{map_id} 应有三波敌人")
        local_enemies = set()
        for wave in waves:
            require(isinstance(wave, list) and wave and set(wave) <= keys("enemy"),
                    f"{map_id} 的波次为空或引用无效敌人：{wave}")
            local_enemies.update(wave)
        require(len(local_enemies) == 2 and enemies.isdisjoint(local_enemies),
                f"{map_id} 应有两种独立的普通敌人")
        enemies.update(local_enemies)
        suffix = map_id.split(".", 1)[1]
        expected = f"boss.{suffix}"
        require(boss == (expected if expected in entries else None), f"{map_id} 首领引用不符")
        if boss is not None:
            actions = entries[boss]["casts"]
            require(actions == [f"cast.{suffix}.light", f"cast.{suffix}.heavy"]
                    and set(actions) <= keys("cast"), f"{boss} 的轻击或重击读条引用不符")
            bosses.add(boss)
            casts.update(actions)
        require(isinstance(featured, list) and featured and len(featured) == len(set(featured))
                and set(featured) <= uniques and drops.isdisjoint(featured),
                f"{map_id} 的定向掉落缺失、未知或重复：{featured}")
        drops.update(featured)
    for prefix, used in (("enemy", enemies), ("boss", bosses), ("cast", casts)):
        require(used == keys(prefix), f"{prefix} 存在未使用的引用：{keys(prefix) - used}")
    require(drops == uniques, f"缺少定向掉落：{uniques - drops}")
    return (f"{len(entries)} 个原名，{len(files)} 篇来源，{len(stages)} 张地图，"
            f"{len(enemies)} 种敌人，{len(bosses)} 名首领，{len(casts)} 个读条，"
            f"{len(keys('base'))} 种基底，{len(drops)} 项定向掉落")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("library", nargs="?", type=Path, default=ROOT / "honghuang-main",
                        help="本地资料目录，默认使用项目根目录下的 honghuang-main")
    try:
        print("来源和引用核对通过，" + verify(parser.parse_args().library))
    except (OSError, KeyError, TypeError, ValueError) as exc:
        parser.exit(1, f"核对失败：{exc}\n")
