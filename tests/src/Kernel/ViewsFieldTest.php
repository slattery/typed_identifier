<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Form\FormState;
use Drupal\node\NodeInterface;
use Drupal\views\Entity\View;
use Drupal\views_ui\ViewUI;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Views fields and the options of all Views plugins.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class ViewsFieldTest extends ViewsTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['block', 'path_alias', 'views_ui'];

  /**
   * Tests the formats of the type and the value.
   */
  public function testFields(): void {
    $this->createNode('output', 'Custom', [['generic:arxiv', '<b>1</b>']]);
    $show = function (array $type, array $value): array {
      $view = $this->runView([
        'filters' => ['field_output_ids_itemtype' => ['value' => ['doi' => 'doi', 'generic' => 'generic']]],
        'fields' => ['field_output_ids_itemtype' => $type, 'field_output_ids_itemvalue' => $value],
      ]);
      $rows = [];
      foreach (array_keys($view->result) as $index) {
        $rows[] = $view->style_plugin->getField($index, 'field_output_ids_itemtype') . ': ' . $view->style_plugin->getField($index, 'field_output_ids_itemvalue');
      }
      return $rows;
    };
    $this->assertSame(['DOI: 10.1234/ann', 'DOI: 10.1234/none', 'Custom: &lt;b&gt;1&lt;/b&gt;'], $show([], []));
    $this->assertSame(
      ['doi: https://doi.org/10.1234/ann', 'doi: https://doi.org/10.1234/none', 'generic: &lt;b&gt;1&lt;/b&gt;'],
      $show(['display_format' => 'id'], ['display_format' => 'prefix']),
    );
    $only_doi = ['filter_types' => ['doi' => 'doi', 'generic' => '0']];
    $this->assertSame([
      'DOI: <a href="https://doi.org/10.1234/ann" rel="nofollow">10.1234/ann</a>',
      'DOI: <a href="https://doi.org/10.1234/none" rel="nofollow">10.1234/none</a>',
      ': ',
    ], $show($only_doi, ['display_format' => 'link'] + $only_doi));
  }

  /**
   * Tests saving a view with all plugins, which checks the config schema.
   */
  public function testConfigSchema(): void {
    $view = $this->createView([
      'fields' => ['field_output_ids_itemtype' => [], 'field_output_ids_itemvalue' => []],
      'filters' => ['field_output_ids_itemtype' => ['value' => ['doi' => 'doi']], 'field_output_ids_urn_exists' => []],
      'arguments' => ['field_output_ids_entity_match' => []],
      'relationships' => ['field_output_ids_relationship' => []],
    ]);
    $this->installConfig(['views']);
    // Add the default values of all options.
    $executable = $view->getExecutable();
    $executable->initHandlers();
    $display = &$view->getDisplay('default')['display_options'];
    foreach (['fields' => 'field', 'filters' => 'filter', 'arguments' => 'argument', 'relationships' => 'relationship'] as $key => $type) {
      foreach ($executable->$type as $id => $handler) {
        if (str_starts_with($id, 'field_output_ids')) {
          $display[$key][$id] = $handler->options + ['plugin_id' => $handler->getPluginId()];
          $form = [];
          $handler->buildOptionsForm($form, (new FormState())->set('view', new ViewUI($view)));
          $this->assertNotSame([], $form);
        }
      }
    }
    $view->set('display', ['default' => ['display_options' => $display] + $view->getDisplay('default')]);
    $this->assertSame(SAVED_NEW, $view->save());
  }

  /**
   * Tests that the example view can be imported and that it works.
   */
  public function testExampleView(): void {
    $this->createField('basic_profile', 'field_profile_typed_ids');
    $this->createField('research_output', 'field_author_typed_ids');
    $create = function (string $bundle, string $field, string $title): NodeInterface {
      $node = $this->newNode($bundle, $title);
      $node->set($field, [['itemtype' => 'openalex', 'itemvalue' => 'A5000537533']])->save();
      return $node;
    };
    $profile = $create('basic_profile', 'field_profile_typed_ids', 'Profile');
    $output = $create('research_output', 'field_author_typed_ids', 'Research');

    $path = $this->container->get('extension.list.module')->getPath('typed_identifier');
    $view = View::create(Yaml::decode(file_get_contents("$path/examples/views.view.research_outputs_by_profile.yml")));
    $view->save();
    $executable = $view->getExecutable();
    $executable->setArguments([$profile->id()]);
    $executable->execute();
    $this->assertSame([$output->id()], array_map(fn ($row) => $row->_entity->id(), $executable->result));
  }

}
