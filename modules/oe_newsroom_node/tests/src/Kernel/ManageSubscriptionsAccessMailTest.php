<?php

declare(strict_types=1);

namespace Drupal\Tests\oe_newsroom_node\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\oe_newsroom\Endpoint\ExternalAuthEndpoints;
use Drupal\oe_newsroom_node\Event\ManageSubscriptionsEmailAlterEvent;
use Drupal\oe_newsroom_node\Form\ManageSubscriptionsAccessForm;

/**
 * Tests the manage-subscriptions authentication email request.
 *
 * @group oe_newsroom_node
 */
class ManageSubscriptionsAccessMailTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'oe_newsroom',
    'oe_newsroom_node',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    if (version_compare(\Drupal::VERSION, '11.3', '<')) {
      $this->markTestSkipped('This test only runs in Drupal >= 11.3.');
    }

    parent::setUp();
    $this->installConfig(['system']);
  }

  /**
   * Tests that submitting the form requests an authentication email.
   */
  public function testFormSubmitRequestsAuthenticationEmail(): void {
    $captured = [];
    $endpoints = $this->createMock(ExternalAuthEndpoints::class);
    $endpoints->expects($this->once())
      ->method('tokenEmail')
      ->willReturnCallback(function (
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
      ) use (&$captured): void {
        $captured = [
          'email' => $email,
          'action_url' => $action_url,
          'action_text' => $action_text,
          'email_custom_subject' => $email_custom_subject,
          'email_custom_header' => $email_custom_header,
          'email_custom_description' => $email_custom_description,
          'email_custom_action_text' => $email_custom_action_text,
          'email_custom_link_valid_until' => $email_custom_link_valid_until,
          'email_custom_ignore_email' => $email_custom_ignore_email,
          'email_custom_footer' => $email_custom_footer,
        ];
      });
    $this->container->set(ExternalAuthEndpoints::class, $endpoints);

    $this->submitAccessForm('subscriber@example.com');

    $this->assertSame([
      'email' => 'subscriber@example.com',
      'action_url' => Url::fromRoute('oe_newsroom_node.manage_subscriptions_access', [], [
        'absolute' => TRUE,
      ])->toString(),
      'action_text' => 'Manage your subscriptions',
      'email_custom_subject' => 'Manage your subscriptions',
      'email_custom_header' => 'Hello,',
      'email_custom_description' => 'You asked to manage your subscriptions. Use the button below to review them.',
      'email_custom_action_text' => 'Manage your subscriptions',
      'email_custom_link_valid_until' => 'This link is valid for 4 hours.',
      'email_custom_ignore_email' => 'If you did not request this email, you can ignore it.',
      'email_custom_footer' => NULL,
    ], $captured);

    $messages = $this->container->get('messenger')->messagesByType('warning');
    $this->assertNotEmpty($messages);
    $this->assertStringContainsString('A confirmation email has been sent', (string) $messages[0]);
  }

  /**
   * Tests that the alter event can change the parameters sent to Newsroom.
   */
  public function testAlterEventChangesEmailParameters(): void {
    $captured = [];
    $endpoints = $this->createMock(ExternalAuthEndpoints::class);
    $endpoints->expects($this->once())
      ->method('tokenEmail')
      ->willReturnCallback(function (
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
      ) use (&$captured): void {
        $captured = [
          'email' => $email,
          'action_url' => $action_url,
          'action_text' => $action_text,
          'email_custom_subject' => $email_custom_subject,
          'email_custom_header' => $email_custom_header,
          'email_custom_description' => $email_custom_description,
          'email_custom_action_text' => $email_custom_action_text,
          'email_custom_link_valid_until' => $email_custom_link_valid_until,
          'email_custom_ignore_email' => $email_custom_ignore_email,
          'email_custom_footer' => $email_custom_footer,
        ];
      });
    $this->container->set(ExternalAuthEndpoints::class, $endpoints);

    $this->container->get('event_dispatcher')->addListener(
      ManageSubscriptionsEmailAlterEvent::EVENT_NAME,
      function (ManageSubscriptionsEmailAlterEvent $event): void {
        $event->setActionUrl('https://ema.example/manage-subscriptions/review');
        $event->setActionText('Review subscriptions');
        $texts = $event->getCustomTexts();
        $texts['email_custom_subject'] = 'Your subscription link';
        $texts['email_custom_link_valid_until'] = 'Please confirm within 4 hours.';
        $texts['email_custom_ignore_email'] = 'You can ignore this email.';
        $event->setCustomTexts($texts);
      },
    );

    $this->submitAccessForm('subscriber@example.com');

    $this->assertSame([
      'email' => 'subscriber@example.com',
      'action_url' => 'https://ema.example/manage-subscriptions/review',
      'action_text' => 'Review subscriptions',
      'email_custom_subject' => 'Your subscription link',
      'email_custom_header' => 'Hello,',
      'email_custom_description' => 'You asked to manage your subscriptions. Use the button below to review them.',
      'email_custom_action_text' => 'Manage your subscriptions',
      'email_custom_link_valid_until' => 'Please confirm within 4 hours.',
      'email_custom_ignore_email' => 'You can ignore this email.',
      'email_custom_footer' => NULL,
    ], $captured);
  }

  /**
   * Submits the manage-subscriptions access form.
   */
  protected function submitAccessForm(string $email): void {
    $form_state = new FormState();
    $form_state->setValue('email', $email);
    $this->container->get('form_builder')->submitForm(ManageSubscriptionsAccessForm::class, $form_state);
  }

}
