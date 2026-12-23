<?php

declare(strict_types=1);

namespace Drupal\Tests\oe_newsroom_node\Functional;

use Drupal\oe_newsroom_node_manage_access_test\RecordingExternalAuthEndpoints;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;

/**
 * Tests the manage-subscriptions access form and block.
 *
 * @group oe_newsroom_node
 */
class ManageSubscriptionsAccessFormTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'block',
    'oe_newsroom_node',
    'oe_newsroom_node_manage_access_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    if (version_compare(\Drupal::VERSION, '11.3', '<')) {
      $this->markTestSkipped('This test only runs in Drupal >= 11.3.');
    }

    parent::setUp();

    $this->drupalPlaceBlock('oe_newsroom_node_manage_subscriptions_access_block', [
      'id' => 'manage_subscriptions_access',
      'region' => 'content',
    ]);
  }

  /**
   * Tests route and block access use the subscribe permission.
   */
  public function testAccess(): void {
    $assert_session = $this->assertSession();
    $anonymous = Role::load(RoleInterface::ANONYMOUS_ID);
    assert($anonymous instanceof Role);

    $anonymous->revokePermission('subscribe to newsroom node notifications')->save();
    $this->drupalGet('/newsroom-node/manage-subscriptions');
    $assert_session->statusCodeEquals(403);
    $this->drupalGet('<front>');
    $assert_session->elementNotExists('css', '#block-manage-subscriptions-access');

    $this->grantPermissions($anonymous, ['subscribe to newsroom node notifications']);
    $this->drupalGet('/newsroom-node/manage-subscriptions');
    $assert_session->statusCodeEquals(200);
    $assert_session->fieldExists('email');
    $this->drupalGet('<front>');
    $assert_session->elementExists('css', '#block-manage-subscriptions-access');
    $assert_session->fieldExists('email');
  }

  /**
   * Tests validation, confirmation message and email prefilling.
   *
   * @todo Assert this request with a VCR recording once the Newsroom service
   *   parameters from D8EMA-6118 are merged and released.
   */
  public function testFormSubmission(): void {
    $assert_session = $this->assertSession();
    $this->grantPermissions(Role::load(RoleInterface::ANONYMOUS_ID), [
      'subscribe to newsroom node notifications',
    ]);

    $this->drupalGet('/newsroom-node/manage-subscriptions');
    $assert_session->statusCodeEquals(200);

    $this->submitForm(['email' => 'not-an-email'], 'Submit');
    $assert_session->statusCodeEquals(200);
    $assert_session->statusMessageContains('The email address not-an-email is not valid.', 'error');

    $this->drupalGet('/newsroom-node/manage-subscriptions');
    $this->submitForm(['email' => 'subscriber@example.com'], 'Submit');
    $assert_session->statusCodeEquals(200);
    $assert_session->statusMessageContains('A confirmation email has been sent to your email address. Your request to access your subscription preferences has been sent. Please check your email to confirm your request for access.', 'warning');
    $assert_session->fieldValueEquals('email', 'subscriber@example.com');

    $recorded = \Drupal::state()->get(RecordingExternalAuthEndpoints::STATE_KEY);
    $this->assertIsArray($recorded);
    $this->assertSame('subscriber@example.com', $recorded['email']);
    $this->assertStringContainsString('/newsroom-node/manage-subscriptions', $recorded['action_url']);
    $this->assertSame('Manage your subscriptions', $recorded['action_text']);
    $this->assertSame([
      'email_custom_subject' => 'Manage your subscriptions',
      'email_custom_header' => 'Hello,',
      'email_custom_description' => 'You asked to manage your subscriptions. Use the button below to review them.',
      'email_custom_action_text' => 'Manage your subscriptions',
      'email_custom_link_valid_until' => 'This link is valid for 4 hours.',
      'email_custom_ignore_email' => 'If you did not request this email, you can ignore it.',
    ], $recorded['custom_texts']);
  }

}
