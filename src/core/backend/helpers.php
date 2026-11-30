<?php
// Shared by every screen controller: HTML-escaping, relative time, and the status label/CSS map.

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES);
}

function ago(string $ts): string
{
    $d = time() - strtotime($ts);
    foreach ([['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60]] as [$n, $s]) {
        if ($d >= $s) { $v = intdiv($d, $s); return "$v $n" . ($v > 1 ? 's' : '') . ' ago'; }
    }
    return 'just now';
}

const STATUS = [
    'unresolved'  => ['status-pending',  'Pending'],
    'in_progress' => ['status-progress', 'In Progress'],
    'finished'    => ['status-done',     'Done'],
];
