<?php
$counts = array_fill_keys(array_keys($statuses), 0);
foreach ($db->query('SELECT status, COUNT(*) AS total FROM contact_requests GROUP BY status') as $row) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int) $row['total'];
    }
}
$totalRequests = array_sum($counts);
$recent = $db->query('SELECT id, name, phone, source, status, created_at FROM contact_requests ORDER BY id DESC LIMIT 5');
$attention = $db->query(
    "SELECT id, name, source, status, created_at,
            GREATEST(0, TIMESTAMPDIFF(SECOND, created_at, NOW())) AS wait_seconds
     FROM contact_requests
     WHERE status = 'new'
     ORDER BY created_at ASC, id ASC
     LIMIT 4"
)->fetchAll(PDO::FETCH_ASSOC);
$sourceCounts = ['brief' => 0, 'contact' => 0];
foreach ($db->query('SELECT source, COUNT(*) AS total FROM contact_requests GROUP BY source') as $row) {
    if (isset($sourceCounts[$row['source']])) {
        $sourceCounts[$row['source']] = (int) $row['total'];
    }
}
$sourceTotalForShare = max(1, $sourceCounts['brief'] + $sourceCounts['contact']);
$sourceLabels = ['brief' => 'Бриф', 'contact' => 'Форма контактов'];
$sourceShortLabels = ['brief' => 'Бриф', 'contact' => 'Контакты'];
$sitePagesCount = count(editorPages('pages'));
$mediaFilesCount = count(mediaLibrary());
$dailyStats = requestDailyStats($db, 14);
$siteStats = siteSizeStats();
$donutRadius = 54;
$donutCircumference = 2 * M_PI * $donutRadius;
$donutOffset = 0.0;
$waitLabel = static function (int $seconds): string {
    if ($seconds < 60) {
        return 'только что';
    }
    $minutes = intdiv($seconds, 60);
    if ($minutes < 60) {
        return $minutes . ' мин';
    }
    $hours = intdiv($minutes, 60);
    if ($hours < 24) {
        return $hours . ' ч';
    }
    return intdiv($hours, 24) . ' дн.';
};
$metricIcons = [
    'inbox' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M4 13h5l2 3h2l2-3h5"/></svg>',
    'clock' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    'check' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>',
    'file' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>',
    'image' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16"/><circle cx="8" cy="9" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>',
];
$metrics = [
    ['label' => 'Новые заявки', 'value' => $counts['new'], 'sub' => 'Ожидают ответа', 'href' => './?section=requests&status=new', 'primary' => true, 'icon' => 'inbox'],
    ['label' => 'В работе', 'value' => $counts['in_progress'], 'sub' => 'Обращения в обработке', 'href' => './?section=requests&status=in_progress', 'primary' => false, 'icon' => 'clock'],
    ['label' => 'Закрытые заявки', 'value' => $counts['closed'], 'sub' => 'Завершённые обращения', 'href' => './?section=requests&status=closed', 'primary' => false, 'icon' => 'check'],
    ['label' => 'Страницы сайта', 'value' => $sitePagesCount, 'sub' => 'Тексты и SEO', 'href' => './?section=pages', 'primary' => false, 'icon' => 'file'],
    ['label' => 'Медиафайлы', 'value' => $mediaFilesCount, 'sub' => 'Фото и видео', 'href' => './?section=media', 'primary' => false, 'icon' => 'image'],
];
?>
<div class="admin-overview-metrics">
  <?php foreach ($metrics as $metric): ?>
    <a class="admin-overview-metric<?= $metric['primary'] ? ' admin-overview-metric--primary' : '' ?>" href="<?= escape($metric['href']) ?>">
      <span class="admin-metric-head">
        <span><?= escape($metric['label']) ?></span>
        <span class="admin-metric-icon" aria-hidden="true"><?= $metricIcons[$metric['icon']] ?? '' ?></span>
      </span>
      <strong><?= (int) $metric['value'] ?></strong>
      <span class="admin-metric-foot">
        <span><?= escape($metric['sub']) ?></span>
      </span>
    </a>
  <?php endforeach; ?>
</div>

<div class="admin-overview-charts">
  <section class="admin-overview-card admin-chart-card" aria-labelledby="requests-chart-title">
    <div class="admin-overview-card-head">
      <h2 id="requests-chart-title">Заявки за 14 дней</h2>
      <span class="admin-chart-total">Всего: <?= (int) $dailyStats['total'] ?></span>
    </div>
    <div class="admin-bar-chart" role="img" aria-label="График поступления заявок за последние 14 дней">
      <?php foreach ($dailyStats['series'] as $day): ?>
        <?php $barHeight = $dailyStats['max'] > 0 ? (int) round($day['count'] / $dailyStats['max'] * 100) : 0; ?>
        <div class="admin-bar-col" title="<?= escape($day['label'] . ': ' . $day['count']) ?>">
          <span class="admin-bar-value"><?= $day['count'] > 0 ? (int) $day['count'] : '' ?></span>
          <span class="admin-bar-track"><span class="admin-bar-fill" style="height: <?= max(3, $barHeight) ?>%"></span></span>
          <span class="admin-bar-label"><?= escape($day['short']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="admin-overview-card admin-chart-card" aria-labelledby="weight-chart-title">
    <div class="admin-overview-card-head">
      <h2 id="weight-chart-title">Вес сайта</h2>
      <span class="admin-chart-total"><?= escape(formatByteSize((int) $siteStats['total'])) ?></span>
    </div>
    <div class="admin-weight-layout">
      <div class="admin-donut">
        <svg viewBox="0 0 140 140" role="img" aria-label="Диаграмма распределения веса сайта по разделам">
          <circle class="admin-donut-track" cx="70" cy="70" r="<?= $donutRadius ?>"></circle>
          <?php foreach ($siteStats['groups'] as $group): ?>
            <?php if ($group['bytes'] <= 0 || $siteStats['total'] <= 0) { continue; } ?>
            <?php
            $segmentLength = $group['bytes'] / $siteStats['total'] * $donutCircumference;
            $gap = max(0, $donutCircumference - $segmentLength);
            $dashOffset = -$donutOffset;
            $donutOffset += $segmentLength;
            ?>
            <circle class="admin-donut-segment" cx="70" cy="70" r="<?= $donutRadius ?>" fill="none"
              stroke="<?= escape($group['color']) ?>" stroke-width="18"
              stroke-dasharray="<?= number_format($segmentLength, 2, '.', '') ?> <?= number_format($gap, 2, '.', '') ?>"
              stroke-dashoffset="<?= number_format($dashOffset, 2, '.', '') ?>" transform="rotate(-90 70 70)">
              <title><?= escape($group['label'] . ': ' . formatByteSize((int) $group['bytes']) . ' (' . $group['percent'] . '%)') ?></title>
            </circle>
          <?php endforeach; ?>
        </svg>
        <div class="admin-donut-center">
          <strong><?= escape(formatByteSize((int) $siteStats['total'])) ?></strong>
          <span>вес сайта</span>
        </div>
      </div>
      <ul class="admin-weight-legend">
        <?php foreach ($siteStats['groups'] as $group): ?>
          <?php if ($group['bytes'] <= 0) { continue; } ?>
          <li>
            <span class="admin-legend-dot" style="background: <?= escape($group['color']) ?>"></span>
            <span class="admin-legend-label"><?= escape($group['label']) ?> <small>(<?= (int) $group['files'] ?>)</small></span>
            <span class="admin-legend-value"><?= escape(formatByteSize((int) $group['bytes'])) ?> · <?= number_format((float) $group['percent'], 1, ',', ' ') ?>%</span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php if ($siteStats['largest']): ?>
      <div class="admin-largest-files">
        <h3>Самые тяжёлые файлы</h3>
        <ul>
          <?php foreach ($siteStats['largest'] as $file): ?>
            <li><code><?= escape($file['path']) ?></code><span><?= escape(formatByteSize((int) $file['bytes'])) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </section>
</div>

<div class="admin-overview-grid">
  <div class="admin-overview-main">
    <section class="admin-overview-card" aria-labelledby="attention-title">
      <div class="admin-overview-card-head">
        <h2 id="attention-title">Требуют внимания</h2>
        <a class="admin-card-link" href="./?section=requests&amp;status=new">Все новые</a>
      </div>
      <?php if (!$attention): ?>
        <p class="admin-attention-empty">Новых заявок нет — все обращения обработаны.</p>
      <?php else: ?>
        <ul class="admin-attention-list">
          <?php foreach ($attention as $item): ?>
            <?php $createdAt = new DateTimeImmutable($item['created_at']); ?>
            <li>
              <a class="admin-attention-item" href="<?= escape('./?section=requests&id=' . (int) $item['id'] . '#request-detail') ?>">
                <span class="admin-attention-main">
                  <span class="admin-attention-name"><?= escape($item['name']) ?></span>
                  <span class="admin-attention-meta">
                    <span class="admin-chip admin-chip--neutral"><?= escape($sourceLabels[$item['source']] ?? 'Заявка') ?></span>
                    <time datetime="<?= escape($createdAt->format(DATE_ATOM)) ?>"><?= escape($createdAt->format('d.m.Y, H:i')) ?></time>
                  </span>
                </span>
                <span class="admin-wait-badge" title="Ожидает ответа"><?= escape($waitLabel((int) $item['wait_seconds'])) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="admin-overview-card" aria-labelledby="sources-title">
      <div class="admin-overview-card-head">
        <h2 id="sources-title">Источники заявок</h2>
      </div>
      <div class="admin-source-list">
        <?php foreach ($sourceLabels as $sourceKey => $sourceLabel): ?>
          <?php $share = (int) round($sourceCounts[$sourceKey] / $sourceTotalForShare * 100); ?>
          <div class="admin-source-row">
            <div class="admin-source-top">
              <span><?= escape($sourceLabel) ?></span>
              <strong><?= $sourceCounts[$sourceKey] ?></strong>
            </div>
            <div class="admin-source-bar<?= $sourceKey === 'contact' ? ' admin-source-bar--alt' : '' ?>" aria-hidden="true">
              <span style="width: <?= $share ?>%"></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="admin-source-total">
        <span>Всего заявок</span>
        <strong><?= $totalRequests ?></strong>
      </div>
    </section>
  </div>

  <div class="admin-overview-side">
    <section class="admin-overview-card" aria-labelledby="quick-title">
      <div class="admin-overview-card-head">
        <h2 id="quick-title">Быстрый переход</h2>
      </div>
      <ul class="admin-quick-links">
        <li><a href="./?section=pages"><span><strong>Страницы сайта</strong><small>Главная, услуги, контакты</small></span></a></li>
        <li><a href="./?section=articles"><span><strong>Статьи</strong><small>Публикации и новости</small></span></a></li>
        <li><a href="./?section=features"><span><strong>Возможности</strong><small>Сценарии видеоаналитики</small></span></a></li>
        <li><a href="./?section=media"><span><strong>Медиатека</strong><small>Фото и видео сайта</small></span></a></li>
        <li><a href="./?section=settings"><span><strong>Настройки</strong><small>Контакты и безопасность</small></span></a></li>
      </ul>
    </section>
  </div>
</div>

<section class="admin-overview-recent" aria-labelledby="recent-title">
  <div class="admin-overview-heading">
    <h2 id="recent-title">Последние заявки</h2>
    <a href="./?section=requests">Все заявки</a>
  </div>
  <?php $items = $recent->fetchAll(PDO::FETCH_ASSOC); ?>
  <?php if (!$items): ?>
    <div class="admin-empty">Заявок пока нет. Когда клиент отправит форму или бриф, заявка появится здесь.</div>
  <?php else: ?>
    <div class="admin-overview-scroll" tabindex="0" role="region" aria-label="Таблица последних заявок">
      <table>
        <thead><tr><th scope="col">Клиент</th><th scope="col">Дата</th><th scope="col">Источник</th><th scope="col">Статус</th><th scope="col">Действие</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
          <?php
          $createdAt = new DateTimeImmutable($item['created_at']);
          $formattedDate = $createdAt->format('d.m.Y, H:i');
          $openUrl = './?section=requests&id=' . (int) $item['id'] . '#request-detail';
          $openLabel = 'Открыть заявку ' . $item['name'] . ' от ' . $formattedDate;
          ?>
          <tr>
            <td>
              <a class="admin-row-link" href="<?= escape($openUrl) ?>" aria-label="<?= escape($openLabel) ?>">
                <strong><?= escape($item['name']) ?></strong>
                <span class="admin-cell-sub"><?= escape($item['phone']) ?></span>
              </a>
            </td>
            <td class="admin-cell-date"><?= escape($formattedDate) ?></td>
            <td><?= escape($sourceShortLabels[$item['source']] ?? 'Заявка') ?></td>
            <td><span class="admin-chip admin-chip--<?= escape($item['status']) ?>"><?= escape($statuses[$item['status']]) ?></span></td>
            <td><span class="admin-row-action" aria-hidden="true">Открыть</span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
