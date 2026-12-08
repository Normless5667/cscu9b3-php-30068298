import sys, zipfile, shutil, re, os
sys.stdout.reconfigure(encoding="utf-8")

SRC = r"C:\Users\33239\Documents\PHP_Assignment\CSCU9B3_coversheet_30068298.docx"
TMP = SRC + ".tmp"

zin = zipfile.ZipFile(SRC, "r")
items = {n: zin.read(n) for n in zin.namelist()}
zin.close()

doc_xml = items["word/document.xml"].decode("utf-8")

# 找到每个 w:sdt 块（下拉框），按顺序对应 7 个选项
# 策略：先按出现顺序收集所有 comboBox 的 sdt 块及其前面的选项文字

# 更稳的做法：直接在 XML 文本里，找到每个选项文字后面最近的 comboBox sdt，改它的下拉值
options = [
    "Background research, helping to understand concepts",
    "Developing the structure for my assignment",
    "Proofreading my assignment",
    "Improving the design of my assignment",
    "Improving the language or phrasing of my writing",
    "Drafting or writing parts of my assignment",
]

# 要勾 Yes 的索引（0-based）：Background research(0), Developing structure(1), Improving design(3)
YES_IDX = {0, 1, 3}

# comboBox 的 sdtPr 里，设为 Yes 的方法是：移除 showingPlcHdr，让首个 run 文本变成 Yes
def fill_combo(sdt_block: str, value: str) -> str:
    # 去掉 placeholder 标记
    block = sdt_block.replace("<w:showingPlcHdr/>", "")
    # sdtContent 里的第一个 w:t 是显示文本，替换成 value
    def repl(m):
        return f'<w:t xml:space="preserve">{value}</w:t>'
    # 只替换第一个
    block = re.sub(r'<w:t[^>]*>[^<]*</w:t>', repl, block, count=1)
    return block


# 逐个定位：每个选项文字之后的第一个 <w:sdt> 块
pos = 0
for i, opt in enumerate(options):
    idx = doc_xml.find(opt, pos)
    if idx < 0:
        print(f"⚠️ 找不到选项: {opt[:40]}")
        continue
    sdt_start = doc_xml.find("<w:sdt>", idx)
    sdt_end = doc_xml.find("</w:sdt>", sdt_start)
    if sdt_start < 0 or sdt_end < 0:
        print(f"⚠️ 找不到 {opt[:30]} 对应的 sdt")
        continue
    sdt_end += len("</w:sdt>")
    block = doc_xml[sdt_start:sdt_end]
    value = "Yes" if i in YES_IDX else "No"
    new_block = fill_combo(block, value)
    doc_xml = doc_xml[:sdt_start] + new_block + doc_xml[sdt_end:]
    pos = sdt_start + len(new_block)
    print(f"  选项{i} [{opt[:40]}] -> {value}")

# "I have used AI" 那个下拉框（表4）也要设 Yes
ai_idx = doc_xml.find("I have used AI while working on this assignment")
if ai_idx >= 0:
    sdt_start = doc_xml.find("<w:sdt>", ai_idx)
    sdt_end = doc_xml.find("</w:sdt>", sdt_start)
    if sdt_start >= 0 and sdt_end >= 0:
        sdt_end += len("</w:sdt>")
        block = doc_xml[sdt_start:sdt_end]
        doc_xml = doc_xml[:sdt_start] + fill_combo(block, "Yes") + doc_xml[sdt_end:]
        print("  [I have used AI] -> Yes")

items["word/document.xml"] = doc_xml.encode("utf-8")

zout = zipfile.ZipFile(TMP, "w", zipfile.ZIP_DEFLATED)
for n, data in items.items():
    zout.writestr(n, data)
zout.close()

shutil.move(TMP, SRC)
print("\n已写入:", SRC)
