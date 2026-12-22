<?php
declare(strict_types=1);
require __DIR__ . '/common.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function reply(int $status, string $message): never
{
    http_response_code($status);
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    reply(405, 'Используйте форму на странице «Контакты».');
}

$source = ($_POST['source'] ?? '') === 'brief' ? 'brief' : 'contact';
if ($source === 'brief') {
    foreach (['company', 'industry'] as $required) {
        $value = $_POST[$required] ?? '';
        if (!is_string($value) || trim($value) === '' || strlen($value) > 480) {
            reply(422, 'Укажите компанию и отрасль.');
        }
    }
}
$messageLimit = $source === 'brief' ? 12000 : 4000;
$fields = [];
foreach (['name' => 120, 'phone' => 40, 'email' => 254, 'message' => $messageLimit] as $key => $limit) {
    $value = $_POST[$key] ?? '';
    $value = is_string($value) ? trim($value) : '';
    if ($value === '' || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $limit) {
        reply(422, 'Проверьте, что все поля заполнены и не превышают допустимую длину.');
    }
    $fields[$key] = $value;
}
if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)
    || !preg_match('/^[+0-9 ().-]+$/D', $fields['phone'])
    || !preg_match('/^[0-9]{7,15}$/D', preg_replace('/\\D/', '', $fields['phone']))
    || ($_POST['consent'] ?? '') !== '1') {
    reply(422, 'Проверьте телефон, электронную почту и отметку согласия.');
}

try {
    $db = database();
    $statement = $db->prepare(
        'INSERT INTO contact_requests (name, phone, email, message, source) VALUES (:name, :phone, :email, :message, :source)'
    );
    $statement->execute($fields + ['source' => $source]);
} catch (Throwable $error) {
    error_log('Contact request could not be saved: ' . $error->getCode());
    reply(503, 'Не удалось сохранить заявку. Попробуйте позже.');
}

reply(201, 'Заявка отправлена.');
