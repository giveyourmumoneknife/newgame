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


def build():
    page = READER.read_text(encoding="utf-8")
    calculator = re.search(r'<section class="calc">.*?</section>', page, re.S)
    if not calculator:
        raise ValueError("Missing calculator")
    navigation, articles = [], []
    sources = sorted((ROOT / "docs").glob("[0-9][0-9]-*.md"))
    for number, path in enumerate(sources, 1):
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
    READER.write_text(page, encoding="utf-8", newline="\n")
    print(f"Updated {READER.name} from {len(sources)} chapters.")


if __name__ == "__main__":
    build()
