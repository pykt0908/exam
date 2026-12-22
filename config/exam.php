<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Anti-Cheating Focus Escape Auto-Submit Enforcer
    |--------------------------------------------------------------------------
    |
    | When enabled (default: true), leaving the exam tab/window or refreshing
    | counts toward max_focus_escapes and auto-submits once the limit is reached.
    |
    */
    'enforce_focus_escapes' => env('ENFORCE_FOCUS_ESCAPES', true),

    /*
    |--------------------------------------------------------------------------
    | Force Fullscreen Enforcement
    |--------------------------------------------------------------------------
    |
    | Disabled by default due to compatibility issues with Safari on certain
    | iPad models. Even if an exam has force_fullscreen enabled in the DB,
    | fullscreen enforcement and prompts are skipped when this is false.
    |
    */
    'enforce_force_fullscreen' => env('ENFORCE_FORCE_FULLSCREEN', false),
];
