<?php

return [
    'title' => 'Custom CSS',
    'help' => 'If your CSS breaks a page, add :query to its address to load it without your CSS. Fonts and images go in storage/app/public, linked by name, like url(font.woff2).',
    'problems' => 'Check your CSS',
    'problem' => 'Line :line: :message',
    'save_anyway' => 'Save anyway',
    'saved' => 'Custom CSS saved',
    'save_failed' => 'Could not write the CSS file. Check that storage/app/public is writable.',
];
