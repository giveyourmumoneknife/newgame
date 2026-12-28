"""将 docs/ 正文和数表同步到现有离线阅读页，保留页面样式与插图。

使用 Python 3.10+ 和 markdown-it-py 4。请在版本库中保留 reader.html。
"""
import json
import base64
import re
from html import escape
from pathlib import Path

from markdown_it import MarkdownIt

ROOT = Path(__file__).resolve().parents[1]
READER = ROOT / "reader.html"
MD = MarkdownIt("commonmark", {"html": False}).enable("table").enable("strikethrough")

CALCULATOR = """<section class="calc"><div class="calcTitle"><strong>远征收支试算</strong><span>V0.2　按每次出发收取地图改制费</span></div>
<div class="controls">
<label>地图<select id="map"></select></label>
<label>地图阶级<input id="tier" type="number" value="1" min="0" max="10" step="1"></label>
<label>免费词缀<select id="aff"><option value="0">无</option><option value="1">1 条</option><option value="2">2 条</option></select></label>
<label>每局改制<select id="recipe"><option value="0">免费</option><option value="1">精制</option><option value="2">稀有</option></select></label>
<label>胜利次数<input id="wins" type="number" value="20" min="0" max="99999" step="1"></label>
<label>失败或撤退次数<input id="losses" type="number" value="0" min="0" max="99999" step="1"></label>
</div><div id="out" aria-live="polite"></div>
<small>普通图填 0 阶。假设每次都有足够的通货和金币，失败与撤退照常扣费。未计入首通、回收、换汇与经验封顶。传世概率按每件独立抽取估算。</small></section>"""

CALC_SCRIPT = """function recalc(){
  const n=$('#wins').valueAsNumber,l=$('#losses').valueAsNumber,t=$('#tier').valueAsNumber;
  const out=$('#out'),m=r.maps[$('#map').value],q=Number($('#recipe').value),f=Number($('#aff').value);
  out.replaceChildren();
  if(![n,l,t].every(Number.isInteger)||n<0||n>99999||l<0||l>99999||t<0||t>10){
    out.textContent='请输入整数。阶级可填 0 至 10，次数可填 0 至 99999。';return
  }
  const cnt=n*m.items,prob=100*(1-Math.pow(1-m.weights[3]/10000,cnt));
  const cost=(n+l)*[0,1,6][q],earned=n*(m.gold+t);
  const rows=[
    ['掉落物等',Math.min(100,[5,12,20][$('#map').selectedIndex]+8*t)],
    ['原始经验',n*Math.floor(m.xp*(1+0.18*t))],['铜币',n*Math.floor(m.copper*(100+15*t+25*(f+q))/100)],
    ['通关金币',earned],['改制金币',cost],['金币净额',earned-cost],
    ['消耗灵芝',q>0?n+l:0],['消耗三转丹',q===2?n+l:0],
    ['基础通货抽取',n*(1+q+(t>=5?1:0))],['装备件数',cnt],
    ['至少 1 件传世装备',prob>99.99?'＞99.99%':prob.toFixed(2)+'%']
  ];
  for(const [title,v] of rows){
    const el=document.createElement('span'),b=document.createElement('b');
    el.textContent=title;b.textContent=v.toLocaleString('zh-CN');el.append(b);out.append(el)
  }
}
"""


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
    if number < 10:
        parts.append('<p class="notes">旧版规格与方案留档。现行规则请看 <a href="#c10">第 10 章</a>，试玩顺序请看 <a href="#c11">第 11 章</a>。</p>')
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
        for plate in ["currency", "equipment"]:
            ref_path = f"figures/{plate}-v02.png"
            if ref_path in body:
                data = base64.b64encode((path.parent / ref_path).read_bytes()).decode("ascii")
                body = body.replace('src="' + ref_path + '"', 'style="max-width:100%;height:auto" src="data:image/png;base64,' + data + '"')
        content.append(f'<section class="unit" id="{ref}"><h3><span>{label}</span>{title}</h3>')
        content.append(body)
        if label == "10.5":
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
        enemy = "无首领，第五波后结算"
        if boss:
            enemy = name(boss) + "　<em>" + join_names(records[boss]["casts"]) + "</em>"
        wave3 = render_wave(data["waves"][-1])
        items = join_names(data["featured"])
        monsters = join_names(dict.fromkeys(k for wave in data["waves"] for k in wave))
        cards.append(
            f'<h3>{name(key)}　<span class="chName">每胜 {spec["xp"]} 经验　'
            f'{spec["copper"]} 铜币　{spec["gold"]} 金币　{spec["items"]} 件装备</span></h3>'
            '<div class="stagepanel">'
            f'<div><b>普通怪物</b><p>{monsters}</p></div><div><b>首领与招式</b><p>{enemy}</p></div>'
            f'<div><b>传世装备 · 权重提升</b><p>{items}</p></div>'
            f'<div><b>末波普通怪</b><p>{wave3}</p></div></div>'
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
        '<p>撒豆成兵默认最多维持两个单位。配上身外化身，上限变为三个。再装备招妖幡，上限提高到四个，召唤增伤降低 15 个百分点。异变还能再多一个名额。'
        '要用满第四个名额，还要看施法间隔和召唤单位的存续时间。</p>'
        '<div class="links"><a href="#c10-2">通货费用 ↘</a><a href="#c10-3">装备图鉴 ↘</a>'
        '<a href="#c10-4">自动改制 ↘</a><a href="#c10-5">地图阶级 ↘</a>'
        '<a href="#c11">试玩清单 ↘</a><a href="#c5-1">终局玩法 ↘</a></div></section>'
    )


def build():

    page = READER.read_text(encoding="utf-8")
    navigation, articles = [], []
    chapters = sorted((ROOT / "docs").glob("[0-9][0-9]-*.md"), key=lambda p: (int(p.name[:2]) < 10, p.name))
    for path in chapters:
        number = int(path.name[:2])
        if number == 1:
            navigation.append("<small>早期设计与旧版记录</small>")
        link, article = render_chapter(path, number, CALCULATOR)
        navigation.append(link)
        articles.append(article)
    html = "\n".join(articles)
    if html.count('class="calc"') != 1:
        raise ValueError("Missing chapter 10.5")
    rules = json.loads((ROOT / "game/content/rules.v02.json").read_text(encoding="utf-8"))
    data = json.dumps(rules, ensure_ascii=False, indent=2).replace("<", "\\u003c")
    page = replace_block(page, "navigation", "\n".join(navigation))
    page = replace_block(page, "articles", html)
    page = replace_block(page, "rules", f"const r = {data};")
    content = json.loads((ROOT / "game/content/content.v02.json").read_text(encoding="utf-8"))
    page = replace_block(page, "content", game_markup(content, rules))
    page = page[:page.index("function recalc()")] + CALC_SCRIPT + page[page.index("all('.controls input,"):]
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
