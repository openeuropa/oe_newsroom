<?php

declare(strict_types=1);

namespace Drupal\Tests\oe_newsroom\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\oe_newsroom\Api\ApiClient;
use Drupal\oe_newsroom\Api\NewsroomConnection;
use Drupal\oe_newsroom\Endpoint\ExternalAuthEndpoints;
use Drupal\oe_newsroom\Value\AuthEmailTexts;

/**
 * Tests optional authentication-email parameters on the token endpoint.
 *
 * @group oe_newsroom
 */
class ExternalAuthEndpointsCustomTextTest extends KernelTestBase {

  /**
   * Tests that all optional custom texts are added to the payload.
   */
  public function testTokenEmailSendsCustomTexts(): void {
    $api_client = $this->createMock(ApiClient::class);
    $api_client->expects($this->once())
      ->method('post')
      ->with(
        '/auth/token',
        [
          'user_email' => 'person@example.com',
          'sendEmail' => 1,
          'emailLink' => 'https://example.com/manage-subscriptions',
          'emailText' => 'Manage your subscriptions',
          'email_custom_subject' => 'Manage your subscriptions',
          'email_custom_header' => 'Hello,',
          'email_custom_description' => 'Review your subscriptions.',
          'email_custom_action_text' => 'Manage your subscriptions',
          'email_custom_link_valid_until' => 'This link is valid for 4 hours.',
          'email_custom_ignore_email' => 'Ignore this email if you did not request it.',
          'email_custom_footer' => 'Need help? Contact support.',
        ],
        ['person@example.com'],
      );

    $endpoints = new ExternalAuthEndpoints(
      $api_client,
      $this->createMock(NewsroomConnection::class),
    );
    $endpoints->tokenEmail(
      'person@example.com',
      'https://example.com/manage-subscriptions',
      'Manage your subscriptions',
      new AuthEmailTexts(
        subject: 'Manage your subscriptions',
        header: 'Hello,',
        description: 'Review your subscriptions.',
        actionText: 'Manage your subscriptions',
        linkValidUntil: 'This link is valid for 4 hours.',
        ignoreEmail: 'Ignore this email if you did not request it.',
        footer: 'Need help? Contact support.',
      ),
    );
  }

}
