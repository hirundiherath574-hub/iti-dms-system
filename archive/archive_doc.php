<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.archive');
require_post();
$d = require_doc((int)($_POST['id'] ?? 0));
$act = ($_POST['action'] ?? '') === 'unarchive' ? 'unarchive' : 'archive';
if ($act === 'archive') q("UPDATE documents SET status='archived', archived_at=NOW() WHERE id=?", [$d['id']]);
else q("UPDATE documents SET status='active', archived_at=NULL WHERE id=?", [$d['id']]);
log_activity($act, 'document', (int)$d['id'], $d['ref_no']);
flash($d['ref_no'] . ($act === 'archive' ? ' archived.' : ' moved back to active.'));
redirect('/documents/view.php?id=' . (int)$d['id']);
