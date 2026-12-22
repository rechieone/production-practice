<?php
$sourceLabels = ['brief' => 'Бриф', 'contact' => 'Форма контактов'];
$filterStatus = isset($_GET['status']) && is_string($_GET['status']) && isset($statuses[$_GET['status']]) ? $_GET['status'] : '';
$filterSource = isset($_GET['source']) && is_string($_GET['source']) && isset($sourceLabels[$_GET['source']]) ? $_GET['source'] : '';
$rawQuery = $_GET['q'] ?? '';
$filterQ = is_string($rawQuery) ? trim(preg_replace('/\s+/u', ' ', $rawQuery) ?? '') : '';
if (mb_strlen($filterQ) > 100) {
    $filterQ = mb_substr($filterQ, 0, 100);
}
$parseFilterDate = static function ($value): string {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return '';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
};
$dateFrom = $parseFilterDate($_GET['date_from'] ?? null);
$dateTo = $parseFilterDate($_GET['date_to'] ?? null);
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
}
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$requestedId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

$baseWhere = [];
$baseParams = [];
if ($filterSource !== '') {
    $baseWhere[] = 'source = :source';
    $baseParams[':source'] = $filterSource;
}
if ($filterQ !== '') {
    $like = '%' . $filterQ . '%';
    $baseWhere[] = '(name LIKE :q_name OR phone LIKE :q_phone OR email LIKE :q_email OR message LIKE :q_message)';
    $baseParams[':q_name'] = $like;
    $baseParams[':q_phone'] = $like;
    $baseParams[':q_email'] = $like;
    $baseParams[':q_message'] = $like;
}
if ($dateFrom !== '') {
    $baseWhere[] = 'created_at >= :date_from';
    $baseParams[':date_from'] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $baseWhere[] = 'created_at <= :date_to';
    $baseParams[':date_to'] = $dateTo . ' 23:59:59';
}
$baseSql = $baseWhere ? 'WHERE ' . implode(' AND ', $baseWhere) : '';

$statusCounts = array_fill_keys(array_keys($statuses), 0);
$countStatement = $db->prepare("SELECT status, COUNT(*) AS total FROM contact_requests $baseSql GROUP BY status");
$countStatement->execute($baseParams);
foreach ($countStatement as $row) {
    if (isset($statusCounts[$row['status']])) {
        $statusCounts[$row['status']] = (int) $row['total'];
    }
}

$whereSql = $baseSql;
$whereParams = $baseParams;
if ($filterStatus !== '') {
    $whereSql .= ($whereSql === '' ? 'WHERE ' : ' AND ') . 'status = :status';
    $whereParams[':status'] = $filterStatus;
}
$totalStatement = $db->prepare("SELECT COUNT(*) FROM contact_requests $whereSql");
$totalStatement->execute($whereParams);
$totalFiltered = (int) $totalStatement->fetchColumn();

$perPage = 8;
$pages = max(1, (int) ceil($totalFiltered / $perPage));
if ($page > $pages) {
    $page = $pages;
}
$offset = ($page - 1) * $perPage;
$fetchRequestsPage = static function (int $pageNumber) use ($db, $whereSql, $whereParams, $perPage): array {
    $statement = $db->prepare(
        "SELECT id, name, phone, email, message, source, status, created_at, updated_at, manager, note
         FROM contact_requests $whereSql
         ORDER BY id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($whereParams as $key => $value) {
        $statement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $statement->bindValue(':offset', ($pageNumber - 1) * $perPage, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll(PDO::FETCH_ASSOC);
};
$requests = $fetchRequestsPage($page);

$selected = null;
if ($requestedId > 0) {
    $selectedStatement = $db->prepare('SELECT * FROM contact_requests WHERE id = :id');
    $selectedStatement->execute([':id' => $requestedId]);
    $selectedRow = $selectedStatement->fetch(PDO::FETCH_ASSOC);
    if ($selectedRow) {
        $selected = $selectedRow;
    }
}
if ($selected !== null && $requestedId > 0) {
    // Если заявка из ссылки не попала на текущую страницу, открываем страницу с ней.
    $positionSql = $whereSql . ($whereSql === '' ? ' WHERE ' : ' AND ') . 'id >= :position_id';
    $positionParams = $whereParams;
    $positionParams[':position_id'] = $requestedId;
    $positionStatement = $db->prepare("SELECT COUNT(*) FROM contact_requests $positionSql");
    $positionStatement->execute($positionParams);
    $position = (int) $positionStatement->fetchColumn();
    if ($position > 0) {
        $targetPage = min($pages, max(1, (int) ceil($position / $perPage)));
        if ($targetPage !== $page) {
            $page = $targetPage;
            $offset = ($page - 1) * $perPage;
            $requests = $fetchRequestsPage($page);
        }
    }
}
if ($selected === null && $requests) {
    $selected = $requests[0];
}
$selectedId = $selected ? (int) $selected['id'] : 0;

$baseQuery = ['section' => 'requests'];
foreach ([
    'status' => $filterStatus,
    'source' => $filterSource,
    'q' => $filterQ,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
] as $key => $value) {
    if ($value !== '') {
        $baseQuery[$key] = $value;
    }
}
$listUrl = static function (array $overrides = []) use ($baseQuery): string {
    $query = array_filter($overrides + $baseQuery, static fn($value): bool => $value !== null && $value !== '');
    return './?' . http_build_query($query);
};
$activeFilters = $filterStatus !== '' || $filterSource !== '' || $filterQ !== '' || $dateFrom !== '' || $dateTo !== '';
$tabLabels = ['' => 'Все', 'new' => 'Новые', 'in_progress' => 'В работе', 'closed' => 'Закрытые'];
$tabCounts = ['' => array_sum($statusCounts)] + $statusCounts;
?>
<div class="admin-requests-layout" data-requests-layout>
  <section class="admin-requests-list-pane" id="requests-list" aria-label="Список заявок">
    <form class="admin-filters" method="get" action="./" aria-label="Фильтры заявок">
      <input type="hidden" name="section" value="requests">
      <input type="hidden" name="status" value="<?= escape($filterStatus) ?>">
      <div class="admin-filter-field">
        <label for="requests-q">Поиск</label>
        <input id="requests-q" type="search" name="q" value="<?= escape($filterQ) ?>" placeholder="Имя, телефон, email, компания…" autocomplete="off">
      </div>
      <div class="admin-filter-grid">
        <div class="admin-filter-field admin-filter-field--wide">
          <label for="requests-source">Источник</label>
          <select id="requests-source" name="source">
            <option value="">Все источники</option>
            <option value="brief"<?= $filterSource === 'brief' ? ' selected' : '' ?>>Бриф</option>
            <option value="contact"<?= $filterSource === 'contact' ? ' selected' : '' ?>>Форма контактов</option>
          </select>
        </div>
        <div class="admin-filter-field">
          <label for="requests-from">С даты</label>
          <input id="requests-from" type="date" name="date_from" value="<?= escape($dateFrom) ?>">
        </div>
        <div class="admin-filter-field">
          <label for="requests-to">По дату</label>
          <input id="requests-to" type="date" name="date_to" value="<?= escape($dateTo) ?>">
        </div>
      </div>
      <div class="admin-filter-actions">
        <button class="admin-btn admin-btn--primary admin-btn--sm" type="submit">Найти</button>
        <?php if ($activeFilters): ?><a class="admin-btn admin-btn--ghost admin-btn--sm" href="./?section=requests">Сбросить</a><?php endif; ?>
        <a class="admin-btn admin-btn--ghost admin-btn--sm admin-export-link" href="<?= escape($listUrl(['export' => 'csv', 'page' => '', 'id' => ''])) ?>">Экспорт CSV</a>
      </div>
    </form>

    <nav class="admin-status-tabs" aria-label="Фильтр по статусу">
      <?php foreach ($tabLabels as $statusCode => $tabLabel): ?>
        <?php $isActiveTab = $filterStatus === $statusCode; ?>
        <a class="admin-status-tab<?= $isActiveTab ? ' is-active' : '' ?>" href="<?= escape($listUrl(['status' => $statusCode])) ?>#requests-list" data-status-tab="<?= $statusCode === '' ? 'all' : escape($statusCode) ?>"<?= $isActiveTab ? ' aria-current="true"' : '' ?>>
          <?= escape($tabLabel) ?>
          <span class="admin-tab-count" data-tab-count><?= (int) $tabCounts[$statusCode] ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="admin-list-summary">
      <?php if ($totalFiltered > 0): ?>
        <span>Показано <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalFiltered) ?> из <?= $totalFiltered ?></span>
      <?php else: ?>
        <span>Заявок не найдено</span>
      <?php endif; ?>
    </div>

    <?php if (!$requests): ?>
      <div class="admin-empty admin-empty--list">
        <p><?= $activeFilters ? 'По выбранным условиям заявок не найдено.' : 'Заявок пока нет. Когда клиент отправит форму или бриф, заявка появится здесь.' ?></p>
        <?php if ($activeFilters): ?><a class="admin-btn admin-btn--secondary admin-btn--sm" href="./?section=requests">Сбросить фильтры</a><?php endif; ?>
      </div>
    <?php else: ?>
      <div class="admin-request-list">
        <?php foreach ($requests as $item): ?>
          <?php
          $itemCreated = new DateTimeImmutable($item['created_at']);
          $isSelected = (int) $item['id'] === $selectedId;
          $itemUrl = $listUrl(['id' => (int) $item['id'], 'page' => $page > 1 ? $page : '']) . '#request-detail';
          ?>
          <a class="admin-request-item<?= $isSelected ? ' is-selected' : '' ?>" href="<?= escape($itemUrl) ?>" data-request-id="<?= (int) $item['id'] ?>"<?= $isSelected ? ' aria-current="true"' : '' ?>>
            <span class="admin-request-item-top">
              <span class="admin-chip admin-chip--neutral"><?= escape($sourceLabels[$item['source']] ?? 'Заявка') ?></span>
              <span class="admin-chip admin-chip--<?= escape($item['status']) ?>" data-status-chip><?= escape($statuses[$item['status']]) ?></span>
            </span>
            <span class="admin-request-item-name"><?= escape($item['name']) ?></span>
            <span class="admin-request-item-bottom">
              <span><?= escape($item['phone']) ?></span>
              <time datetime="<?= escape($itemCreated->format(DATE_ATOM)) ?>"><?= escape($itemCreated->format('d.m.Y, H:i')) ?></time>
            </span>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($pages > 1): ?>
        <nav class="admin-pagination" aria-label="Страницы списка заявок">
          <?php if ($page > 1): ?>
            <a class="admin-page-btn" href="<?= escape($listUrl(['page' => $page - 1])) ?>#requests-list" rel="prev">Назад</a>
          <?php else: ?>
            <span class="admin-page-btn is-disabled" aria-disabled="true">Назад</span>
          <?php endif; ?>
          <span class="admin-page-info">Стр. <?= $page ?> из <?= $pages ?></span>
          <?php if ($page < $pages): ?>
            <a class="admin-page-btn" href="<?= escape($listUrl(['page' => $page + 1])) ?>#requests-list" rel="next">Вперёд</a>
          <?php else: ?>
            <span class="admin-page-btn is-disabled" aria-disabled="true">Вперёд</span>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="admin-requests-detail-pane" id="request-detail" aria-label="Выбранная заявка" tabindex="-1">
    <?php if ($selected === null): ?>
      <div class="admin-request-detail admin-empty admin-empty--detail">
        <h2>Выберите заявку</h2>
        <p>Нажмите на обращение в списке, чтобы открыть подробности.</p>
      </div>
    <?php else: ?>
      <?php
      $selectedCreated = new DateTimeImmutable($selected['created_at']);
      $detailStatus = $selected['status'];
      $isBrief = $selected['source'] === 'brief';
      $phoneHref = 'tel:' . preg_replace('/[^+0-9]/', '', $selected['phone']);
      $backUrl = $listUrl(['page' => $page > 1 ? $page : '']) . '#requests-list';
      $requestHistory = getRequestHistory($db, (int) $selected['id']);
      $summary = [];
      $sections = [];
      $needs = [];
      if ($isBrief) {
          [$summary, $sections, $needs] = formatLead($selected['message']);
          $copyLines = [$selected['name'], $statuses[$detailStatus] . ' · ' . $selectedCreated->format('d.m.Y, H:i')];
          if ($summary) {
              $copyLines[] = implode(' · ', $summary);
          }
          $copyLines[] = 'Тел.: ' . $selected['phone'] . ' · E-mail: ' . $selected['email'];
          foreach ($sections as $blockName => $items) {
              $copyLines[] = '';
              $copyLines[] = mb_strtoupper($blockName);
              foreach ($items as $question => $answers) {
                  $copyLines[] = $question . ': ' . implode(' · ', array_unique($answers));
              }
          }
          if ($needs) {
              $copyLines[] = '';
              $copyLines[] = 'НУЖНО УТОЧНИТЬ';
              $copyLines[] = implode(' · ', $needs);
          }
      } else {
          $copyLines = [
              $selected['name'],
              $statuses[$detailStatus] . ' · ' . $selectedCreated->format('d.m.Y, H:i'),
              'Тел.: ' . $selected['phone'] . ' · E-mail: ' . $selected['email'],
              '',
              $selected['message'],
          ];
      }
      $copyText = implode("\n", $copyLines);
      $orderedSections = $sections;
      if (isset($orderedSections['Контакт'])) {
          $contactBlock = $orderedSections['Контакт'];
          unset($orderedSections['Контакт']);
          $orderedSections['Контакт'] = $contactBlock;
      }
      ?>
      <article class="admin-request-detail" data-detail-request-id="<?= (int) $selected['id'] ?>">
        <a class="admin-back-to-list" href="<?= escape($backUrl) ?>">К списку заявок</a>
        <div class="admin-request-detail-head">
          <div class="admin-request-detail-labels">
            <span class="admin-chip admin-chip--neutral"><?= escape($sourceLabels[$selected['source']] ?? 'Заявка') ?></span>
            <span class="admin-chip admin-chip--<?= escape($detailStatus) ?>" data-status-chip><?= escape($statuses[$detailStatus]) ?></span>
            <time datetime="<?= escape($selectedCreated->format(DATE_ATOM)) ?>"><?= escape($selectedCreated->format('d.m.Y, H:i')) ?></time>
          </div>
          <h2><?= escape($selected['name']) ?></h2>
          <p class="admin-request-contacts">
            <a href="<?= escape($phoneHref) ?>"><?= escape($selected['phone']) ?></a>
            <span aria-hidden="true">·</span>
            <a href="mailto:<?= escape($selected['email']) ?>"><?= escape($selected['email']) ?></a>
          </p>
        </div>

        <div class="admin-request-actions" role="group" aria-label="Быстрые действия">
          <a class="admin-btn admin-btn--secondary admin-btn--sm" href="<?= escape($phoneHref) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h4l2 5-3 2a14 14 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2C10 21 3 14 3 5a2 2 0 0 1 2-2Z"/></svg>
            Позвонить
          </a>
          <a class="admin-btn admin-btn--secondary admin-btn--sm" href="mailto:<?= escape($selected['email']) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="m4 7 8 6 8-6"/></svg>
            Написать
          </a>
          <button class="admin-btn admin-btn--secondary admin-btn--sm" type="button" data-copy-request data-copy-target="request-copy-<?= (int) $selected['id'] ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11"/><path d="M5 15H4V4h11v1"/></svg>
            <span data-copy-label>Скопировать</span>
          </button>
          <button class="admin-btn admin-btn--secondary admin-btn--sm" type="button" data-print-request>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8"/><path d="M6 14h12v7H6z"/></svg>
            Печать
          </button>
        </div>

        <?php if ($isBrief): ?>
          <?php if ($summary): ?>
            <ul class="admin-brief-facts" aria-label="Кратко об объекте">
              <?php foreach ($summary as $fact): ?>
                <li><?= escape($fact) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <?php if ($needs): ?>
            <div class="admin-needs-attention" role="note">
              <strong>Нужно уточнить</strong>
              <ul class="admin-needs-list">
                <?php foreach ($needs as $need): ?>
                  <li><?= escape($need) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <?php if ($orderedSections): ?>
            <div class="admin-brief-blocks">
              <?php $openedSection = false; ?>
              <?php foreach ($orderedSections as $blockName => $blockItems): ?>
                <?php $isOpen = !$openedSection && $blockName !== 'Контакт'; if ($isOpen) { $openedSection = true; } ?>
                <details class="admin-brief-accordion"<?= $isOpen ? ' open' : '' ?>>
                  <summary>
                    <span class="admin-accordion-title"><?= escape($blockName) ?></span>
                    <span class="admin-accordion-count" aria-label="Ответов: <?= count($blockItems) ?>"><?= count($blockItems) ?></span>
                  </summary>
                  <?php if ($blockName === 'Контакт'): ?>
                    <p class="admin-brief-contact-line"><a href="<?= escape($phoneHref) ?>"><?= escape($selected['phone']) ?></a> · <a href="mailto:<?= escape($selected['email']) ?>"><?= escape($selected['email']) ?></a></p>
                  <?php endif; ?>
                  <?php if ($blockItems): ?>
                    <dl class="admin-brief-answers">
                      <?php foreach ($blockItems as $question => $answers): ?>
                        <div>
                          <dt><?= escape($question) ?></dt>
                          <dd><?= escape(implode(' · ', array_unique($answers))) ?></dd>
                        </div>
                      <?php endforeach; ?>
                    </dl>
                  <?php endif; ?>
                </details>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="admin-request-message-block">
            <h3>Сообщение</h3>
            <p class="admin-request-message"><?= escape($selected['message']) ?></p>
          </div>
        <?php endif; ?>

        <section class="admin-request-crm" aria-labelledby="request-crm-title-<?= (int) $selected['id'] ?>">
          <h3 id="request-crm-title-<?= (int) $selected['id'] ?>">Ответственный и заметка</h3>
          <form class="admin-meta-form" method="post" data-meta-form data-request-id="<?= (int) $selected['id'] ?>">
            <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="request_meta">
            <input type="hidden" name="request_id" value="<?= (int) $selected['id'] ?>">
            <div class="admin-meta-grid">
              <div class="admin-field">
                <label for="manager-<?= (int) $selected['id'] ?>">Ответственный</label>
                <input id="manager-<?= (int) $selected['id'] ?>" name="manager" type="text" value="<?= escape($selected['manager'] ?? '') ?>" maxlength="120" placeholder="Имя менеджера" autocomplete="off">
              </div>
              <div class="admin-field admin-field--wide">
                <label for="note-<?= (int) $selected['id'] ?>">Заметка</label>
                <textarea id="note-<?= (int) $selected['id'] ?>" name="note" rows="3" maxlength="2000" placeholder="Комментарий по заявке: что обсудили, что сделать дальше…"><?= escape($selected['note'] ?? '') ?></textarea>
              </div>
            </div>
            <div class="admin-form-actions">
              <button class="admin-btn admin-btn--secondary admin-btn--sm" type="submit">Сохранить заметку</button>
            </div>
          </form>
        </section>

        <details class="admin-copy-details">
          <summary>Текст заявки для копирования</summary>
          <textarea readonly rows="8" aria-label="Текст заявки для копирования"><?= escape($copyText) ?></textarea>
        </details>
        <textarea id="request-copy-<?= (int) $selected['id'] ?>" hidden readonly aria-hidden="true" tabindex="-1"><?= escape($copyText) ?></textarea>

        <form class="admin-status-form" method="post" data-status-form data-request-id="<?= (int) $selected['id'] ?>" data-current-status="<?= escape($detailStatus) ?>">
          <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
          <input type="hidden" name="action" value="request_status">
          <input type="hidden" name="request_id" value="<?= (int) $selected['id'] ?>">
          <div class="admin-status-field">
            <label for="status-<?= (int) $selected['id'] ?>">Статус заявки</label>
            <select name="status" id="status-<?= (int) $selected['id'] ?>">
              <?php foreach ($statuses as $code => $label): ?>
                <option value="<?= escape($code) ?>"<?= $detailStatus === $code ? ' selected' : '' ?>><?= escape($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="admin-btn admin-btn--primary admin-btn--sm" type="submit">Сохранить статус</button>
        </form>

        <details class="admin-status-history" data-status-history>
          <summary>
            <span>История статусов</span>
            <span class="editor-group-count"><?= count($requestHistory) ?></span>
          </summary>
          <div class="admin-status-history-body">
            <?php if (!$requestHistory): ?>
              <p class="admin-status-history-empty">Статус заявки ещё не менялся.</p>
            <?php else: ?>
              <ul class="admin-status-history-list">
                <?php foreach ($requestHistory as $historyItem): ?>
                  <?php $historyDate = new DateTimeImmutable($historyItem['created_at']); ?>
                  <li>
                    <span class="admin-history-change">
                      <span class="admin-chip admin-chip--neutral"><?= escape($statuses[$historyItem['old_status']] ?? $historyItem['old_status']) ?></span>
                      <span aria-hidden="true">—</span>
                      <span class="admin-chip admin-chip--<?= escape($historyItem['new_status']) ?>"><?= escape($statuses[$historyItem['new_status']] ?? $historyItem['new_status']) ?></span>
                    </span>
                    <span class="admin-history-meta"><?= escape($historyDate->format('d.m.Y, H:i')) ?> · <?= escape($historyItem['changed_by']) ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </details>
      </article>
    <?php endif; ?>
  </section>
</div>
