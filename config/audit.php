<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Audit Log Retention
    |--------------------------------------------------------------------------
    |
    | Audit logs contain actor names, IPs and change snapshots. Keep them for
    | the period required by your school's policy; the audit:prune command is
    | scheduled daily and can also be run manually with --days=... .
    |
    */
    'retention_days' => max(1, (int) env('AUDIT_LOG_RETENTION_DAYS', 365)),

];
