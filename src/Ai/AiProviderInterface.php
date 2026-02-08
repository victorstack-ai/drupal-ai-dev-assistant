<?php

namespace Drupal\drupal_ai_dev_assistant\Ai;

/**
 * Interface for AI providers.
 */
interface AiProviderInterface {

  /**
   * Generates text based on a prompt.
   *
   * @param string $prompt
   *   The prompt.
   *
   * @return string
   *   The generated text.
   */
  public function generate(string $prompt): string;

}
