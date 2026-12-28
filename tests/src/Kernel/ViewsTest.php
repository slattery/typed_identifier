<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\node\NodeInterface;
use Drupal\views\Entity\View;
use Drupal\views\ViewExecutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Views plugins.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class ViewsTest extends TypedIdentifierTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['views'];

  protected const ORCID_ANN = '0000-0000-0000-0001';
  protected const ORCID_BOB = '0000-0000-0000-0002';
  protected const ORCID_EVE = '0000-0000-0000-0003';

  /**
   * The profiles, by name.
   *
   * @var \Drupal\node\NodeInterface[]
   */
  protected array $profiles;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->profiles = [
      'Ann' => $this->createNode('profile', 'Ann', [['orcid', self::ORCID_ANN], ['netid', 'ann1']]),
      'Bob' => $this->createNode('profile', 'Bob', [['orcid', self::ORCID_BOB]]),
      'Eve' => $this->createNode('profile', 'Eve', [['orcid', self::ORCID_EVE]], ['status' => NodeInterface::NOT_PUBLISHED]),
    ];
    $this->createNode('output', 'By Ann', [['orcid', self::ORCID_ANN], ['doi', '10.1234/ann']]);
    $this->createNode('output', 'By Ann and Bob', [['orcid', self::ORCID_ANN], ['orcid', self::ORCID_BOB], ['netid', 'ann1']]);
    $this->createNode('output', 'By Eve', [['orcid', self::ORCID_EVE]]);
    $this->createNode('output', 'By nobody', [['doi', '10.1234/none']]);
  }

  /**
   * Creates a view of outputs, sorted by ID.
   *
   * @param array $handlers
   *   Handlers by type (filters, arguments and so on) and ID. The table is that
   *   of the outputs' identifiers, unless it is given.
   */
  protected function createView(array $handlers): View {
    foreach ($handlers as &$group) {
      foreach ($group as $id => &$handler) {
        $handler += ['id' => $id, 'table' => 'node__field_output_ids', 'field' => $id];
      }
    }
    unset($group, $handler);
    $handlers['filters']['type'] = [
      'id' => 'type',
      'table' => 'node_field_data',
      'field' => 'type',
      'plugin_id' => 'bundle',
      'value' => ['output' => 'output'],
    ];
    $handlers['sorts']['nid'] = ['id' => 'nid', 'table' => 'node_field_data', 'field' => 'nid', 'plugin_id' => 'standard'];
    return View::create([
      'id' => 'test',
      'label' => 'Test',
      'base_table' => 'node_field_data',
      'base_field' => 'nid',
      'display' => [
        'default' => [
          'id' => 'default',
          'display_title' => 'Default',
          'display_plugin' => 'default',
          'position' => 0,
          'display_options' => $handlers + [
            'fields' => [
              'title' => ['id' => 'title', 'table' => 'node_field_data', 'field' => 'title', 'plugin_id' => 'field'],
            ],
          ],
        ],
      ],
    ]);
  }

  /**
   * Runs a view.
   */
  protected function runView(array $handlers, array $arguments = []): ViewExecutable {
    $view = $this->createView($handlers)->getExecutable();
    $view->setArguments($arguments);
    $view->execute();
    $this->assertArrayNotHasKey('fail_reason', $view->build_info);
    return $view;
  }

  /**
   * Runs a view and returns the titles.
   */
  protected function titles(array $handlers, array $arguments = []): array {
    return array_map(fn ($row): string => $row->_entity->label(), $this->runView($handlers, $arguments)->result);
  }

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
   * Tests the contextual filter for matching entities.
   */
  public function testEntityMatch(): void {
    $titles = fn (array $options, mixed $argument): array => $this->titles([
      'arguments' => ['field_output_ids_entity_match' => $options + ['source_field' => 'field_profile_ids', 'identifier_type' => 'orcid']],
    ], [$argument]);

    $this->assertSame(['By Ann', 'By Ann and Bob'], $titles([], $this->profiles['Ann']->id()));
    $this->assertSame(['By Ann and Bob'], $titles([], $this->profiles['Bob']->id()));
    $this->assertSame(['By Ann and Bob'], $titles(['identifier_type' => 'netid'], $this->profiles['Ann']->id()));
    $this->assertSame(['By Eve'], $titles([], $this->profiles['Eve']->id()));
    $this->assertSame([], $titles(['require_published' => TRUE], $this->profiles['Eve']->id()));
    // Nothing is found without a profile, its field or its identifiers.
    $this->assertSame([], $titles([], 999));
    $this->assertSame([], $titles([], 'x'));
    $this->assertSame([], $titles(['source_field' => ''], $this->profiles['Ann']->id()));
    $this->assertSame([], $titles(['source_field' => 'field_output_ids'], $this->profiles['Ann']->id()));
    $this->assertSame([], $titles(['identifier_type' => 'isbn'], $this->profiles['Ann']->id()));
  }

  /**
   * Tests matching all identifiers of the entity.
   */
  public function testEntityMatchAll(): void {
    $titles = $this->titles([
      'arguments' => ['field_output_ids_entity_match' => ['source_field' => 'field_profile_ids', 'match_all' => TRUE]],
    ], [$this->profiles['Ann']->id()]);
    $this->assertSame(['By Ann and Bob'], array_values(array_unique($titles)));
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

}
