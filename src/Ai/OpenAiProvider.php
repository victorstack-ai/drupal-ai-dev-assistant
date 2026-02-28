<?php

namespace Drupal\drupal_ai_dev_assistant\Ai;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * OpenAI-based AI provider.
 *
 * This provider sends prompts to the OpenAI Chat Completions API (e.g.,
 * GPT-4o) and returns the generated text. It reads the API key and model
 * name from Drupal configuration so that credentials are never hard-coded.
 *
 * To use this provider, set the following configuration values:
 * @code
 * drush config:set drupal_ai_dev_assistant.settings api_key "sk-..."
 * drush config:set drupal_ai_dev_assistant.settings model "gpt-4o"
 * @endcode
 *
 * Then swap the service in drush.services.yml:
 * @code
 * drupal_ai_dev_assistant.ai_provider:
 *   class: \Drupal\drupal_ai_dev_assistant\Ai\OpenAiProvider
 *   arguments: ['@config.factory']
 * @endcode
 */
class OpenAiProvider implements AiProviderInterface {

  /**
   * The OpenAI API endpoint.
   */
  protected const API_URL = 'https://api.openai.com/v1/chat/completions';

  /**
   * The Drupal config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * Constructs a new OpenAiProvider.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The Drupal config factory, used to retrieve the API key and model.
   */
  public function __construct(ConfigFactoryInterface $config_factory) {
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public function generate(string $prompt): string {
    $config = $this->configFactory->get('drupal_ai_dev_assistant.settings');
    $apiKey = $config->get('api_key');
    $model = $config->get('model') ?: 'gpt-4o';

    if (empty($apiKey)) {
      throw new \RuntimeException(
        'OpenAI API key is not configured. Set it via: '
        . 'drush config:set drupal_ai_dev_assistant.settings api_key "sk-..."'
      );
    }

    $payload = [
      'model' => $model,
      'messages' => [
        [
          'role' => 'system',
          'content' => 'You are a helpful assistant for Drupal developers. '
            . 'Respond concisely and follow Drupal coding standards.',
        ],
        [
          'role' => 'user',
          'content' => $prompt,
        ],
      ],
      'temperature' => 0.4,
      'max_tokens' => 1024,
    ];

    $ch = curl_init(self::API_URL);
    curl_setopt_array($ch, [
      CURLOPT_POST => TRUE,
      CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
      ],
      CURLOPT_POSTFIELDS => json_encode($payload),
      CURLOPT_RETURNTRANSFER => TRUE,
      CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
      throw new \RuntimeException('OpenAI request failed: ' . $error);
    }

    if ($httpCode !== 200) {
      throw new \RuntimeException(
        sprintf('OpenAI API returned HTTP %d: %s', $httpCode, $response)
      );
    }

    $data = json_decode($response, TRUE);

    if (!isset($data['choices'][0]['message']['content'])) {
      throw new \RuntimeException(
        'Unexpected OpenAI response structure: ' . $response
      );
    }

    return trim($data['choices'][0]['message']['content']);
  }

}
