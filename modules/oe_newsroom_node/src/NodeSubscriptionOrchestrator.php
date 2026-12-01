<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node;

use Drupal\oe_newsroom\Endpoint\NodeNotificationEndpoints;
use Drupal\oe_newsroom\Endpoint\NodeSubscriptionEndpoints;
use Drupal\oe_newsroom\Exception\Api\ApiException;
use Drupal\oe_newsroom\Value\EmailAction\DoNotSendEmail;
use Drupal\oe_newsroom\Value\EmailAction\SendCustomizedEmail;
use Drupal\oe_newsroom\Value\EmailAction\SendDefaultEmail;
use Drupal\oe_newsroom\Value\NotificationFrequency;
use Drupal\oe_newsroom\Value\Sentinel\SubscriptionPending;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Orchestrates the full node subscription flow.
 *
 * Before subscribing, this ensures the node topic exists in Newsroom and
 * determines the correct notification frequency for the subscriber.
 */
class NodeSubscriptionOrchestrator {

  // @todo Make section_id configurable.
  private const int DEFAULT_SECTION_ID = 17965;

  public function __construct(
    protected readonly NodeSubscriptionEndpoints $nodeSubscriptionEndpoints,
    protected readonly NodeNotificationEndpoints $nodeNotificationEndpoints,
    #[Autowire('logger.channel.oe_newsroom_node')]
    protected readonly LoggerInterface $logger,
  ) {}

  /**
   * Subscribes an email to a node, ensuring prerequisites are met.
   *
   * This method:
   * 1. Ensures the node topic exists in Newsroom.
   * 2. Fetches the subscriber's existing frequency (or uses default).
   * 3. Calls the subscribe endpoint with the correct frequency.
   *
   * @param string|int $node_id
   *   The Drupal node ID.
   * @param string $email
   *   The subscriber's email address.
   * @param \Drupal\oe_newsroom\Value\EmailAction\SendDefaultEmail|\Drupal\oe_newsroom\Value\EmailAction\SendCustomizedEmail $verification_email
   *   The verification email configuration.
   * @param \Drupal\oe_newsroom\Value\EmailAction\DoNotSendEmail|\Drupal\oe_newsroom\Value\EmailAction\SendDefaultEmail|\Drupal\oe_newsroom\Value\EmailAction\SendCustomizedEmail $success_email
   *   The success email configuration.
   *
   * @return list<array>|\Drupal\oe_newsroom\Value\Sentinel\SubscriptionPending
   *   The subscription result.
   *
   * @throws \Drupal\oe_newsroom\Exception\Api\ApiException
   *   When an API call fails.
   */
  public function subscribe(
    string|int $node_id,
    string $email,
    SendDefaultEmail|SendCustomizedEmail $verification_email = SendDefaultEmail::Instance,
    DoNotSendEmail|SendDefaultEmail|SendCustomizedEmail $success_email = SendDefaultEmail::Instance,
  ): array|SubscriptionPending {
    $this->ensureTopicExists($node_id);
    $frequency = $this->resolveFrequency($email);

    return $this->nodeSubscriptionEndpoints->subscribe(
      $node_id,
      $email,
      $frequency,
      $verification_email,
      $success_email,
    );
  }

  /**
   * Ensures the node is registered as a topic in Newsroom.
   *
   * If the topic does not exist, a dummy notification is created and
   * immediately deleted (keeping the topic) so users can subscribe.
   *
   * @param string|int $node_id
   *   The Drupal node ID.
   */
  protected function ensureTopicExists(string|int $node_id): void {
    if ($this->nodeNotificationEndpoints->nodeNotificationExists($node_id)) {
      return;
    }

    $this->logger->info('Node topic %node_id does not exist in Newsroom, creating it.', [
      '%node_id' => $node_id,
    ]);

    $this->nodeNotificationEndpoints->nodeNotificationCreate(
      section_id: self::DEFAULT_SECTION_ID,
      notification_title: 'Topic registration',
      notification_description: 'Automatically created to register the topic.',
      notification_url: '',
      node_id: $node_id,
      node_title: 'Topic registration',
    );

    // Delete unsent notifications but keep the topic.
    $this->nodeNotificationEndpoints->nodeNotificationDelete($node_id, delete_topic: FALSE);
  }

  /**
   * Determines the notification frequency for a subscriber.
   *
   * If the user already has subscriptions, their existing frequency is
   * preserved. Otherwise the default frequency is used.
   *
   * @param string $email
   *   The subscriber's email address.
   *
   * @return \Drupal\oe_newsroom\Value\NotificationFrequency
   *   The resolved frequency.
   */
  protected function resolveFrequency(string $email): NotificationFrequency {
    try {
      $subscriptions = $this->nodeSubscriptionEndpoints->subscriptions($email);
    }
    catch (ApiException $e) {
      $this->logger->warning('Could not fetch subscriptions for %email, using default frequency: @message', [
        '%email' => $email,
        '@message' => $e->getMessage(),
      ]);
      return NotificationFrequency::OnPublication;
    }

    if ($subscriptions === []) {
      return NotificationFrequency::OnPublication;
    }

    $frequency_string = $subscriptions[0]['frequency'] ?? NULL;
    if ($frequency_string === NULL) {
      return NotificationFrequency::OnPublication;
    }

    $frequency = NotificationFrequency::tryFrom($frequency_string);
    if ($frequency === NULL) {
      $this->logger->warning('Unknown frequency %frequency for %email, using default.', [
        '%frequency' => $frequency_string,
        '%email' => $email,
      ]);
      return NotificationFrequency::OnPublication;
    }

    return $frequency;
  }

}
