<?php

return [
    'title' => 'Custom CSS',
    'help' => 'If your CSS breaks a page, add :query to its address to load it without your CSS. Fonts and images go in storage/app/public, linked by name, like url(font.woff2).',
    'unclosed' => 'Line :line: :token is never closed.',
    'unexpected' => 'Line :line: :token has nothing to close.',
    'saved' => 'Custom CSS saved',
    'save_failed' => 'Could not write the CSS file. Check that storage/app/public is writable.',
];
