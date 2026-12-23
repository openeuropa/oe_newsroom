<?php

declare(strict_types=1);

namespace Drupal\oe_newsroom_node_manage_access_test;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\oe_newsroom\Api\ApiClient;
use Drupal\oe_newsroom\Api\NewsroomConnection;
use Drupal\oe_newsroom\Endpoint\ExternalAuthEndpoints;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Replaces the external auth endpoint with a recorder.
 *
 * @todo Replace this stub with a VCR recording once the Newsroom service
 *   parameters from D8EMA-6118 are merged and released.
 */
class OeNewsroomNodeManageAccessTestServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    if ($container->hasDefinition(ExternalAuthEndpoints::class)) {
      $container->getDefinition(ExternalAuthEndpoints::class)
        ->setClass(RecordingExternalAuthEndpoints::class)
        ->setArguments([
          new Reference(ApiClient::class),
          new Reference(NewsroomConnection::class),
          new Reference('state'),
        ]);
    }
  }

}
