AIDE+ 下载页 · PHP 前后端版
===========================

目录：E:\aide-download\php
入口：index.php

和根目录的纯静态版是两套独立站点：
  - 根目录 index.html     纯静态、浏览器直连 GitHub API
  - php/                   PHP 后端抓取、测线路、解析 SHA256
可以分别部署到不同域名/子目录，互不影响。

环境要求
--------
  - PHP 7.4+（推荐 8.x）
  - 扩展：curl、openssl（HTTPS 抓取）、json（默认内置）
  - 可写目录：php/cache/（自动创建）
  - 不需要数据库、不需要 Composer

文件结构
--------
  index.php          唯一页面（PHP 逻辑 + HTML + CSS 全在里面）
  lib.php            后端：GitHub 抓取、代理测速、SHA256、Markdown
  config.php         仓库地址、代理列表、缓存时间
  go.php             下载确认页（先显示目标域名，再跳转）
  cache/             release / proxies / sha 缓存，已用 .htaccess 拒绝访问

样式
----
  最终版固定为应用商店浅色卡片风格，页面模板已直接写在 index.php 里，没有 themes 目录。
  手动指定线路：index.php?line=2（line 为线路序号，从 0 开始；不传则自动选最快可用线路）。

后端做了什么
------------
  1. 发布信息
     GET https://api.github.com/repos/AndroidIDE-CN/AIDE-Plus/releases/latest
     服务器直连 GitHub（香港服务器不需要代理）；失败时回退 jsDelivr 版本列表，
     仍失败则读旧缓存（页面标记「缓存」）。
     结果缓存 cache/release.json，10 分钟。

  2. 三个 APK
     按文件名后缀匹配：
       主应用  -io.github.zeroaicy.aide.apk
       测试版  .beta.apk
       共存版  aide1.apk

  3. 无代理优先 + 线路测速（浏览器端 JS）
     PHP 不再在服务器上测线路（香港服务器测出来的速度不代表用户）。
     页面把代理列表和主 APK 地址输出到 data 属性，由浏览器逐个请求
     Range: 0-2KB，检查响应类型与内容，再用 GitHub 图片做回源探针；
     超过 4 秒标记为「可用·慢」，不自动选用。
     列表第一行固定是「无代理（直连 GitHub）」，默认选中：
     用户本机已有代理时不会再套一层公益代理，避免被拖慢。
     其余线路测速后显示状态，可手动点选切换；选择结果只影响当前浏览器，
     下载链接由 JS 改成 go.php?k=...&line=...（line=-1 表示直连）。

  4. SHA256
     读取 release 里的 SHA256SUMS.txt，直接访问 GitHub；解析后缓存
     cache/sha.json，1 小时。

  5. 更新说明
     release body 在服务端转成 HTML（标题、列表、引用、代码块、链接），
     页面不再依赖前端 Markdown 库。

  6. 下载跳转
     按钮指向 go.php?k=main|beta|coexist&p=线路序号
     go.php 显示目标域名和完整链接，确认后才跳转，保留原来的安全提示页体验。

缓存与首次访问
--------------
  首次请求（缓存为空）只需要抓 GitHub 发布信息与 SHA256，
  大约 2–3 秒；线路测速在页面加载后由浏览器异步完成。
  建议加一条定时任务预热：

    */10 * * * * curl -s https://你的域名/ >/dev/null 2>&1

可改配置
--------
  config.php:
    repo          仓库
    proxies       代理列表（名称 => 前缀）
    release_ttl   release 缓存秒数
    proxy_ttl     线路缓存秒数


部署
----
  1. 把 php/ 整个目录上传到站点目录（例如 /www/wwwroot/aide/）
  2. 确保 cache/ 可写（755/775）
  3. 绑定域名，PHP 版本选 7.4+
  4. 访问 /?v=1 预览三套版式

安全
----
  - 只接受 v=1/2/3、p=数字、k=main/beta/coexist，全部白名单校验
  - 代理地址来自 config.php，不接受用户传入 URL
  - 线路测速只在浏览器里做，服务端不发起测速请求
  - go.php 只拼接已缓存的附件地址
  - cache 目录用 .htaccess 拒绝直接访问（Nginx 需另加 location 拒绝）

代理来源
--------
  线路清单参考 https://git.hiwiki.org/zh-CN/mirrors 的 proxyNodeKeys，
  并逐个用 APK Range 请求验证过 ZIP 头（PK），当前保留：

    gh-proxy.com / ghfast.top / ghproxy.net / gh-proxy.cc
    cdn.akaere.online / ghproxy.imciel.com / gh.monlor.com / fastgit.cc
    gh.noki.icu / gh.acmsz.top / cdn.gh-proxy.com / ghproxy.monkeyray.net
    github.chenc.dev / gh.sixyin.com

  改线路只改 config.php 的 proxies；失效的删掉即可。
