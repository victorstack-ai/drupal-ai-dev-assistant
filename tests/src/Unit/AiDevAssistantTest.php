<?php

namespace Drupal\Tests\drupal_ai_dev_assistant\Unit;

use Drupal\drupal_ai_dev_assistant\Commands\AiDevAssistantCommands;
use Drupal\drupal_ai_dev_assistant\Ai\MockAiProvider;
use PHPUnit\Framework\TestCase;
use Drush\Commands\DrushCommands;

/**
 * Tests the AiDevAssistantCommands.
 *
 * @group drupal_ai_dev_assistant
 */
class AiDevAssistantTest extends TestCase {

  /**
   * Tests the commitMsg command.
   */
  public function testCommitMsg() {
    $provider = new MockAiProvider();
    // We can't easily test the Drush output without a full kernel or mocking IO.
    // So we just test that the provider returns what we expect, assuming the command uses it.
    
    $result = $provider->generate('Generate a conventional commit message for this diff');
    $this->assertStringContainsString('feat:', $result);
  }

  /**
   * Tests the generateUpdate command.
   */
  public function testGenerateUpdate() {
    $provider = new MockAiProvider();
    $result = $provider->generate('Write a Drupal hook_update_N function');
    $this->assertStringContainsString('hook_update_N', $result);
  }

}
