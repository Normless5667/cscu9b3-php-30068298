# PHP 报告改写示范 —— 第 3 节 Database Design

> 左边是 AI 原稿，右边是我按"学生口吻"改的。
> **目的不是让你照抄，是让你找到那个手感。**

---

## 一、原稿 vs 改写

### 3.1 开头那句

**原稿（第 56 行）**

> I designed a four-table relational schema called `cscu9b3_php` on MySQL 8.0 using the **InnoDB** storage engine and `utf8mb4_unicode_ci` collation. InnoDB is required here because MyISAM does not support foreign keys or ACID transactions, and both are needed to keep seat counts accurate.

**问题**：一句话里塞了三个信息 + 一个因果链，读起来像产品说明书。

**改写版**

> I called the database `cscu9b3_php`. It has four tables.
>
> I used the InnoDB engine instead of MyISAM. MyISAM cannot do foreign keys, and it cannot roll back a failed transaction either. I need both: foreign keys to keep the tables consistent, and transactions to make sure a seat count never goes wrong halfway through.

**改了哪**：
- 断成三句
- "InnoDB is required here because..." 这种权威句式，换成 "I used... instead of..."
- **加了"Why MyISAM 不行"的解释**，这是学生写论文时的自然习惯——怕老师不懂，多解释一句

---

### 3.2 范式那段

**原稿（第 72 行）**

> Putting everything into one table would cause heavy duplication and break normalisation right away. Storing a comma-separated list of booked events inside `users` would break **1NF** (values would not be atomic). Repeating user and event details on every booking row would cause update and delete anomalies, because changing an event's room or time would mean editing multiple rows, and deleting the last booking would wipe out the event itself.

**问题**："would cause heavy duplication" "would break 1NF" "would cause update and delete anomalies" —— 三个相同的句式排比，太整齐了。这是 AI 最大的特征：**结构工整**。

**改写版**

> If I had put everything in one table, it would repeat data over and over.
>
> Take a simple example. Suppose I put a list of booked events inside the `users` table, like "1, 5, 7" in one cell. That cell holds more than one value, so the table is not in 1NF any more. Queries also get harder — I cannot filter or join on that column properly.
>
> The same problem appears the other way around. If each booking row repeated the full event details (title, room, time), then fixing a typo in a room name means editing every row for that event. And if I deleted the last booking for an event, the event itself would disappear too. These are the update and delete anomalies from the lecture.

**改了哪**：
- **加了具体例子**（"1, 5, 7" 那个 cell）——老师看到具体例子会觉得你真的想过
- **承认这是上课学的**（"the anomalies from the lecture"）——学生写作业会自然地提一句课上学了什么
- 仍然用了 1NF，但**解释了一遍为什么违反**，不是直接抛术语

---

### 3.3 categories 拆表那段

**原稿（第 76 行）**

> I also split `categories` out of `events`. If `category_name` and `description` lived inside `events`, every sports event would repeat the exact same category text, creating a transitive dependency (`event_id -> category_name -> description`) and risking typos or inconsistent updates. Moving categories into their own table puts the schema into **3NF**, where non-key columns depend only on each table's primary key.

**问题**：`event_id -> category_name -> description` 这个箭头写法是教科书式的，但紧接着 "risking typos or inconsistent updates" 又变成了抽象描述。

**改写版**

> Categories are in their own table. I could have just written the category name as a text column in `events`, but then three sports events would each carry the text "Sports & Fitness", and changing it later means three updates. Worse, one typo and the three rows silently become different categories.
>
> With a `category_id` foreign key, there is only one place the name is stored. This puts the table in 3NF.

**改了哪**：
- 具体到"三个体育赛事"这个数量，不是"every sports event"
- "one typo and... silently become different categories" —— 用一个**场景**说明问题，比"risking typos"生动
- 最后一句短：**"only one place the name is stored"**，一句话说完

---

### 3.4 那个 trade-off

**原稿（第 78 行）**

> One deliberate trade-off is keeping `remaining_places` on `events` instead of recalculating `capacity - COUNT(bookings)` on every page load. Storing it directly lets `events.php` filter `WHERE remaining_places > 0` with an index and lets `book.php` decrement seats with a single locked `UPDATE`. To keep it from drifting out of sync with `bookings`, all bookings and cancellations update both tables inside one InnoDB transaction, backed by `INT UNSIGNED` and `chk_events_capacity`.

**问题**："One deliberate trade-off is..." 这是 AI 的标志性句式。整段只有两句，第二句 47 个词。

**改写版**

> I know `remaining_places` stores information that could be worked out from `bookings`. That sounds like it breaks normalisation, and strictly it does.
>
> I did it on purpose. If I recalculated `capacity - COUNT(*)` every time the events page loads, that is a `COUNT` over the whole `bookings` table on every request. With a stored column I can just filter `WHERE remaining_places > 0` on an index. Booking one place is one `UPDATE`.
>
> The risk is that the two tables drift apart. To avoid that, bookings and cancellations always touch both tables in the same transaction. The column is `INT UNSIGNED` and there is a `CHECK` constraint, so it can never go below zero or above `capacity`.

**改了哪**：
- **主动承认这是反范式的**（"strictly it does"）—— 这是关键。学生敢承认自己做了不标准的决定，老师反而觉得这人想清楚了
- 把 "deliberate trade-off" 换成口语 "I did it on purpose"
- 中间那堆技术细节断成两句

---

## 二、改写的四条规律

从上面几处能看出四个规律，你自己改的时候照着来：

### 1. 最多两个从句，第三个就断开

AI 爱写："如果 A，那么 B，因为 C，虽然 D。"

人写："如果 A，那就 B。因为 C 不行。D 那边我也想过。"

### 2. 用具体数字替掉"every / all / any"

- `every sports event` → `three sports events`
- `all rows` → `the three rows`
- `any user` → `a user`

**具体的数字让文字可信。**

### 3. 敢说"我这么做不标准"

AI 写东西总想把方案写成完美的。学生写论文会坦白："这里我绕了一下"、"严格说这不是最好的做法，但因为我xxx"。

老师看到这种句子会加分，因为它说明你在权衡，不是在抄。

### 4. 偶尔提一句"上课学过"

- "from the lecture"
- "as we covered in week 3"
- "the textbook calls this..."

这是学生写作业的自然习惯，AI 不会这么写。

---

## 三、还剩哪些要改

按同样标准，报告里还有这些地方：

| 行号 | 原句开头 | 问题 |
|---|---|---|
| 35 | I built the site with a three-tier... | 开场就抛架构名词 |
| 39 | Data and commands move across the three layers in a strict... | "strict request-response loop" |
| 47 | I separated read pages from write handlers | 行业术语堆砌 |
| 50 | This stops SQL injection at the database driver level | 三从句长句 |
| 84 | That way the database itself makes duplicate bookings impossible, regardless of... | 太绕 |
| 118 | A common mistake in booking apps is running SELECT first... | "先说别人常犯什么错" |
| 226 | Because every test case ran against the live database without manual cleanup... | 插入语太多 |

---

## 四、我的建议

**别一次改完 257 行。** 按节改，一节改完读一遍，觉得像自己说话了再下一节。

**先改第 3 节**（就是上面这节），因为它是报告里技术含量最高、最容易被老师追问的地方。改完这一节你就掌握手感了，剩下的会快很多。

**改的时候对着代码看。** 报告里每句话得跟代码对得上——你要是改了描述但代码没改，viva 上会被问穿。
