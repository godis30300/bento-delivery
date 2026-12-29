<?php
declare(strict_types=1);
$base = 'http://127.0.0.1:8714/';
function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
function post(string $action, array $data = [], int $status = 200, bool $admin = false): array
{
    global $base;
    $key = $admin ? getenv('ADMIN_KEY') : '';
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\nX-Admin-Key: $key\r\n",
        'content' => json_encode(['action' => $action, ...$data]),
        'ignore_errors' => true,
        'timeout' => 5,
    ]]);
    $response = file_get_contents($base . 'api.php', false, $context);
    $actual = (int)explode(' ', $http_response_header[0] ?? ' ')[1];
    check($actual === $status, "Expected $status for $action, got $actual: $response");
    return json_decode($response, true, 8, JSON_THROW_ON_ERROR);
}
foreach (['', '?kitchen', 'art.svg', 'style.css', 'app.js', 'health.php'] as $path) {
    check(file_get_contents($base . $path) !== false, "Missing $path");
}
$secretCode = bin2hex(random_bytes(16));
$order = [
    'token' => $secretCode, 'cart' => ['classic' => 2], 'total' => 318,
    'name' => '測試顧客', 'phone' => '0900000000', 'address' => '測試城市範例路一號',
];
post('list', [], 401);
post('place', [...$order, 'total' => 1], 409);
post('place', [...$order, 'phone' => '1'], 422);
post('place', [...$order, 'cart' => ['bad' => 1]], 422);
post('place', [...$order, 'cart' => ['classic' => -1]], 422);
post('track', ['token' => $secretCode], 404);
check(post('place', $order)['total'] === 318, 'Wrong total');
post('place', $order);
post('place', [...$order, 'name' => '另一位'], 409);
$rows = array_filter(post('list', [], 200, true), fn($o) => $o['token'] === $secretCode);
check(count($rows) === 1, 'Duplicate order');
post('advance', ['token' => $secretCode, 'stage' => 0], 401);
post('advance', ['token' => $secretCode, 'stage' => 2], 409, true);
for ($stage = 0; $stage < 3; $stage++) {
    post('advance', ['token' => $secretCode, 'stage' => $stage], 200, true);
    $tracked = post('track', ['token' => $secretCode]);
    check($tracked['stage'] === $stage + 1, 'Wrong stage');
    check(!array_key_exists('phone', $tracked) && !array_key_exists('address', $tracked) && !array_key_exists('customer', $tracked), 'Private fields leaked');
}
post('advance', ['token' => $secretCode, 'stage' => 3], 409, true);
$free = post('place', [...$order, 'token' => bin2hex(random_bytes(16)), 'cart' => ['classic' => 2, 'cola' => 1], 'total' => 317]);
check($free['total'] === 317, 'Free delivery threshold failed');
echo "Passed: pages, pricing, validation, privacy, retries and order lifecycle\n";
