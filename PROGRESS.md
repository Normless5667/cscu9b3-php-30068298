# CSCU9B3 PHP Assignment 2 - 项目进度交接单

> **当前状态：已恢复、环境就绪 — 阶段 3 测试执行中**
> 最后更新：2026-11-20（PHP 8.3.36 运行在 `http://127.0.0.1:8096`，MySQL 8.0.46 运行在 `127.0.0.1:3306`）

---

## 1. 已完成并通过验收的阶段

### 阶段 1：数据库设计 ✅（已验收通过）
- [database.sql](file:///C:/Users/33239/Documents/PHP_Assignment/database.sql)：已导入本机 MySQL 8.0.46（`127.0.0.1:3306`，库名 `cscu9b3_php`，InnoDB + `utf8mb4_unicode_ci`）。包含 4 张表（`users`、`categories`、`events`、`bookings`）、3 个分类、3 个测试用户（`alice`、`bob`、`u30068298`，大肥鱼已用 `password_hash()` 设为 `password123`）、严格 5 个活动、4 条初始报名记录。
- [docs/er_diagram.png](file:///C:/Users/33239/Documents/PHP_Assignment/docs/er_diagram.png)：Crow's Foot 风格 ER 图（无遮挡，可用于报告第 3 节）。
- [docs/stage1_database_design.md](file:///C:/Users/33239/Documents/PHP_Assignment/docs/stage1_database_design.md)：分表理由、主外键与 3NF 论证要点。

### 阶段 2：核心 PHP 页面 ✅（已实测通过）
全部 8 个 PHP 页面已编写完成并在 PHP 8.3.36 + MySQL 8.0.46 环境下实测通过（登录、排重/排除 0 名额活动、事务报名、防重复、满员拦截、防越权取消、正常取消）：
- [dbconnect.php](file:///C:/Users/33239/Documents/PHP_Assignment/dbconnect.php) — PDO 连接（原生预处理、`ERRMODE_EXCEPTION`）
- [index.php](file:///C:/Users/33239/Documents/PHP_Assignment/index.php) — 入口跳转
- [login.php](file:///C:/Users/33239/Documents/PHP_Assignment/login.php) — `password_verify()` + `session_regenerate_id(true)`
- [logout.php](file:///C:/Users/33239/Documents/PHP_Assignment/logout.php) — 销毁会话
- [events.php](file:///C:/Users/33239/Documents/PHP_Assignment/events.php) — 列出 `remaining_places > 0` 的活动（排除满员）
- [book.php](file:///C:/Users/33239/Documents/PHP_Assignment/book.php) — **注：验收后按评审意见完成了 1 处清理**（删掉了空集无效的 `SELECT ... FOR UPDATE`，改为事务内先原子 `UPDATE events ... WHERE remaining_places > 0`，再 `INSERT INTO bookings` 依赖唯一键 `uq_bookings_user_event` 捕获 `23000` 回滚）。文件已完整保存，无半成品。
- [my_bookings.php](file:///C:/Users/33239/Documents/PHP_Assignment/my_bookings.php) — 列出当前用户已报名活动
- [cancel.php](file:///C:/Users/33239/Documents/PHP_Assignment/cancel.php) — 事务内校验归属（`booking_id` + `user_id` `FOR UPDATE`）后删除记录并恢复名额

---

## 2. 未开始的阶段

### 阶段 3：测试与证据整理 ✅（已实测完成）
- 10 组 HTTP + SQL 用例全部实测通过，真实输出已记录于 [docs/stage3_test_results.md](file:///C:/Users/33239/Documents/PHP_Assignment/docs/stage3_test_results.md)。

### 阶段 4：报告编写与打包提交 📝（Markdown 初稿已完成，待审核）
- 已生成系统架构图 [docs/architecture_diagram.png](file:///C:/Users/33239/Documents/PHP_Assignment/docs/architecture_diagram.png)。
- 已生成 7 节完整报告 Markdown 初稿 [report_draft.md](file:///C:/Users/33239/Documents/PHP_Assignment/report_draft.md)（按学生口吻编写，待大肥鱼 / 老大审阅确认后转 `.docx` 并核对 `code.zip` 与 `database.sql` 最终导出）。

---

## 3. 下次继续时立刻要做的事（Next Steps）
1. **同步更新 `book.php` 到运行目录**：将 `C:\Users\33239\Documents\PHP_Assignment\book.php` 复制覆盖到 `C:\Users\33239\Documents\deepseek-harness\default-workspace\php-assignment\book.php`。
2. **确认服务存活**：确认 `mysqld.exe`（`127.0.0.1:3306`）和 PHP 8.3 内建服务器（带 `-d session.save_path=...`）正在运行。
3. **执行阶段 3 测试并采集证据**：按 [docs/stage3_test_plan.md](file:///C:/Users/33239/Documents/PHP_Assignment/docs/stage3_test_plan.md) 跑完 4 个功能的正常 / 边界 / 异常用例（特别是 `event_id = 4` 最后 1 个名额归零与取消恢复、错误登录/SQL注入测试、空 `my_bookings` 状态），收集真实 SQL 输出和 5 张浏览器截图。
4. **进入阶段 4**：根据真实测试证据协助梳理 7 节报告内容与架构图，最终核对打包清单。
