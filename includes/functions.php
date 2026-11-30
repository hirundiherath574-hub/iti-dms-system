<?php
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . $p; }
function redirect(string $path) { header('Location: ' . BASE_URL . $path); exit; }
function post(string $k, string $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
function get(string $k, string $d = ''): string { return trim((string)($_GET[$k] ?? $d)); }

/** Only allow redirects to internal paths. */
function safe_back(string $p, string $default): string {
    return (preg_match('#^/[A-Za-z0-9_./?=&-]*$#', $p) && strpos($p, '//') === false) ? $p : $default;
}

function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): string {
    $h = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $h .= '<div class="alert ' . e($t) . '">' . e($m) . '</div>';
    unset($_SESSION['flash']);
    return $h;
}

function clean_filename(string $n): string { return preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($n)); }

function format_size($b): string {
    $b = (float)$b; $u = ['B', 'KB', 'MB', 'GB']; $i = 0;
    while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; }
    return round($b, $i ? 1 : 0) . ' ' . $u[$i];
}

function generate_ref_no(): string {
    $prefix = 'ITI/' . date('Y') . '/';
    $max = q("SELECT MAX(CAST(SUBSTRING_INDEX(ref_no,'/',-1) AS UNSIGNED)) FROM documents WHERE ref_no LIKE ?", [$prefix . '%'])->fetchColumn();
    return $prefix . str_pad((string)((int)$max + 1), 5, '0', STR_PAD_LEFT);
}

/** Validate + store an uploaded file under storage/documents/YYYY/MM/<random>.ext */
function handle_upload(?array $f): array {
    $fail = fn($m) => ['ok' => false, 'error' => $m];
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $fail('Please choose a file (upload error code ' . ($f['error'] ?? '?') . '). Check php.ini upload limits if the file is large.');
    }
    if ($f['size'] > MAX_FILE_SIZE) return $fail('File too large (max ' . format_size(MAX_FILE_SIZE) . ').');
    $name = clean_filename($f['name']);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!isset(ALLOWED_TYPES[$ext])) return $fail('File type .' . $ext . ' is not allowed.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, ALLOWED_TYPES[$ext], true)) return $fail('File content (' . $mime . ') does not match its extension.');
    $rel = date('Y') . '/' . date('m');
    $dir = STORAGE_PATH . '/' . $rel;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) return $fail('Cannot create storage folder.');
    $stored = $rel . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], STORAGE_PATH . '/' . $stored)) return $fail('Could not save the file.');
    return ['ok' => true, 'name' => $name, 'path' => $stored, 'mime' => $mime, 'size' => (int)$f['size'],
            'hash' => hash_file('sha256', STORAGE_PATH . '/' . $stored)];
}

function find_duplicate(string $hash): ?array {
    return q('SELECT d.id, d.ref_no, d.title, d.owner_id, d.confidentiality, d.department_id, d.approval_status FROM document_versions v
              JOIN documents d ON d.id = v.document_id WHERE v.file_hash = ? AND d.is_deleted = 0 LIMIT 1', [$hash])->fetch() ?: null;
}

// ---- departments / scope ----------------------------------------------
function is_admin(): bool { return ($_SESSION['user']['role'] ?? '') === 'admin'; }
/** Admin and manager see every department. Others only their own department + Common. */
function sees_all_depts(): bool { return can('doc.all_depts'); }
function my_dept(): ?int { $d = $_SESSION['user']['department_id'] ?? null; return $d ? (int)$d : null; }
function all_departments(): array { return q('SELECT id, name FROM departments ORDER BY name')->fetchAll(); }

/** Departments the current user may assign a document to (Common = no department is always allowed). */
function allowed_departments(): array {
    if (sees_all_depts()) return q('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll();
    $d = my_dept();
    return $d ? q('SELECT id, name FROM departments WHERE id = ? AND is_active = 1', [$d])->fetchAll() : [];
}
/** Returns [ok, departmentIdOrNull]. '' means Common. $keep = the document's current department (always accepted). */
function resolve_department(string $v, ?int $keep = null): array {
    if ($v === '') return [true, null];
    $id = (int)$v;
    if ($keep !== null && $id === $keep) return [true, $id];
    foreach (allowed_departments() as $d) if ((int)$d['id'] === $id) return [true, $id];
    return [false, null];
}
/** Is this document inside the current user's department scope? */
function in_scope(array $d): bool {
    if (sees_all_depts()) return true;
    $dd = $d['department_id'] ?? null;
    return $dd === null || (int)$d['owner_id'] === uid() || (int)$dd === my_dept();
}

// ---- document access --------------------------------------------------
function visibility_sql(string $a = 'd'): array {
    $parts = []; $p = [];
    if (!sees_all_depts()) {
        $dept = my_dept();
        $parts[] = "($a.department_id IS NULL OR $a.owner_id = ?" . ($dept ? " OR $a.department_id = ?" : '') . ')';
        $p[] = uid();
        if ($dept) $p[] = $dept;
    }
    if (!can('doc.manage_any')) {
        $parts[] = "($a.confidentiality <> 'confidential' OR $a.owner_id = ?)";
        $p[] = uid();
    }
    if (!can('doc.approve')) {
        // documents not yet approved are visible only to their owner and to approvers
        $parts[] = "($a.approval_status = 'approved' OR $a.owner_id = ?)";
        $p[] = uid();
    }
    return $parts ? [implode(' AND ', $parts), $p] : ['1=1', []];
}
function can_view_doc(array $d): bool {
    if (!can('doc.view') || !in_scope($d)) return false;
    if (!can('doc.manage_any') && $d['confidentiality'] === 'confidential' && (int)$d['owner_id'] !== uid()) return false;
    $ap = $d['approval_status'] ?? 'approved';
    if ($ap !== 'approved' && !can('doc.approve') && (int)$d['owner_id'] !== uid()) return false;
    return true;
}
function can_manage_doc(array $d): bool {
    return (can('doc.manage_any') && in_scope($d)) || (can('doc.manage_own') && (int)$d['owner_id'] === uid());
}
/** May the current user approve / reject this document? (not their own, unless admin) */
function can_approve_doc(array $d): bool {
    return can('doc.approve') && in_scope($d) && ((int)$d['owner_id'] !== uid() || is_admin());
}
function approval_badge(?string $s): string {
    if ($s === 'pending')  return '<span class="badge blue">pending approval</span>';
    if ($s === 'rejected') return '<span class="badge red">rejected</span>';
    return '<span class="badge green">approved</span>';
}
function doc_approval_log(int $docId, string $action, string $note = ''): void {
    q('INSERT INTO document_approvals(document_id,user_id,action,note) VALUES(?,?,?,?)', [$docId, uid() ?: null, $action, $note !== '' ? $note : null]);
}

function get_doc(int $id, int $deleted = 0): ?array {
    return q('SELECT d.*, c.name AS category, dp.name AS department, u.full_name AS owner, ap.full_name AS approver FROM documents d
              LEFT JOIN categories c ON c.id = d.category_id
              LEFT JOIN departments dp ON dp.id = d.department_id
              LEFT JOIN users ap ON ap.id = d.approved_by
              JOIN users u ON u.id = d.owner_id
              WHERE d.id = ? AND d.is_deleted = ?', [$id, $deleted])->fetch() ?: null;
}
function require_doc(int $id): array {
    $d = get_doc($id);
    if (!$d || !can_view_doc($d)) { http_response_code(404); exit('Document not found.'); }
    return $d;
}
function get_version(int $docId, ?int $vno = null): ?array {
    if ($vno) return q('SELECT * FROM document_versions WHERE document_id=? AND version_no=?', [$docId, $vno])->fetch() ?: null;
    return q('SELECT v.* FROM document_versions v JOIN documents d ON d.id=v.document_id
              WHERE d.id=? AND v.version_no=d.current_version', [$docId])->fetch() ?: null;
}
function add_version(int $docId, int $no, array $up, string $note): void {
    q('INSERT INTO document_versions(document_id,version_no,original_name,stored_path,mime,size,file_hash,uploaded_by,note)
       VALUES(?,?,?,?,?,?,?,?,?)', [$docId, $no, $up['name'], $up['path'], $up['mime'], $up['size'], $up['hash'], uid(), $note]);
    q('UPDATE documents SET current_version=? WHERE id=?', [$no, $docId]);
}

function serve_file(array $v, bool $inline): void {
    $path = STORAGE_PATH . '/' . $v['stored_path'];
    if (!is_file($path)) { http_response_code(404); exit('File is missing on disk.'); }
    session_write_close();
    while (ob_get_level()) ob_end_clean();
    $n = rawurlencode($v['original_name']);
    header('Content-Type: ' . $v['mime']);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename=\"$n\"; filename*=UTF-8''$n");
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

// ---- search / listing -------------------------------------------------
function doc_search(array $f, int $page = 1, int $per = PAGE_SIZE): array {
    [$vis, $p] = visibility_sql('d');
    $w = ['d.is_deleted = 0', $vis];
    if (($f['q'] ?? '') !== '') {
        $w[] = '(d.title LIKE ? OR d.ref_no LIKE ? OR d.description LIKE ? OR EXISTS
                (SELECT 1 FROM document_versions v WHERE v.document_id = d.id AND v.original_name LIKE ?))';
        $l = '%' . $f['q'] . '%';
        array_push($p, $l, $l, $l, $l);
    }
    if (!empty($f['category'])) { $w[] = 'd.category_id = ?'; $p[] = (int)$f['category']; }
    if (($f['department'] ?? '') === 'none') { $w[] = 'd.department_id IS NULL'; }
    elseif (!empty($f['department'])) { $w[] = 'd.department_id = ?'; $p[] = (int)$f['department']; }
    if (in_array($f['status'] ?? '', ['active', 'archived'], true)) { $w[] = 'd.status = ?'; $p[] = $f['status']; }
    if (in_array($f['conf'] ?? '', ['public', 'internal', 'confidential'], true)) { $w[] = 'd.confidentiality = ?'; $p[] = $f['conf']; }
    if (!empty($f['owner'])) { $w[] = 'd.owner_id = ?'; $p[] = (int)$f['owner']; }
    if (!empty($f['year'])) { $w[] = 'YEAR(d.doc_date) = ?'; $p[] = (int)$f['year']; }
    if (!empty($f['from'])) { $w[] = 'd.doc_date >= ?'; $p[] = $f['from']; }
    if (!empty($f['to'])) { $w[] = 'd.doc_date <= ?'; $p[] = $f['to']; }
    $where = implode(' AND ', $w);
    $total = (int)q("SELECT COUNT(*) FROM documents d WHERE $where", $p)->fetchColumn();
    $off = max(0, ($page - 1) * $per);
    $rows = q("SELECT d.*, c.name AS category, dp.name AS department, u.full_name AS owner FROM documents d
               LEFT JOIN categories c ON c.id = d.category_id
               LEFT JOIN departments dp ON dp.id = d.department_id
               JOIN users u ON u.id = d.owner_id
               WHERE $where ORDER BY d.created_at DESC, d.id DESC LIMIT " . (int)$per . " OFFSET $off", $p)->fetchAll();
    return [$rows, $total];
}

function render_doc_table(array $rows): string {
    if (!$rows) return '<p class="muted">No documents found.</p>';
    $h = '<div class="tbl-wrap"><table class="tbl"><tr><th>Ref No</th><th>Title</th><th>Category</th><th>Dept</th><th>Date</th><th>Owner</th><th>Ver</th><th>Status</th></tr>';
    foreach ($rows as $r) {
        $dp = $r['department'] ?? null;
        $ap = $r['approval_status'] ?? 'approved';
        $h .= '<tr><td>' . e($r['ref_no']) . '</td><td><a href="' . url('/documents/view.php?id=' . $r['id']) . '">' . e($r['title']) . '</a>'
            . ($r['confidentiality'] === 'confidential' ? ' <span class="badge red">confidential</span>' : '')
            . ($ap !== 'approved' ? ' ' . approval_badge($ap) : '') . '</td><td>'
            . e($r['category']) . '</td><td>' . e($dp ?: 'Common') . '</td><td>' . e($r['doc_date']) . '</td><td>' . e($r['owner']) . '</td><td>v' . (int)$r['current_version']
            . '</td><td><span class="badge ' . ($r['status'] === 'archived' ? 'grey' : 'green') . '">' . e($r['status']) . '</span></td></tr>';
    }
    return $h . '</table></div>';
}

function pager(int $total, int $page, int $per = PAGE_SIZE): string {
    $pages = (int)ceil($total / $per);
    if ($pages <= 1) return '';
    $h = '<div class="pager">';
    for ($i = 1; $i <= $pages; $i++) {
        $qs = http_build_query(array_merge($_GET, ['page' => $i]));
        $h .= '<a class="' . ($i === $page ? 'active' : '') . '" href="?' . e($qs) . '">' . $i . '</a>';
    }
    return $h . '</div>';
}

function options(array $rows, $selected, string $val = 'id', string $label = 'name'): string {
    $h = '';
    foreach ($rows as $r) $h .= '<option value="' . e($r[$val]) . '"' . ((string)$r[$val] === (string)$selected ? ' selected' : '') . '>' . e($r[$label]) . '</option>';
    return $h;
}
function all_categories(): array { return q('SELECT * FROM categories ORDER BY name')->fetchAll(); }
function active_users(): array { return q('SELECT id, full_name AS name FROM users WHERE is_active=1 ORDER BY full_name')->fetchAll(); }

/** Campus photos: assets/img/campus*.(jpg|jpeg|png|webp) */
function campus_photos(): array {
    $out = [];
    foreach (glob(ROOT_PATH . '/assets/img/campus*.*') ?: [] as $f) {
        if (preg_match('/\.(jpe?g|png|webp)$/i', $f)) $out[] = url('/assets/img/' . basename($f));
    }
    sort($out);
    return $out;
}