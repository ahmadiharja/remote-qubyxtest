<?php

return [
    'secret' => env('CHROMA_CONNECTION_PREVIEW_SECRET', ''),
    'groups' => collect(explode(',', (string) env('CHROMA_CONNECTION_PREVIEW_GROUPS', '')))
        ->filter(fn (string $pair) => preg_match('/\A[1-9]\d*:[1-9]\d*\z/', $pair))
        ->mapWithKeys(function (string $pair) {
            [$user, $group] = explode(':', $pair);
            return [(int) $user => (int) $group];
        })->all(),
];
