<!doctype html>
<html lang="{{ $zh ? 'zh-CN' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; base-uri 'none'; object-src 'none'; form-action 'none'">
    <title>Bar Assistant · {{ $zh ? '本地 API 文档' : 'Local API reference' }}</title>
    <link rel="stylesheet" href="./api-reference/reference.css">
    <script type="application/json" id="spec">{!! Illuminate\Support\Js::encode($spec) !!}</script>
    <script type="application/json" id="titles">{!! Illuminate\Support\Js::encode($titles) !!}</script>
    <script src="./api-reference/reference.js" defer></script>
</head>
<body>
<header>
    <strong>Bar Assistant <small>{{ $spec['info']['version'] }}</small></strong>
    <a id="language" href="?lang={{ $zh ? 'en' : 'zh-CN' }}" lang="{{ $zh ? 'en' : 'zh-CN' }}">{{ $zh ? 'English' : '简体中文' }}</a>
    <a href="./api/server/openapi" download="bar-assistant.yaml">{{ $zh ? '下载 OpenAPI' : 'Download OpenAPI' }} ↓</a>
</header>
<div class="workspace">
    <aside>
        <h1>{{ $zh ? '本地 API 文档' : 'Local API reference' }}</h1>
        <input type="search" id="query" aria-label="{{ $zh ? '搜索接口或模型' : 'Search endpoints or schemas' }}"
            placeholder="{{ $zh ? '接口、路径或模型名称' : 'Summary, path or schema' }}">
        <select id="scope" aria-label="{{ $zh ? '接口分组' : 'Group' }}">
            <option value="">{{ $zh ? '全部接口' : 'All endpoints' }}</option>
            <option value="schemas">{{ $zh ? '数据模型' : 'Schemas' }}</option>
        </select>
        <nav id="links" aria-live="polite"></nav>
    </aside>
    <main>
        <details class="credentials">
            <summary>{{ $zh ? '身份验证与酒吧选择' : 'Authentication and bar context' }}</summary>
            <p>{{ $zh
                ? '私有接口需要登录令牌。可在登录接口获取，或使用个人访问令牌。这里填写的令牌仅留在当前页面，刷新后清除。'
                : 'Use the login endpoint to obtain a bearer token or use a personal access token. This page keeps the token in memory until reloaded.' }}</p>
            <div class="row">
                <label>{{ $zh ? '令牌' : 'Bearer token' }}<input type="password" id="token" autocomplete="off" spellcheck="false"></label>
                <label>{{ $zh ? '酒吧编号' : 'Bar ID' }}<input type="number" min="1" id="bar" autocomplete="off"></label>
                <button id="clear" type="button">{{ $zh ? '清空' : 'Clear' }}</button>
            </div>
        </details>
        <article id="current" tabindex="-1"></article>
    </main>
</div>
</body>
</html>
