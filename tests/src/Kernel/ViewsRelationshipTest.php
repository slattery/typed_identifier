<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Views relationship.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class ViewsRelationshipTest extends ViewsTestBase {

  /**
   * Tests the relationship to entities with the same identifier.
   */
  public function testRelationship(): void {
    $rows = function (array $options): array {
      $view = $this->runView([
        'relationships' => [
          'field_output_ids_relationship' => $options + [
            'required' => TRUE,
            'target_bundle' => 'profile',
            'target_field' => 'field_profile_ids',
          ],
        ],
        'fields' => [
          'title' => ['table' => 'node_field_data', 'plugin_id' => 'field'],
          'title_1' => [
            'table' => 'node_field_data',
            'field' => 'title',
            'plugin_id' => 'field',
            'relationship' => 'field_output_ids_relationship',
          ],
        ],
      ]);
      $rows = [];
      foreach (array_keys($view->result) as $index) {
        $rows[] = strip_tags($view->style_plugin->getField($index, 'title') . ' > ' . $view->style_plugin->getField($index, 'title_1'));
      }
      sort($rows);
      return $rows;
    };
    $this->assertSame([
      'By Ann > Ann',
      'By Ann and Bob > Ann',
      'By Ann and Bob > Bob',
      'By Eve > Eve',
    ], $rows(['identifier_type' => 'orcid']));
    $this->assertSame(['By Ann and Bob > Ann'], $rows(['identifier_type' => 'netid']));
    $this->assertSame([
      'By Ann > Ann',
      'By Ann and Bob > Ann',
      'By Ann and Bob > Bob',
    ], $rows(['identifier_type' => 'orcid', 'require_published' => TRUE]));
  }

  /**
   * Tests that identifiers that are not valid never match.
   */
  public function testInvalidIdentifiers(): void {
    $this->createNode('profile', 'Invalid profile', [['doi', 'nope']]);
    $this->createNode('output', 'Invalid output', [['orcid', 'nope']]);
    $target = [
      'target_entity_type' => 'node',
      'target_bundle' => 'profile',
      'target_field' => 'field_profile_ids',
    ];
    $this->assertNotContains('Invalid output', $this->titles([
      'filters' => ['field_output_ids_urn_exists' => $target],
    ]));
    $this->assertNotContains('Invalid output', $this->titles([
      'relationships' => ['field_output_ids_relationship' => ['required' => TRUE] + $target],
    ]));
  }

}
