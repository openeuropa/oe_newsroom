<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node_manage_access_test;

use Drupal\oe_newsroom\Endpoint\ExternalAuthEndpoints;

/**
 * Records authentication email requests instead of calling Newsroom.
 */
class RecordingExternalAuthEndpoints extends ExternalAuthEndpoints {

  /**
   * The state key that stores the last recorded request.
   */
  public const STATE_KEY = 'oe_newsroom_node_manage_access_test.token_email';

  /**
   * {@inheritdoc}
   */
  public function tokenEmail(
    string $email,
    string $action_url,
    string $action_text,
    array $custom_texts = [],
  ): void {
    // The test stub keeps the parent constructor, so state is read here.
    // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
    \Drupal::state()->set(self::STATE_KEY, [
      'email' => $email,
      'action_url' => $action_url,
      'action_text' => $action_text,
      'custom_texts' => $custom_texts,
    ]);
  }

}
