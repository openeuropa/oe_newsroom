<?php

declare(strict_types=1);

namespace Drupal\Tests\oe_newsroom\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\oe_newsroom\Api\ApiClient;
use Drupal\oe_newsroom\Api\NewsroomConnection;
use Drupal\oe_newsroom\Endpoint\ExternalAuthEndpoints;

/**
 * Tests custom authentication-email parameters on the token endpoint.
 *
 * @group oe_newsroom
 */
class ExternalAuthEndpointsCustomTextTest extends KernelTestBase {

  /**
   * Tests that custom texts are sent and empty values are omitted.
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
          'email_custom_description' => 'Review your subscriptions.',
          'email_custom_action_text' => 'Manage your subscriptions',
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
      [
        'email_custom_subject' => 'Manage your subscriptions',
        'email_custom_header' => '',
        'email_custom_description' => 'Review your subscriptions.',
        'email_custom_action_text' => 'Manage your subscriptions',
        'email_custom_footer' => '',
        'unexpected' => 'ignored',
      ],
    );
  }

  /**
   * Tests that a call without custom texts keeps the previous payload.
   */
  public function testTokenEmailWithoutCustomTexts(): void {
    $api_client = $this->createMock(ApiClient::class);
    $api_client->expects($this->once())
      ->method('post')
      ->with(
        '/auth/token',
        [
          'user_email' => 'person@example.com',
          'sendEmail' => 1,
          'emailLink' => 'https://example.com/manage-subscriptions',
          'emailText' => 'Action button text.',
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
      'Action button text.',
    );
  }

}
