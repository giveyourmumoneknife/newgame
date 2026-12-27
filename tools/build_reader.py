"""将 docs/ 正文和数表同步到现有离线阅读页，保留页面样式与插图。

使用 Python 3.10+ 和 markdown-it-py 4。请在版本库中保留 reader.html。
"""
import json
import re
from html import escape
from pathlib import Path

from markdown_it import MarkdownIt

ROOT = Path(__file__).resolve().parents[1]
READER = ROOT / "reader.html"
MD = MarkdownIt("commonmark", {"html": False}).enable("table").enable("strikethrough")


def replace_block(page, name, text):
    start, end = f"<!-- begin {name} -->", f"<!-- end {name} -->"
    if name == "rules":
        start, end = "// " + start, "// " + end
    if page.count(start) != 1 or page.count(end) != 1 or page.index(start) >= page.index(end):
        raise ValueError(f"Invalid reader block: {name}")
    return page.split(start)[0] + start + "\n" + text.strip() + "\n" + end + page.split(end)[1]


def render_chapter(path, number, calculator):
    chapter = path.read_text(encoding="utf-8").rsplit("\n---\n", 1)[0]
    heading, text = chapter.strip().split("\n", 1)
    prefix = f"# {number:02}　"
    if not heading.startswith(prefix):
        raise ValueError(f"Check chapter number in {path.name}")
    title = escape(heading.removeprefix(prefix))
    key = f"c{number}"
    nav = f'<a href="#{key}" class="ch"><i>{number:02}</i>{title}</a>'
    parts = [
        f'<article id="{key}">',
        f"<header><label>第 {number:02} 章</label><h2>{title}</h2></header>",
    ]
    lead, *sections = re.split(r"(?m)^## ", text)
    if lead.strip():
        parts.append(f'<div class="lead">{MD.render(lead)}</div>')
    links, content = [], []
    for idx, section in enumerate(sections, 1):
        head, body = section.split("\n", 1)
        label, title = head.split(" ", 1)
        if label != f"{number}.{idx}":
            raise ValueError(f"Unexpected section in {path.name}: {head}")
        title = escape(title)
        ref = f"{key}-{idx}"
        links.append(f'<a href="#{ref}">{title}</a>')
        body = MD.render(body).replace("<table>", '<div class="wide" tabindex="0"><table>')
        body = body.replace("</table>", "</table></div>")
        content.append(f'<section class="unit" id="{ref}"><h3><span>{label}</span>{title}</h3>')
        content.append(body)
        if label == "3.3":
            content.append(calculator)
        content.append("</section>")
    parts.extend(['<div class="subtoc">', *links, "</div>", *content, "</article>"])
    return nav, "\n".join(parts)


def switcher(group, labels, panels):
    controls = [f'<div class="switch" role="group" aria-label="{group}">']
    body = []
    for i, (label, panel) in enumerate(zip(labels, panels, strict=True)):
        ref = f"{group}-{i}"
        state = 'false' if i else 'true'
        hidden = ' hidden' if i else ''
        controls.append(f'<button aria-controls="{ref}" aria-pressed="{state}">{escape(label)}</button>')
        body.append(f'<div id="{ref}" class="sheet" aria-live="polite"{hidden}>{panel}</div>')
    return '\n'.join(['<div class="switcher">', *controls, '</div>', *body, '</div>'])


def game_markup(content, rules):
    entries = content["entries"]
    records = {row["id"]: row for row in entries}

    def name(key):
        return escape(records[key]["name"])

    def join_names(keys):
        return "、".join(name(key) for key in keys)

    def render_wave(wave):
        return "、".join(name(k) + (f" × {wave.count(k)}" if wave.count(k) > 1 else "")
                        for k in dict.fromkeys(wave))

    stages = content["stages"]
    cards = []
    labels = []
    for data in stages:
        key = data["id"]
        labels.append(records[key]["name"])
        spec = rules["maps"][key]
        boss = data["boss"]
        enemy = "无首领，三波后结算"
        if boss:
            enemy = name(boss) + "　<em>" + join_names(records[boss]["casts"]) + "</em>"
        wave3 = render_wave(data["waves"][-1])
        items = join_names(data["featured"])
        monsters = join_names(dict.fromkeys(k for wave in data["waves"] for k in wave))
        cards.append(
            f'<h3>{name(key)}　<span class="chName">每胜 {spec["xp"]} 经验　'
            f'{spec["gold"]} 铜钱　{spec["items"]} 件装备</span></h3>'
            '<div class="stagepanel">'
            f'<div><b>普通怪物</b><p>{monsters}</p></div><div><b>首领与招式</b><p>{enemy}</p></div>'
            f'<div><b>传世装备 · 权重提升</b><p>{items}</p></div>'
            f'<div><b>第三波编队</b><p>{wave3}</p></div></div>'
        )
    counts = [(len(stages), "地图"), (sum(e["id"].startswith("skill.") for e in entries), "主动技能"),
              (sum(e["id"].startswith("support.") for e in entries), "辅助技能"),
              (sum(e["id"].startswith("U") for e in entries), "传世装备")]
    facts = "".join(f"<div><strong>{n:02}</strong><span>{t}</span></div>" for n, t in counts)
    return (
        f'<div class="facts">{facts}</div><section class="intro" id="reference">'
        '<h2>地图与掉落</h2>' + switcher("地图", labels, cards)
        + '<p class="notes">三张地图都能掉落全部传世装备。选中地图的加权装备在传世池中各占 3 份，其余各占 1 份。</p>'
        '<div class="minor"><h2>构筑示例</h2><span>撒豆成兵</span></div>'
        '<p>撒豆成兵默认最多维持两个单位。配上身外化身，上限变为三个。再装备招妖幡，上限提高到四个，召唤增伤降低 15 个百分点。'
        '要用满第四个名额，还要看施法间隔和召唤单位的存续时间。</p>'
        '<div class="links"><a href="#c2-3">主动技能 ↘</a><a href="#c2-4">辅助搭配 ↘</a>'
        '<a href="#c2-7">宠物与构筑 ↘</a><a href="#c3-5">传世装备 ↘</a>'
        '<a href="#c3-3">收益试算 ↘</a><a href="#c5-1">终局玩法 ↘</a></div></section>'
    )


def build():

    page = READER.read_text(encoding="utf-8")
    calculator = re.search(r'<section class="calc">.*?</section>', page, re.S)
    if not calculator:
        raise ValueError("Missing calculator")
    navigation, articles = [], []
    chapters = sorted((ROOT / "docs").glob("[0-9][0-9]-*.md"))
    for number, path in enumerate(chapters, 1):
        link, article = render_chapter(path, number, calculator.group())
        navigation.append(link)
        articles.append(article)
    html = "\n".join(articles)
    if html.count('class="calc"') != 1:
        raise ValueError("Missing chapter 3.3")
    rules = json.loads((ROOT / "examples/rules.v01.json").read_text(encoding="utf-8"))
    data = json.dumps(rules, ensure_ascii=False, indent=2).replace("<", "\\u003c")
    page = replace_block(page, "navigation", "\n".join(navigation))
    page = replace_block(page, "articles", html)
    page = replace_block(page, "rules", f"const r = {data};")
    content = json.loads((ROOT / "examples/content.v01.json").read_text(encoding="utf-8"))
    page = replace_block(page, "content", game_markup(content, rules))
    options = "".join(
        '<option value="' + escape(z["id"]) + '"' + (" selected" if i == 2 else "")
        + '>' + escape(next(e["name"] for e in content["entries"] if e["id"] == z["id"])) + '</option>'
        for i, z in enumerate(content["stages"])
    )
    page = re.sub(r'<select id="map">.*?</select>', lambda _: '<select id="map">' + options + '</select>', page)
    READER.write_text(page, encoding="utf-8", newline="\n")

    print(f"Updated {READER.name} from {len(chapters)} chapters.")


if __name__ == "__main__":
    build()
