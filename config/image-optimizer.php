<?php

return [
    // used when you call ->optimize() with no arguments
    // 'webp', 'jpg', 'png' or 'keep' (keep = same format as the upload)
    'format' => 'webp',

    // 1-100, higher = better quality, bigger file
    'quality' => 80,

    // images wider than this are scaled down (never scaled up)
    'max_width' => 2000,

    // types that are never touched
    'skip_mimes' => ['image/svg+xml', 'image/gif'],
];
