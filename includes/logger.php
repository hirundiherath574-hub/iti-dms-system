<?php
function log_activity(string $action, string $entity = '', ?int $entityId = null, string $details = ''): void {
    try {
        q('INSERT INTO activity_log(user_id,username,action,entity,entity_id,details,ip) VALUES(?,?,?,?,?,?,?)', [
            uid() ?: null, $_SESSION['user']['username'] ?? null, $action, $entity, $entityId, $details,
            $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
    } catch (Throwable $e) { /* never break the page because of logging */ }
}
