<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node\Form;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\Core\Utility\Error;
use Drupal\node\NodeInterface;
use Drupal\oe_newsroom\Endpoint\NodeNotificationEndpoints;
use Drupal\oe_newsroom\Endpoint\NodeSubscriptionEndpoints;
use Drupal\oe_newsroom\Exception\Api\ApiException;
use Drupal\oe_newsroom\Value\EmailAction\SendCustomizedEmail;
use Drupal\oe_newsroom\Value\NotificationFrequency;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Drupal\Core\Http\Exception\CacheableNotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A form to allow a visitor to subscribe to a node via Newsroom.
 */
class NodeSubscribeForm extends FormBase {

  use AutowireTrait;

  /**
   * The form ID.
   */
  public const FORM_ID = 'oe_newsroom_node_subscribe_form';

  // @todo Make section_id configurable.
  private const DEFAULT_SECTION_ID = 17965;

  public function __construct(
    protected NodeSubscriptionEndpoints $nodeSubscriptionEndpoints,
    protected NodeNotificationEndpoints $nodeNotificationEndpoints,
    protected AccountProxyInterface $accountProxy,
    MessengerInterface $messenger,
    #[Autowire('logger.channel.oe_newsroom_node')]
    protected LoggerInterface $logger,
  ) {
    $this->setMessenger($messenger);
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
  public function buildForm(array $form, FormStateInterface $form_state, ?NodeInterface $node = NULL): array {
    if (!$node) {
      throw new NotFoundHttpException();
    }
    $access = $node->access('oe_newsroom_node.subscribe', NULL, TRUE);
    if (!$access->isAllowed()) {
      throw new CacheableNotFoundHttpException($access);
    }

    // Store the node id to use on submit.
    $form_state->set('node_id', (int) $node->id());

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Your e-mail'),
      '#default_value' => $this->accountProxy->isAnonymous() ? '' : $this->accountProxy->getEmail(),
      '#required' => TRUE,
    ];

    $privacy_url = (string) $this->config('oe_newsroom_node.settings')->get('privacy_url');
    $form['agree_privacy_statement'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('By checking this box, I confirm that I want to register for this service, and I agree with the @privacy_link', [
        '@privacy_link' => Link::fromTextAndUrl(
          $this->t('privacy statement'),
          Url::fromUri($privacy_url, [
            'attributes' => ['class' => ['oe-newsroom__privacy-url']],
          ]),
        )->toString(),
      ]),
      '#element_validate' => ['::validatePrivacyElement'],
    ];

    $form['actions'] = [
      '#type' => 'actions',
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Subscribe'),
      ],
    ];

    return $form;
  }

  /**
   * Validate callback for the privacy element.
   *
   * @param array $element
   *   The privacy-statement form element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   * @param array $form
   *   The complete subscription form.
   */
  public function validatePrivacyElement(array $element, FormStateInterface $form_state, array $form): void {
    if (empty($element['#value'])) {
      $form_state->setError($form['agree_privacy_statement'], $this->t('You must agree with the privacy statement.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $email = $form_state->getValue('email');
    $node_id = $form_state->get('node_id');

    // The confirmation link redirects through a controller that handles the
    // result and then sends the user to the node page.
    $redirect_url = Url::fromRoute('oe_newsroom_node.subscribe_verify', ['node' => $node_id], [
      'absolute' => TRUE,
    ])->toString();

    // @todo Add event/hook to allow to set different parameters.
    try {
      $this->ensureTopicExists($node_id);
      $frequency = $this->resolveFrequency($email);

      $this->nodeSubscriptionEndpoints->subscribe(
        $node_id,
        $email,
        $frequency,
        new SendCustomizedEmail(
          subject: 'Confirm your subscription',
          redirect: $redirect_url,
        ),
        new SendCustomizedEmail(
          subject: 'You have been subscribed',
        ),
      );

      $this->messenger->addStatus($this->t('If you are not already subscribed to this content, a confirmation email will be sent to the email address provided. Please click the link in the email to confirm your subscription.'));
      $form_state->setRedirect('entity.node.canonical', ['node' => $node_id]);
    }
    catch (\Exception $e) {
      $this->messenger->addError($this->t('An error occurred while processing your request, please try again later. If the error persists, contact the site owner.'));
      // Rebuild the form so the modal stays open and the user can retry.
      $form_state->setRebuild();
      $this->logger->error('%type thrown while subscribing email to node %node_id: @message in %function (line %line of %file).', [
        '%node_id' => $node_id,
      ] + Error::decodeException($e));
    }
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

    $node_url = Url::fromRoute('entity.node.canonical', ['node' => $node_id], [
      'absolute' => TRUE,
    ])->toString();

    $this->nodeNotificationEndpoints->nodeNotificationCreate(
      section_id: self::DEFAULT_SECTION_ID,
      notification_title: 'Topic registration',
      notification_description: 'Automatically created to register the topic.',
      notification_url: $node_url,
      node_id: $node_id,
      node_title: 'Topic registration',
    );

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
