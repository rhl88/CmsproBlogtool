# 博客工具 应用文档

> 应用ID：`cmspro.blogtool` | 文档版本：1.0.0 | 应用版本：1.0.0 | 依赖：PHP ≥ 8.3, CmsPro ≥ 5.0.0

- 官方地址：https://www.cmspro.cn/apps/cmspro.blogtool
- 本应用博客工具，基于 CMSPRO 运行，请先安装 [CMSPRO](https://www.cmspro.cn/help/2)

## 1. 应用概述

独立博客站长工具箱。以工具注册表为核心的可扩展框架，按分类收录各类站长实用工具，支持站内工具与外部工具链接两种形态，记录使用次数。内置友链检测、RSS 检测与 Markdown 编辑器等工具。

## 2. 目录结构

```
CmsproBlogtool/
├── Config/                       # 默认配置值
├── Contracts/                    # 应用目录
├── Controllers/                  # 控制器
├── doc/                          # 应用文档
├── Migrations/                   # 应用表迁移
├── Models/                       # 数据模型
├── Routes/                       # 路由（admin / home / user / 各 API）
├── Services/                     # 业务层
├── sql/                          # SQL 升级脚本
├── Tests/                        # 应用功能测试
├── Views/                        # 视图
├── helpers.php                   # 辅助函数
├── Hooks.php                     # 钩子注册
├── icon.svg                      # 应用图标
├── Install.php                   # 安装/卸载/升级逻辑
├── manifest.json                 # 应用元数据唯一声明源
└── ServiceProvider.php           # 路由/视图等注册
```

## 3. 应用文档

| 文档 | 说明 |
|------|------|
| [CmsPro-博客工具应用文档.md](doc/CmsPro-博客工具应用文档.md) | 应用文档 |