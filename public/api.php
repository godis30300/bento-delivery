<?php
declare(strict_types=1);
require dirname(__DIR__) . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
ini_set('display_errors', '0');

function respond(array $body, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function fail(string $message, int $code = 422): never
{
    respond(['error' => $message], $code);
}

function field(array $body, string $key, int $max, int $min = 1): string
{
    $value = $body[$key] ?? '';
    if (!is_string($value) || preg_match('/[\x00-\x1F]/', $value)) {
        fail('欄位格式錯誤');
    }
    $value = trim($value);
    $size = preg_match_all('/./u', $value);
    if ($size === false || $size < $min || $size > $max) {
        fail('請確認姓名、地址或備註的長度');
    }
    return $value;
}

function place(PDO $db, array $body, string $token): void
{
    $menu = require dirname(__DIR__) . '/menu.php';
    $name = field($body, 'name', 40);
    $phone = field($body, 'phone', 10);
    $address = field($body, 'address', 150, 5);
    $note = field($body, 'note', 120, 0);
    if (!preg_match('/^09[0-9]{8}$/D', $phone)) {
        fail('請填寫 09 開頭的十碼手機號碼');
    }
    $cart = $body['cart'] ?? null;
    if (!is_array($cart) || !$cart) {
        fail('請先挑選餐點');
    }
    ksort($cart);
    $items = [];
    $total = 0;
    foreach ($cart as $id => $qty) {
        if (!isset($menu['items'][$id]) || !is_int($qty) || $qty < 1 || $qty > 20) {
            fail('餐點或數量有誤，每項限 20 份');
        }
        [$label, , $price] = $menu['items'][$id];
        $items[] = [$label, $qty, $price];
        $total += $qty * $price;
    }
    $total += $total >= $menu['freeAt'] ? 0 : $menu['fee'];
    if (($body['total'] ?? null) !== $total) {
        fail('金額已變動，請重新整理並確認', 409);
    }
    $data = [$name, $phone, $address, $note, json_encode($items, JSON_UNESCAPED_UNICODE), $total];
    $insert = $db->prepare('INSERT INTO orders (token,created,customer,phone,address,note,items,total)
        VALUES (?,?,?,?,?,?,?,?) ON CONFLICT(token) DO NOTHING');
    $insert->execute([$token, time(), ...$data]);
    if (!$insert->rowCount()) {
        $check = $db->prepare('SELECT token FROM orders WHERE token=? AND customer=? AND phone=?
            AND address=? AND note=? AND items=? AND total=?');
        $check->execute([$token, ...$data]);
        if (!$check->fetchColumn()) {
            fail('此訂單編號已使用', 409);
        }
    }
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('僅接受 POST', 405);
    }
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        fail('需要 JSON', 415);
    }
    $raw = file_get_contents('php://input', false, null, 0, 8193);
    if ($raw === false || strlen($raw) > 8192) {
        fail('請求過大', 413);
    }
    $body = json_decode($raw, true, 8);
    if (!is_array($body)) {
        fail('無效的請求', 400);
    }
    $action = $body['action'] ?? '';
    if (in_array($action, ['list', 'advance'], true)) {
        $key = getenv('ADMIN_KEY') ?: '';
        if (strlen($key) < 16 || !hash_equals($key, $_SERVER['HTTP_X_ADMIN_KEY'] ?? '')) {
            fail('店家金鑰錯誤或尚未設定', 401);
        }
        if ($action === 'list') {
            $rows = database()->query('SELECT * FROM orders ORDER BY stage = 3, created DESC LIMIT 100')->fetchAll();
            foreach ($rows as &$row) {
                $row['stage'] = (int)$row['stage'];
                $row['total'] = (int)$row['total'];
                $row['items'] = json_decode($row['items'], true);
            }
            unset($row);
            respond($rows);
        }
    }
    if (!in_array($action, ['place', 'advance', 'track'], true)) {
        fail('未知操作', 400);
    }
    $token = $body['token'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/D', $token)) {
        fail('訂單編號格式錯誤');
    }
    $db = database();
    if ($action === 'place') {
        place($db, $body, $token);
    } elseif ($action === 'advance') {
        $stage = $body['stage'] ?? null;
        if (!is_int($stage) || $stage < 0 || $stage > 3) fail('進度無效');
        $stmt = $db->prepare('UPDATE orders SET stage=stage+1 WHERE token=? AND stage=? AND stage<3');
        $stmt->execute([$token, $stage]);
        if (!$stmt->rowCount()) {
            fail('進度已更新或已完成，請重新整理', 409);
        }
    }
    $stmt = $db->prepare('SELECT created,items,total,stage FROM orders WHERE token=?');
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if (!$row) {
        fail('找不到這筆訂單', 404);
    }
    $row['stage'] = (int)$row['stage'];
    $row['total'] = (int)$row['total'];
    $row['items'] = json_decode($row['items'], true);
    respond($row);
} catch (Throwable $error) {
    error_log('Order service error: ' . get_class($error) . ' at line ' . $error->getLine());
    fail('訂單服務暫時無法使用，請稍後重試', 503);
}
