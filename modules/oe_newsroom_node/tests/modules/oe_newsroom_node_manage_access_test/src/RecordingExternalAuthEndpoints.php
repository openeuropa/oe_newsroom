<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node_manage_access_test;

use Drupal\Core\State\StateInterface;
use Drupal\oe_newsroom\Api\ApiClient;
use Drupal\oe_newsroom\Api\NewsroomConnection;
use Drupal\oe_newsroom\Endpoint\ExternalAuthEndpoints;
use Drupal\oe_newsroom\Value\AuthEmailTexts;

/**
 * Records authentication email requests instead of calling Newsroom.
 */
class RecordingExternalAuthEndpoints extends ExternalAuthEndpoints {

  /**
   * The state key that stores the last recorded request.
   */
  public const STATE_KEY = 'oe_newsroom_node_manage_access_test.token_email';

  /**
   * Constructs a RecordingExternalAuthEndpoints object.
   */
  public function __construct(
    ApiClient $apiClient,
    NewsroomConnection $connection,
    protected readonly StateInterface $state,
  ) {
    parent::__construct($apiClient, $connection);
  }

  /**
   * {@inheritdoc}
   */
  public function tokenEmail(
    string $email,
    string $action_url,
    string $action_text,
    ?AuthEmailTexts $email_texts = NULL,
  ): void {
    $this->state->set(self::STATE_KEY, [
      'email' => $email,
      'action_url' => $action_url,
      'action_text' => $action_text,
      'custom_texts' => $email_texts?->toPayload() ?? [],
    ]);
  }

}
