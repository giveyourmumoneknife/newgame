"""核对章节里的资料路径、重点词和五篇时间线。只读取指定的资料目录。"""
import argparse
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
DEFAULT_LIBRARY = ROOT / "honghuang-main"
TIMELINES = (
    ("混沌与开天", 7), ("龙汉初劫", 10), ("巫妖大劫", 12),
    ("封神大劫", 13), ("西游量劫", 8),
)
# 下列词只负责提示来源发生变化，句意、人物关系与不同版本仍需逐条校对。
PINS = {
    "README.md": ("封神演义", "西游记", "洪荒流"),
    "人物/土行孙.md": ("惧留孙", "地行术", "指地成钢"),
    "人物/惧留孙.md": ("土行孙", "土行之术", "指地成钢"),
    "神通/天罡三十六法.md": ("指地成钢", "划江成陆", "撒豆成兵"),
    "人物/青牛精.md": ("金刚琢", "太上老君", "金箍棒"),
    "法宝/先天至宝与先天灵宝.md": ("金刚琢",),
    "阵法/万仙与九曲黄河.md": ("云霄", "琼霄", "碧霄", "混元金斗", "九曲黄河阵"),
    "人物/赵公明.md": ("金蛟剪", "定海珠"),
    "时间线/龙汉初劫.md": ("罗睺自爆",),
    "大事件/魔道之争·鸿钧VS罗睺.md": ("罗睺", "合力诛杀"),
    "量劫/总览.md": ("罗睺败亡", "洪荒四大量劫总表"),
}
DOCS = ROOT / "docs"
SAMPLES = ROOT / "examples" / "sources.v01.json"


def topics():
    return json.loads(SAMPLES.read_text(encoding="utf-8"))


def verify_topics(sources):
    count = 0
    for topic in topics():
        for fact in topic["facts"]:
            path, heading = fact["path"], fact["heading"]
            if path not in sources:
                raise ValueError(f"Missing {path}")
            pieces = re.split(r"(?m)^##[ \t]+" + re.escape(heading) + r"[ \t]*$", sources[path])
            if len(pieces) != 2 or not fact["terms"]:
                raise ValueError(f"Review {path} / {heading}")
            section = re.split(r"(?m)^##[ \t]+", pieces[1], maxsplit=1)[0]
            for word in fact["terms"]:
                if word not in section:
                    raise ValueError(f"Review {path} / {heading} / {word}")
            count += 1
    return count


def references():
    docs = sorted(DOCS.glob("[0-9][0-9]-*.md"))
    if len(docs) != 8:
        raise ValueError("Expected eight chapters")
    refs = set()
    for path in docs:
        body = path.read_text(encoding="utf-8").split("\n---\n")[0]
        refs.update(re.findall(r"`([^`\n]+?\.md)`", body))
    return refs


def inspect_library(library):
    library = Path(library).resolve()
    if not (library / "README.md").is_file():
        raise ValueError(f"Missing reference library: {library}")
    files = {}
    for path in library.rglob("*.md"):
        if path.is_file() and path.resolve().is_relative_to(library):
            files[path.relative_to(library).as_posix()] = path
    refs = references()
    missing = (refs | set(PINS) | {f"时间线/{t}.md" for t, _ in TIMELINES}) - files.keys()
    if missing:
        raise ValueError("Missing references: " + ", ".join(sorted(missing)))
    sources = {name: path.read_text(encoding="utf-8-sig") for name, path in sorted(files.items())}
    verify_topics(sources)
    for name, words in PINS.items():
        absent = [word for word in words if word not in sources[name]]
        if absent:
            raise ValueError(f"Review {name}: {absent!r}")
    timeline = {}
    last = -1
    for title, total in TIMELINES:
        name = f"时间线/{title}.md"
        position = sources["README.md"].find(f"({name})")
        if position <= last:
            raise ValueError(f"Missing or reordered in README: {name}")
        last = position
        sections = re.split(r"(?m)^##[ \t]+时序[ \t]*$", sources[name])
        if len(sections) != 2:
            raise ValueError(f"Check 时序 in {name}")
        section = re.split(r"(?m)^##[ \t]+", sections[1], maxsplit=1)[0]
        entries = re.findall(r"(?m)^(\d+)\.[ \t]+\*\*(.+?)\*\*", section)
        if [int(number) for number, _ in entries] != list(range(1, total + 1)):
            raise ValueError(f"Check order or length of 时序 in {name}")
        timeline[title] = [entry.strip() for _, entry in entries]
    if timeline["封神大劫"][6] != "九曲黄河阵" or timeline["龙汉初劫"][7] != "罗睺自爆":
        raise ValueError("Check cited event numbers in chapters 1, 5 and 6")
    return sources, refs, timeline


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("library", nargs="?", type=Path, default=DEFAULT_LIBRARY)
    args = parser.parse_args()
    try:
        sources, refs, timeline = inspect_library(args.library)
    except (OSError, ValueError) as exc:
        parser.error(str(exc))
    print(f"{len(sources)} files, {len(refs)} cited files, {len(PINS)} keyword checks, "
          f"{len(timeline)} timelines, {sum(map(len, timeline.values()))} numbered entries, "
          f"{sum(len(t['facts']) for t in topics())} section citations")


if __name__ == "__main__":
    main()
