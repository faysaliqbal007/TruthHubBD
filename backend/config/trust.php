<?php
return [
    'staff_mfa_required' => env('STAFF_MFA_REQUIRED', false),
    // Off by default: labelled fictional content appears on a public server only by choice.
    'allow_demo_content' => env('ALLOW_DEMO_CONTENT', false),
];
