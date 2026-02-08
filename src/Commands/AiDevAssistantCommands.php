<?php

namespace Drupal\drupal_ai_dev_assistant\Commands;

use Drush\Commands\DrushCommands;
use Drupal\drupal_ai_dev_assistant\Ai\AiProviderInterface;

/**
 * A Drush commandfile.
 */
class AiDevAssistantCommands extends DrushCommands {

  /**
   * The AI provider.
   *
   * @var \Drupal\drupal_ai_dev_assistant\Ai\AiProviderInterface
   */
  protected $aiProvider;

  /**
   * Constructs a new AiDevAssistantCommands object.
   *
   * @param \Drupal\drupal_ai_dev_assistant\Ai\AiProviderInterface $ai_provider
   *   The AI provider.
   */
  public function __construct(AiProviderInterface $ai_provider) {
    parent::__construct();
    $this->aiProvider = $ai_provider;
  }

  /**
   * Generates a commit message based on staged changes.
   *
   * @command ai:commit-msg
   * @aliases aicm
   * @usage ai:commit-msg
   *   Generates a commit message.
   */
  public function commitMsg() {
    // In a real scenario, we would run `git diff --staged` here.
    // For POC, we simulate the input.
    $diff_stub = "diff --git a/foo b/foo...";
    $prompt = "Generate a conventional commit message for this diff:
" . $diff_stub;
    
    $message = $this->aiProvider->generate($prompt);
    $this->output()->writeln($message);
  }

  /**
   * Generates a hook_update_N function.
   *
   * @param string $description
   *   Description of the update.
   *
   * @command ai:generate:update
   * @aliases aigu
   * @usage ai:generate:update "Install my_module"
   *   Generates an update hook.
   */
  public function generateUpdate($description) {
    $prompt = "Write a Drupal hook_update_N function that does: " . $description;
    $code = $this->aiProvider->generate($prompt);
    $this->output()->writeln($code);
  }

}
