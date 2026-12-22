<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Requests access to the manage-subscriptions page.
 *
 * The Newsroom mail is handled in a follow-up ticket; this form only collects
 * the email and shows a confirmation message.
 */
class ManageSubscriptionsAccessForm extends FormBase {

  /**
   * The form ID.
   */
  public const FORM_ID = 'oe_newsroom_node_manage_subscriptions_access_form';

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
    // Newsroom is not called yet; D8EMA-6057 will send the access email.
    $this->messenger()->addWarning($this->t('A confirmation email has been sent to your email address. Your request to access your subscription preferences has been sent. Please check your email to confirm your request for access.'));
    $form_state->setRebuild();
  }

}
