<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node_manage_access_test;

use Drupal\Core\State\StateInterface;
use Drupal\oe_newsroom\Api\ApiClient;
use Drupal\oe_newsroom\Api\NewsroomConnection;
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
    ?string $email_custom_subject = NULL,
    ?string $email_custom_header = NULL,
    ?string $email_custom_description = NULL,
    ?string $email_custom_action_text = NULL,
    ?string $email_custom_link_valid_until = NULL,
    ?string $email_custom_ignore_email = NULL,
    ?string $email_custom_footer = NULL,
  ): void {
    $custom_texts = array_filter([
      'email_custom_subject' => $email_custom_subject,
      'email_custom_header' => $email_custom_header,
      'email_custom_description' => $email_custom_description,
      'email_custom_action_text' => $email_custom_action_text,
      'email_custom_link_valid_until' => $email_custom_link_valid_until,
      'email_custom_ignore_email' => $email_custom_ignore_email,
      'email_custom_footer' => $email_custom_footer,
    ], static fn (?string $value): bool => is_string($value) && $value !== '');

    $this->state->set(self::STATE_KEY, [
      'email' => $email,
      'action_url' => $action_url,
      'action_text' => $action_text,
      'custom_texts' => $custom_texts,
    ]);
  }

}
