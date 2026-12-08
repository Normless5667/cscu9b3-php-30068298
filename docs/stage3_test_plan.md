# 阶段 3：测试方案、SQL 验证脚本与报告第 5 节证据模板

> 目标：对照第 1 节 Use Case 与第 4 节四项必做功能，为每项功能覆盖 **正常 / 边界 / 异常** 三种情况，并记录**真实页面输出与真实 MySQL 查询结果**。
> 重要：**所有 `【待补充实测输出】` 占位处，必须填入实际跑出来的终端/SQL 原始输出，不得编造或改写数字。**

---

## 一、同步修改说明（阶段 2 代码微调）
- 已更新 [book.php](file:///C:/Users/33239/Documents/PHP_Assignment/book.php)：移除原先空集无效的 `SELECT ... FROM bookings ... FOR UPDATE` 注释与预查询，改为在事务内先执行原子 `UPDATE events SET remaining_places = remaining_places - 1 WHERE event_id = ? AND remaining_places > 0`（锁定 `events` 行并防超卖），再执行 `INSERT INTO bookings (user_id, event_id)`，由唯一键 `uq_bookings_user_event` 抛出 `SQLSTATE 23000` 并触发 `$pdo->rollBack()` 防止重复报名。
- **请大肥鱼把更新后的 `book.php` 同步复制到运行目录** `C:\Users\33239\Documents\deepseek-harness\default-workspace\php-assignment\book.php` 再跑本轮完整测试。

---

## 二、测试矩阵（覆盖全部 4 项功能 × 正常 / 边界 / 异常）

### 功能 1：用户登录与会话校验（`login.php` / `logout.php`）

| 用例编号 | 类型 | 测试场景与输入 | 预期行为 | 实际输出（页面 / HTTP / SQL） |
|---|---|---|---|---|
| **T1.1** | 正常 | 在 `login.php` 输入 `alice` / `password123` 提交 | 校验 `password_verify()` 成功，生成新 session ID，HTTP 302 跳转 `events.php`，页头显示 `Logged in as Alice Chen` | **已测通过（阶段2）**：HTTP 302 跳转 `events.php` ✅（待补具体响应/截图） |
| **T1.2** | 边界 | ① 提交空用户名或空密码；② 登录后点击 `Logout` 退出再直接访问 `events.php` | ① 提示 `Please enter both username and password.`；② `logout.php` 销毁 session 跳回 `login.php?logged_out=1`，再访问 `events.php` 被拦并 302 跳回 `login.php` | `【待实测补充】` |
| **T1.3** | 异常 / 安全 | ① 输入错误密码 `alice` / `wrongpass`；② 输入 SQL 注入载荷 `' OR '1'='1` / `anything` | 均被 `password_verify()` 与预处理语句拒绝，提示 `Invalid username or password.`，不会登录成功 | `【待实测补充】` |

---

### 功能 2：列出可用活动并排除 0 名额活动（`events.php`）

| 用例编号 | 类型 | 测试场景与输入 | 预期行为 | 实际输出（页面 / HTTP / SQL） |
|---|---|---|---|---|
| **T2.1** | 正常 | `alice` 登录后查看 `events.php` | 列出 4 个 `remaining_places > 0` 的活动（含分类名、时间、地点、`remaining / capacity`），`PHP & MySQL Clinic` 显示 `Already booked`，其余 3 个显示 `Book` 按钮 | **已测通过（阶段2）**：4 个活动正确显示，`Campus Climbing` 0 次出现 ✅ |
| **T2.2** | 边界 | ① `event_id = 5`（`remaining_places = 0`）不出现在列表；② `event_id = 4`（`remaining_places = 1`）初始显示 `1 / 1`，被订走最后 1 个名额后刷新列表不再出现 | 列表动态跟随 `remaining_places > 0` 条件变化，刚好归零即从列表消失 | ① 已测排除 `event 5` ✅；② `event 4` 归零消失 `【待实测补充】` |
| **T2.3** | 异常 | 未登录状态下直接 GET 请求 `events.php` | 权限守卫拦截，HTTP 302 重定向到 `login.php`，不泄露任何活动表内容 | `【待实测补充】` |

---

### 功能 3：活动报名与并发/完整性保护（`book.php`）

| 用例编号 | 类型 | 测试场景与输入 | 预期行为 | 实际输出（页面 / HTTP / SQL） |
|---|---|---|---|---|
| **T3.1** | 正常 | `alice` 点击 `event_id = 2`（`Badminton Social Night`）的 `Book` 按钮 | 提示 `Event booked successfully.`；`events.remaining_places` 由 `20` 变为 `19`；`bookings` 新增 `(1, 2)` | **已测通过（阶段2）**：`remaining 20 -> 19`，`alice` bookings `2 -> 3` ✅（更新 `book.php` 后复核） |
| **T3.2** | 边界（最后一个名额） | `u30068298`（`user_id = 3`）报名 `event_id = 4`（`SQL Query Tuning Lab`, `capacity=1, remaining_places=1`） | 提示 `Event booked successfully.`；`remaining_places` 由 `1` 变为 `0`；`events.php` 页面列表不再显示该活动 | `【待实测补充】` |
| **T3.3** | 异常（重复 / 满员 / 非法参数） | ① `alice` 再次向 `book.php` POST `event_id=2`；② `u30068298` 向 `book.php` POST `event_id=5`（`remaining=0`）；③ POST `event_id=999` 或 GET 访问 `book.php` | ① 触发 `uq_bookings_user_event`（`SQLSTATE 23000`）并回滚，提示 `You have already booked this event.`，`remaining` 保持不变、`COUNT=1`；② 原子 `UPDATE` 影响 0 行回滚，提示 `Sorry, this event is already full.`；③ 提示不存在或直接重定向，DB 无变化 | ①② 阶段2已测通过 ✅（更新 `book.php` 后复核一次具体文案与 SQL 输出）；③ `【待实测补充】` |

---

### 功能 4：查看已报名活动与取消报名（`my_bookings.php` / `cancel.php`）

| 用例编号 | 类型 | 测试场景与输入 | 预期行为 | 实际输出（页面 / HTTP / SQL） |
|---|---|---|---|---|
| **T4.1** | 正常 | `alice` 打开 `my_bookings.php` 并点击 `Badminton Social Night` 的 `Cancel Booking` | 提示 `Booking cancelled successfully.`；`bookings` 对应记录删除（`COUNT=0`）；`events.remaining_places` 由 `19` 恢复为 `20` | **已测通过（阶段2）**：`remaining 19 -> 20`，`COUNT=0` ✅ |
| **T4.2** | 边界（空列表 / 满员活动取消恢复） | ① `u30068298`（初始 0 条报名）访问 `my_bookings.php`；② `u30068298` 取消刚报的 `event_id = 4`（`0 -> 1`）后再看 `events.php` | ① 显示空状态提示与返回活动列表链接；② 取消后 `remaining_places` 从 `0` 恢复为 `1`，`SQL Query Tuning Lab` 重新出现在 `events.php` | `【待实测补充】` |
| **T4.3** | 异常（越权取消 / 不存在 ID） | ① `bob`（`user_id=2`）向 `cancel.php` POST `alice` 的 `booking_id=1`；② POST `booking_id=999` | ① `WHERE booking_id = ? AND user_id = ?` 查不到记录并回滚，提示 `Booking not found or does not belong to your account.`，原记录与名额均不变；② 同理拒绝且 DB 无变化 | ① 阶段2已测通过 ✅；② `【待实测补充】` |

---

### 底层数据库约束验证（阶段 1 已实测通过，可用于报告第 5 节佐证）
1. 重复插入 `(user_id=1, event_id=1)` → `ERROR 1062 (23000): Duplicate entry '1-1' for key 'bookings.uq_bookings_user_event'` ✅
2. 尝试将 `remaining_places` 改为 `99`（超过 `capacity`）→ `ERROR 3819 (HY000): Check constraint 'chk_events_capacity' is violated.` ✅
3. 对有余量的活动执行 `UPDATE events SET remaining_places = remaining_places - 1 WHERE event_id = ? AND remaining_places > 0` → `Rows matched: 1  Changed: 1` ✅
4. 对已满员活动执行同一原子更新 → `Rows matched: 0  Changed: 0` ✅

---

## 三、建议大肥鱼补测的 SQL 检查命令（直接对照记录真实输出）

跑完 HTTP 测试后，可用下面的 SQL 查询记录“测试前 / 测试中 / 测试后”的真实表状态（把原始输出贴给我，我来整理成阶段 4 报告可用表格）：

```sql
USE cscu9b3_php;

-- 1. 查看所有活动及剩余名额（核对 capacity - remaining_places 是否等于实际 bookings 数）
SELECT e.event_id, e.title, e.capacity, e.remaining_places, COUNT(b.booking_id) AS booked_count
FROM events e
LEFT JOIN bookings b ON e.event_id = b.event_id
GROUP BY e.event_id, e.title, e.capacity, e.remaining_places
ORDER BY e.event_id;

-- 2. 查看当前所有报名记录
SELECT b.booking_id, u.username, e.event_id, e.title, b.booked_at
FROM bookings b
JOIN users u ON b.user_id = u.user_id
JOIN events e ON b.event_id = e.event_id
ORDER BY b.booking_id;
```

---

## 四、建议给报告第 5 节截取的浏览器截图清单（4～5 张即可，克制清晰）

作业说明写明 *"You may use a small number of screenshots in this section to illustrate the results"*，建议按以下 5 张精选截图，保存为 PNG 放到 `C:\Users\33239\Documents\PHP_Assignment\screenshots\`：

1. `01_login_error.png` — `login.php` 输入错误密码后显示 `Error: Invalid username or password.`。
2. `02_events_available.png` — `alice` 登录后的 `events.php` 页面（清晰看到只显示 4 个活动、没有 `Campus Climbing Taster`，且 `PHP & MySQL Clinic` 显示 `Already booked`）。
3. `03_book_last_place.png` — `u30068298` 抢下 `SQL Query Tuning Lab`（1/1 → 0/1）后跳回 `events.php` 的截图（顶部显示 `Success: Event booked successfully.`，且列表中已不再出现 `SQL Query Tuning Lab`）。
4. `04_my_bookings_cancel.png` — `my_bookings.php` 点击取消后显示 `Success: Booking cancelled successfully.`，对应活动从已报名列表中移除。
5. `05_sql_verification.png` — 命令行（或终端）跑出 `events` 与 `bookings` 查询结果及约束拦截输出（或直接在报告里放清晰的代码块 + 1 张截图佐证）。

---

## 五、测试收尾提醒（还原测试数据）
全部测完并截图后，若想把数据库恢复为干净的初始演示状态（5 个活动、4 条初始 `bookings`、3 个真实 bcrypt 密码保留不变），只需跑一遍（或确认当前数据一致后）再导出最终提交用的 `database.sql`！
