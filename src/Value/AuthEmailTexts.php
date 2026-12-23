<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom\Value;

use Drupal\oe_newsroom\Helper\ArrayHelper;

/**
 * Optional custom texts for a Newsroom authentication email.
 */
final class AuthEmailTexts {

  /**
   * Constructs an AuthEmailTexts object.
   *
   * @param string|null $subject
   *   Optional custom subject, or NULL to omit it.
   * @param string|null $header
   *   Optional custom header, or NULL to omit it.
   * @param string|null $description
   *   Optional custom description, or NULL to omit it.
   * @param string|null $actionText
   *   Optional custom action text, or NULL to omit it.
   * @param string|null $linkValidUntil
   *   Optional custom text shown under the action button, or NULL to omit it.
   * @param string|null $ignoreEmail
   *   Optional custom text shown after the panel, or NULL to omit it.
   * @param string|null $footer
   *   Optional custom footer, or NULL to omit it.
   */
  public function __construct(
    public readonly ?string $subject = NULL,
    public readonly ?string $header = NULL,
    public readonly ?string $description = NULL,
    public readonly ?string $actionText = NULL,
    public readonly ?string $linkValidUntil = NULL,
    public readonly ?string $ignoreEmail = NULL,
    public readonly ?string $footer = NULL,
  ) {}

  /**
   * Builds the Newsroom payload fragment for the non-empty texts.
   *
   * NULL and empty string values are omitted.
   *
   * @return array<string, string>
   *   Custom email parameters keyed by the Newsroom names.
   */
  public function toPayload(): array {
    return ArrayHelper::filter([
      'email_custom_subject' => $this->subject,
      'email_custom_header' => $this->header,
      'email_custom_description' => $this->description,
      'email_custom_action_text' => $this->actionText,
      'email_custom_link_valid_until' => $this->linkValidUntil,
      'email_custom_ignore_email' => $this->ignoreEmail,
      'email_custom_footer' => $this->footer,
    ]);
  }

}
