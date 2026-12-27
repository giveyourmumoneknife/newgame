"""将 docs/ 正文和数表同步到现有离线阅读页，保留页面样式与插图。

使用 Python 3.10+ 和 markdown-it-py 4。请在版本库中保留 reader.html。
"""
import argparse
import json
import os
import re
from html import escape
from pathlib import Path
from urllib.parse import quote

from markdown_it import MarkdownIt
from check_sources import DEFAULT_LIBRARY, inspect_library, topics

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


def timeline_markup(timeline):
    panels = []
    for title, entries in timeline.items():
        path = "时间线/" + title + ".md"
        items = ''.join(f'<li>{escape(text)}</li>' for text in entries)
        note = ""
        if title == "龙汉初劫":
            note = '<a href="#c1-2">第 8 条另有说法 ↘</a>'
        if title == "封神大劫":
            note = '<a href="#c1-2">第 11、12 条次序有异 ↘</a>'
        panels.append(f'<ol class="events">{items}</ol><div class="origin"><code>{escape(path)}</code>'
                      f' · 时序 · {len(entries)} 条　{note}</div>')
    return switcher("时间线", timeline.keys(), panels)


def topic_markup():
    labels, panels = [], []
    for topic in topics():
        labels.append(topic["topic"])
        facts = []
        for row in topic["facts"]:
            path = escape(row["path"])
            facts.append(f'<div class="refrow"><b>{escape(row["relation"])}</b>'
                         f'<div>{escape(row["summary"])}<small><code>{path}</code>'
                         f'　/　{escape(row["heading"])}</small></div></div>')
        section = escape(topic["section"])
        panels.append(f'<h3>{escape(topic["question"])}</h3>' + ''.join(facts)
                      + f'<a class="detail" href="#{section}">查看对应章节 ↘</a>')
    return switcher("专题", labels, panels)


def local_copy(page, sources, library, target):
    """仅在另存的本地页面加入题名、小节和相对链接，不拷贝资料正文。"""
    links, rows = {}, []
    for name, body in sources.items():
        path = library / name
        try:
            url = quote(Path(os.path.relpath(path, target.resolve().parent)).as_posix(), safe='/')
        except ValueError:
            url = path.as_uri()
        label = escape(name)
        links[label] = f'<a class="src" href="{url}" target="_blank" rel="noopener"><code>{label}</code></a>'
        headings = re.findall(r'(?m)^#{1,3}[ \t]+(.+)$', body)
        clean = [re.sub(r'\[([^]]+)\]\([^)]*\)', r'\1', h).replace('**', '') for h in headings]
        rows.append(f'<li>{links[label]}<small>{escape("　·　".join(clean))}</small></li>')
    page = re.sub(r'<code>([^<\n]+\.md)</code>', lambda m: links.get(m[1], m[0]), page)
    index = (
        f'<details id="library"><summary>查本地资料　·　{len(sources)} 篇</summary>'
        '<p>按文件名、目录或小节标题搜索。点文件名打开原始 Markdown。页面中的资料路径也可直接打开。'
        '链接指向当前电脑的 honghuang-main 目录，移动文件后需重新生成。</p>'
        '<label>检索目录 <input type="search" id="findsrc" placeholder="如　三霄、神通、量劫"></label>'
        '<span id="srcCount" aria-live="polite"></span>'
        '<ul id="srcList">' + '\n'.join(rows) + '</ul></details>'
    )
    return page.replace('<!-- local index -->', index)



def build():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--library", type=Path, default=DEFAULT_LIBRARY, help="本地参考目录")
    parser.add_argument("--local", type=Path, help="另存一份含本地资料链接的 HTML")
    args = parser.parse_args()
    library = args.library.resolve()
    if args.local and (args.local.suffix.lower() != ".html" or
                       args.local.resolve().is_relative_to(ROOT) or
                       args.local.resolve().is_relative_to(library)):
        parser.error("本地索引请另存到仓库和资料库以外的 HTML 文件。")
    if (args.local or library != DEFAULT_LIBRARY) and not library.is_dir():
        parser.error(f"Missing reference directory: {library}")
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
    page = replace_block(page, "topics", topic_markup())
    if library.is_dir():
        sources, _, timeline = inspect_library(library)
        page = replace_block(page, "timeline", timeline_markup(timeline))
    elif "<!-- begin timeline -->" not in page:
        raise ValueError("Missing cached timeline")
    READER.write_text(page, encoding="utf-8", newline="\n")
    if args.local:
        local = local_copy(page, sources, library, args.local)
        args.local.write_text(local, encoding="utf-8", newline="\n")
        print(f"Local copy: {args.local.name} ({len(sources)} files)")
    print(f"Updated {READER.name} from {len(chapters)} chapters.")


if __name__ == "__main__":
    build()
