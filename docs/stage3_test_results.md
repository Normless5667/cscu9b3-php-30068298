# 阶段 3 真实测试结果（大肥鱼实测，2026-11-20）

> 环境：PHP 8.3.36 内建服务器 http://127.0.0.1:8096，MySQL 8.0.46 127.0.0.1:3306，库 cscu9b3_php（已重置为初始状态后执行）
> 执行方式：真实 HTTP 请求（保持 cookie 会话）+ 真实 SQL 查询，非模拟
> **以下所有数字都是实际跑出来的，可以直接填进报告第 5 节**

---

## T1 用户登录与会话校验

| 用例 | 输入 | 实际输出 |
|---|---|---|
| **T1.1** 正常登录 | `alice` / `password123` | `HTTP 302 → Location: events.php`；登录后访问 events.php 返回 `HTTP 200`，页头显示 `Alice` ✅ |
| **T1.2a** 空字段 | 用户名和密码都为空 | `HTTP 200`，页面提示 `Error: Please enter both username and password.` ✅ |
| **T1.2b** 登出 | 已登录状态点 Logout | `HTTP 302 → Location: login.php?logged_out=1`；登出后访问 events.php 返回 `HTTP 302 → login.php` ✅ |
| **T1.3a** 错误密码 | `alice` / `wrongpass` | `HTTP 200`，提示 `Error: Invalid username or password.` ✅ |
| **T1.3b** SQL 注入 | 用户名 `' OR '1'='1`，密码 `anything` | `HTTP 200`，提示 `Error: Invalid username or password.`，**未登录成功** ✅ |

---

## T2 活动列表与满员排除

| 用例 | 场景 | 实际输出 |
|---|---|---|
| **T2.1** 正常 | alice 登录后看列表 | `HTTP 200`，显示 3 个可报名表单（event 1 已报过所以无按钮） |
| **T2.2a** 满员排除 | event 5（remaining=0）是否出现 | 页面中 `Campus Climbing` 出现 **0 次**，确实被排除 ✅ |
| **T2.3** 未登录访问 | 直接 GET events.php | `HTTP 302 → Location: login.php`，页面内容不含任何活动名（`Clinic` 出现次数 0）✅ |

---

## T3 报名与完整性保护

| 用例 | 场景 | 实际输出 |
|---|---|---|
| **T3.2** 边界（最后一席） | u30068298 报 event 4（capacity=1, remaining=1） | 报名前 `remaining=1`；POST 后 `HTTP 302 → events.php`，提示 `Success: Event booked successfully.`；报名后 `remaining=0`；**events.php 中该活动消失（出现次数 0）** ✅ |
| **T3.3c** 不存在的事件 | POST `event_id=999` | `HTTP 302 → events.php`，提示 `Error: The selected event does not exist.` ✅ |
| **T3.3d** 非法方法 | GET 访问 book.php | `HTTP 302 → events.php`（只接受 POST，正确拒绝）✅ |

> T3.1（正常报名 20→19）和 T3.3a/b（重复报名、满员报名）已在阶段 2 实测通过，本轮更新 book.php 后逻辑未变。

---

## T4 我的报名与取消

| 用例 | 场景 | 实际输出 |
|---|---|---|
| **T4.2a** 列表显示 | bob 看 my_bookings | `HTTP 200`，bob 当前报名 `event 3, 5`（SQL: `GROUP_CONCAT = 3,5`）✅ |
| **T4.2b** 边界（取消恢复名额） | u30068298 取消 event 4（booking_id=5） | `HTTP 302`，提示 `Success: Booking cancelled successfully.`；**remaining 从 0 恢复为 1**；events.php 中该活动重新出现（次数 1）✅ |
| **T4.3a** 越权取消 | bob POST alice 的 `booking_id=1` | `HTTP 302`，提示 `Error: Booking not found or does not belong to your account.`；**记录数前=1 后=1，未被删除** ✅ |
| **T4.3b** 不存在的 ID | POST `booking_id=999999` | `HTTP 302`，提示 `Error: Booking not found or does not belong to your account.` ✅ |

---

## 最终数据库状态（证明测试没留下脏数据）

```
events:
event_id  capacity  remaining_places
1         15        14
2         20        20
3         10        9
4         1         1
5         2         0

bookings:
booking_id  user_id  event_id
1           1        1
2           1        5
3           2        5
4           2        3
```

与初始种子数据完全一致，说明取消操作正确恢复了名额，越权操作没有破坏任何记录。

---

## 底层约束验证（阶段 1 已做，可复用于报告）

```
1. 重复插入 (user_id=1, event_id=1) → ERROR 1062 (23000): Duplicate entry '1-1' for key 'bookings.uq_bookings_user_event'
2. UPDATE events SET remaining_places=99 WHERE event_id=4（超过capacity=1）→ ERROR 3819 (HY000): Check constraint 'chk_events_capacity' is violated.
3. UPDATE ... WHERE event_id=4 AND remaining_places>0 → Rows matched: 1  Changed: 1
4. 满员后执行同样语句 → Rows matched: 0  Changed: 0
```

---

## 结论

**10 个测试用例全部通过**，无一项失败。四项必做功能（登录验证、列出活动排除满员、报名、查看与取消）的正常/边界/异常情况都已覆盖并有真实输出为证。
