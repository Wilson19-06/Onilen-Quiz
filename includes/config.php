<?php
declare(strict_types=1);

/**
 * App config. Prefer data/config.local.php; environment variables can override.
 */
function app_config(): array
{
    static $cfg = null;
    if (is_array($cfg)) {
        return $cfg;
    }

    $defaults = [
        'app' => [
            // Force public URL for QR codes (recommended in production), e.g. https://quiz.example.com
            // Leave empty to auto-detect (supports X-Forwarded-Proto/Host behind a proxy).
            'base_url' => '',
            'trust_proxy' => true,
        ],
        'editor' => [
            // Empty = no login (fine for local). Set a password before public deploy.
            'password' => '',
        ],
        'ai' => [
            // deepseek | openai | custom | local
            'provider' => 'deepseek',
            'api_key' => '',
            'base_url' => 'https://api.deepseek.com',
            'model' => 'deepseek-chat',
            'timeout' => 60,
        ],
    ];

    $localFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'config.local.php';
    $local = [];
    if (is_file($localFile)) {
        $loaded = require $localFile;
        if (is_array($loaded)) {
            $local = $loaded;
        }
    }

    $cfg = array_replace_recursive($defaults, $local);

    $envKey = getenv('AI_API_KEY') ?: getenv('DEEPSEEK_API_KEY') ?: getenv('OPENAI_API_KEY') ?: '';
    if (is_string($envKey) && $envKey !== '') {
        $cfg['ai']['api_key'] = $envKey;
    }
    $envBase = getenv('AI_BASE_URL') ?: getenv('OPENAI_BASE_URL') ?: '';
    if (is_string($envBase) && $envBase !== '') {
        $cfg['ai']['base_url'] = rtrim($envBase, '/');
    }
    $envModel = getenv('AI_MODEL') ?: '';
    if (is_string($envModel) && $envModel !== '') {
        $cfg['ai']['model'] = $envModel;
    }
    $envProvider = getenv('AI_PROVIDER') ?: '';
    if (is_string($envProvider) && $envProvider !== '') {
        $cfg['ai']['provider'] = $envProvider;
    }

    $appUrl = getenv('APP_BASE_URL') ?: '';
    if (is_string($appUrl) && $appUrl !== '') {
        $cfg['app']['base_url'] = rtrim($appUrl, '/');
    }

    $editorPass = getenv('EDITOR_PASSWORD') ?: '';
    if (is_string($editorPass) && $editorPass !== '') {
        $cfg['editor']['password'] = $editorPass;
    }

    if (($cfg['ai']['provider'] ?? '') === 'openai' && ($local['ai']['base_url'] ?? '') === '') {
        if (!getenv('AI_BASE_URL') && !getenv('OPENAI_BASE_URL')) {
            $cfg['ai']['base_url'] = 'https://api.openai.com';
            if (($cfg['ai']['model'] ?? '') === 'deepseek-chat' && !getenv('AI_MODEL')) {
                $cfg['ai']['model'] = 'gpt-4o-mini';
            }
        }
    }

    return $cfg;
}

function ai_status(): array
{
    $ai = app_config()['ai'];
    $rawKey = trim((string) ($ai['api_key'] ?? ''));
    $hasKey = $rawKey !== ''
        && !str_contains($rawKey, 'Paste your API Key here');
    $provider = (string) ($ai['provider'] ?? 'local');
    return [
        'configured' => $hasKey && $provider !== 'local',
        'provider' => $provider,
        'model' => (string) ($ai['model'] ?? ''),
        'base_url' => (string) ($ai['base_url'] ?? ''),
        'has_api_key' => $hasKey,
    ];
}

function editor_password(): string
{
    return trim((string) (app_config()['editor']['password'] ?? ''));
}

function editor_auth_required(): bool
{
    return editor_password() !== '';
}
