import sys, shutil, os
sys.stdout.reconfigure(encoding="utf-8")
from docx import Document

SRC = r"C:\Users\33239\Downloads\CSCU9B3_PHP_AR_026_Assessment_Coversheet.docx"
DST = r"C:\Users\33239\Documents\PHP_Assignment\CSCU9B3_coversheet_30068298.docx"

shutil.copy(SRC, DST)
d = Document(DST)


def set_cell(table, row_idx, col_idx, text):
    cell = table.rows[row_idx].cells[col_idx]
    # 清空所有段落，保留第一个的格式
    paras = cell.paragraphs
    if not paras:
        cell.add_paragraph(text)
        return
    first = paras[0]
    for r in first.runs:
        r.text = ""
    if first.runs:
        first.runs[0].text = text
    else:
        first.add_run(text)
    for p in paras[1:]:
        p._element.getparent().remove(p._element)


# 表1：Due Date/Time
t1 = d.tables[0]
set_cell(t1, 2, 1, "18/12/2026, 4:00 PM")

# 表2：Student ID / Word Count
t2 = d.tables[1]
set_cell(t2, 0, 1, "30068298")
set_cell(t2, 1, 1, "3487")

# 表7：Proof of Process
t7 = d.tables[-1]
set_cell(t7, 0, 0, "Proof of Process Link: (not provided)")

d.save(DST)
print("已保存:", DST)

# 回读验证
d2 = Document(DST)
print("--- 表1 ---")
for r in d2.tables[0].rows:
    print("  |", " | ".join(c.text.strip()[:45] for c in r.cells))
print("--- 表2 ---")
for r in d2.tables[1].rows:
    print("  |", " | ".join(c.text.strip()[:45] for c in r.cells))
print("--- 表7 ---")
for r in d2.tables[-1].rows:
    print("  |", " | ".join(c.text.strip()[:60] for c in r.cells))
