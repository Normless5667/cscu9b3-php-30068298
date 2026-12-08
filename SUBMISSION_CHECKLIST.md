# CSCU9B3 PHP Assignment 2 —— 提交核对清单

> 截止：**2026-12-18 16:00**（还有 28 天）
> 满分 100，AIAS Level 2

---

## 一、要交三样（Canvas 原话）

> "Submit your report and the zip file containing your code to this canvas page. You should upload **2 files**. **Do not include the report in the zip archive.**"
> "You should also complete the **AI coversheet** below and upload that along with your submission."

1. **报告**（单独传，不在 zip 里）
2. **代码 zip**（含 `database.sql`，**不含报告**）
3. **AI Coversheet**（`CSCU9B3_PHP_AR_026_Assessment_Coversheet.docx`，已在 Downloads）

---

## 二、代码 zip 要包含什么

**必须有的**：
```
index.php
dbconnect.php
login.php
logout.php
events.php
book.php
my_bookings.php
cancel.php
database.sql          ← 数据库导出，作业明确要求
```

**可以加（不影响，但有帮助）**：
- `README.txt`（写清楚怎么部署、三个测试账号密码）

**绝对不能有**：
- 报告文件（.docx / .md / .pdf）
- 截图（会显得乱，而且截图应该在报告里）

⚠️ **有个小问题要先处理**：现在 `database.sql` 里的 `password_hash` 是**占位符**（`REPLACE_WITH_PHP_PASSWORD_HASH_*`）。交上去之前必须换成真实的哈希，否则老师导入后登录不了。

真实哈希我已经生成过了：
```
$2y$10$5uA1ZpbMQ7kx8V.kvXnstel3ZcTwFNCqBynH3ObNAqfix8YKRlhYG
```
对应明文密码 `password123`。三个用户都用这个（或者你给每个用户生成不同的）。

---

## 三、报告七节（对照检查）

| 节 | 要求 | 现状 |
|---|---|---|
| 1. Use Case | 一个完整用例，从用户视角讲数据流动 | `report_draft.md` 有，写的是「登录并报名」 |
| 2. Architecture Design | **必须配图**，浏览器-服务器-数据库的数据与命令流 | 有 `docs/architecture_diagram.png` |
| 3. Database Design | 多表 + 实体属性 + **ER 图** + 分表理由 | 有 ER 图 + 论证（1NF/2NF/3NF） |
| 4. Implementation | HTML/PHP 高层描述 + **少量代码片段**（一条 SQL、一两行 PHP） | 有 4 段代码 |
| 5. Testing | 对着用例和四功能测，证明结果正确 | **10 个用例全过**，有真实输出 |
| 6. Data Management | 部署后会收集个人数据，讨论怎么管 | 有（技术 + GDPR 两块） |
| 7. Submission | 说明提交内容 | 有 |

**报告里还需要补的**：
- [ ] 学号 `30068298`（现在草稿里有）
- [ ] **不能有姓名**（学校规定报告只写学号）
- [ ] Word Count（coversheet 要填）

---

## 四、Coversheet 要填的（我查过结构了）

| 字段 | 填什么 |
|---|---|
| Module Code | `CSCU9B3`（已预填） |
| Assessment Title | `PHP Assignment`（已预填） |
| **Due Date/Time** | `18/12/2026, 4.00pm` |
| AIAS level Allowed | `Level 2`（已预填） |
| **Student ID/Number** | `30068298` |
| **Word Count** | 报告的实际词数（写完数一下） |

**勾选项**（"I confirm that:"）：
- ✅ I have reviewed my Turnitin Report prior to final submission...
- ✅ I confirm that this assessment is my own individual work (at, or below, the level of AI use allowed)
- ✅ I am familiar with the University's Academic Integrity Policy and the Proofreading Policy
- ⬜ I consent to my assessment being anonymously used as exemplars（**自愿，可以不勾**）

**AI 使用声明**（这块要如实）：
- **Name of AI Tool(s) used**：填实际用过的（DeepSeek Harness / Antigravity / Gemini，按实际情况）
- **Area(s) of AI used**：下面有 7 个选项，勾选你实际用到的：
  - ⬜ Background research, helping to understand the topic
  - ⬜ Developing the structure for my assignment
  - ⬜ Proofreading my assignment
  - ⬜ Improving the design of my assignment
  - ⬜ Improving the language or phrasing of my assignment
  - ⬜ Drafting or writing parts of my assignment
  - ⬜ Other: [自己写]

**Level 2 允许的是前两项**（syntax reminders + feedback on design decisions）。
对应的就是：**Background research** 和 **Improving the design of my assignment**。

⚠️ **"Drafting or writing parts of my assignment" 这一项，如果勾了，就跟 Level 2 冲突了。** 这是关键。

---

## 五、Proof of Process（建议做，不是强制）

coversheet 里有一栏：
> "Link to Proof of Process version-controlled folder/file"
> "We recommend that you provide us with your proof of process/version control (e.g. as a OneDrive, Google Doc, or GitHub link)"

**不是强制，但强烈建议**。你上次数据库作业就是搞了个 GitHub 仓库。

这次更简单，因为**代码本来就在 git 里**（如果建了仓库）。做法：
1. 在 GitHub 建个私有或公开仓库
2. 把 8 个 PHP 文件 + database.sql + 报告草稿历史推上去
3. 拿仓库链接填进去

**好处**：老师如果怀疑代码不是你写的，看到 commit 历史（哪怕是几次提交）比什么都管用。

---

## 六、提交前最后检查

- [ ] `database.sql` 里的密码哈希换成真的
- [ ] zip 里没有报告文件
- [ ] zip 里有 `database.sql`
- [ ] 报告里没写姓名，只有学号
- [ ] coversheet 的 Word Count 填了
- [ ] coversheet 勾选项跟实际做法一致
- [ ] AI 声明没勾 "Drafting or writing parts"
- [ ] 报告的第 2 节有架构图、第 3 节有 ER 图（**图片真的嵌进去了，不是链接**）
- [ ] 交之前自己在浏览器里把四个功能点一遍（最后一次验证）

---

## 七、我能帮的

- ✅ 生成真实的 password hash 并替换进 database.sql
- ✅ 打 code.zip（排除报告）
- ✅ 在 Navicat 截图（你要的）
- ✅ 帮你跑一遍最终验证
- ✅ 检查报告里的术语/逻辑/跟代码对不对得上
- ✅ 写 README.txt
- ❌ 替你写报告正文
- ❌ 替你在 coversheet 上做不实声明
