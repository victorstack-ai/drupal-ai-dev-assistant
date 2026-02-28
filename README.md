# Drupal AI Dev Assistant

A Drupal module that provides AI-powered Drush commands to assist contributors and maintainers with everyday development tasks. It generates conventional commit messages from staged git changes, scaffolds `hook_update_N` functions from plain-English descriptions, and is designed to be extended with any AI backend.

This project originated as a Proof of Concept for Drupal Core Issue [#3570498](https://www.drupal.org/project/drupal/issues/3570498).

## Features

- **ai:commit-msg** -- Reads `git diff --staged` output and sends it to the configured AI provider to produce a [Conventional Commits](https://www.conventionalcommits.org/) message.
- **ai:generate:update** -- Accepts a human-readable description and generates a complete `hook_update_N` function skeleton that follows Drupal coding standards.
- **Pluggable AI backend** -- Ships with a `MockAiProvider` for offline/testing use and an `OpenAiProvider` skeleton ready for production.
- **Zero external dependencies at runtime** -- The mock provider requires no API keys and works out of the box.

## Requirements

- PHP 8.1 or later
- Drupal 10 or 11
- Drush 12 or 13

## Installation

```bash
# Add the module to your Drupal project
composer require victorstack/drupal-ai-dev-assistant

# Enable the module
drush en drupal_ai_dev_assistant
```

If you are developing locally you can also clone the repository directly into `modules/custom/`:

```bash
cd web/modules/custom
git clone git@github.com:victorstack-ai/drupal-ai-dev-assistant.git
drush en drupal_ai_dev_assistant
```

## Usage

### Generate a commit message

Stage your changes and then run the command:

```bash
git add -p
drush ai:commit-msg
# Output:
# feat: add user avatar upload to profile form
```

The command reads the actual `git diff --staged` output, sends it to the AI provider, and prints a commit message to stdout. You can pipe it directly into git:

```bash
git commit -m "$(drush ai:commit-msg)"
```

### Generate an update hook

```bash
drush ai:generate:update "Install the my_module module and grant the 'access content' permission to authenticated users"
# Output:
# /**
#  * Install my_module and grant access content to authenticated.
#  */
# function mymodule_update_10001() {
#   \Drupal::service('module_installer')->install(['my_module']);
#   user_role_grant_permissions('authenticated', ['access content']);
# }
```

## Architecture

The module follows a clean provider-pattern architecture:

```
src/
  Ai/
    AiProviderInterface.php   # Contract every provider must implement
    MockAiProvider.php         # Deterministic stub for testing / demo
    OpenAiProvider.php         # Production-ready skeleton for OpenAI API
  Commands/
    AiDevAssistantCommands.php # Drush commands (ai:commit-msg, ai:generate:update)
```

### Provider interface

All AI providers implement `AiProviderInterface`:

```php
interface AiProviderInterface {
  public function generate(string $prompt): string;
}
```

The active provider is wired via `drush.services.yml` using Drupal's dependency injection container.

## Implementing a Custom Provider

1. Create a class that implements `AiProviderInterface`:

```php
namespace Drupal\drupal_ai_dev_assistant\Ai;

class MyCustomProvider implements AiProviderInterface {
  public function generate(string $prompt): string {
    // Call your preferred AI service here.
    return $this->callMyApi($prompt);
  }
}
```

2. Register or replace the service in `drush.services.yml`:

```yaml
drupal_ai_dev_assistant.ai_provider:
  class: \Drupal\drupal_ai_dev_assistant\Ai\MyCustomProvider
  arguments: ['@config.factory']
```

3. Clear the Drush cache:

```bash
drush cr
```

### Using the bundled OpenAI provider

The module ships with an `OpenAiProvider` that is ready to use once you supply an API key:

```bash
drush config:set drupal_ai_dev_assistant.settings api_key "sk-..."
drush config:set drupal_ai_dev_assistant.settings model "gpt-4o"
```

Then update `drush.services.yml`:

```yaml
drupal_ai_dev_assistant.ai_provider:
  class: \Drupal\drupal_ai_dev_assistant\Ai\OpenAiProvider
  arguments: ['@config.factory']
```

## Running Tests

```bash
# From the module root
./vendor/bin/phpunit
```

The test suite uses `MockAiProvider` so no API key or network access is required.

## License

This project is licensed under the MIT License. See the [LICENSE](LICENSE) file for details.
