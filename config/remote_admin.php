<?php
return [
    'enabled'=>(bool)env('REMOTE_ADMIN_ENABLED',false),
    'manifest_url'=>env('REMOTEQA_UPDATE_MANIFEST','https://remote.qubyxtest.xyz/updates/stable.json'),
    'public_key'=>base_path('config/remoteqa-update-public.pem'),
    'max_package_bytes'=>20*1024*1024,
    'public_path'=>env('REMOTEQA_PUBLIC_PATH'),
    'max_backup_bytes'=>4*1024*1024*1024,
    'chroma_status'=>env('PERFECTCHROMA_WEB_STATUS', 'coming_soon'),
];
