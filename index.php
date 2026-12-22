<?php
require __DIR__ . '/lib.php';

$data = build_page_data();
$rel = $data['release'];
$assets = $data['assets'];
$proxies = [];
foreach (cfg('proxies') as $name => $base) {
    $proxies[] = ['name' => $name, 'base' => $base];
}
$line = isset($_GET['line']) ? (int)$_GET['line'] : -1;
if ($line < -1 || $line >= count($proxies)) {
    $line = -1;
}
$labels = ['main' => '主应用', 'beta' => '测试版', 'coexist' => '共存版'];
$descs = [
    'main' => '标准版本，包名 io.github.zeroaicy.aide',
    'beta' => '带 beta 标记，功能先行、可能不稳定',
    'coexist' => '包名独立，可与主应用同时安装',
];
function dl_url($kind, $line)
{
    return 'go.php?k=' . urlencode($kind) . '&line=' . (int)$line;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AIDE+ 下载 · 安卓集成开发环境</title>
<meta name="description" content="AIDE+ 最新版下载，主应用、测试版、共存版，自动同步 GitHub 发布。">
<style>
:root{
  --ink:#101828;--muted:#667085;--line:#e4e7ec;--bg:#f5f6f8;--card:#fff;
  --blue:#1677ff;--blue-dark:#0f5fd6;--green:#12805c;--orange:#b54708;
}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{background:var(--bg);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Hiragino Sans GB","Microsoft YaHei",sans-serif;line-height:1.6}
a{color:var(--blue);text-decoration:none}
a:hover{text-decoration:underline}
.wrap{max-width:1000px;margin:0 auto;padding:32px 20px 72px}
.head{display:flex;align-items:center;gap:16px;padding:8px 0 26px}
.mark{width:56px;height:56px;border-radius:15px;background:var(--blue);color:#fff;font-weight:800;font-size:21px;
  display:flex;align-items:center;justify-content:center;box-shadow:0 6px 16px rgba(22,119,255,.24);letter-spacing:-.5px}
.head h1{font-size:25px;margin:0;font-weight:700;letter-spacing:-.2px}
.head p{margin:2px 0 0;color:var(--muted);font-size:13px}
.head .spacer{flex:1}
.pill{display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;
  background:#e9f1ff;color:var(--blue-dark)}
.pill.gray{background:#eef0f3;color:var(--muted)}
.pill.green{background:#e7f6ef;color:var(--green)}
.panel{background:var(--card);border:1px solid var(--line);border-radius:18px;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.hero{padding:26px 28px;display:grid;grid-template-columns:1fr auto;gap:24px;align-items:center;margin-bottom:18px}
.hero h2{margin:0 0 8px;font-size:22px;letter-spacing:-.2px}
.hero p{margin:0;color:var(--muted);font-size:14px;max-width:560px}
.hero .facts{display:grid;grid-template-columns:auto auto;gap:6px 22px;font-size:12px;color:var(--muted)}
.hero .facts b{display:block;color:var(--ink);font-size:14px;font-weight:600;margin-top:1px}
.downloads{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px}
@media (max-width:780px){.downloads{grid-template-columns:1fr}.hero{grid-template-columns:1fr}}
.dl{border:1px solid var(--line);border-radius:16px;background:#fff;padding:18px;display:flex;flex-direction:column;gap:6px}
.dl .top{display:flex;align-items:center;gap:8px;font-weight:650;font-size:15px}
.dot{width:8px;height:8px;border-radius:50%;background:#98a2b3}
.dl.main .dot{background:var(--blue)}
.dl.beta .dot{background:#f79009}
.dl.coexist .dot{background:#12b76a}
.dl .desc{font-size:12px;color:var(--muted);min-height:38px}
.dl .file{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:11px;color:#98a2b3;word-break:break-all;min-height:32px}
.btn{display:flex;align-items:center;justify-content:center;border-radius:10px;padding:11px 12px;font-size:14px;font-weight:650;margin-top:6px}
.btn.solid{background:var(--blue);color:#fff}
.btn.solid:hover{background:var(--blue-dark);text-decoration:none}
.btn.line{border:1px solid #d0d5dd;color:#344054;background:#fff}
.btn.line:hover{border-color:var(--blue);color:var(--blue);text-decoration:none}
.btn.disabled{background:#f2f4f7;color:#98a2b3;cursor:not-allowed}
.line-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:14px 20px;border-top:1px solid var(--line);font-size:12px;color:var(--muted)}
.chip{border:1px solid var(--line);border-radius:999px;padding:5px 11px;color:#475467;background:#fff}
.chip.on{border-color:var(--blue);color:var(--blue);background:#f0f6ff}
.chip b{font-weight:600}
.block{padding:24px 28px;margin-bottom:18px}
.block h3{margin:0 0 14px;font-size:16px;display:flex;align-items:center;gap:10px}
.md{font-size:14px;color:#344054}
.md h1,.md h2,.md h3{margin:22px 0 8px;color:var(--ink);font-size:16px}
.md h1{font-size:18px}.md h2{font-size:16px}
.md p{margin:8px 0}
.md ul,.md ol{padding-left:22px;margin:8px 0}
.md li{margin:4px 0}
.md blockquote{margin:12px 0;padding:8px 14px;border-left:3px solid #b2ccff;background:#f7faff;color:#475467;border-radius:0 8px 8px 0}
.md code{background:#f2f4f7;border:1px solid #eaecf0;border-radius:5px;padding:1px 5px;font-size:12.5px}
.md pre{background:#101828;color:#e4e7ec;border-radius:10px;padding:14px;overflow:auto}
.md pre code{background:none;border:0;color:inherit;padding:0}
details{border-top:1px solid var(--line);padding-top:14px;margin-top:18px}
summary{cursor:pointer;font-size:13px;color:#475467;font-weight:600}
table{width:100%;border-collapse:collapse;margin-top:12px;font-size:12px}
th,td{text-align:left;padding:8px 6px;border-bottom:1px solid #f2f4f7;vertical-align:top}
th{color:var(--muted);font-weight:600}
code.hash{font-family:ui-monospace,Consolas,monospace;font-size:11px;background:#f9fafb;border:1px solid #eaecf0;border-radius:5px;padding:2px 5px;word-break:break-all}
.copy{border:1px solid #d0d5dd;background:#fff;border-radius:7px;padding:3px 8px;font-size:11px;color:#475467;cursor:pointer}
.note{font-size:12px;color:#98a2b3;margin:0}
.err{padding:14px 18px;border:1px solid #fecdca;background:#fffbfa;border-radius:12px;color:#b42318;font-size:13px;margin-bottom:18px}
.proxies{display:flex;flex-direction:column;gap:6px;max-height:440px;overflow:auto;padding-right:4px}
.proxy{display:flex;align-items:center;gap:10px;padding:8px 10px;border:1px solid var(--line);border-radius:9px;background:#fbfcfd;cursor:pointer;font-size:12px}
.proxy:hover{border-color:#b2ccff}
.proxy.on{border-color:var(--blue);box-shadow:0 0 0 2px rgba(22,119,255,.12)}
.proxy .nm{font-family:ui-monospace,Consolas,monospace;flex:1;word-break:break-all;color:#344054}
.proxy .ms{color:#98a2b3;min-width:52px;text-align:right}
.badge.err{background:rgba(220,38,38,.1);color:#dc2626;padding:3px 10px;border:0;border-radius:999px;margin:0;font-size:12px}
.badge.green{background:#e7f6ef;color:#12805c}
.badge.warn{background:#fff6e6;color:#b54708}
footer{text-align:center;color:#98a2b3;font-size:12px;line-height:1.9;margin-top:26px}
.totop{position:fixed;right:18px;bottom:18px;width:42px;height:42px;border-radius:50%;border:1px solid var(--line);
  background:#fff;color:#475467;font-size:18px;line-height:1;display:none;align-items:center;justify-content:center;
  box-shadow:0 8px 24px rgba(16,24,40,.12);cursor:pointer;z-index:20}
.totop:hover{border-color:var(--blue);color:var(--blue)}
.totop.show{display:flex}

</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <div class="mark">A+</div>
    <div>
      <h1>AIDE+</h1>
      <p>Android 端的集成开发环境 · Java / Kotlin / 终端 / Git / 插件</p>
    </div>
    <div class="spacer"></div>
    <?php if ($rel): ?><span class="pill"><?= e($rel['tag']) ?></span><?php endif; ?>
  </div>

  <?php if (!$rel): ?>
    <div class="err">暂时无法获取发布信息<?= !empty($data['error']) ? '：' . e($data['error']) : '' ?>。请稍后刷新，或前往
      <a href="https://github.com/AndroidIDE-CN/AIDE-Plus/releases/latest" target="_blank" rel="noopener">GitHub 发布页</a>。</div>
  <?php else: ?>
  <div class="panel hero">
    <div>
      <h2>下载 AIDE+</h2>
      <p>自动同步 GitHub 最新发布。三个版本共用同一套更新内容，按需选择安装包。</p>
    </div>
    <div class="facts">
      <div>版本<b><?= e($rel['tag']) ?></b></div>
      <div>发布<b><?= e(date_text($rel['published'])) ?></b></div>
      <div>线路<b id="lineName">无代理（直连）</b></div>
      <div>说明<b><?= $rel['source'] === 'jsDelivr' ? '镜像获取' : 'GitHub API' ?></b></div>
    </div>
  </div>

  <div class="downloads">
    <?php foreach ($labels as $kind => $label): $a = $assets[$kind] ?? null; ?>
      <div class="dl <?= e($kind) ?>">
        <div class="top"><span class="dot"></span><?= e($label) ?></div>
        <div class="desc"><?= e($descs[$kind]) ?></div>
        <div class="file"><?= $a ? e($a['name']) : '该版本未提供此附件' ?></div>
        <?php if ($a): ?>
          <a class="btn <?= $kind === 'main' ? 'solid' : 'line' ?>" data-dl="<?= e($kind) ?>" href="<?= e(dl_url($kind, $line)) ?>">
            下载<?= e($label) ?><?= $a['size'] ? ' · ' . e(size_text($a['size'])) : '' ?>
          </a>
        <?php else: ?>
          <span class="btn disabled">暂无</span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="panel" style="margin-bottom:18px;padding:16px 20px">
    <div class="line-row" style="padding:0 0 10px;border:0">
      <span>下载线路</span>
      <span class="chip" id="proxyStatus">正在用你的网络测速…</span>
    </div>
    <div class="proxies" id="proxyList"
         data-asset="<?= e($assets['main']['browser_download_url'] ?? '') ?>"
         data-proxies="<?= e(json_encode($proxies, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"></div>
  </div>

  <div class="panel block">
    <h3>更新内容 <span class="pill gray"><?= e($rel['tag']) ?></span></h3>
    <div class="md"><?= $data['notes_html'] !== '' ? $data['notes_html'] : '<p>该版本没有发布说明。</p>' ?></div>
    <?php if (!empty($data['sha'])): ?>
    <details open>
      <summary>SHA-256 校验值</summary>
      <table>
        <tr><th>文件</th><th>SHA-256</th><th></th></tr>
        <?php foreach ($labels as $kind => $label): $a = $assets[$kind] ?? null; if (!$a) continue; $h = $data['sha'][$a['name']] ?? ''; ?>
          <tr>
            <td><?= e($label) ?><br><span class="note"><?= e($a['name']) ?></span></td>
            <td><code class="hash"><?= $h ? e($h) : '未找到' ?></code></td>
            <td><?= $h ? '<button class="copy" data-h="' . e($h) . '">复制</button>' : '' ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </details>
    <?php endif; ?>
  </div>

  <div class="line-row" style="padding:0;border:0;justify-content:space-between">
    <span>更新于 <?= e($data['fetched_at']) ?><?= $data['stale'] ? '（缓存）' : '' ?></span>
    <span><a href="?line=<?= (int)$line ?>">刷新</a> · <a href="<?= e($rel['html_url']) ?>" target="_blank" rel="noopener">GitHub 发布页</a></span>
  </div>
  <?php endif; ?>

  <footer>安装包由 GitHub Releases 提供，经公益代理加速；本站只做索引，不存储、不修改文件。</footer>
</div>

<script>
document.querySelectorAll('.copy').forEach(function (b) {
  b.addEventListener('click', function () {
    navigator.clipboard.writeText(b.dataset.h).then(function () {
      var t = b.textContent; b.textContent = '已复制';
      setTimeout(function () { b.textContent = t; }, 1200);
    });
  });
});

(function () {
  var box = document.getElementById('proxyList');
  if (!box) return;
  var asset = box.dataset.asset || '';
  var proxies = [];
  try { proxies = JSON.parse(box.dataset.proxies || '[]'); } catch (e) { proxies = []; }

  var RAW_PROBE = 'https://raw.githubusercontent.com/github/explore/main/topics/android/android.png';
  var state = { items: [], selected: 0 };

  // 0 = 无代理直连，其余按 config 顺序
  state.items.push({ name: '无代理（直连 GitHub）', base: '', direct: true, ok: true, testing: false, ms: 0, slow: false, reason: '', line: -1 });
  proxies.forEach(function (p, i) {
    state.items.push({ name: p.name, base: p.base, direct: false, ok: false, testing: i < 26, untested: i >= 26, ms: 0, slow: false, reason: '', line: i, cors: false });
  });

  function timeoutSignal(ms) {
    var ctrl = ('AbortController' in window) ? new AbortController() : null;
    var timer = setTimeout(function () { if (ctrl) ctrl.abort(); }, ms);
    return { signal: ctrl ? ctrl.signal : undefined, done: function () { clearTimeout(timer); } };
  }

  function imageProbe(base) {
    return new Promise(function (resolve) {
      var img = new Image();
      var done = false;
      var timer = setTimeout(function () { finish(false); }, 4500);
      function finish(v) {
        if (done) return;
        done = true;
        clearTimeout(timer);
        img.onload = img.onerror = null;
        try { img.src = ''; } catch (e) { }
        resolve(v);
      }
      img.onload = function () { finish(img.naturalWidth > 0); };
      img.onerror = function () { finish(false); };
      img.src = base + RAW_PROBE + '?t=' + Date.now();
    });
  }

  function probe(item) {
    if (item.direct || !asset) return Promise.resolve();
    var t = timeoutSignal(4500);
    var t0 = performance.now();
    return fetch(item.base + asset, { mode: 'no-cors', headers: { 'Range': 'bytes=0-2047' }, cache: 'no-store', signal: t.signal })
      .then(function () {
        t.done();
        var ms = Math.round(performance.now() - t0);
        return imageProbe(item.base).then(function (imgOk) {
          item.ok = true;              // no-cors 能连上，先保留
          item.verified = imgOk;
          item.ms = ms;
          item.cors = false;
          item.slow = ms > 4000;
          item.reason = '';
          item.testing = false;
        });
      })
      .catch(function () {
        t.done();
        var t1 = performance.now();
        return imageProbe(item.base).then(function (imgOk) {
          var ms = Math.round(performance.now() - t1);
          item.ok = imgOk;
          item.verified = imgOk;
          item.ms = ms;
          item.cors = false;
          item.slow = imgOk && ms > 4000;
          if (!imgOk) item.reason = '连接失败';
          item.testing = false;
        });
      });
  }

  function statusHtml(p) {
    if (p.direct) return '<span class="badge green">默认</span>';
    if (p.untested) return '<span class="badge gray">未测</span>';
    if (p.testing) return '<span class="badge gray">测速中</span>';
    if (p.ok && p.slow) return '<span class="badge warn">可用·慢</span>';
    if (p.ok && p.verified === false) return '<span class="badge warn">可用·未校验</span>';
    if (p.ok) return '<span class="badge green">可用</span>';
    return '<span class="badge err">' + (p.reason || '失效') + '</span>';
  }

  function sortedItems() {
    return state.items.map(function (p, i) { return { p: p, i: i }; }).sort(function (a, b) {
      if (a.p.direct) return -1;
      if (b.p.direct) return 1;
      function rank(x) {
        if (x.p.untested) return 3;
        if (x.p.testing) return 2;
        if (x.p.ok && !x.p.slow) return 0;
        if (x.p.ok) return 1;
        return 4;
      }
      var ra = rank(a), rb = rank(b);
      if (ra !== rb) return ra - rb;
      return (a.p.ms || 99999) - (b.p.ms || 99999);
    });
  }

  function render() {
    box.innerHTML = '';
    sortedItems().forEach(function (row) {
      var p = row.p, i = row.i;
      var row = document.createElement('div');
      row.className = 'proxy' + (i === state.selected ? ' on' : '');
      row.innerHTML = '<span class="nm">' + p.name + '</span>' + statusHtml(p) +
        '<span class="ms">' + (p.direct ? 'direct' : (p.ms ? p.ms + ' ms' : '')) + '</span>';
      row.addEventListener('click', function () {
        if (p.untested) {
          p.untested = false;
          p.testing = true;
          render();
          probe(p).then(function () { render(); });
          return;
        }
        if (!p.ok) return;
        state.selected = i;
        applyLine(p.line, p.name);
        render();
      });
      box.appendChild(row);
    });
  }

  function applyLine(line, name) {
    document.getElementById('lineName').textContent = name || '无代理（直连）';
    document.querySelectorAll('a[data-dl]').forEach(function (a) {
      var kind = a.getAttribute('data-dl');
      a.href = 'go.php?k=' + encodeURIComponent(kind) + '&line=' + line;
    });
  }

  document.getElementById('proxyStatus').textContent = '已默认无代理，正在测速前 26 条线路（其余点一下单独测）…';
  applyLine(-1, '无代理（直连）');
  render();

  function pool(items, limit, worker) {
    return new Promise(function (resolve) {
      var i = 0, active = 0, done = 0, total = items.length;
      if (!total) return resolve();
      function launch() {
        while (active < limit && i < items.length) {
          var it = items[i++];
          active++;
          worker(it).then(function () {
            active--; done++;
            if (done === total) resolve(); else launch();
          });
        }
      }
      launch();
    });
  }

  pool(state.items.filter(function (p) { return !p.direct && !p.untested; }), 12, function (p) {
    return probe(p).then(function () { render(); });
  }).then(function () {
    var proxiesOnly = state.items.filter(function (p) { return !p.direct; });
    var tested = proxiesOnly.filter(function (p) { return !p.untested; });
    var okCount = tested.filter(function (p) { return p.ok; }).length;
    var fastCount = tested.filter(function (p) { return p.ok && !p.slow; }).length;
    document.getElementById('proxyStatus').textContent = fastCount + ' 快 · ' + okCount + ' 可用 / ' + proxiesOnly.length;
    // 不自动切换：默认保持无代理，除非用户已经手动选过
    render();
  });
})();

(function () {
  var btn = document.getElementById('toTop');
  if (!btn) return;
  function onScroll() {
    if (window.scrollY > 420) btn.classList.add('show');
    else btn.classList.remove('show');
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  btn.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
  onScroll();
})();
</script>
<button class="totop" id="toTop" title="回到顶部" aria-label="回到顶部">↑</button>
</body>
</html>
