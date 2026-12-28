<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class HelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'help'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->installSchema('user', ['users_data']);
    $this->container->get('module_installer')->install(['typed_identifier']);
    $this->container = \Drupal::getContainer();
    $this->setUpCurrentUser([], ['access help pages']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topics.
   */
  public function testHelpPage(): void {
    $html = $this->getPage('/admin/help/typed_identifier');
    $this->assertStringContainsString('href="/admin/help/topic/typed_identifier.field"', $html);
    $this->assertStringContainsString('href="/admin/help/topic/typed_identifier.matching"', $html);
  }

  /**
   * Tests the help topics.
   */
  public function testHelpTopics(): void {
    $html = $this->getPage('/admin/help/topic/typed_identifier.field');
    $this->assertStringContainsString('Adding identifiers to content', $html);
    $this->assertStringContainsString('Uniqueness scope', $html);
    $html = $this->getPage('/admin/help/topic/typed_identifier.matching');
    $this->assertStringContainsString('Entity Match', $html);
  }

}
