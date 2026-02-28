<?php

namespace Drupal\drupal_ai_dev_assistant\Commands;

use Drush\Commands\DrushCommands;
use Drupal\drupal_ai_dev_assistant\Ai\AiProviderInterface;

/**
 * A Drush commandfile.
 *
 * Provides AI-powered Drush commands to assist Drupal contributors with
 * common development tasks such as generating commit messages and update hooks.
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
   * Reads the output of `git diff --staged` and sends it to the configured
   * AI provider to produce a conventional commit message.
   *
   * @command ai:commit-msg
   * @aliases aicm
   * @usage ai:commit-msg
   *   Generates a commit message from currently staged git changes.
   */
  public function commitMsg() {
    $diff = $this->getGitDiffStaged();

    if (empty(trim($diff))) {
      $this->logger()->warning('No staged changes found. Stage your changes with `git add` first.');
      return;
    }

    $prompt = "Generate a conventional commit message for this diff:\n" . $diff;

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

  /**
   * Reads the staged git diff.
   *
   * Executes `git diff --staged` and returns the output. This method is
   * extracted to allow overriding in tests.
   *
   * @return string
   *   The output of `git diff --staged`.
   */
  protected function getGitDiffStaged(): string {
    $output = [];
    $returnCode = 0;
    exec('git diff --staged 2>&1', $output, $returnCode);

    if ($returnCode !== 0) {
      $this->logger()->error('Failed to run git diff --staged. Are you in a git repository?');
      return '';
    }

    return implode("\n", $output);
  }

}
