<?php
/**
 * AIDE+ 下载页后端：抓取发布、测速线路、校验 SHA256、Markdown 渲染
 */

function cfg($key = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php';
    }
    return $key === null ? $cfg : (isset($cfg[$key]) ? $cfg[$key] : null);
}

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function cache_dir()
{
    $dir = cfg('cache_dir');
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function cache_read($name, $maxAge = null)
{
    $file = cache_dir() . '/' . $name;
    if (!is_file($file)) {
        return null;
    }
    if ($maxAge !== null && (time() - filemtime($file)) > $maxAge) {
        return null;
    }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return null;
    }
    $j = json_decode($raw, true);
    return is_array($j) ? $j : null;
}

function cache_write($name, $data)
{
    $file = cache_dir() . '/' . $name;
    $tmp = $file . '.' . getmypid() . '.tmp';
    @file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    @rename($tmp, $file);
}

function http_get($url, $timeout = 12, $extraHeaders = [])
{
    $ch = curl_init($url);
    $headers = array_merge([
        'Accept: application/vnd.github+json, text/plain;q=0.9, */*;q=0.8',
        'User-Agent: AIDE-Download-PHP/1.0',
    ], $extraHeaders);
    $t0 = microtime(true);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 6,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ct = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $err = curl_error($ch);
    curl_close($ch);
    return [
        'status' => $status,
        'body' => $body === false ? '' : (string)$body,
        'content_type' => $ct,
        'error' => $err,
        'ms' => (int)round((microtime(true) - $t0) * 1000),
    ];
}

/**
 * 只取响应前几 KB，用来判断代理返回的是不是真的 APK（ZIP 头 PK）
 */
/**
 * 发布信息：优先 GitHub API，失败回退 jsDelivr，仍失败用旧缓存
 */
function fetch_release()
{
    $ttl = (int)cfg('release_ttl');
    $cached = cache_read('release.json', $ttl);
    if ($cached && !empty($cached['release']['tag'])) {
        $cached['from_cache'] = true;
        return $cached;
    }

    $rel = null;
    $err = '';
    foreach ([cfg('api')] as $u) {
        $r = http_get($u, 12);
        if ($r['status'] >= 200 && $r['status'] < 300) {
            $j = json_decode($r['body'], true);
            if (is_array($j) && !empty($j['tag_name'])) {
                $rel = normalize_release($j);
                break;
            }
        }
        $err = 'HTTP ' . $r['status'];
    }

    if ($rel === null) {
        $j = null;
        $r = http_get(cfg('jsdelivr'), 10);
        if ($r['status'] >= 200 && $r['status'] < 300) {
            $j = json_decode($r['body'], true);
        }
        if (is_array($j) && !empty($j['versions'][0]['version'])) {
            $tag = (string)$j['versions'][0]['version'];
            $base = 'https://github.com/' . cfg('repo') . '/releases/download/' . rawurlencode($tag) . '/';
            $pref = 'AIDE-Plus-' . $tag . '-';
            $rel = [
                'tag' => $tag,
                'name' => 'AIDE+ ' . $tag,
                'body' => '',
                'published' => '',
                'html_url' => 'https://github.com/' . cfg('repo') . '/releases/tag/' . rawurlencode($tag),
                'assets' => [
                    ['name' => $pref . 'io.github.zeroaicy.aide.apk', 'size' => 0, 'browser_download_url' => $base . $pref . 'io.github.zeroaicy.aide.apk'],
                    ['name' => $pref . 'io.github.zeroaicy.aide.beta.apk', 'size' => 0, 'browser_download_url' => $base . $pref . 'io.github.zeroaicy.aide.beta.apk'],
                    ['name' => $pref . 'aide1.apk', 'size' => 0, 'browser_download_url' => $base . $pref . 'aide1.apk'],
                ],
                'source' => 'jsDelivr',
            ];
        }
    }

    if ($rel === null) {
        $old = cache_read('release.json', null);
        if ($old && !empty($old['release']['tag'])) {
            $old['stale'] = true;
            $old['error'] = $err;
            return $old;
        }
        return ['release' => null, 'error' => $err ?: '无法获取发布信息'];
    }

    $data = ['release' => $rel, 'fetched_at' => date('Y-m-d H:i:s'), 'from_cache' => false];
    cache_write('release.json', $data);
    return $data;
}

function normalize_release($j)
{
    $assets = [];
    foreach (($j['assets'] ?? []) as $a) {
        $name = (string)($a['name'] ?? '');
        if (strtolower(substr($name, -4)) !== '.apk') {
            continue;
        }
        $assets[] = [
            'name' => $name,
            'size' => (int)($a['size'] ?? 0),
            'browser_download_url' => (string)($a['browser_download_url'] ?? ''),
        ];
    }
    // SHA256SUMS.txt 也保留
    foreach (($j['assets'] ?? []) as $a) {
        $name = (string)($a['name'] ?? '');
        if (strtolower($name) === 'sha256sums.txt') {
            $assets[] = [
                'name' => $name,
                'size' => (int)($a['size'] ?? 0),
                'browser_download_url' => (string)($a['browser_download_url'] ?? ''),
            ];
        }
    }
    return [
        'tag' => (string)($j['tag_name'] ?? ''),
        'name' => (string)($j['name'] ?? ''),
        'body' => (string)($j['body'] ?? ''),
        'published' => (string)($j['published_at'] ?? ''),
        'html_url' => (string)($j['html_url'] ?? ''),
        'assets' => $assets,
        'source' => 'GitHub API',
    ];
}

function pick_assets($release)
{
    $kinds = [
        'main' => '-io.github.zeroaicy.aide.apk',
        'beta' => '.beta.apk',
        'coexist' => 'aide1.apk',
    ];
    $out = [];
    foreach ($kinds as $k => $suffix) {
        foreach (($release['assets'] ?? []) as $a) {
            $n = strtolower($a['name']);
            if (substr($n, -strlen($suffix)) === $suffix) {
                $out[$k] = $a;
                break;
            }
        }
    }
    return $out;
}

/**
 * 并行测试所有代理：只拉前 4KB，检查是不是 ZIP（PK 开头）
 */
function fetch_sha($release, $proxies)
{
    $shaAsset = null;
    foreach (($release['assets'] ?? []) as $a) {
        if (strtolower($a['name']) === 'sha256sums.txt') {
            $shaAsset = $a;
            break;
        }
    }
    if (!$shaAsset) {
        return ['map' => [], 'error' => '该版本没有 SHA256SUMS.txt'];
    }
    $ttl = 3600;
    $cached = cache_read('sha.json', $ttl);
    if ($cached && ($cached['tag'] ?? '') === $release['tag']) {
        return ['map' => $cached['map'], 'error' => ''];
    }

    // 服务器在香港，直接访问 GitHub，不走代理
    $candidates = [''];

    $text = '';
    $lastErr = '';
    foreach (array_unique($candidates) as $base) {
        $r = http_get($base . $shaAsset['browser_download_url'], 10);
        if ($r['status'] >= 200 && $r['status'] < 300 && trim($r['body']) !== '') {
            $text = $r['body'];
            break;
        }
        $lastErr = 'HTTP ' . $r['status'];
    }
    if ($text === '') {
        return ['map' => [], 'error' => $lastErr ?: '读取失败'];
    }

    $map = [];
    foreach (preg_split('/\r?\n/', $text) as $line) {
        if (preg_match('/^([0-9a-fA-F]{64})\s+\*?(.+)$/', trim($line), $m)) {
            $map[trim($m[2])] = strtolower($m[1]);
        }
    }
    cache_write('sha.json', ['tag' => $release['tag'], 'map' => $map, 'at' => time()]);
    return ['map' => $map, 'error' => ''];
}

function size_text($bytes)
{
    $n = (float)$bytes;
    if ($n <= 0) {
        return '';
    }
    if ($n >= 1073741824) {
        return number_format($n / 1073741824, 2) . ' GB';
    }
    if ($n >= 1048576) {
        return number_format($n / 1048576, 1) . ' MB';
    }
    if ($n >= 1024) {
        return round($n / 1024) . ' KB';
    }
    return (int)$n . ' B';
}

function date_text($iso)
{
    if ($iso === '') {
        return '—';
    }
    $t = strtotime($iso);
    if (!$t) {
        return $iso;
    }
    return date('Y-m-d H:i', $t);
}

/* ================= Markdown ================= */

function md_inline($text)
{
    $s = e($text);
    $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
    $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/(^|[^*])\*([^*\n]+)\*/', '$1<em>$2</em>', $s);
    $s = preg_replace('/!\[[^\]]*\]\([^)]*\)/', '', $s);
    $s = preg_replace('/\[([^\]]+)\]\(([^)\s]+)\)/', '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>', $s);
    $s = preg_replace('/(^|\s)(https?:\/\/[^\s<]+)/', '$1<a href="$2" target="_blank" rel="noopener noreferrer">$2</a>', $s);
    return $s;
}

function md_to_html($md)
{
    $lines = preg_split('/\r?\n/', (string)$md);
    $out = [];
    $i = 0;
    $n = count($lines);

    $isBlock = function ($line) {
        return trim($line) === '' || preg_match('/^```/', $line) || preg_match('/^#{1,6}\s+/', $line)
            || preg_match('/^>\s?/', $line) || preg_match('/^\s*[-*+]\s+/', $line)
            || preg_match('/^\s*\d+\.\s+/', $line) || preg_match('/^---+$/', $line);
    };

    while ($i < $n) {
        $line = $lines[$i];
        if (preg_match('/^```/', $line)) {
            $code = [];
            $i++;
            while ($i < $n && !preg_match('/^```/', $lines[$i])) {
                $code[] = $lines[$i];
                $i++;
            }
            $i++;
            $out[] = '<pre><code>' . e(implode("\n", $code)) . '</code></pre>';
            continue;
        }
        if (trim($line) === '') {
            $i++;
            continue;
        }
        if (preg_match('/^---+$/', $line)) {
            $out[] = '<hr>';
            $i++;
            continue;
        }
        if (preg_match('/^(#{1,6})\s+(.*)$/', $line, $m)) {
            $lv = strlen($m[1]);
            $out[] = '<h' . $lv . '>' . md_inline($m[2]) . '</h' . $lv . '>';
            $i++;
            continue;
        }
        if (preg_match('/^>\s?/', $line)) {
            $quote = [];
            while ($i < $n && preg_match('/^>\s?(.*)$/', $lines[$i], $m)) {
                $quote[] = md_inline($m[1]);
                $i++;
            }
            $out[] = '<blockquote>' . implode('<br>', $quote) . '</blockquote>';
            continue;
        }
        if (preg_match('/^\s*[-*+]\s+/', $line) || preg_match('/^\s*\d+\.\s+/', $line)) {
            $stack = [];
            $html = '';
            while ($i < $n) {
                if (!preg_match('/^(\s*)([-*+]|\d+\.)\s+(.*)$/', $lines[$i], $m)) {
                    break;
                }
                $indent = strlen(str_replace("\t", '  ', $m[1]));
                $tag = preg_match('/^\d+\./', $m[2]) ? 'ol' : 'ul';
                while ($stack && $indent < end($stack)['indent']) {
                    $top = array_pop($stack);
                    $html .= '</li></' . $top['tag'] . '>';
                }
                if (!$stack || $indent > end($stack)['indent']) {
                    $stack[] = ['indent' => $indent, 'tag' => $tag];
                    $html .= '<' . $tag . '>';
                } else {
                    $html .= '</li>';
                }
                $html .= '<li>' . md_inline($m[3]);
                $i++;
                $next = $i < $n ? $lines[$i] : '';
                if (!preg_match('/^\s*([-*+]|\d+\.)\s+/', $next)) {
                    $html .= '</li>';
                    break;
                }
            }
            while ($stack) {
                $top = array_pop($stack);
                $html .= '</li></' . $top['tag'] . '>';
            }
            $out[] = $html;
            continue;
        }
        $para = [$line];
        $i++;
        while ($i < $n && !$isBlock($lines[$i])) {
            $para[] = $lines[$i];
            $i++;
        }
        $out[] = '<p>' . implode('<br>', array_map('md_inline', $para)) . '</p>';
    }
    return implode("\n", $out);
}

/**
 * 汇总页面数据
 */
function build_page_data()
{
    $data = fetch_release();
    $release = $data['release'];
    $out = [
        'release' => $release,
        'assets' => $release ? pick_assets($release) : [],
        'proxies' => [],
        'proxy' => null,
        'sha' => [],
        'sha_error' => '',
        'error' => $data['error'] ?? '',
        'stale' => !empty($data['stale']),
        'fetched_at' => $data['fetched_at'] ?? '',
        'notes_html' => $release ? md_to_html($release['body']) : '',
    ];
    if (!$release) {
        return $out;
    }
    // 线路测速全部交给浏览器（用户真实网络），服务端只抓取数据
    $out['proxies'] = [];
    $out['proxy'] = null;
    $sha = fetch_sha($release, []);
    $out['sha'] = $sha['map'];
    $out['sha_error'] = $sha['error'];
    return $out;
}
