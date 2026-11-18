-- ============================================================================
-- 数据库变更脚本
-- ============================================================================
-- 版本号: V2026092104
-- 变更描述: 新增博客工具频道三张表（工具分类 + 工具注册表 + 使用日志）
-- 影响表: app_cmspro_blogtool_categories、app_cmspro_blogtool_tools、app_cmspro_blogtool_logs（均为新建）
-- 变更类型: DDL (结构变更)
-- 作者: CmsPro Blogtool 应用
-- 创建日期: 2026-09-21
-- 关联需求: blog123.cn 博客工具频道（新建应用 cmspro.blogtool）
-- 预计执行时间: < 2秒
-- 风险等级: 低
-- ============================================================================

-- ---------- 正向变更 1：工具分类表 ----------
CREATE TABLE IF NOT EXISTS `app_cmspro_blogtool_categories` (
    `id`          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `name`        VARCHAR(50)      NOT NULL                COMMENT '分类名称',
    `slug`        VARCHAR(50)      NOT NULL                COMMENT '分类别名（URL友好标识）',
    `icon`        VARCHAR(100)     NULL DEFAULT NULL       COMMENT '分类图标（FontAwesome 类名）',
    `description` VARCHAR(255)     NULL DEFAULT NULL       COMMENT '分类描述',
    `sort`        INT UNSIGNED     NOT NULL DEFAULT 0      COMMENT '排序值，越小越靠前',
    `status`      TINYINT UNSIGNED NOT NULL DEFAULT 1      COMMENT '状态：0-禁用 1-启用',
    `create_time` TIMESTAMP        NULL DEFAULT NULL       COMMENT '创建时间',
    `update_time` TIMESTAMP        NULL DEFAULT NULL       COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_blogtool_categories_slug` (`slug`),
    KEY `idx_blogtool_categories_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='博客工具分类表';

-- ---------- 正向变更 2：工具注册表 ----------
CREATE TABLE IF NOT EXISTS `app_cmspro_blogtool_tools` (
    `id`           BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `category_id`  BIGINT UNSIGNED  NULL DEFAULT NULL       COMMENT '分类ID，关联 app_cmspro_blogtool_categories 表',
    `name`         VARCHAR(100)     NOT NULL                COMMENT '工具名称',
    `slug`         VARCHAR(100)     NOT NULL                COMMENT '工具别名（URL标识，站内工具页路径）',
    `tool_key`     VARCHAR(50)      NULL DEFAULT NULL       COMMENT '站内工具实现标识，对应 Handler 类；与 external_url 互斥',
    `external_url` VARCHAR(500)     NULL DEFAULT NULL       COMMENT '外部工具地址；与 tool_key 互斥',
    `description`  TEXT             NULL                    COMMENT '工具简介',
    `icon`         VARCHAR(100)     NULL DEFAULT NULL       COMMENT '工具图标（FontAwesome 类名）',
    `usage_hint`   VARCHAR(500)     NULL DEFAULT NULL       COMMENT '使用说明（展示在工具页顶部）',
    `usage_count`  INT UNSIGNED     NOT NULL DEFAULT 0      COMMENT '使用次数',
    `is_recommend` TINYINT UNSIGNED NOT NULL DEFAULT 0      COMMENT '是否推荐：0-否 1-是',
    `sort`         INT UNSIGNED     NOT NULL DEFAULT 0      COMMENT '排序值，越小越靠前',
    `status`       TINYINT UNSIGNED NOT NULL DEFAULT 1      COMMENT '状态：0-下线 1-上线',
    `create_time`  TIMESTAMP        NULL DEFAULT NULL       COMMENT '创建时间',
    `update_time`  TIMESTAMP        NULL DEFAULT NULL       COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_blogtool_tools_slug` (`slug`),
    KEY `idx_blogtool_tools_category_id` (`category_id`),
    KEY `idx_blogtool_tools_tool_key` (`tool_key`),
    KEY `idx_blogtool_tools_status` (`status`),
    KEY `idx_blogtool_tools_sort` (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='博客工具注册表';

-- ---------- 正向变更 3：使用日志表 ----------
CREATE TABLE IF NOT EXISTS `app_cmspro_blogtool_logs` (
    `id`          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `tool_id`     BIGINT UNSIGNED  NOT NULL                COMMENT '工具ID，关联 app_cmspro_blogtool_tools 表',
    `ip`          VARCHAR(45)      NULL DEFAULT NULL       COMMENT '来源IP',
    `target`      VARCHAR(500)     NULL DEFAULT NULL       COMMENT '检测目标地址（如被检测的博客地址）',
    `result`      VARCHAR(255)     NULL DEFAULT NULL       COMMENT '执行结果摘要',
    `is_success`  TINYINT UNSIGNED NOT NULL DEFAULT 1      COMMENT '是否成功：0-失败 1-成功',
    `create_time` TIMESTAMP        NULL DEFAULT NULL       COMMENT '创建时间',
    `update_time` TIMESTAMP        NULL DEFAULT NULL       COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_blogtool_logs_tool_id` (`tool_id`),
    KEY `idx_blogtool_logs_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='博客工具使用日志表';

-- ---------- 数据回填：默认分类 ----------
INSERT INTO `app_cmspro_blogtool_categories` (`name`, `slug`, `icon`, `description`, `sort`, `status`, `create_time`, `update_time`)
SELECT * FROM (
    SELECT '检测工具' AS name, 'check' AS slug, 'fa fa-check-circle-o' AS icon, '站点与链接可用性检测' AS description, 1 AS sort, 1 AS status, NOW() AS create_time, NOW() AS update_time
    UNION ALL SELECT '写作工具', 'writing', 'fa fa-pencil', '内容撰写与排版辅助', 2, 1, NOW(), NOW()
    UNION ALL SELECT 'SEO 工具', 'seo', 'fa fa-line-chart', '收录、排名与站点分析', 3, 1, NOW(), NOW()
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `app_cmspro_blogtool_categories`);

-- ---------- 数据回填：内置工具 ----------
-- tool_key 必须与 Services/ToolRegistry.php 中登记的标识一致
INSERT INTO `app_cmspro_blogtool_tools` (`category_id`, `name`, `slug`, `tool_key`, `external_url`, `description`, `icon`, `usage_hint`, `usage_count`, `is_recommend`, `sort`, `status`, `create_time`, `update_time`)
SELECT * FROM (
    SELECT (SELECT id FROM app_cmspro_blogtool_categories WHERE slug = 'check') AS category_id,
           '友链检测' AS name, 'friendlink-check' AS slug, 'friendlink_check' AS tool_key, NULL AS external_url,
           '批量检测友链页中每个链接的可访问性，快速发现对方站点已下线或单方面撤链的情况。' AS description,
           'fa fa-link' AS icon,
           '填写你的友链页地址（如 https://yourblog.com/links），系统会抓取该页面中的所有外部链接并逐一检测可访问性。最多检测 30 个链接。' AS usage_hint,
           0 AS usage_count, 1 AS is_recommend, 1 AS sort, 1 AS status, NOW() AS create_time, NOW() AS update_time
    UNION ALL
    SELECT (SELECT id FROM app_cmspro_blogtool_categories WHERE slug = 'check'),
           'RSS 检测', 'rss-check', 'rss_check', NULL,
           '校验 RSS 地址是否可正常访问并解析，并可预览最新文章条目，用于提交联盟前自检。',
           'fa fa-rss',
           '填写你的 RSS 订阅地址（如 https://yourblog.com/feed），系统会尝试解析并列出最新文章。若解析失败，请检查地址是否正确或订阅源是否可用。',
           0, 1, 2, 1, NOW(), NOW()
    UNION ALL
    SELECT (SELECT id FROM app_cmspro_blogtool_categories WHERE slug = 'writing'),
           'Markdown 编辑器', 'markdown-editor', 'markdown_editor', NULL,
           '在线 Markdown 写作与实时预览工具，纯粹在浏览器本地运行，内容不会上传到服务器。',
           'fa fa-file-text-o',
           '在左侧输入 Markdown 文本，右侧实时预览效果。所有内容仅在浏览器本地处理，不会上传服务器。',
           0, 1, 3, 1, NOW(), NOW()
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `app_cmspro_blogtool_tools`);

-- ---------- 数据验证 ----------
SELECT `id`, `name`, `slug`, `sort`, `status` FROM `app_cmspro_blogtool_categories` ORDER BY `sort` ASC;
SELECT `id`, `name`, `slug`, `tool_key`, `category_id`, `status` FROM `app_cmspro_blogtool_tools` ORDER BY `sort` ASC;

-- ---------- 回滚方案 ----------
-- DROP TABLE IF EXISTS `app_cmspro_blogtool_logs`;
-- DROP TABLE IF EXISTS `app_cmspro_blogtool_tools`;
-- DROP TABLE IF EXISTS `app_cmspro_blogtool_categories`;

-- ---------- 说明 ----------
-- 工具注册表是频道可扩展的核心：新增站内工具需实现 Contracts/ToolHandler 接口
-- 并在 Services/ToolRegistry.php 登记 tool_key，再补一个 Views/Home/tools/{tool_key}.blade.php 视图，
-- 无需改动路由与控制器。外部工具只需在后台填写 external_url 即可收录。