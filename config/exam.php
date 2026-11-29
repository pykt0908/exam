<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Anti-Cheating Focus Escape Auto-Submit Enforcer
    |--------------------------------------------------------------------------
    |
    | When disabled (default: false), the system does not forcibly auto-submit
    | exams or trigger disruptive alerts on mobile screen changes or refreshes.
    | Teachers can still configure the field in exam settings without notice.
    |
    */
    'enforce_focus_escapes' => env('ENFORCE_FOCUS_ESCAPES', false),
];
