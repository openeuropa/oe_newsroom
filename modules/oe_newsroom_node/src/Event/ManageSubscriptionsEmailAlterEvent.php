<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node\Event;

use Drupal\Component\EventDispatcher\Event;
use Drupal\oe_newsroom\Value\AuthEmailTexts;

/**
 * Lets other modules alter the manage-subscriptions authentication email.
 *
 * Dispatched after the form builds the default parameters and before the
 * request is sent to Newsroom.
 */
class ManageSubscriptionsEmailAlterEvent extends Event {

  /**
   * The event name.
   */
  public const EVENT_NAME = 'oe_newsroom_node.manage_subscriptions_email_alter';

  /**
   * Constructs a ManageSubscriptionsEmailAlterEvent.
   *
   * @param string $actionUrl
   *   Absolute URL the authentication link returns to.
   * @param string $actionText
   *   Button text sent as the legacy emailText parameter.
   * @param \Drupal\oe_newsroom\Value\AuthEmailTexts $emailTexts
   *   Custom texts for the authentication email.
   */
  public function __construct(
    protected string $actionUrl,
    protected string $actionText,
    protected AuthEmailTexts $emailTexts,
  ) {}

  /**
   * Gets the authentication link destination.
   *
   * @return string
   *   Absolute URL the authentication link returns to.
   */
  public function getActionUrl(): string {
    return $this->actionUrl;
  }

  /**
   * Sets the authentication link destination.
   *
   * The URL must include a path. Newsroom rejects a URL without one.
   *
   * @param string $action_url
   *   Absolute URL the authentication link returns to.
   */
  public function setActionUrl(string $action_url): void {
    $this->actionUrl = $action_url;
  }

  /**
   * Gets the button text.
   *
   * @return string
   *   Button text sent as the legacy emailText parameter.
   */
  public function getActionText(): string {
    return $this->actionText;
  }

  /**
   * Sets the button text.
   *
   * @param string $action_text
   *   Button text sent as the legacy emailText parameter.
   */
  public function setActionText(string $action_text): void {
    $this->actionText = $action_text;
  }

  /**
   * Gets the custom email texts.
   *
   * @return \Drupal\oe_newsroom\Value\AuthEmailTexts
   *   Custom texts for the authentication email.
   */
  public function getEmailTexts(): AuthEmailTexts {
    return $this->emailTexts;
  }

  /**
   * Replaces the custom email texts.
   *
   * @param \Drupal\oe_newsroom\Value\AuthEmailTexts $email_texts
   *   Custom texts for the authentication email.
   */
  public function setEmailTexts(AuthEmailTexts $email_texts): void {
    $this->emailTexts = $email_texts;
  }

}
