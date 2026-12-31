<?php

return [
    'title' => 'Custom CSS',
    'help' => 'Fonts and images go in storage/app/public. Use them by name, like url(font.woff2).',
    'help_link' => 'More help on GitHub',
    'check' => [
        'not_saved' => 'Not saved yet',
        'fixed' => 'All fixed',
        'line' => 'Line :line',
        'fix' => 'Fix',
        'save' => 'Save',
        'save_anyway' => 'Save anyway',
    ],
    'saved' => 'Custom CSS saved',
    'save_failed' => 'Could not write the CSS file. Check that storage/app/public is writable.',
    'read_failed' => 'Could not read the CSS file. Check the permissions of storage/app/public.',
];
