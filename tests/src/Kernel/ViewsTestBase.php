<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\node\NodeInterface;
use Drupal\views\Entity\View;
use Drupal\views\ViewExecutable;

/**
 * Base class for tests of the Views plugins.
 */
abstract class ViewsTestBase extends TypedIdentifierTestBase {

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
    $this->createNode('output', 'By Ann and Bob', [
      ['orcid', self::ORCID_ANN],
      ['orcid', self::ORCID_BOB],
      ['netid', 'ann1'],
    ]);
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
    $handlers['sorts']['nid'] = [
      'id' => 'nid',
      'table' => 'node_field_data',
      'field' => 'nid',
      'plugin_id' => 'standard',
    ];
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
              'title' => [
                'id' => 'title',
                'table' => 'node_field_data',
                'field' => 'title',
                'plugin_id' => 'field',
              ],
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

}
