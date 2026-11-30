<?php
require __DIR__ . '/../includes/auth.php';
require_perm('recycle.restore');
require_post();
$d = get_doc((int)($_POST['id'] ?? 0), 1);
if (!$d) { flash('Document not found in recycle bin.', 'danger'); redirect('/recycle_bin/list.php'); }
q('UPDATE documents SET is_deleted=0, deleted_at=NULL, deleted_by=NULL WHERE id=?', [$d['id']]);
log_activity('restore', 'document', (int)$d['id'], $d['ref_no'] . ' restored from recycle bin');
flash('Restored: ' . $d['ref_no']);
redirect('/recycle_bin/list.php');
