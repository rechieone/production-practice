<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

$message = '';
$section = $_GET['section'] ?? '';
$showRequests = $section === 'requests';
$showSettings = $section === 'settings';
$showMedia = $section === 'media';
$showAudit = $section === 'audit';
$showChrome = $section === 'chrome';
$showScripts = $section === 'scripts';
$editorSections = ['pages' => 'Страницы сайта', 'articles' => 'Статьи', 'features' => 'Возможности'];
$editorSubtitles = [
    'pages' => 'Тексты и SEO-поля страниц сайта',
    'articles' => 'Публикации в разделе «Статьи»',
    'features' => 'Сценарии в разделе «Возможности»',
];
$isEditor = is_string($section) && isset($editorSections[$section]);
$showOverview = !$showRequests && !$showSettings && !$showMedia && !$showAudit && !$showChrome && !$showScripts && !$isEditor;
$adminLogin = 'admin';
$statuses = ['new' => 'Новая', 'in_progress' => 'В работе', 'closed' => 'Закрыта'];

$settingsErrors = [];
$passwordErrors = [];
$submittedSettings = null;
$wizardErrors = [];
$wizardOld = null;
$chromeOld = null;
$scriptsOld = null;
$chromeSettings = defaultSiteChrome();
$signedIn = false;
$needsSetup = false;

try {
    $db = database();
    ensureRequestSchema($db);
    $hash = $db->query('SELECT password_hash FROM site_admin WHERE id = 1')->fetchColumn();
    $needsSetup = $hash === false;
    $hashString = is_string($hash) ? $hash : '';
    $signedIn = !$needsSetup && ($_SESSION['admin_login'] ?? null) === $adminLogin;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $wantsJson = $action === 'upload_media' || (in_array($action, ['request_status', 'request_meta'], true) && is_json_request());
        $token = $_POST['csrf'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
            $csrfError = 'Обновите страницу и повторите действие.';
            if ($wantsJson) {
                json_response(['ok' => false, 'message' => $csrfError], 400);
            }
            http_response_code(400);
            exit($csrfError);
        }

        if ($action === 'upload_media' && !$signedIn) {
            json_response(['ok' => false, 'message' => 'Сессия истекла. Войдите заново.'], 403);
        }

        $result = ['message' => '', 'redirect' => null, 'flash' => null, 'published_file' => null];

        if ($action === 'setup' || $action === 'login') {
            $auth = authAttempt($db, $adminLogin, $needsSetup, $hashString, $_POST);
            if ($auth['ok']) {
                session_regenerate_id(true);
                $_SESSION['admin_login'] = $adminLogin;
                $signedIn = true;
                logAudit($db, $action === 'setup' ? 'admin_setup' : 'login', $action === 'setup' ? 'Создан пароль администратора' : 'Вход в админку');
                $result['redirect'] = './';
            } else {
                $result['message'] = $auth['message'];
            }
        } elseif ($action === 'logout' && $signedIn) {
            $_SESSION = [];
            session_destroy();
            $result['redirect'] = './';
        } elseif ($action === 'request_status' && $signedIn && $showRequests) {
            $statusResult = handleRequestStatus($db, $_POST, $statuses);
            if ($wantsJson) {
                if ($statusResult['ok']) {
                    json_response([
                        'ok' => true,
                        'id' => $statusResult['id'],
                        'status' => $statusResult['status'],
                        'statusLabel' => $statusResult['statusLabel'],
                        'newCount' => $statusResult['newCount'],
                        'message' => $statusResult['message'],
                    ], (int) $statusResult['http']);
                }
                json_response(['ok' => false, 'message' => $statusResult['message']], (int) $statusResult['http']);
            }
            if (!$statusResult['ok']) {
                http_response_code((int) $statusResult['http']);
                exit($statusResult['message']);
            }
            $result['redirect'] = $statusResult['redirect'];
            $result['flash'] = $statusResult['flash'];
        } elseif ($action === 'request_meta' && $signedIn && $showRequests) {
            $metaResult = handleRequestMeta($db, $_POST);
            if ($wantsJson) {
                if ($metaResult['ok']) {
                    json_response([
                        'ok' => true,
                        'id' => $metaResult['id'],
                        'manager' => $metaResult['manager'],
                        'note' => $metaResult['note'],
                        'message' => $metaResult['message'],
                    ], 200);
                }
                json_response(['ok' => false, 'message' => $metaResult['message']], (int) $metaResult['http']);
            }
            if (!$metaResult['ok']) {
                http_response_code((int) $metaResult['http']);
                exit($metaResult['message']);
            }
            $result['redirect'] = $metaResult['redirect'];
            $result['flash'] = $metaResult['flash'];
        } elseif ($action === 'publish_page' && $signedIn && $isEditor) {
            $result = array_merge($result, handlePublishPage($db, $section, $_POST));
        } elseif ($action === 'rollback_revision' && $signedIn && $isEditor) {
            $result = array_merge($result, handleRollbackRevision($db, $section, $_POST));
        } elseif ($action === 'create_wizard' && $signedIn && $isEditor && $section !== 'pages') {
            $wizardResult = handleCreateWizard($section, $_POST);
            $wizardErrors = $wizardResult['errors'];
            $wizardOld = $wizardResult['old'];
            if ($wizardResult['message'] !== '') {
                $result['message'] = $wizardResult['message'];
            } elseif ($wizardResult['redirect'] !== null) {
                $result['redirect'] = $wizardResult['redirect'];
            }
        } elseif ($action === 'save_chrome' && $signedIn) {
            $chromeResult = handleSaveChrome($db, $_POST);
            $chromeOld = $chromeResult['old'];
            if ($chromeResult['message'] !== '') {
                $result['message'] = $chromeResult['message'];
            } else {
                $result['redirect'] = $chromeResult['redirect'];
                $result['flash'] = $chromeResult['flash'];
            }
        } elseif ($action === 'save_scripts' && $signedIn) {
            $scriptsResult = handleSaveScripts($db, $_POST);
            $scriptsOld = $scriptsResult['old'];
            if ($scriptsResult['message'] !== '') {
                $result['message'] = $scriptsResult['message'];
            } else {
                $result['redirect'] = $scriptsResult['redirect'];
                $result['flash'] = $scriptsResult['flash'];
            }
        } elseif ($action === 'save' && $signedIn) {
            $saveResult = handleSaveSettings($db, $_POST);
            $settingsErrors = $saveResult['errors'];
            $submittedSettings = $saveResult['old'];
            if ($saveResult['message'] !== '') {
                $result['message'] = $saveResult['message'];
            } else {
                $result['redirect'] = $saveResult['redirect'];
                $result['flash'] = $saveResult['flash'];
            }
        } elseif ($action === 'change_password' && $signedIn) {
            $passwordResult = handleChangePassword($db, $hashString, $_POST, $adminLogin);
            $passwordErrors = $passwordResult['errors'];
            if ($passwordResult['message'] !== '') {
                $result['message'] = $passwordResult['message'];
            } else {
                $result['redirect'] = $passwordResult['redirect'];
                $result['flash'] = $passwordResult['flash'];
            }
        } elseif ($action === 'upload_media' && $signedIn) {
            $uploadResult = handleMediaUpload($_FILES, $db);
            json_response($uploadResult['payload'], $uploadResult['http']);
        } elseif ($action === 'delete_media' && $signedIn) {
            $deleteResult = handleMediaDelete($db, $_POST);
            if ($deleteResult['message'] !== '') {
                $result['message'] = $deleteResult['message'];
            } else {
                $result['redirect'] = $deleteResult['redirect'];
                $result['flash'] = $deleteResult['flash'];
            }
        } else {
            $result['message'] = $needsSetup
                ? 'Нужен пароль длиной от 12 до 72 байт.'
                : ($signedIn ? 'Не удалось выполнить действие. Обновите страницу и попробуйте ещё раз.' : 'Проверьте логин и пароль.');
        }

        if ($result['message'] === '' && $result['redirect'] !== null) {
            if ($result['flash'] !== null) {
                $_SESSION['notice'] = $result['flash'];
            }
            if ($result['published_file'] !== null) {
                $_SESSION['published_file'] = $result['published_file'];
            }
            header('Location: ' . $result['redirect'], true, 303);
            exit;
        }
        if ($result['message'] !== '') {
            $message = $result['message'];
        }
    }

    $contactSettings = $db->query('SELECT phone, email FROM site_settings WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    $phone = is_array($contactSettings) ? (string) ($contactSettings['phone'] ?? '') : '';
    $email = is_array($contactSettings) ? (string) ($contactSettings['email'] ?? '') : '';
    $formError = $message;
    $flashNotice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    $publishedFile = $_SESSION['published_file'] ?? '';
    unset($_SESSION['published_file']);
    if (!is_string($publishedFile) || !preg_match('/^[a-z0-9][a-z0-9-]*\.html$/iD', $publishedFile)) {
        $publishedFile = '';
    }
    $message = $formError !== '' ? $formError : $flashNotice;
    $noticeType = $formError !== '' ? 'error' : 'success';
    $newRequestsCount = $signedIn
        ? (int) $db->query("SELECT COUNT(*) FROM contact_requests WHERE status = 'new'")->fetchColumn()
        : 0;
    $chromeSettings = getSiteChrome($db);
} catch (Throwable $error) {
    http_response_code(503);
    exit('Админка не смогла выполнить запрос к базе. Проверьте запуск MySQL и настройки подключения.');
}

// Экспорт заявок в CSV.
if ($signedIn && $showRequests && ($_GET['export'] ?? '') === 'csv') {
    exportRequestsCsv($db);
}

// Сброс черновика мастера создания материала.
if ($signedIn && $isEditor && $section !== 'pages' && ($_GET['file'] ?? '') === 'new' && isset($_GET['reset'])) {
    unset($_SESSION['editor_draft'][$section]);
    header('Location: ./?section=' . rawurlencode((string) $section) . '&file=new', true, 303);
    exit;
}

if (!$signedIn) {
    $pageTitle = $needsSetup ? 'Создать пароль администратора' : 'Вход в админку';
    $pageSubtitle = $needsSetup
        ? 'Первый запуск: придумайте пароль длиной от 12 символов.'
        : 'Панель управления сайтом Видеоконтроль.ИИ';
} elseif ($showRequests) {
    $pageTitle = 'Заявки';
    $pageSubtitle = 'Обращения с форм сайта и брифов';
} elseif ($showSettings) {
    $pageTitle = 'Настройки';
    $pageSubtitle = 'Контакты и основные параметры сайта';
} elseif ($showMedia) {
    $pageTitle = 'Медиатека';
    $pageSubtitle = 'Изображения и видео сайта';
} elseif ($showAudit) {
    $pageTitle = 'Журнал действий';
    $pageSubtitle = 'История изменений в админке';
} elseif ($showChrome) {
    $pageTitle = 'Шапка и подвал';
    $pageSubtitle = 'Меню, кнопка и подвал сайта';
} elseif ($showScripts) {
    $pageTitle = 'Скрипты сайта';
    $pageSubtitle = 'Коды аналитики и дополнительные сниппеты';
} elseif ($isEditor) {
    $pageTitle = $editorSections[$section];
    $pageSubtitle = $editorSubtitles[$section];
} else {
    $pageTitle = 'Обзор';
    $pageSubtitle = 'Сводка по заявкам и состояние сайта';
}

$pageAction = '';
if ($signedIn && $showOverview) {
    $pageAction = $newRequestsCount > 0
        ? '<a class="admin-head-link" href="./?section=requests&amp;status=new"><span class="admin-head-dot" aria-hidden="true"></span>Новых заявок: ' . $newRequestsCount . '</a>'
        : '<a class="admin-head-link" href="./?section=requests">Все заявки</a>';
}

$contentNav = array_map(
    static fn(string $key, string $label): array => [
        'href' => './?section=' . rawurlencode($key),
        'label' => $label,
        'active' => $isEditor && $section === $key,
        'badge' => null,
    ],
    array_keys($editorSections),
    array_values($editorSections)
);
$contentNav[] = ['href' => './?section=media', 'label' => 'Медиатека', 'active' => $showMedia, 'badge' => null];
$contentNav[] = ['href' => './?section=chrome', 'label' => 'Шапка и подвал', 'active' => $showChrome, 'badge' => null];
$navGroups = [
    'Работа' => [
        ['href' => './', 'label' => 'Обзор', 'active' => $showOverview, 'badge' => null],
        ['href' => './?section=requests', 'label' => 'Заявки', 'active' => $showRequests, 'badge' => $newRequestsCount],
    ],
    'Контент' => $contentNav,
    'Система' => [
        ['href' => './?section=settings', 'label' => 'Настройки', 'active' => $showSettings, 'badge' => null],
        ['href' => './?section=scripts', 'label' => 'Скрипты сайта', 'active' => $showScripts, 'badge' => null],
        ['href' => './?section=audit', 'label' => 'Журнал действий', 'active' => $showAudit, 'badge' => null],
    ],
];

$panelClass = ' admin-panel--card';
if (!$signedIn) {
    $panelClass = ' admin-auth-panel';
} elseif ($showOverview) {
    $panelClass = ' admin-panel--overview';
} elseif ($showRequests) {
    $panelClass = ' admin-panel--requests';
} elseif ($showSettings || $showChrome || $showScripts) {
    $panelClass = ' admin-panel--settings';
} elseif ($showMedia) {
    $panelClass = ' admin-panel--media';
} elseif ($isEditor) {
    $panelClass = ' admin-panel--editor';
}

require ADMIN_ROOT . '/views/layout-top.php';
if ($isEditor && $signedIn) {
    require ADMIN_ROOT . '/views/editor.php';
} elseif ($showOverview && $signedIn) {
    require ADMIN_ROOT . '/views/overview.php';
} elseif ($showRequests && $signedIn) {
    require ADMIN_ROOT . '/views/requests.php';
} elseif ($showSettings && $signedIn) {
    require ADMIN_ROOT . '/views/settings.php';
} elseif ($showMedia && $signedIn) {
    require ADMIN_ROOT . '/views/media.php';
} elseif ($showAudit && $signedIn) {
    require ADMIN_ROOT . '/views/audit.php';
} elseif ($showChrome && $signedIn) {
    require ADMIN_ROOT . '/views/chrome.php';
} elseif ($showScripts && $signedIn) {
    require ADMIN_ROOT . '/views/scripts.php';
} else {
    require ADMIN_ROOT . '/views/auth.php';
}
require ADMIN_ROOT . '/views/layout-bottom.php';
