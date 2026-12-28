# 更新记录

## 1.0.8

- 按 Z-Blog 应用收录维护者 wdssmq（沉冰浮水）的纠偏意见：扩充 `zbignore.txt` 打包排除清单，排除 `.editorconfig`、Markdown 文档以及 `vendor/composer/` 中不影响自动加载的辅助文件，让 `.zba` 包不携带这些开发文件。
- 修正推送详情页（`function/push-details.php`）回退查询仍使用旧表名 `wcm_hits` 的问题，统一为规范表名 `plugin_2565_crawlmonitor_hits`。
- 移除后台左侧「2565官方」菜单入口，并修复对应的代码检查空白行。

## 1.0.7

- 彻底移除 2565 授权码、账号验证及相关授权服务调用：删除授权页面、授权提示、授权设置项和验证代码。
- 设置页移除「授权 API 地址」及仅用于该设置的「高级」区块，并清理对应样式；插件无需注册账号，安装后所有功能直接可用。

## 1.0.6

- 取消授权码对功能的限制：不填写授权码也能使用全部功能，未授权不再停止采集、屏蔽、导出、策略文件或搜索推送。
- 授权码验证改为「设置 → 授权码（可选）」中的手动可选绑定；只有主动点击验证时才会请求授权服务。
- 首次进入未绑定时只显示一次可跳过的提示，点击「暂不授权，继续使用」后永久关闭；已绑定或已关闭后不再显示。
- 后台左侧菜单新增「2565官方」直达链接，并更新说明文档和插件描述。

## 1.0.5

- 将 Bing Webmaster 推送切换为 IndexNow（`https://api.indexnow.org/indexnow`），改用独立的 `push_indexnow_key` 设置。
- 新增公开的 IndexNow Key 验证文件 `admin/indexnow-key.php`，按设置自动输出 Key；Key 需为 8–128 位字母、数字或连字符。
- IndexNow Key 支持手动填写，也可点击「生成随机 Key」自动填入。
- 旧的 Bing API Key 不再读取或使用；推送记录继续使用原有 `bing_*` 数据库列，不改表结构。

## 1.0.4

- 后台 CSS/JS 改由 `Filter_Plugin_Admin_Header` 钩子统一输出，并改用 Heredoc + `strtr` 模板。
- 授权 API 地址限制为 HTTPS，仅 localhost / 127.0.0.1 / ::1 可用于本机 HTTP 调试。
- 修正 Composer 根包错误的 `wordpress-plugin` 类型元数据。
- 接入 `wdssmq/zbp-app-lint` 与 `wdssmq/zbp-app-pack` GitHub Actions，按官方 lint 规则整理全仓代码。

## 1.0.3

- 改用 Z-Blog 自带 Network 组件发送授权、推送和策略文件请求。
- 自定义函数、类和 trait 统一增加 `_2565_crawlmonitor` 后缀，符合应用 ID 命名规范。
- 按职责拆分存储、授权、推送和策略文件模块；新增 `function/` 目录，并移除多余的根目录入口。
- 后台入口函数移入 function/admin-ui.php，导出和 robots 动作入口移入 admin/。
- 移除冗余 script type、内联样式和内联事件，补充 blocked.css；403 页与图表卡片改由视图模板渲染。
- 授权、推送和策略文件请求要求 PHP cURL 扩展，并保持 TLS 证书校验。

## 1.0.2

- 将最低 PHP 版本声明修正为 8.1，与依赖和实际要求一致。
- 修正 README 中 IP 黑名单命中非爬虫请求时的日志说明。
- 下架旧产品页后，应用地址暂时指向 2565 官网。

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
