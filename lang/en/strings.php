<?php

return [
    'title' => 'Custom CSS',
    'help' => 'Fonts and images go in storage/app/public. Use them by name, like url(font.woff2).',
    'help_link' => 'More help on GitHub',
    'check' => [
        'issues' => '{0} No issues|{1} :count issue|[2,19] :count issues|[20,*] 20+ issues',
        'empty' => 'Mistakes in your CSS show up here.',
        'error' => 'Error',
        'warning' => 'Warning',
        'show_fixes' => 'Show fixes',
        'change_to' => 'Change to :fix',
        'not_saved' => 'Not saved yet',
        'save' => 'Save',
        'save_anyway' => 'Save anyway',
    ],
    'saved' => 'Custom CSS saved',
    'save_failed' => 'Could not write the CSS file. Check that storage/app/public is writable.',
    'read_failed' => 'Could not read the CSS file. Check the permissions of storage/app/public.',
];
