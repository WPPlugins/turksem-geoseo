<?php
// ÜRETİLMİŞ DOSYA — ELLE DÜZENLEME.
// Kaynak: src/lib/robots/bot-dogrulama.ts
// Üretici: wp-plugin/generate.mts (npm run wp:gen)
defined( 'ABSPATH' ) || exit;

// phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- host name suffixes compared against reverse DNS results; nothing is loaded from them.
return array(
  'kurallar' => array(
    'gptbot' => array(
      'listeler' => array(
        'openai-gptbot',
        'openai-searchbot',
        'openai-user',
        'openai-adsbot',
      ),
    ),
    'oai-searchbot' => array(
      'listeler' => array(
        'openai-gptbot',
        'openai-searchbot',
        'openai-user',
        'openai-adsbot',
      ),
    ),
    'chatgpt-user' => array(
      'listeler' => array(
        'openai-gptbot',
        'openai-searchbot',
        'openai-user',
        'openai-adsbot',
      ),
    ),
    'oai-adsbot' => array(
      'listeler' => array(
        'openai-gptbot',
        'openai-searchbot',
        'openai-user',
        'openai-adsbot',
      ),
    ),
    'claudebot' => array(
      'listeler' => array(
        'anthropic',
      ),
    ),
    'claude-searchbot' => array(
      'listeler' => array(
        'anthropic',
      ),
    ),
    'claude-user' => array(
      'listeler' => array(
        'anthropic',
      ),
    ),
    'perplexitybot' => array(
      'listeler' => array(
        'perplexity-bot',
        'perplexity-user',
      ),
    ),
    'perplexity-user' => array(
      'listeler' => array(
        'perplexity-bot',
        'perplexity-user',
      ),
    ),
    'googlebot' => array(
      'ters' => array(
        '.googlebot.com',
      ),
      'tersKesin' => true,
      'listeler' => array(
        'google-common',
      ),
    ),
    'googlebot-image' => array(
      'ters' => array(
        '.googlebot.com',
      ),
      'tersKesin' => true,
      'listeler' => array(
        'google-common',
      ),
    ),
    'googlebot-video' => array(
      'ters' => array(
        '.googlebot.com',
      ),
      'tersKesin' => true,
      'listeler' => array(
        'google-common',
      ),
    ),
    'googleother' => array(
      'ters' => array(
        '.googlebot.com',
      ),
      'tersKesin' => true,
      'listeler' => array(
        'google-common',
      ),
    ),
    'google-cloudvertexbot' => array(
      'ters' => array(
        '.googlebot.com',
      ),
      'tersKesin' => true,
      'listeler' => array(
        'google-common',
      ),
    ),
    'google-gemininotebook' => array(
      'ters' => array(
        '.gae.googleusercontent.com',
        '.google.com',
      ),
      'listeler' => array(
        'google-fetchers',
        'google-fetchers-own',
      ),
    ),
    'google-agent' => array(
      'ters' => array(
        '.google.com',
      ),
      'listeler' => array(
        'google-agents',
      ),
    ),
    'bingbot' => array(
      'ters' => array(
        '.search.msn.com',
      ),
      'tersKesin' => true,
    ),
    'applebot' => array(
      'ters' => array(
        '.applebot.apple.com',
      ),
      'tersKesin' => true,
      'listeler' => array(
        'apple',
      ),
    ),
    'amazonbot' => array(
      'listeler' => array(
        'amazon-bot',
        'amazon-searchbot',
        'amazon-user',
      ),
    ),
    'amzn-searchbot' => array(
      'listeler' => array(
        'amazon-bot',
        'amazon-searchbot',
        'amazon-user',
      ),
    ),
    'amzn-user' => array(
      'listeler' => array(
        'amazon-bot',
        'amazon-searchbot',
        'amazon-user',
      ),
    ),
    'ccbot' => array(
      'ters' => array(
        '.crawl.commoncrawl.org',
      ),
      'tersKesin' => true,
      'tersV6' => false,
      'listeler' => array(
        'commoncrawl',
      ),
    ),
    'youbot' => array(
      'ters' => array(
        '.search.you.com',
      ),
      'tersKesin' => true,
    ),
    'yandexbot' => array(
      'ters' => array(
        '.yandex.ru',
        '.yandex.net',
        '.yandex.com',
      ),
      'tersKesin' => true,
    ),
    'duckduckbot' => array(
      'listeler' => array(
        'duckduckgo-bot',
        'duckduckgo-assist',
      ),
    ),
    'duckassistbot' => array(
      'listeler' => array(
        'duckduckgo-bot',
        'duckduckgo-assist',
      ),
    ),
    'mistralai-user' => array(
      'listeler' => array(
        'mistral-user',
        'mistral-index',
      ),
    ),
    'mistralai-index' => array(
      'listeler' => array(
        'mistral-user',
        'mistral-index',
      ),
    ),
  ),
  'tazele' => array(
    'openai-gptbot' => 'https://openai.com/gptbot.json',
    'openai-searchbot' => 'https://openai.com/searchbot.json',
    'openai-user' => 'https://openai.com/chatgpt-user.json',
    'openai-adsbot' => 'https://openai.com/adsbot.json',
    'anthropic' => 'https://claude.com/crawling/bots.json',
    'perplexity-bot' => 'https://www.perplexity.ai/perplexitybot.json',
    'perplexity-user' => 'https://www.perplexity.ai/perplexity-user.json',
    'amazon-bot' => 'https://amzndevresources.com/amazonbot/amazonbot-ip-addresses.json',
    'amazon-searchbot' => 'https://amzndevresources.com/amazonbot/searchbot-ip-addresses.json',
    'amazon-user' => 'https://amzndevresources.com/amazonbot/amznuser-ip-addresses.json',
    'duckduckgo-bot' => 'https://duckduckgo.com/duckduckbot.json',
    'duckduckgo-assist' => 'https://duckduckgo.com/duckassistbot.json',
    'mistral-user' => 'https://mistral.ai/mistralai-user-ips.json',
    'mistral-index' => 'https://mistral.ai/mistralai-index-ips.json',
  ),
);
