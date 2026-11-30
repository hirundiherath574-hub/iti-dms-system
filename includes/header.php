<?php
$u = current_user();
$deptName = ($u && !empty($u['department_id']))
    ? (string)q('SELECT name FROM departments WHERE id=?', [(int)$u['department_id']])->fetchColumn() : '';
$logo = url('/assets/img/logo.png') . '?v=' . @filemtime(ROOT_PATH . '/assets/img/logo.png');

if (!function_exists('nav_on')) {
    function nav_on(string ...$parts): string {
        foreach ($parts as $p) if (strpos($_SERVER['SCRIPT_NAME'], $p) !== false) return ' class="on"';
        return '';
    }
}
if (!function_exists('nav_icon')) {
    function nav_icon(string $n): string {
        $p = [
            'grid'     => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
            'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
            'search'   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
            'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
            'check'    => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            'mail'     => '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><polyline points="22,6 12,13 2,6"/>',
            'archive'  => '<polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/>',
            'folder'   => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
            'trash'    => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
            'chart'    => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
            'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
            'tag'      => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
            'clipboard'=> '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
            'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
        ];
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ($p[$n] ?? '') . '</svg>';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ?? 'Home') . ' | ' . APP_NAME) ?></title>
<link rel="icon" href="<?= e($logo) ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= @filemtime(ROOT_PATH . '/assets/css/style.css') ?>">
</head>
<body data-base="<?= e(BASE_URL) ?>">
<?php if ($u):
    $hasLetters = can('letter.view') && is_file(ROOT_PATH . '/letters/list.php');
    $isAdm = can('admin.users');
    $pending = 0;
    if (can('doc.approve')) {
        try {
            [$pv, $pp] = visibility_sql('d');
            $pending = (int)q("SELECT COUNT(*) FROM documents d WHERE d.is_deleted = 0 AND d.approval_status = 'pending' AND d.owner_id <> ? AND $pv", array_merge([uid()], $pp))->fetchColumn();
        } catch (Throwable $e) { $pending = 0; }
    }
    // [label, url, icon, visible, active-path parts, badge count]
    $menu = [
        ['', [
            ['Dashboard', '/dashboard.php', 'grid', true, ['/dashboard.php'], 0],
        ]],
        ['Documents', [
            ['Documents', '/documents/list.php', 'file', can('doc.view'), ['/documents/list.php', '/documents/view.php', '/documents/edit.php', '/documents/new_version.php'], 0],
            ['Search', '/documents/search.php', 'search', can('doc.view'), ['/documents/search.php'], 0],
            ['Upload', '/documents/upload.php', 'upload', can('doc.upload'), ['/documents/upload.php'], 0],
            ['Approvals', '/documents/approvals.php', 'check', can('doc.approve'), ['/documents/approvals.php'], $pending],
            ['Archive', '/archive/list.php', 'archive', can('archive.view'), ['/archive/'], 0],
            ['Recycle bin', '/recycle_bin/list.php', 'trash', can('recycle.view'), ['/recycle_bin/'], 0],
        ]],
        ['Correspondence', [
            ['Letters', '/letters/list.php', 'mail', $hasLetters, ['/letters/'], 0],
            ['Paper files', '/file_tracking/list.php', 'folder', can('track.view'), ['/file_tracking/'], 0],
        ]],
        ['Reports', [
            ['Reports', '/admin/reports.php', 'chart', can('report.view'), ['/admin/reports.php'], 0],
        ]],
        ['Admin', [
            ['Users', '/admin/users.php', 'users', $isAdm, ['/admin/users.php', '/admin/transfer_ownership.php'], 0],
            ['Departments', '/admin/departments.php', 'building', $isAdm && is_file(ROOT_PATH . '/admin/departments.php'), ['/admin/departments.php'], 0],
            ['Categories', '/admin/categories.php', 'tag', $isAdm, ['/admin/categories.php'], 0],
            ['Activity log', '/admin/logs.php', 'clipboard', $isAdm, ['/admin/logs.php'], 0],
            ['Backup', '/admin/backup.php', 'database', $isAdm, ['/admin/backup.php'], 0],
        ]],
    ];
?>
<div class="app">
  <aside class="sidebar">
    <a class="side-brand" href="<?= url('/dashboard.php') ?>">
      <img src="<?= e($logo) ?>" alt="ITI">
      <span><b>ITI Document System Galgamuwa</b><small>Irrigation Training Institute &ndash; Galgamuwa</small></span>
    </a>
    <nav>
    <?php foreach ($menu as [$sec, $items]):
        $show = array_filter($items, fn($i) => $i[3]);
        if (!$show) continue; ?>
      <?php if ($sec !== ''): ?><div class="side-sec"><?= e($sec) ?></div><?php endif; ?>
      <?php foreach ($show as [$label, $href, $icon, , $parts, $cnt]): ?>
        <a<?= nav_on(...$parts) ?> href="<?= url($href) ?>"><?= nav_icon($icon) ?><span><?= e($label) ?></span><?= $cnt > 0 ? '<em class="count">' . (int)$cnt . '</em>' : '' ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    </nav>
  </aside>
  <div class="main">
    <div class="topline">
      <div class="crumb"><?= e($pageTitle ?? '') ?></div>
      <form method="post" action="<?= url('/auth/logout.php') ?>" class="userbox">
        <?= csrf_field() ?>
        <span class="who"><?= e($u['full_name']) ?> <span class="role">(<?= e(str_replace('_', ' ', $u['role'])) ?><?= $deptName !== '' ? ' &middot; ' . e($deptName) : '' ?>)</span></span>
        <a class="btn small" href="<?= url('/auth/change_password.php') ?>">My password</a>
        <button class="btn small">Logout</button>
      </form>
    </div>
    <main class="container">
<?php else: ?>
<main class="container">
<?php endif; ?>
<?= flashes() ?>