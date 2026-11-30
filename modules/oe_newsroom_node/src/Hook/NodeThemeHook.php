<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node\Hook;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Template\AttributeHelper;
use Drupal\Core\Url;

/**
 * Implements theme hooks for the oe_newsroom_node module.
 */
class NodeThemeHook {

  use StringTranslationTrait;

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'oe_newsroom_node_subscribe_link' => [
        'variables' => [
          'url' => NULL,
          'label' => NULL,
          'attributes' => [],
        ],
        'initial preprocess' => static::class . ':preprocess',
      ],
    ];
  }

  /**
   * Initial preprocess for the subscribe link theme hook.
   */
  public function preprocess(array &$variables): void {
    if (!$variables['url'] instanceof Url) {
      throw new \LogicException('The oe_newsroom_node_subscribe_link theme hook requires a "url" variable of type \Drupal\Core\Url.');
    }

    if (!$variables['label']) {
      $variables['label'] = $this->t('Subscribe to notifications');
    }

    $variables['attributes'] = AttributeHelper::mergeCollections([
      'class' => ['oe-newsroom-node__subscribe-link', 'use-ajax'],
      'data-dialog-type' => 'modal',
      'data-dialog-options' => Json::encode(['width' => 800]),
    ], $variables['attributes']);

    $variables['#attached']['library'][] = 'core/drupal.dialog.ajax';
  }

}
