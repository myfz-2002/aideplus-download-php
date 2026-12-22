# AIDE+ 下载站（PHP 版）

PHP 后端抓取 GitHub Release、生成下载页、解析 SHA256，并支持公益代理线路测速。

## 文件

```text
index.php     下载首页（PHP 逻辑 + HTML/CSS）
lib.php       GitHub 抓取、代理列表、SHA256 解析
config.php    仓库、代理列表、缓存 TTL
go.php        下载跳转确认页
cache/        缓存目录（需可写）
README.txt    原项目说明
```

## 环境

```text
PHP 7.4+（推荐 8.x）
扩展：curl、openssl、json
cache/ 目录可写
无数据库、无 Composer
```

## 部署

将本目录上传到站点目录，例如：

```text
/www/wwwroot/aide/
```

确保：

```bash
chown -R www:www cache
chmod -R 775 cache
```

Nginx 额外拒绝缓存目录：

```nginx
location ^~ /cache/ {
    deny all;
}
```

## 配置

编辑 `config.php`：

```php
'repo' => 'AndroidIDE-CN/AIDE-Plus',
'proxies' => [...],
'release_ttl' => 600,
'proxy_ttl' => 600,
```

下载链接使用：

```text
index.php?line=2
```

`line=-1` 表示直连 GitHub。

## 说明

本项目不包含统计后端，也不包含 QQ 机器人代码。
