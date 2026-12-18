<?php

declare(strict_types=1);

namespace Drupal\Tests\oe_newsroom_node\Kernel;

use Drupal\Core\Form\FormState;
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
      ->willReturnCallback(function (string $email, string $action_url, string $action_text, array $custom_texts) use (&$captured): void {
        $captured = [
          'email' => $email,
          'action_url' => $action_url,
          'action_text' => $action_text,
          'custom_texts' => $custom_texts,
        ];
      });
    $this->container->set(ExternalAuthEndpoints::class, $endpoints);

    $this->submitAccessForm('subscriber@example.com');

    $this->assertSame('subscriber@example.com', $captured['email']);
    $this->assertStringContainsString('/newsroom-node/manage-subscriptions', $captured['action_url']);
    $this->assertNotFalse(parse_url($captured['action_url'], PHP_URL_PATH));
    $this->assertSame('Manage your subscriptions', $captured['action_text']);
    $this->assertSame('Manage your subscriptions', $captured['custom_texts']['email_custom_subject']);
    $this->assertSame('Hello,', $captured['custom_texts']['email_custom_header']);
    $this->assertStringContainsString('valid for 4 hours', $captured['custom_texts']['email_custom_description']);
    $this->assertSame('Manage your subscriptions', $captured['custom_texts']['email_custom_action_text']);
    $this->assertSame('If you did not request this email, you can ignore it.', $captured['custom_texts']['email_custom_footer']);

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
      ->willReturnCallback(function (string $email, string $action_url, string $action_text, array $custom_texts) use (&$captured): void {
        $captured = [
          'action_url' => $action_url,
          'action_text' => $action_text,
          'custom_texts' => $custom_texts,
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
        $event->setCustomTexts($texts);
      },
    );

    $this->submitAccessForm('subscriber@example.com');

    $this->assertSame('https://ema.example/manage-subscriptions/review', $captured['action_url']);
    $this->assertSame('Review subscriptions', $captured['action_text']);
    $this->assertSame('Your subscription link', $captured['custom_texts']['email_custom_subject']);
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
