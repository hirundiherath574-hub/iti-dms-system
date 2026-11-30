<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.view');
$id = (int)get('id');
$d = require_doc($id);
$v = get_version($id, get('v') !== '' ? (int)get('v') : null);
if (!$v || !($v['mime'] === 'application/pdf' || strpos($v['mime'], 'image/') === 0)) { http_response_code(415); exit('No preview for this type.'); }
serve_file($v, true);
