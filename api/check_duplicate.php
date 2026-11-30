<?php
require __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');
$hash = strtolower(get('hash'));
if (!preg_match('/^[a-f0-9]{64}$/', $hash)) { http_response_code(400); echo json_encode(['error' => 'bad hash']); exit; }
$dup = find_duplicate($hash);
$out = ['duplicate' => (bool)$dup];
if ($dup && can_view_doc($dup)) { $out['ref_no'] = $dup['ref_no']; $out['title'] = $dup['title']; $out['id'] = (int)$dup['id']; }
echo json_encode($out);
