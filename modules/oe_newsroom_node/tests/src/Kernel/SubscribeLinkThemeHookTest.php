<?php

declare(strict_types=1);

namespace Drupal\Tests\oe_newsroom_node\Kernel;

use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;

/**
 * Tests the oe_newsroom_node_subscribe_link theme hook contract.
 *
 * @group oe_newsroom_node
 */
class SubscribeLinkThemeHookTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'node',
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
   * Tests that the theme hook renders with valid parameters.
   */
  public function testDefaultAttributes(): void {
    $url = Url::fromRoute('<front>');
    $build = [
      '#theme' => 'oe_newsroom_node_subscribe_link',
      '#url' => $url,
    ];

    $html = (string) $this->container->get('renderer')->renderInIsolation($build);

    $this->assertStringContainsString('use-ajax', $html);
    $this->assertStringContainsString('oe-newsroom-node__subscribe-link', $html);
    $this->assertStringContainsString('data-dialog-type="modal"', $html);
    $this->assertStringContainsString('data-dialog-options=', $html);
    $this->assertStringContainsString('Subscribe to notifications', $html);
  }

  /**
   * Tests that caller-supplied attributes are merged with defaults.
   */
  public function testCallerAttributes(): void {
    $url = Url::fromRoute('<front>');
    $build = [
      '#theme' => 'oe_newsroom_node_subscribe_link',
      '#url' => $url,
      '#label' => 'Subscribe',
      '#attributes' => [
        'class' => ['custom-class'],
        'data-dialog-options' => '{"width":600}',
      ],
    ];

    $html = (string) $this->container->get('renderer')->renderInIsolation($build);

    // Default classes are still present.
    $this->assertStringContainsString('use-ajax', $html);
    $this->assertStringContainsString('oe-newsroom-node__subscribe-link', $html);
    // Caller class is added.
    $this->assertStringContainsString('custom-class', $html);
    // Caller dialog options override defaults (HTML-encoded in output).
    $this->assertStringContainsString('&quot;width&quot;:600', $html);
    // Custom label is used.
    $this->assertStringContainsString('Subscribe', $html);
    $this->assertStringNotContainsString('Subscribe to notifications', $html);
  }

  /**
   * Tests that missing url throws a LogicException.
   */
  public function testMissingUrlThrowsException(): void {
    $build = [
      '#theme' => 'oe_newsroom_node_subscribe_link',
    ];

    $this->expectException(\LogicException::class);
    $this->container->get('renderer')->renderInIsolation($build);
  }

  /**
   * Tests that an invalid url type throws a LogicException.
   */
  public function testInvalidUrlThrowsException(): void {
    $build = [
      '#theme' => 'oe_newsroom_node_subscribe_link',
      '#url' => '/some/path',
    ];

    $this->expectException(\LogicException::class);
    $this->container->get('renderer')->renderInIsolation($build);
  }

}
