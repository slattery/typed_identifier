<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that the module installs, uninstalls and installs again.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    for ($i = 0; $i < 2; $i++) {
      \Drupal::service('module_installer')->install(['typed_identifier']);
      $this->assertTrue(\Drupal::moduleHandler()->moduleExists('typed_identifier'));
      $this->assertSame([], \Drupal::config('typed_identifier.settings')->get('default_display_types'));
      \Drupal::service('module_installer')->uninstall(['typed_identifier']);
      $this->assertFalse(\Drupal::moduleHandler()->moduleExists('typed_identifier'));
    }
  }

}
