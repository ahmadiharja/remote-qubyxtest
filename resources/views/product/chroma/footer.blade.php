@include('common.partials.sync-footer', [
    'syncFooterCredentials' => $footerCredentials ?? ['serverAddress' => rtrim((string) config('app.url'), '/')],
])
