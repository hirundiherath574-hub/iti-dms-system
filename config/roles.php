
<?php
// role => permissions. '*' = everything.
//   doc.all_depts : sees documents / letters of every department
//   doc.approve   : may approve or reject documents awaiting approval
const ROLE_PERMS = [
    'admin'     => ['*'],
    'manager'   => ['doc.upload', 'doc.view', 'doc.download', 'doc.manage_any', 'doc.archive', 'doc.approve', 'doc.all_depts',
                    'recycle.view', 'recycle.restore', 'archive.view', 'track.view', 'track.manage', 'report.view',
                    'letter.view', 'letter.register', 'letter.manage'],
    'dept_head' => ['doc.upload', 'doc.view', 'doc.download', 'doc.manage_any', 'doc.archive', 'doc.approve',
                    'archive.view', 'track.view',
                    'letter.view', 'letter.register', 'letter.manage'],
    'staff'     => ['doc.upload', 'doc.view', 'doc.download', 'doc.manage_own', 'archive.view', 'track.view',
                    'letter.view', 'letter.register'],
    'viewer'    => ['doc.view', 'doc.download', 'archive.view', 'track.view'],
];

function can(string $perm): bool {
    $role = $_SESSION['user']['role'] ?? null;
    if (!$role) return false;
    $p = ROLE_PERMS[$role] ?? [];
    return in_array('*', $p, true) || in_array($perm, $p, true);
}