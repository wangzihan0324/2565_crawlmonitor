# 2565 爬虫监控（Z-BlogPHP）

由 [2565](https://www.2565.cn/) 提供。

在 Z-BlogPHP 本地记录搜索引擎、AI 爬虫和其他自动化访问，查看请求路径、状态码与 IP，并按规则自动屏蔽。

无需注册账号，安装后所有功能直接可用。

![Z-Blog 后台概览](screenshot.png)

## 环境

- Z-BlogPHP 1.7.5+
- PHP 8.1+（需启用 cURL 扩展）
- 数据库：MySQL 或 SQLite

## 代码结构

- `include.php`：插件加载入口。
- `class/`：设置、存储、统计、爬虫识别、策略文件等类与 trait。
- `function/`：推送和后台 UI 等按职责拆分的函数。
- `main.php`、`main-tab/`、`views/`：后台主入口和页面模板。
- `admin/`：导出、robots.txt / llms.txt 动作入口和 IndexNow Key 验证文件。
- `css/`、`script/`：样式与脚本；`assets/` 为随插件提供的第三方图表库。

GitHub Actions 会运行 `wdssmq/zbp-app-lint`，推送 `v*` 标签时由 `wdssmq/zbp-app-pack` 自动打包并发布 `.zba`。

## 安装

1. 把 `2565_crawlmonitor` 目录放到 `zb_users/plugin/`。
2. 在 Z-Blog 后台「插件管理」中启用「2565 爬虫监控」。
3. 打开左侧「爬虫监控」即可使用。

## 功能

- 前台采集：搜索爬虫、AI 训练 / 搜索 / 助手、SEO、社交、监控、安全、订阅及未知自动化访问。
- 概览、分类页、日志筛选与 CSV 导出。
- 自动屏蔽：按类型、爬虫或 IP。屏蔽的请求仍会记入日志。
- robots.txt / llms.txt：生成、编辑、分析，并写入站点根目录。
- 文章和页面发布后推送百度、IndexNow，并保留推送记录。IndexNow Key 需为 8–128 位字母、数字或连字符；留空则不推送。

## 说明

- 所有功能无需注册账号，安装后直接可用。
- 默认只记录识别为爬虫或自动化的请求；Z-BlogPHP 版开启 IP 黑名单后，被 IP 规则命中的请求（包括非爬虫）也会记入日志。
- 日志和设置保存在 Z-Blog 数据库中；停用插件不删除访问记录和设置。
- robots.txt / llms.txt 启用后会写入站点根目录。若目录中已有其他文件，插件不会自动覆盖，后台会提示备份后覆盖。
- 需要站点根目录可写；使用 MySQL 或 SQLite 均可。

## 许可

本项目按 [GPL-2.0-or-later](LICENSE) 发布，可免费使用、修改和分发。再分发修改版时必须保留许可、版权声明与源代码，不能闭源分发或闭源出售。

插件后台固定保留「2565 官网」入口和左侧「2565官方」菜单链接。fork 或再分发时，请保留这些链接和「2565 爬虫监控」署名。第三方组件许可见 [NOTICE.md](NOTICE.md)。
