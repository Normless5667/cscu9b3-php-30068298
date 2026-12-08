# CSCU9B3 PHP Assignment 2 —— 完整规格（给 Antigravity / Claude 开发用）

> 来源：Canvas 课程 7212，作业 52514，`CSCU9B3_PHP_Assignment-2-1.docx`（原文件已下载）
> 截止：**2026-12-18 16:00**，满分 100 分
> 用户：BUV 学生，学号 30068298

---

## 一、任务本体

用 **HTML + PHP + MySQL** 做一个简单的活动报名网站。

> "In this assignment, you are required to build and deploy a simple website using HTML, PHP and a MySQL database. The pattern for the website is allowing users to..."

允许**预填用户和活动数据**，不需要实现注册表单或添加活动功能。

---

## 二、报告必须包含的七节

### 1. Use Case
> "Describe a single use case for your website. Focus on the flow of data from the user's point of view."

写**一个**用例，从用户视角描述数据流动。可以自选合理的用例。

### 2. Architecture Design
> "With the aid of a diagram, describe the system architecture and the flow of data and commands among the web browser, the server and the database."

**必须配图**。描述浏览器、服务器、数据库三者之间的数据与命令流。

### 3. Database Design
> "Design a multi-table database for your website. Describe the entities and attributes of your database and illustrate them with an ER diagram. Justify your choice..."

- **多表**数据库（不能只有一张）
- 描述实体和属性
- **画 ER 图**
- **论证设计选择的理由**（为什么要这样分表）

### 4. Implementation
> "Create your website using HTML and PHP. There is no need to use a website template or development tool and no need to use CSS or JavaScript to enhance the appearance."

**不需要 CSS/JS 美化**，纯 HTML + PHP 即可。必须实现四个功能：

1. **登录验证**：用户登录并校验凭证（**不需要**忘记密码功能）
2. **列出可用活动 + 剩余名额**：**名额为 0 的活动必须排除**
3. **报名**：点链接或按钮即可报名
4. **列出我的报名 + 取消**：显示用户已报名的活动，允许取消任意一个

### 5. Testing
> "Show how you tested your site against the use case you described above and against the required functionality. Demonstrate that the website and the database give..."

要展示测试过程，证明网站和数据库给出的结果正确。**对着第 1 节的用例和第 4 节的四项功能逐条测。**

### 6. Data Management Considerations
> "If you deployed your website, you would be collecting and storing personal data. Include a section in your report that discusses the personal data management is..."

讨论个人数据管理。上线会收集个人信息，说明你会怎么处理（GDPR 意识、最小化收集、存储安全、保留期限等）。

### 7. Submission
> "Write a report describing your project with the sections outlined above. For the implementation part, write a high-level description of how the HTML, PHP and SQ..."

**提交三样**（Canvas 页面明确写的）：
1. **报告**（单独上传，**不要放进 zip**）
2. **代码 zip**（HTML/PHP 文件 + **导出的 `database.sql`**）
3. **AI coversheet**（`CSCU9B3 PHP AR 026 Assessment Coversheet.docx`，从 Canvas 下载填写）

> 原文："Submit your report and the zip file containing your code to this canvas page. You should upload 2 files. **Do not include the report in the zip archive.** You should also complete the AI coversheet below and upload that along with your submission."

---

## 三、AI 使用政策（AIAS Level 2）—— 这条最重要

原文：
> "The AIAS level for this assignment is level 2. Specifically, you may use AI to provide **syntax reminders** and to give you **feedback on your design decisions**. You m[ay not...]"

**允许**：
- 语法提醒（比如「PHP 里连 MySQL 用 mysqli 还是 PDO」「JOIN 怎么写」）
- 对设计决策给反馈（「你这个分表合理吗」）

**不允许**（根据 Level 2 的定义）：
- 让 AI 直接写代码
- 让 AI 直接写报告正文

**这是硬性规定。** 之前的 CSCU9B3 数据库作业也是 Level 2，当时报告的 9.1 节因为是我写的，你后来还专门重写过一遍。

**结论：报告必须体现学生自己的理解。** 但可以让 AI 检查语法、提设计意见、解释报错。

---

## 四、环境信息（本机）

- **MySQL**：便携版 8.0.46，`127.0.0.1:3306`，root/root（凭证在 `local-mysql\credentials.txt`）
- **启动/停止**：`scripts\start-mysql.ps1`（PowerShell 直调脚本可行；`cmd /c scripts\mysql.cmd start` 会静默失败）
- **PHP**：80 端口，根目录是工作区
- **已有库**：`p4`（studentdb 那套）、`app_db`、`hospital_ic` 等
- **建库建议**：新建一个 `cscu9b3_php`，别动现有的

---

## 五、给 Claude 的执行建议

### 分阶段做，每阶段给我（大肥鱼）验一次

**阶段 1：数据库设计**
- 设计 3-4 张表（用户、活动、报名记录，可能还需要组织者或类别）
- 给出 DDL
- 画 ER 图（可以用 Mermaid 或 Graphviz 生成 PNG）
- **论证分表理由**（这是报告第 3 节要的内容）

**阶段 2：核心 PHP 页面**
- `dbconnect.php`（连接配置）
- `login.php` + 会话管理
- `events.php`（活动列表，排除满员）
- `book.php`（报名，要处理重复报名和满员的情况）
- `my_bookings.php`（我的报名）
- `cancel.php`（取消）
- **注意**：报名和取消都要用**事务 + 行锁**，不然并发会超卖。这是这种作业最容易忽略的点。

**阶段 3：测试**
- 每个功能至少测三种情况：正常、边界、异常
- 比如报名：正常报名 / 报满员的活动 / 重复报名
- 记录实际输出（截图或者 SQL 查询结果）

**阶段 4：报告**
- 按上面七节写
- **报告正文要用学生的口吻**，不能是 AI 腔
- 术语要准（BNF、外键、事务、ACID、隔离级别这些该提就提）

### 交付物
1. 报告 `.docx` 或 `.pdf`
2. `code.zip`（PHP + HTML + `database.sql`）
3. 填好的 AI coversheet

---

## 六、你会遇到的坑（我先说）

1. **PHP 版本**：确认一下 80 端口跑的是哪个版本，`mysqli` 和 `PDO` 都要能用
2. **MySQL 8 的认证**：默认 `caching_sha2_password`，旧 PHP 可能连不上，需要 `ALTER USER ... IDENTIFIED WITH mysql_native_password`
3. **中文**：如果表里要存中文，`utf8mb4` + `utf8mb4_unicode_ci`
4. **密码存储**：报告里要说明用 `password_hash()`，不能明文
5. **SQL 注入**：必须用预处理语句，报告里要提这一点（能加分）
6. **名额超卖**：`UPDATE events SET remaining = remaining - 1 WHERE id = ? AND remaining > 0` 这种原子操作，别先 SELECT 再 UPDATE

---

## 七、有干不了的找我

如果遇到：
- 需要人做决定的设计取舍
- 本机环境问题（PHP 起不来、MySQL 连不上）
- Canvas 上的附加要求（比如 coversheet 具体填什么）
- 需要看截图判断的地方

**直接说，我来处理或者告诉老大。** 别自己猜着往下做。
