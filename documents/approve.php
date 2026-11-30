<?php
require __DIR__ . '/../includes/auth.php';
require_login();
require_post();
$id = (int)($_POST['id'] ?? 0);
$d = require_doc($id);
$act = (string)($_POST['action'] ?? '');
$note = post('note');
$back = safe_back((string)($_POST['back'] ?? ''), '/documents/view.php?id=' . $id);
$status = $d['approval_status'] ?? 'approved';

if ($act === 'approve' || $act === 'reject') {
    if (!can_approve_doc($d)) { http_response_code(403); exit('You cannot approve or reject this document.'); }
    if ($status !== 'pending') { flash('This document is not waiting for approval.', 'warning'); redirect($back); }
    if ($act === 'reject' && $note === '') { flash('Please give a reason for the rejection.', 'danger'); redirect($back); }
    $new = $act === 'approve' ? 'approved' : 'rejected';
    q('UPDATE documents SET approval_status=?, approved_by=?, approved_at=NOW(), approval_note=? WHERE id=?',
      [$new, uid(), $note !== '' ? $note : null, $id]);
    doc_approval_log($id, $new, $note);
    log_activity('doc_' . $new, 'document', $id, $d['ref_no'] . ($note !== '' ? ' - ' . $note : ''));
    flash($d['ref_no'] . ($new === 'approved' ? ' approved.' : ' rejected.'));
} elseif ($act === 'resubmit') {
    if ((int)$d['owner_id'] !== uid()) { http_response_code(403); exit('Only the owner can resubmit this document.'); }
    if ($status !== 'rejected') { flash('Only a rejected document can be resubmitted.', 'warning'); redirect($back); }
    q("UPDATE documents SET approval_status='pending', approved_by=NULL, approved_at=NULL, approval_note=NULL WHERE id=?", [$id]);
    doc_approval_log($id, 'resubmitted', $note);
    log_activity('doc_resubmit', 'document', $id, $d['ref_no']);
    flash($d['ref_no'] . ' resubmitted for approval.');
}
redirect($back);