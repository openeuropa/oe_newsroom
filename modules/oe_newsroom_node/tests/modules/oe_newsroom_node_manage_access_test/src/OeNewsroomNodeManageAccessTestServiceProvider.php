<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node_manage_access_test;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\oe_newsroom\Endpoint\ExternalAuthEndpoints;

/**
 * Replaces the external auth endpoint with a recorder.
 */
class OeNewsroomNodeManageAccessTestServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    if ($container->hasDefinition(ExternalAuthEndpoints::class)) {
      $container->getDefinition(ExternalAuthEndpoints::class)
        ->setClass(RecordingExternalAuthEndpoints::class);
    }
  }

}
