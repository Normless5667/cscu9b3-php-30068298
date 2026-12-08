# 阶段 1：数据库设计说明（cscu9b3_php）

> 对应文件：[database.sql](file:///C:/Users/33239/Documents/PHP_Assignment/database.sql) | ER 图：[er_diagram.png](file:///C:/Users/33239/Documents/PHP_Assignment/docs/er_diagram.png)

---

## 1. ER 图（Mermaid 文本版 + PNG 截图版）

```mermaid
erDiagram
    users ||--o{ bookings : "places (ON DELETE CASCADE)"
    events ||--o{ bookings : "receives (ON DELETE RESTRICT)"
    categories ||--o{ events : "classifies (ON DELETE RESTRICT)"

    users {
        INT_UNSIGNED user_id PK
        VARCHAR_50 username UK
        VARCHAR_255 password_hash
        VARCHAR_100 full_name
        VARCHAR_120 email UK
        TIMESTAMP created_at
    }

    categories {
        INT_UNSIGNED category_id PK
        VARCHAR_60 category_name UK
        VARCHAR_255 description
    }

    events {
        INT_UNSIGNED event_id PK
        INT_UNSIGNED category_id FK
        VARCHAR_120 title
        DATETIME event_date
        VARCHAR_120 location
        INT_UNSIGNED capacity
        INT_UNSIGNED remaining_places
    }

    bookings {
        INT_UNSIGNED booking_id PK
        INT_UNSIGNED user_id FK,UK
        INT_UNSIGNED event_id FK,UK
        TIMESTAMP booked_at
    }
```

---

## 2. 四张表的结构与设计要点（供报告第 3 节参考的论证核心）

### 2.1 为什么要分 4 张表（规范化 / 消除冗余）
1. **解决多对多关系（`users` ↔ `bookings` ↔ `events`）**
   - 一个用户可以报名多个活动（`0..*`），一个活动也可以被多个用户报名（`0..*`）。
   - 如果只有两张表，要么在 `users` 里塞多个 `event_id`（违反 **1NF** 原子性），要么重复整行用户信息（产生插入/更新/删除异常）。
   - 拆出关联表 `bookings` 后，将 M:N 分解为两个 1:N 关系，满足 **1NF / 2NF / 3NF**。
2. **拆出 `categories` 表消除冗余与更新异常（满足 3NF）**
   - 如果把分类名和分类描述直接放进 `events` 表，同一分类的多条活动记录会重复存储相同字符串，修改分类描述时必须批量更新多行（更新异常），且容易拼写不一致。
   - 独立成 `categories` 后，`events` 只存外键 `category_id`，消除非主属性对分类的冗余依赖。

### 2.2 主键与外键选择理由
- **代理主键（`INT UNSIGNED AUTO_INCREMENT`）**：
  - `users.user_id`、`categories.category_id`、`events.event_id`、`bookings.booking_id` 均采用无符号自增整数代理键，避免把可能修改的自然属性（如 `username`、`email`、`title`）当成外键传播到子表。
- **`bookings` 的双层唯一性设计**：
  - 使用 `booking_id` 作为单一主键，方便 PHP 页面（如 `cancel.php`）按单列整数引用某条报名记录。
  - 同时添加组合唯一约束 `UNIQUE (user_id, event_id)`，从数据库约束层面彻底杜绝同一用户重复报名同一活动，且取消删除记录后用户仍可再次报名。
- **外键级联策略（InnoDB 参照完整性）**：
  - `events.category_id -> categories.category_id` 使用 `ON DELETE RESTRICT`：只要分类下还有活动，就不允许误删分类。
  - `bookings.event_id -> events.event_id` 使用 `ON DELETE RESTRICT`：已有报名的活动不能被直接删除，避免孤立报名记录。
  - `bookings.user_id -> users.user_id` 使用 `ON DELETE CASCADE`：若注销用户，其名下报名记录一并清理（注：若删除用户，业务层需先退还活动名额）。

### 2.3 如何满足用例与并发安全
1. **登录验证**：按 `username`（唯一索引）查询 `user_id` 和 `password_hash`，配合 PHP `password_verify()` 校验密码（255 长度兼容 bcrypt / Argon2）。
2. **列出可用活动并排除 0 名额**：`events` 表保留 `capacity` 和 `remaining_places`，配合 `idx_events_remaining` 索引直接执行 `WHERE remaining_places > 0`，并 `JOIN categories` 展示分类名称。
3. **防超卖（并发安全）**：`events` 表使用 `InnoDB` 引擎支持 ACID 事务，且加上 `CHECK (capacity > 0 AND remaining_places <= capacity)` 与 `UNSIGNED` 类型约束；报名时在事务内执行原子 `UPDATE events SET remaining_places = remaining_places - 1 WHERE event_id = ? AND remaining_places > 0` 再 `INSERT INTO bookings`。
4. **预填测试数据设计（严格 5 个活动）**：
   - `event_id = 4` (`capacity = 1, remaining_places = 1`)：用于测试抢最后一个名额的边界情况。
   - `event_id = 5` (`capacity = 2, remaining_places = 0`)：用于测试满员活动在列表页被自动排除，以及直接请求报名时被拒绝。
   - 预填 4 条 `bookings` 与各活动 `capacity - remaining_places` 严格一致。

---

## 3. 导入前待办（环境相关）
1. `database.sql` 中 `users.password_hash` 目前为占位符 `REPLACE_WITH_PHP_PASSWORD_HASH_*`。因为本机 Antigravity 沙箱无法直接调用便携版 `php.exe`（返回 `0xC0000142`），需在外部终端用 `php.exe -r "echo password_hash(...);"` 生成真实 bcrypt 哈希后替换，或在阶段 2 提供一个一次性 CLI 初始化脚本更新哈希。
2. `cscu9b3_php` 库独立新建，不会改动现有 `p4` / `practical4` / `app_db` 等数据库。
