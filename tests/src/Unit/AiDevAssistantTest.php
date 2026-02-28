<?php

namespace Drupal\Tests\drupal_ai_dev_assistant\Unit;

use Drupal\drupal_ai_dev_assistant\Ai\MockAiProvider;
use Drupal\drupal_ai_dev_assistant\Commands\AiDevAssistantCommands;
use Drush\Log\DrushLoggerManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Tests for AiDevAssistantCommands and MockAiProvider.
 */
#[\PHPUnit\Framework\Attributes\Group('drupal_ai_dev_assistant')]
class AiDevAssistantTest extends TestCase {

  /**
   * Tests that MockAiProvider returns a conventional commit message.
   */
  public function testMockProviderReturnsCommitMessage(): void {
    $provider = new MockAiProvider();
    $prompt = 'Generate a conventional commit message '
      . 'for this diff';
    $result = $provider->generate($prompt);

    $this->assertStringContainsString('feat:', $result);
    $this->assertStringContainsString(
      'commit message',
      strtolower($result)
    );
  }

  /**
   * Tests that MockAiProvider returns a hook_update_N skeleton.
   */
  public function testMockProviderReturnsUpdateHook(): void {
    $provider = new MockAiProvider();
    $prompt = 'Write a Drupal hook_update_N function '
      . 'that does: Install my_module';
    $result = $provider->generate($prompt);

    $this->assertStringContainsString(
      'hook_update_N',
      $result
    );
    $this->assertStringContainsString('function', $result);
    $this->assertStringContainsString('update_10001', $result);
  }

  /**
   * Tests the generic fallback response of MockAiProvider.
   */
  public function testMockProviderFallbackResponse(): void {
    $provider = new MockAiProvider();
    $prompt = 'Something completely unrelated '
      . 'to commit or update';
    $result = $provider->generate($prompt);

    $this->assertStringStartsWith('AI Response to:', $result);
    $this->assertStringContainsString('...', $result);
  }

  /**
   * Tests commitMsg command outputs the provider response when diff exists.
   *
   * Uses a test subclass that overrides getGitDiffStaged() so we do not
   * depend on an actual git repository during unit tests.
   */
  public function testCommitMsgCommandWithStagedDiff(): void {
    $provider = new MockAiProvider();
    $diff = "diff --git a/src/Foo.php b/src/Foo.php\n"
      . "+new line";
    $command = new TestableAiDevAssistantCommands(
      $provider,
      $diff
    );

    $output = new BufferedOutput();
    $command->setOutput($output);
    $command->commitMsg();

    $result = $output->fetch();
    $this->assertStringContainsString('feat:', $result);
  }

  /**
   * Tests commitMsg command handles empty diff gracefully.
   *
   * When no changes are staged the command should not call the AI provider
   * and should produce no commit-message output.
   */
  public function testCommitMsgCommandWithEmptyDiff(): void {
    $provider = new MockAiProvider();
    $command = new TestableAiDevAssistantCommands(
      $provider,
      ''
    );

    $output = new BufferedOutput();
    $command->setOutput($output);
    $command->commitMsg();

    $result = $output->fetch();
    // No commit message since nothing was staged.
    $this->assertStringNotContainsString(
      'feat:',
      $result
    );
  }

  /**
   * Tests generateUpdate command outputs the provider response.
   */
  public function testGenerateUpdateCommandOutput(): void {
    $provider = new MockAiProvider();
    $command = new TestableAiDevAssistantCommands(
      $provider,
      ''
    );

    $output = new BufferedOutput();
    $command->setOutput($output);
    $command->generateUpdate('Install my_module');

    $result = $output->fetch();
    $this->assertStringContainsString(
      'hook_update_N',
      $result
    );
    $this->assertStringContainsString('function', $result);
  }

}

/**
 * Testable subclass that stubs git and Drush logger.
 */
class TestableAiDevAssistantCommands
  extends AiDevAssistantCommands {

  /**
   * The fake diff to return instead of calling git.
   *
   * @var string
   */
  protected string $fakeDiff;

  /**
   * Constructs the testable command.
   *
   * Avoids calling the parent constructor to skip DrushCommands
   * initialization that requires a full Drush runtime.
   *
   * @param \Drupal\drupal_ai_dev_assistant\Ai\MockAiProvider $ai_provider
   *   The AI provider.
   * @param string $fake_diff
   *   The diff string to return from
   *   getGitDiffStaged().
   */
  public function __construct($ai_provider, string $fake_diff) {
    // Skip parent::__construct() to avoid DrushCommands runtime deps.
    $this->aiProvider = $ai_provider;
    $this->fakeDiff = $fake_diff;
  }

  /**
   * {@inheritdoc}
   */
  protected function getGitDiffStaged(): string {
    return $this->fakeDiff;
  }

  /**
   * {@inheritdoc}
   *
   * Returns a no-op logger so tests don't fail.
   */
  public function logger(): ?DrushLoggerManager {
    $manager = new DrushLoggerManager();
    $manager->add('null', new NullLogger());
    return $manager;
  }

  /**
   * Sets the output for testing.
   *
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The output.
   */
  public function setOutput($output): void {
    $this->output = $output;
  }

  /**
   * {@inheritdoc}
   */
  public function output() {
    return $this->output;
  }

}
