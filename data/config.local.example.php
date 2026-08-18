<?php
/**
 * Copy to config.local.php before cloud deploy.
 * Do not commit config.local.php to a public repo.
 */
return [
    'app' => [
        // Recommended in production, e.g. 'https://quiz.example.com'
        // Leave empty to auto-detect (supports reverse-proxy HTTPS headers).
        'base_url' => '',
        'trust_proxy' => true,
    ],
    'editor' => [
        // REQUIRED on a public server. Empty = no login (local demo only).
        'password' => 'changeme',
    ],
    'ai' => [
        // deepseek | openai | custom | local
        'provider' => 'deepseek',
        'api_key' => 'Paste your API Key here',
        'base_url' => 'https://api.deepseek.com',
        // DeepSeek: deepseek-chat
        // OpenAI: gpt-4o-mini
        'model' => 'deepseek-chat',
        'timeout' => 60,
    ],
];
