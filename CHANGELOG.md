# 更新记录

## 1.0.1

- 数据表名改为 `plugin_2565_crawlmonitor_` 前缀。
- 数据库查询、统计、分页和索引全部使用 Z-Blog 链式对象。
- 按 Z-Blog 代码规范移除 JS `var` 和链接的 `type` 属性，并补充 `.editorconfig`。

## 1.0.0

- 支持 Z-BlogPHP 1.7.5。
- 增加爬虫访问记录、分类统计、日志筛选和 CSV 导出。
- 增加按类型、爬虫、IP 自动屏蔽。
- 增加 robots.txt / llms.txt 管理。
- 增加百度、Bing 推送和新发布内容推送记录。
- 接入 2565 许可证验证，站点软件标识使用 `zblog`。
