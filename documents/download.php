<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.download');
$id = (int)get('id');
$d = require_doc($id);
$vno = get('v') !== '' ? (int)get('v') : null;
$v = get_version($id, $vno);
if (!$v) { http_response_code(404); exit('Version not found.'); }
log_activity('download', 'document', $id, $d['ref_no'] . ' v' . $v['version_no']);
serve_file($v, false);
