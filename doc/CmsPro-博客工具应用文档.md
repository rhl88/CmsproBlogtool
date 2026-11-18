# CmsPro-博客工具应用文档

> 版本：v1.0.0 | 创建日期：2026-09-21
> 适用系统：CmsPro v5.0.0+
> 应用 ID：`cmspro.blogtool`

---

## 一、应用概述

### 1.1 应用定位

博客工具（Blogtool）是 blog123.cn 的**站长工具箱频道**。核心不是某个具体工具，而是一张**工具注册表**：工具以数据库记录形式登记，前台按分类展示，站内工具按 `tool_key` 动态路由到对应处理器。这样新增工具不需要改路由和控制器。

工具分两种形态，**互斥**：

| 形态 | 填写字段 | 行为 |
| --- | --- | --- |
| 站内工具 | `tool_key` | 前台渲染 `Views/Home/tools/{tool_key}.blade.php`，服务端执行处理逻辑 |
| 外部工具 | `external_url` | 前台渲染跳转页，点击前往第三方工具站 |

### 1.2 内置工具（v1.0.0）

| tool_key | 名称 | 分类 | 说明 |
| --- | --- | --- | --- |
| `friendlink_check` | 友链检测 | 检测工具 | 抓取友链页，提取全部外部链接并逐个检测可访问性，发现死链与撤链 |
| `rss_check` | RSS 检测 | 检测工具 | 校验 RSS 地址可访问性与格式合法性，预览最新文章（复用聚合阅读的解析器） |
| `markdown_editor` | Markdown 编辑器 | 写作工具 | 纯客户端实时预览，**不上传服务器**，无服务端处理器 |

### 1.3 依赖关系

| 依赖 | 说明 |
| --- | --- |
| `cmspro.blogread` | RSS 检测工具复用其 `Services/RssParser.php`，保证「工具检测结果」与「聚合阅读抓取结果」口径一致 |

---

## 二、可扩展性设计（核心）

新增一个站内工具的完整步骤：

1. 在 `Services/Handlers/` 下新建处理器类，实现 `Contracts/ToolHandler` 接口（`run()` + `validate()`）；
2. 在 `Services/ToolRegistry::TOOLS` 中登记 `tool_key => ['handler' => 类名, 'label' => '中文名']`；
3. 在 `Views/Home/tools/` 下新建 `{tool_key}.blade.php` 交互界面；
4. 后台「工具管理 → 添加工具」登记一条记录（名称/别名/分类/图标/说明），选择刚注册的 `tool_key`。

**无需改动路由与控制器**：前端路由是 `GET /tools/{slug}` 与 `POST /tools/api/{slug}` 的 catch-all 形式，视图按 `tool_key` 约定自动解析（缺失时回退 `tool_fallback.blade.php` 并提示管理员补视图）。

纯客户端工具（如 Markdown 编辑器）把 `handler` 设为 `null` 即可，执行接口会返回「工具处理器未注册」而不产生副作用。

---

## 三、安全设计（重点）

检测类工具会**向用户提交的任意 URL 发起服务端请求**，因此存在 SSRF 与滥用风险。本应用做了如下防护：

### 3.1 SSRF 防护

`Services/CheckSupport::isAllowedTarget()` 统一拦截：

- 只允许 `http` / `https` 协议（拒绝 `javascript:`、`file:`、`ftp:` 等）；
- 拒绝回环地址：`localhost`、`127.0.0.1`、`::1`、`0.0.0.0`（`parse_url` 对 IPv6 返回带方括号的 `[::1]`，已做 `trim('[]')` 归一化）；
- 解析为 IP 后用 `FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE` 拒绝私有网段（`10/8`、`172.16/12`、`192.168/16`、`169.254/16` 等）；
- **友链检测逐链接拦截**：不仅校验入口目标地址，对从页面提取出的每个待检链接也单独调用 `isAllowedTarget()`，防止博主页面内嵌内网链接被当作跳板；被拦截的链接标记为「已跳过（非公网地址）」且不发起请求。

> 已知取舍：主机名 DNS 解析失败时采取「放行」策略（fail-open），因为绝大多数合法博客域名解析正常，误拦代价更高。若部署环境需要更严格，可把 `isAllowedTarget()` 中 DNS 失败的分支改为返回 `false`。

### 3.2 滥用防护

- 执行接口挂 `throttle:20,1`（每分钟 20 次），防止被当作扫描器刷或耗尽出站带宽；
- 友链检测单次最多 30 个链接（`FriendlinkChecker::MAX_LINKS`），超出部分截断并在结果中提示；
- 请求超时统一由配置 `check_timeout` 控制（默认 10 秒，代码收敛到 3-30 秒区间）；
- 链接检测优先用 `HEAD` 降低对方站点开销，仅在返回 405/501（不支持 HEAD）时回退 `GET`；
- 携带可识别的 `User-Agent`（默认含站点地址），便于被检测方识别来源与联系。

### 3.3 输出安全

- Markdown 编辑器为纯前端渲染，**渲染前先做 HTML 转义**，不存在注入面；
- 检测结果在服务端与前端均转义输出（前端用 `esc()` 构造 DOM 文本，不使用 innerHTML 拼接原始内容）；
- 后台 `external_url` 使用 `not_regex:/^\s*javascript:/i` 校验，拒绝危险协议入库。

---

## 四、功能说明

| 模块 | 说明 |
| --- | --- |
| 分类管理 | 名称/别名/图标/描述/排序/启停；分类下有工具时拒绝删除 |
| 工具管理 | 增删改查、上下线、推荐标记；`tool_key` 必须在注册表中登记，否则 422 拒绝 |
| 使用记录 | 记录工具、来源 IP、检测目标、结果摘要与成败；支持搜索、单条删除、一键清空 |
| 使用计数 | 每次执行 `usage_count + 1`，前台展示热度 |
| 频道设置 | 标题、副标题、日志开关、检测超时、检测 User-Agent、访问模式 |

默认安装写入 3 个分类（检测工具 / 写作工具 / SEO 工具）与 3 个内置工具。

---

## 五、访问方式

| 模式 | 地址 |
| --- | --- |
| `path`（默认） | `/tools/`、`/tools/{slug}`、`POST /tools/api/{slug}` |
| `domain` | `tool.blog123.cn` 等 |

> 不提供根路径模式：主域名 `/` 由博客联盟独占。

后台路由前缀：`/admin/cmspro/blogtool`（工具管理 / 分类管理 / 使用记录 / 设置）。

---

## 六、数据结构

| 表 | 说明 |
| --- | --- |
| `app_cmspro_blogtool_categories` | 分类：`name`/`slug`(唯一)/`icon`/`description`/`sort`/`status` |
| `app_cmspro_blogtool_tools` | 工具注册表：`category_id`/`name`/`slug`(唯一)/`tool_key`/`external_url`/`description`/`icon`/`usage_hint`/`usage_count`/`is_recommend`/`sort`/`status` |
| `app_cmspro_blogtool_logs` | 使用日志：`tool_id`/`ip`/`target`/`result`/`is_success` |

### 配置项（`app_cmspro_blogtool_*`）

| 配置 | 默认值 | 说明 |
| --- | --- | --- |
| `channel_title` | 博客工具 | 频道标题 |
| `channel_subtitle` | 给独立博客站长的小工具集合 | 副标题 |
| `enable_log` | 1 | 是否记录使用日志（关闭后仅计数不写日志） |
| `check_timeout` | 10 | 检测超时秒数（代码收敛到 3-30） |
| `check_user_agent` | `Blog123Tool/1.0 ...` | 检测请求标识 |
| `access_mode` / `access_domain` / `access_path` | path / 空 / tools | 访问设置 |

---

## 七、扩展点

| 钩子 | 触发时机 |
| --- | --- |
| `blogtool.after_execute` | 一次工具执行完成后（携带 tool_id / tool_key / success） |
| `blogtool.after_tool_status_change` | 工具上下线状态变更后 |

---

## 八、测试

```bash
php artisan test app/Apps/CmsproBlogtool/Tests
```

共 35 个用例（95 断言）：

| 测试文件 | 覆盖内容 |
| --- | --- |
| `Tests/Unit/CheckSupportTest.php` | URL 合法性、非 http 协议拒绝、回环（含 IPv6 `[::1]`）与内网网段拒绝 |
| `Tests/Unit/FriendlinkCheckerTest.php` | 注册表完整性、处理器映射、输入校验、链接提取（去重/排除自身/排除相对与锚点/排除 mailto） |
| `Tests/Feature/ToolChannelTest.php` | 建表、首页与工具页渲染、外部工具跳转页、友链与 RSS 检测执行、使用计数与日志、日志开关、SSRF 拒绝（`Http::assertNothingSent`）、后台 CRUD、未注册 `tool_key` 拒绝、`tool_key` 与外部地址互斥、未登录拦截 |

> **测试注意**：`Http::fake()` 数组模式若未命中，Laravel 会**发起真实网络请求**。模式匹配是 `Str::is('*' . $pattern, $url)` 全串匹配，因此 `friend1.com` 匹配不到 `https://friend1.com/`（尾斜杠）。测试中统一写成 `friend1.com*` 并追加 `'*' => Http::response('', 404)` 兜底，同时用 `Http::assertNothingSent()` 断言 SSRF 拦截确实生效。

---

## 九、文件结构

```
app/Apps/CmsproBlogtool/
├── manifest.json / icon.svg / ServiceProvider.php / Install.php / Hooks.php / helpers.php
├── Config/blogtool.php
├── Contracts/ToolHandler.php          # 站内工具处理器契约
├── Services/ToolRegistry.php          # tool_key → Handler 注册表（可扩展核心）
├── Services/CheckSupport.php          # 配置读取 + URL 校验 + SSRF 防护
├── Services/Handlers/
│   ├── FriendlinkChecker.php          # 友链检测
│   └── RssChecker.php                 # RSS 检测（复用 blogread 的 RssParser）
├── Models/{Category,Tool,ToolLog}.php
├── Migrations/                        # 3 张表
├── Routes/{admin,home}.php
├── Controllers/Admin/{Tool,Category,Log,Setting}Controller.php
├── Controllers/Home/ToolController.php
├── Views/layouts/home.blade.php
├── Views/Home/{index,external,tool_fallback}.blade.php + partials/card.blade.php
├── Views/Home/tools/{friendlink_check,rss_check,markdown_editor}.blade.php
├── Views/Admin/{tools,categories,logs,settings}/
├── Tests/{TestCase.php,Unit/,Feature/}
└── sql/V2026092104__create_blogtool_tables.sql
```