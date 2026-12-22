<?php
// Скопируйте этот файл в config.php и укажите данные базы данных хостинга.
// Файл config.php не должен попадать в публичные репозитории.
return [
    'db_dsn' => 'mysql:host=localhost;dbname=videocontrol_ai_site;charset=utf8mb4',
    'db_user' => 'db_user',
    'db_password' => 'db_password',

    // Необязательно: разрешить вход в /admin/ только с указанных IP (через запятую).
    // Пустая строка — вход разрешён с любого IP после ввода логина и пароля.
    'allowed_admin_ips' => '',
];
