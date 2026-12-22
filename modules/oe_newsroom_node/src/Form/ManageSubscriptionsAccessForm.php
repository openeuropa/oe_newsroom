<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\Core\Url;
use Drupal\oe_newsroom\Endpoint\ExternalAuthEndpoints;
use Drupal\oe_newsroom\Exception\Api\ApiException;
use Drupal\oe_newsroom_node\Event\ManageSubscriptionsEmailAlterEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Requests access to the manage-subscriptions page.
 */
class ManageSubscriptionsAccessForm extends FormBase {

  /**
   * The form ID.
   */
  public const FORM_ID = 'oe_newsroom_node_manage_subscriptions_access_form';

  /**
   * Constructs a ManageSubscriptionsAccessForm.
   */
  public function __construct(
    protected readonly ExternalAuthEndpoints $externalAuthEndpoints,
    protected readonly EventDispatcherInterface $eventDispatcher,
    protected readonly LoggerInterface $logger,
    TranslationInterface $string_translation,
  ) {
    $this->setStringTranslation($string_translation);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get(ExternalAuthEndpoints::class),
      $container->get('event_dispatcher'),
      $container->get('logger.channel.oe_newsroom_node'),
      $container->get('string_translation'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return self::FORM_ID;
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Your e-mail'),
      '#required' => TRUE,
      // Keep the submitted value after a successful submit so the visitor can
      // see what they entered.
      '#default_value' => $form_state->getValue('email', ''),
    ];

    $form['actions'] = [
      '#type' => 'actions',
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Submit'),
        '#button_type' => 'primary',
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $email = (string) $form_state->getValue('email');
    // @todo Replace this temporary destination with the page controller that
    //   reviews the visitor's subscriptions.
    $action_url = Url::fromRoute('oe_newsroom_node.manage_subscriptions_access', [], [
      'absolute' => TRUE,
    ])->toString();
    $action_text = (string) $this->t('Manage your subscriptions');

    $event = new ManageSubscriptionsEmailAlterEvent(
      $action_url,
      $action_text,
      [
        'email_custom_subject' => (string) $this->t('Manage your subscriptions'),
        'email_custom_header' => (string) $this->t('Hello,'),
        'email_custom_description' => (string) $this->t('You asked to manage your subscriptions. Use the button below to review them.'),
        'email_custom_action_text' => $action_text,
        'email_custom_link_valid_until' => (string) $this->t('This link is valid for 4 hours.'),
        'email_custom_ignore_email' => (string) $this->t('If you did not request this email, you can ignore it.'),
      ],
    );
    $this->eventDispatcher->dispatch($event, ManageSubscriptionsEmailAlterEvent::EVENT_NAME);

    $custom_texts = $event->getCustomTexts();
    try {
      $this->externalAuthEndpoints->tokenEmail(
        $email,
        $event->getActionUrl(),
        $event->getActionText(),
        $custom_texts['email_custom_subject'] ?? NULL,
        $custom_texts['email_custom_header'] ?? NULL,
        $custom_texts['email_custom_description'] ?? NULL,
        $custom_texts['email_custom_action_text'] ?? NULL,
        $custom_texts['email_custom_link_valid_until'] ?? NULL,
        $custom_texts['email_custom_ignore_email'] ?? NULL,
        $custom_texts['email_custom_footer'] ?? NULL,
      );
    }
    catch (ApiException | \InvalidArgumentException $exception) {
      $this->logger->error('The manage-subscriptions authentication email could not be sent: @message', [
        '@message' => $exception->getMessage(),
      ]);
      $this->messenger()->addError($this->t('The authentication email could not be sent. Please try again later.'));
      $form_state->setRebuild();
      return;
    }

    $this->messenger()->addWarning($this->t('A confirmation email has been sent to your email address. Your request to access your subscription preferences has been sent. Please check your email to confirm your request for access.'));
    $form_state->setRebuild();
  }

}
