<?php
/**
 * AIDE+ 下载页（PHP 版）配置
 */

return [
    'repo' => 'AndroidIDE-CN/AIDE-Plus',
    'api' => 'https://api.github.com/repos/AndroidIDE-CN/AIDE-Plus/releases/latest',
    'jsdelivr' => 'https://data.jsdelivr.com/v1/packages/gh/AndroidIDE-CN/AIDE-Plus',
    'cache_dir' => __DIR__ . '/cache',
    'release_ttl' => 600,
    'proxy_ttl' => 600,

    // 公益代理线路，后端会逐个实测
    'proxies' => [
        'ghm.078465.xyz' => 'https://ghm.078465.xyz/',
        'gh-proxy.com' => 'https://gh-proxy.com/',
        'gh.07150721.xyz' => 'https://gh.07150721.xyz/',
        'github.chenc.dev' => 'https://github.chenc.dev/',
        'gh.inkchills.cn' => 'https://gh.inkchills.cn/',
        'gh.catmak.name' => 'https://gh.catmak.name/',
        'gh.acmsz.top' => 'https://gh.acmsz.top/',
        'github.tbap.top' => 'https://github.tbap.top/',
        'ghproxy.imciel.com' => 'https://ghproxy.imciel.com/',
        'down.mxw.xx.kg' => 'https://down.mxw.xx.kg/',
        'gh.qfmc0721.cc.cd' => 'https://gh.qfmc0721.cc.cd/',
        'cfgh.ikgy.top' => 'https://cfgh.ikgy.top/',
        'ghfast.top' => 'https://ghfast.top/',
        '777.z321.cc.cd' => 'https://777.z321.cc.cd/',
        'xsadwsd.kdns.fr' => 'https://xsadwsd.kdns.fr/',
        'gh.monlor.com' => 'https://gh.monlor.com/',
        'gh.noki.icu' => 'https://gh.noki.icu/',
        'jiashu.1win.eu.org' => 'https://jiashu.1win.eu.org/',
        'cdn.akaere.online' => 'https://cdn.akaere.online/',
        'fastgit.cc' => 'https://fastgit.cc/',
        'ghproxy.felicity.land' => 'https://ghproxy.felicity.land/',
        'g.z321.cc.cd' => 'https://g.z321.cc.cd/',
        'gg.z321.cc.cd' => 'https://gg.z321.cc.cd/',
        'tvv.tw' => 'https://tvv.tw/',
        'ghproxy.monkeyray.net' => 'https://ghproxy.monkeyray.net/',
        'ghproxy.net' => 'https://ghproxy.net/',
        'cdn.gh-proxy.com' => 'https://cdn.gh-proxy.com/',
        'github.ednovas.xyz' => 'https://github.ednovas.xyz/',
        'gh.sixyin.com' => 'https://gh.sixyin.com/',
        'github.xxlab.tech' => 'https://github.xxlab.tech/',
        'gitproxy.127731.xyz' => 'https://gitproxy.127731.xyz/',
        'gh.dpik.top' => 'https://gh.dpik.top/'
    ],
];
