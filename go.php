<?php
require __DIR__ . '/lib.php';

$data = build_page_data();
$kindMap = ['main' => '主应用', 'beta' => '测试版', 'coexist' => '共存版'];
$kind = isset($_GET['k']) ? (string)$_GET['k'] : 'main';
if (!isset($kindMap[$kind])) {
    $kind = 'main';
}
$line = isset($_GET['line']) ? (int)$_GET['line'] : -1;
$proxyList = [];
foreach (cfg('proxies') as $name => $base) {
    $proxyList[] = ['name' => $name, 'base' => $base];
}
if ($line < -1 || $line >= count($proxyList)) {
    $line = -1;
}

$asset = $data['assets'][$kind] ?? null;
$base = '';
if ($line >= 0 && isset($proxyList[$line])) {
    $base = $proxyList[$line]['base'];
}

$full = '';
$host = '';
if ($asset) {
    $full = $base . $asset['browser_download_url'];
    $h = parse_url($full, PHP_URL_HOST);
    $host = $h ?: '';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>即将跳转 · AIDE+ <?= e($kindMap[$kind]) ?></title>
<style>
:root{--ink:#111827;--muted:#6b7280;--line:#e5e7eb;--accent:#1677ff}
*{box-sizing:border-box}
body{margin:0;padding:48px 16px;background:#f3f4f6;color:var(--ink);
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif}
.card{max-width:520px;margin:0 auto;background:#fff;border-radius:14px;padding:30px 28px;box-shadow:0 12px 40px rgba(15,23,42,.08)}
.eyebrow{font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);margin:0 0 10px}
h1{font-size:19px;margin:0 0 6px;font-weight:650}
.sub{color:var(--muted);font-size:13px;margin:0 0 22px}
.label{font-size:12px;color:#9ca3af;margin:0 0 6px}
.host{font-family:ui-monospace,Consolas,monospace;font-size:17px;font-weight:700;color:#b45309;
  background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 12px;margin:0 0 14px;word-break:break-all}
.url{font-family:ui-monospace,Consolas,monospace;font-size:11px;color:#4b5563;background:#f9fafb;
  border:1px solid var(--line);border-radius:8px;padding:10px 12px;max-height:110px;overflow:auto;word-break:break-all;margin:0 0 16px}
.warn{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;font-size:12.5px;line-height:1.8;
  border-radius:8px;padding:10px 12px;margin:0 0 20px}
.actions{display:flex;gap:10px}
.btn{flex:1;text-align:center;text-decoration:none;font-weight:700;font-size:14px;padding:12px;border-radius:9px}
.go{background:var(--accent);color:#fff}
.go:hover{background:#0f5fd6}
.back{background:#f3f4f6;color:#374151}
.meta{font-size:12px;color:#9ca3af;margin-top:16px;text-align:center}
</style>
</head>
<body>
<div class="card">
  <p class="eyebrow">AIDE+ <?= e($kindMap[$kind]) ?></p>
  <h1>即将离开本站</h1>
  <p class="sub">安装包由外部站点提供，请确认目标域名后再继续</p>

  <?php if (!$asset): ?>
    <div class="warn">暂时没有找到该附件，请返回下载页刷新。</div>
    <div class="actions"><a class="btn back" href="index.php">返回下载页</a></div>
  <?php else: ?>
    <p class="label">目标域名</p>
    <p class="host"><?= e($host) ?></p>
    <p class="label">完整链接</p>
    <p class="url"><?= e($full) ?></p>
    <p class="warn">请确认上方域名是你信任的来源。本站不会在跳转后索要账号密码；如域名陌生或与预期不符，请返回。</p>
    <div class="actions">
      <a class="btn back" href="index.php?line=<?= (int)$line ?>">返回</a>
      <a class="btn go" href="<?= e($full) ?>" rel="noopener noreferrer">继续下载</a>
    </div>
    <p class="meta"><?= e($asset['name']) ?><?= $asset['size'] ? ' · ' . e(size_text($asset['size'])) : '' ?></p>
  <?php endif; ?>
</div>
</body>
</html>
