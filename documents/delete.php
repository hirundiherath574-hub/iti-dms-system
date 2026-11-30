<?php
require __DIR__ . '/../includes/auth.php';
require_login();
require_post();
$d = get_doc((int)($_POST['id'] ?? 0));
if (!$d || !can_manage_doc($d)) { http_response_code(403); exit('Forbidden.'); }
q('UPDATE documents SET is_deleted=1, deleted_at=NOW(), deleted_by=? WHERE id=?', [uid(), $d['id']]);
log_activity('delete', 'document', (int)$d['id'], $d['ref_no'] . ' moved to recycle bin');
flash('Moved to recycle bin: ' . $d['ref_no']);
redirect(safe_back((string)($_POST['back'] ?? ''), '/documents/list.php'));
