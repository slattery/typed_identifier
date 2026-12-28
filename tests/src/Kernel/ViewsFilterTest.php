<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Views filters.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class ViewsFilterTest extends ViewsTestBase {

  /**
   * Tests the filters by type and value.
   */
  public function testBasicFilters(): void {
    $this->assertSame(['By Ann', 'By nobody'], $this->titles([
      'filters' => ['field_output_ids_itemtype' => ['value' => ['doi' => 'doi']]],
    ]));
    $this->assertSame(['By nobody'], $this->titles([
      'filters' => ['field_output_ids_itemvalue' => ['value' => '10.1234/none']],
    ]));
  }

  /**
   * Tests the filter for identifiers that exist in another entity.
   */
  public function testExists(): void {
    $titles = fn (array $options): array => array_values(array_unique($this->titles([
      'filters' => [
        'field_output_ids_urn_exists' => $options + [
          'target_entity_type' => 'node',
          'target_bundle' => 'profile',
          'target_field' => 'field_profile_ids',
        ],
      ],
    ])));
    $this->assertSame(['By Ann', 'By Ann and Bob', 'By Eve'], $titles([]));
    $this->assertSame(['By Ann', 'By Ann and Bob'], $titles(['require_published' => TRUE]));
    $this->assertSame(['By Ann and Bob'], $titles(['identifier_type' => 'netid']));
    $this->assertSame([], $titles(['target_bundle' => 'output']));
  }

  /**
   * Tests that a view can have several filters for existing identifiers.
   */
  public function testSeveralExistsFilters(): void {
    $options = [
      'field' => 'field_output_ids_urn_exists',
      'target_entity_type' => 'node',
      'target_bundle' => 'profile',
      'target_field' => 'field_profile_ids',
    ];
    // One row for each identifier. With two filters on the same table, they
    // apply to the same identifier.
    $this->assertSame(['By Ann and Bob'], $this->titles([
      'filters' => [
        'any' => $options,
        'netid' => ['identifier_type' => 'netid'] + $options,
      ],
    ]));
    $this->assertSame([], $this->titles([
      'filters' => [
        'orcid' => ['identifier_type' => 'orcid'] + $options,
        'netid' => ['identifier_type' => 'netid'] + $options,
      ],
    ]));
  }

}
