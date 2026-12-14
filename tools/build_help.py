#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Génère views/templates/admin/help.tpl et docs/aide-expeditions-fba.docx à partir de tools/help_content.py."""
import html
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
sys.path.insert(0, os.path.join(ROOT, "tools"))
from help_content import INTRO, SECTIONS, TITLE  # noqa: E402

IMG_DIR = os.path.join(ROOT, "views", "img", "help")


def inline_html(text):
    out = html.escape(text, quote=False)
    out = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", out)
    # Les accolades sont réservées par Smarty.
    return out.replace("{", "{ldelim}").replace("}", "{rdelim}").replace("{ldelim}ldelim{rdelim}", "{ldelim}")


def build_tpl():
    toc = [(b[1], b[2]) for b in SECTIONS if b[0] == "h2"]
    o = []
    o.append("{* Fichier généré par tools/build_help.py : modifiez tools/help_content.py puis régénérez. *}")
    o.append('<div class="panel fba-panel fba-help-page">')
    o.append('  <div class="fba-header"><div>')
    o.append('    <div class="fba-kicker">Documentation</div>')
    o.append('    <div class="fba-title-ref">%s</div>' % inline_html(TITLE))
    o.append('    <div class="fba-subtitle">%s</div>' % inline_html(INTRO))
    o.append("  </div></div>")
    o.append('  <div class="fba-help-layout">')
    o.append('    <nav class="fba-help-toc"><div class="fba-kicker">Sommaire</div><ul>')
    for title, anchor in toc:
        o.append('      <li><a href="#fba-help-%s">%s</a></li>' % (anchor, inline_html(title)))
    o.append("    </ul></nav>")
    o.append('    <div class="fba-help-content">')
    for b in SECTIONS:
        kind = b[0]
        if kind == "h2":
            o.append('      <h3 class="fba-help-h2" id="fba-help-%s">%s</h3>' % (b[2], inline_html(b[1])))
        elif kind == "h3":
            o.append('      <h4 class="fba-help-h3">%s</h4>' % inline_html(b[1]))
        elif kind == "p":
            o.append("      <p>%s</p>" % inline_html(b[1]))
        elif kind == "note":
            o.append('      <p class="fba-help"><i class="icon-info-circle"></i> %s</p>' % inline_html(b[1]))
        elif kind in ("steps", "list"):
            tag = "ol" if kind == "steps" else "ul"
            o.append('      <%s class="fba-help-%s">' % (tag, kind))
            for item in b[1]:
                o.append("        <li>%s</li>" % inline_html(item))
            o.append("      </%s>" % tag)
        elif kind == "img":
            # Captures faites en résolution 1,5x : on les affiche à leur taille réelle à l'écran.
            from PIL import Image
            with Image.open(os.path.join(IMG_DIR, b[1])) as im:
                css_width = int(round(im.width / 1.5)) if im.width < 1400 else None
            o.append('      <figure class="fba-help-figure">')
            o.append('        <img src="{$fba_help_img|escape:\'html\':\'UTF-8\'}%s" alt="%s" loading="lazy"%s>' % (
                b[1], html.escape(b[2]), ' style="max-width:%dpx"' % css_width if css_width else ''))
            o.append("        <figcaption>%s</figcaption>" % inline_html(b[2]))
            o.append("      </figure>")
        elif kind == "table":
            o.append('      <table class="fba-help-table"><thead><tr>')
            o.append("".join("<th>%s</th>" % inline_html(h) for h in b[1]))
            o.append("      </tr></thead><tbody>")
            for row in b[2]:
                o.append("        <tr>%s</tr>" % "".join("<td>%s</td>" % inline_html(c) for c in row))
            o.append("      </tbody></table>")
        elif kind == "faq":
            o.append('      <div class="fba-help-faq">')
            for q, a in b[1]:
                o.append("        <details><summary>%s</summary><p>%s</p></details>" % (inline_html(q), inline_html(a)))
            o.append("      </div>")
        else:
            raise ValueError(kind)
    o.append("    </div>")
    o.append("  </div>")
    o.append("</div>")
    path = os.path.join(ROOT, "views", "templates", "admin", "help.tpl")
    with open(path, "w", encoding="utf-8") as f:
        f.write("\n".join(o) + "\n")
    print(path)


def build_docx():
    from docx import Document
    from docx.enum.table import WD_TABLE_ALIGNMENT
    from docx.shared import Cm, Pt, RGBColor

    doc = Document()
    style = doc.styles["Normal"]
    style.font.name = "Calibri"
    style.font.size = Pt(11)

    def runs(par, text):
        for i, part in enumerate(re.split(r"\*\*(.+?)\*\*", text)):
            if part:
                r = par.add_run(part)
                r.bold = i % 2 == 1
        return par

    doc.add_heading(TITLE, level=1)
    runs(doc.add_paragraph(), INTRO)

    for b in SECTIONS:
        kind = b[0]
        if kind == "h2":
            doc.add_heading(b[1], level=2)
        elif kind == "h3":
            doc.add_heading(b[1], level=3)
        elif kind == "p":
            runs(doc.add_paragraph(), b[1])
        elif kind == "note":
            p = doc.add_paragraph()
            r = p.add_run("À savoir : ")
            r.bold = True
            r.font.color.rgb = RGBColor(0x1A, 0x8C, 0xA6)
            runs(p, b[1])
        elif kind in ("steps", "list"):
            st = "List Number" if kind == "steps" else "List Bullet"
            for item in b[1]:
                runs(doc.add_paragraph(style=st), item)
        elif kind == "img":
            from PIL import Image
            img_path = os.path.join(IMG_DIR, b[1])
            with Image.open(img_path) as im:
                px = im.width
            # 1400 px (largeur maximale des captures) = 16 cm ; les petites captures restent petites.
            doc.add_picture(img_path, width=Cm(max(5.0, 16.0 * px / 1400.0)))
            cap = doc.add_paragraph()
            r = cap.add_run(b[2])
            r.italic = True
            r.font.size = Pt(9)
            r.font.color.rgb = RGBColor(0x6C, 0x86, 0x8E)
        elif kind == "table":
            t = doc.add_table(rows=1, cols=len(b[1]))
            t.style = "Table Grid"
            t.alignment = WD_TABLE_ALIGNMENT.LEFT
            for i, h in enumerate(b[1]):
                cell = t.rows[0].cells[i]
                cell.text = ""
                r = cell.paragraphs[0].add_run(h)
                r.bold = True
            for row in b[2]:
                cells = t.add_row().cells
                for i, c in enumerate(row):
                    cells[i].text = ""
                    runs(cells[i].paragraphs[0], c)
            doc.add_paragraph()
        elif kind == "faq":
            for q, a in b[1]:
                doc.add_heading(q, level=3)
                runs(doc.add_paragraph(), a)

    path = os.path.join(ROOT, "docs", "aide-expeditions-fba.docx")
    doc.save(path)
    print(path)


if __name__ == "__main__":
    build_tpl()
    build_docx()
