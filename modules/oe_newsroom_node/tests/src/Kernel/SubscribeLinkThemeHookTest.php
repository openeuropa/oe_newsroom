<?php

declare(strict_types=1);

namespace Drupal\Tests\oe_newsroom_node\Kernel;

use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Symfony\Component\DomCrawler\Crawler;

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
    $crawler = new Crawler($html);
    $link = $crawler->filter('a');

    $this->assertCount(1, $link);
    $this->assertEquals($url->toString(), $link->attr('href'));
    $this->assertStringContainsString('use-ajax', $link->attr('class'));
    $this->assertStringContainsString('oe-newsroom-node__subscribe-link', $link->attr('class'));
    $this->assertEquals('modal', $link->attr('data-dialog-type'));
    $this->assertNotNull($link->attr('data-dialog-options'));
    $this->assertEquals('Subscribe to notifications', trim($link->text()));
  }

  /**
   * Tests that caller-supplied attributes are merged with defaults.
   */
  public function testCallerAttributes(): void {
    $url = Url::fromUri('https://example.com/subscribe');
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
    $crawler = new Crawler($html);
    $link = $crawler->filter('a');

    $this->assertCount(1, $link);
    $this->assertEquals('https://example.com/subscribe', $link->attr('href'));
    $classes = $link->attr('class');
    $this->assertStringContainsString('use-ajax', $classes);
    $this->assertStringContainsString('oe-newsroom-node__subscribe-link', $classes);
    $this->assertStringContainsString('custom-class', $classes);
    $this->assertStringContainsString('"width":600', $link->attr('data-dialog-options'));
    $this->assertEquals('Subscribe', trim($link->text()));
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
