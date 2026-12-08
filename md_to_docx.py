import sys, re, os
sys.stdout.reconfigure(encoding="utf-8")
from docx import Document
from docx.shared import Pt, Inches, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT

BASE = r"C:\Users\33239\Documents\PHP_Assignment"
SRC = os.path.join(BASE, "report_v1.md")
DST = os.path.join(BASE, "CSCU9B3_report_30068298.docx")

md = open(SRC, encoding="utf-8").read()
lines = md.split("\n")

doc = Document()

# 文档默认字体
style = doc.styles["Normal"]
style.font.name = "Times New Roman"
style.font.size = Pt(11)
style.paragraph_format.space_after = Pt(6)
style.paragraph_format.line_spacing = 1.15

# 页边距
for s in doc.sections:
    s.left_margin = Inches(1)
    s.right_margin = Inches(1)
    s.top_margin = Inches(1)
    s.bottom_margin = Inches(1)


def add_runs_with_bold(par, text):
    """把 **xxx** 拆成加粗 run，`xxx` 用等宽字体"""
    # 先处理 **bold**
    tokens = re.split(r"(\*\*[^*]+\*\*)", text)
    for tok in tokens:
        if tok.startswith("**") and tok.endswith("**") and len(tok) > 4:
            r = par.add_run(tok[2:-2])
            r.bold = True
        else:
            # 处理 `code`
            parts = re.split(r"(`[^`]+`)", tok)
            for p in parts:
                if p.startswith("`") and p.endswith("`") and len(p) > 2:
                    r = par.add_run(p[1:-1])
                    r.font.name = "Consolas"
                    r.font.size = Pt(9.5)
                elif p:
                    r = par.add_run(p)


i = 0
while i < len(lines):
    line = lines[i]
    stripped = line.strip()

    # 空行
    if not stripped:
        i += 1
        continue

    # 代码块
    if stripped.startswith("```"):
        lang = stripped[3:].strip()
        code_lines = []
        i += 1
        while i < len(lines) and not lines[i].strip().startswith("```"):
            code_lines.append(lines[i])
            i += 1
        i += 1  # 跳过结尾 ```
        p = doc.add_paragraph()
        p.paragraph_format.left_indent = Inches(0.3)
        p.paragraph_format.space_before = Pt(4)
        p.paragraph_format.space_after = Pt(8)
        r = p.add_run("\n".join(code_lines))
        r.font.name = "Consolas"
        r.font.size = Pt(9)
        continue

    # 图片
    m = re.match(r"!\[([^\]]*)\]\(([^)]+)\)", stripped)
    if m:
        alt, path = m.group(1), m.group(2)
        full = os.path.join(BASE, path.replace("/", os.sep))
        if os.path.exists(full):
            try:
                doc.add_picture(full, width=Inches(6.0))
                doc.paragraphs[-1].alignment = WD_ALIGN_PARAGRAPH.CENTER
                cap = doc.add_paragraph(alt)
                cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
                cap.runs[0].italic = True
                cap.runs[0].font.size = Pt(9)
            except Exception as e:
                doc.add_paragraph(f"[Image: {alt}] ({e})")
        else:
            doc.add_paragraph(f"[Image not found: {path}]")
        i += 1
        continue

    # 标题
    if stripped.startswith("#"):
        level = len(stripped) - len(stripped.lstrip("#"))
        text = stripped[level:].strip()
        h = doc.add_heading(level=min(level, 4))
        add_runs_with_bold(h, text)
        for r in h.runs:
            r.font.color.rgb = RGBColor(0, 0, 0)
            r.font.name = "Times New Roman"
        i += 1
        continue

    # 分隔线
    if stripped == "---":
        doc.add_paragraph("_" * 60).alignment = WD_ALIGN_PARAGRAPH.CENTER
        i += 1
        continue

    # 表格
    if stripped.startswith("|") and i + 1 < len(lines) and re.match(r"^\|[\s\-:|]+\|$", lines[i + 1].strip()):
        header = [c.strip() for c in stripped.strip("|").split("|")]
        i += 2
        rows = []
        while i < len(lines) and lines[i].strip().startswith("|"):
            rows.append([c.strip() for c in lines[i].strip().strip("|").split("|")])
            i += 1
        t = doc.add_table(rows=1, cols=len(header))
        t.style = "Table Grid"
        t.alignment = WD_TABLE_ALIGNMENT.CENTER
        for j, h in enumerate(header):
            cell = t.rows[0].cells[j]
            cell.text = ""
            add_runs_with_bold(cell.paragraphs[0], h)
            for r in cell.paragraphs[0].runs:
                r.bold = True
                r.font.size = Pt(8.5)
        for row in rows:
            cells = t.add_row().cells
            for j, v in enumerate(row[: len(header)]):
                cells[j].text = ""
                add_runs_with_bold(cells[j].paragraphs[0], v)
                for r in cells[j].paragraphs[0].runs:
                    r.font.size = Pt(8.5)
        doc.add_paragraph()
        continue

    # 有序列表
    m = re.match(r"^(\d+)\.\s+(.*)$", stripped)
    if m:
        p = doc.add_paragraph(style="List Number")
        add_runs_with_bold(p, m.group(2))
        i += 1
        continue

    # 无序列表
    if stripped.startswith("- "):
        p = doc.add_paragraph(style="List Bullet")
        add_runs_with_bold(p, stripped[2:])
        i += 1
        continue

    # 普通段落
    p = doc.add_paragraph()
    add_runs_with_bold(p, stripped)
    i += 1

doc.save(DST)
print("已生成:", DST)
print("段落数:", len(doc.paragraphs))
print("表格数:", len(doc.tables))
