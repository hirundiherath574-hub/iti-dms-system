<?php
require __DIR__ . '/../includes/auth.php';
require_login();
require_post();
$id = (int)($_POST['id'] ?? 0);
$d = require_doc($id);
if (!can_manage_doc($d)) { http_response_code(403); exit('Forbidden.'); }
$old = get_version($id, (int)($_POST['version_no'] ?? 0));
if (!$old) { http_response_code(404); exit('Version not found.'); }
$src = STORAGE_PATH . '/' . $old['stored_path'];
if (!is_file($src)) { flash('Stored file for that version is missing.', 'danger'); redirect('/documents/view.php?id=' . $id); }
$rel = date('Y') . '/' . date('m');
if (!is_dir(STORAGE_PATH . '/' . $rel)) mkdir(STORAGE_PATH . '/' . $rel, 0755, true);
$stored = $rel . '/' . bin2hex(random_bytes(16)) . '.' . pathinfo($old['stored_path'], PATHINFO_EXTENSION);
if (!copy($src, STORAGE_PATH . '/' . $stored)) { flash('Could not copy the file.', 'danger'); redirect('/documents/view.php?id=' . $id); }
$next = (int)q('SELECT MAX(version_no) FROM document_versions WHERE document_id=?', [$id])->fetchColumn() + 1;
add_version($id, $next, ['name' => $old['original_name'], 'path' => $stored, 'mime' => $old['mime'], 'size' => $old['size'], 'hash' => $old['file_hash']],
            'Restored from v' . $old['version_no']);
q('UPDATE documents SET updated_at=NOW() WHERE id=?', [$id]);
log_activity('restore_version', 'document', $id, $d['ref_no'] . ' v' . $old['version_no'] . ' -> v' . $next);
flash('Version ' . $old['version_no'] . ' restored as v' . $next . '.');
redirect('/documents/view.php?id=' . $id);
