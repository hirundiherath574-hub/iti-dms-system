<?php
require __DIR__ . '/../includes/auth.php';
require_perm('recycle.purge');   // admin only
require_post();
$d = get_doc((int)($_POST['id'] ?? 0), 1);
if (!$d) { flash('Document not found in recycle bin.', 'danger'); redirect('/recycle_bin/list.php'); }
$files = q('SELECT stored_path FROM document_versions WHERE document_id=?', [$d['id']])->fetchAll(PDO::FETCH_COLUMN);
q('DELETE FROM documents WHERE id=?', [$d['id']]);      // versions cascade; file_tracking.document_id -> NULL
foreach ($files as $f) {
    // a restored version shares nothing on disk with others, but be safe: only delete if no other row uses it
    if (!q('SELECT 1 FROM document_versions WHERE stored_path=?', [$f])->fetch()) @unlink(STORAGE_PATH . '/' . $f);
}
log_activity('purge', 'document', (int)$d['id'], $d['ref_no'] . ' - ' . $d['title'] . ' permanently deleted');
flash('Permanently deleted: ' . $d['ref_no']);
redirect('/recycle_bin/list.php');
