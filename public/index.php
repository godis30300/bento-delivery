<?php
declare(strict_types=1);
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
$menu = require dirname(__DIR__) . '/menu.php';
$admin = isset($_GET['kitchen']);
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="zh-Hant-TW">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>堡速達 Bite Club · <?= $admin ? '店家接單' : '漢堡外送' ?></title>
<link rel="stylesheet" href="/style.css">
<script src="/app.js" defer></script>
</head>
<body>
<header><nav>
<a class="logo" href="/">堡速達 <i>BITE CLUB</i></a>
<?php if ($admin): ?>
<a href="/">回到菜單</a>
<?php else: ?>
<button id="orders">我的訂單</button>
<button id="bag" class="red">購物車 <b id="count">0</b></button>
<?php endif; ?>
</nav></header>
<main>
<?php if ($admin): ?>
<h1>店家接單</h1>
<form id="login">
<label>店家金鑰<input type="password" id="key" required minlength="16" autocomplete="current-password"></label>
<button class="red">查看訂單</button>
</form>
<div id="tools" hidden><button class="red" id="refresh">更新列表</button> <button id="logout">登出</button></div>
<div id="queue"></div>
<?php else: ?>
<section class="hero">
<div class="copy">
<strong>新竹店　/　現點現做</strong>
<h1>大口咬，<br>好堡送到！</h1>
<p>現做餐點，送到你手上。</p>
<div class="facts">◷ 25–35 分鐘　·　滿 $<?= $menu['freeAt'] ?> 免運</div>
</div>
<svg class="mascot" aria-hidden="true" viewBox="0 0 320 250"><use href="/art.svg#hero"/></svg>
</section>
<section class="bar"><h2>外送菜單</h2>
<div id="filters"><?php foreach (['全部', '漢堡', '點心', '飲料'] as $i => $category): ?>
<button aria-pressed="<?= $i ? 'false' : 'true' ?>"><?= h($category) ?></button>
<?php endforeach; ?></div></section>
<section class="grid" id="menu" data-fee="<?= $menu['fee'] ?>" data-free="<?= $menu['freeAt'] ?>">
<?php foreach ($menu['items'] as $id => [$name, $category, $price, $desc]): ?>
<article data-id="<?= h($id) ?>" data-type="<?= h($category) ?>" data-price="<?= $price ?>">
<div class="picture <?= h($id) ?>"><svg aria-hidden="true" viewBox="0 0 240 180"><use href="/art.svg#<?= h($id) ?>"/></svg></div>
<div class="info"><h3><?= h($name) ?></h3><p><?= h($desc) ?></p>
<div class="line"><strong>NT$ <?= $price ?></strong><div class="controls"></div></div></div>
</article>
<?php endforeach; ?>
</section>
<footer>堡速達 Bite Club · 示範商店，無實際配送 <a href="/?kitchen">店家接單</a></footer>
<button id="mobile" class="red" hidden></button>
<dialog id="panel" aria-labelledby="heading">
<div class="line"><h2 id="heading"></h2><button id="close" aria-label="關閉">×</button></div>
<div id="summary"></div>
<button id="checkout" class="red wide">前往結帳</button>
<form id="delivery" hidden>
<label>收件人<input name="name" maxlength="40" required autocomplete="name"></label>
<label>手機號碼<input name="phone" pattern="09[0-9]{8}" maxlength="10" placeholder="09xxxxxxxx" type="tel" autocomplete="tel-national" required></label>
<label>外送地址<input name="address" placeholder="請填寫縣市、路名、門牌及樓層" minlength="5" maxlength="150" required></label>
<label>備註（選填）<input name="note" placeholder="例如：請放管理室" maxlength="120"></label>
<p>示範訂單請使用虛構資料。付款方式為貨到付款。</p>
<button class="red wide" id="send">送出訂單</button>
</form>
<div id="history" hidden></div>
<div role="alert" id="error"></div>
</dialog>
<?php endif; ?>
<div role="alert" id="notice"></div>
</main></body></html>
