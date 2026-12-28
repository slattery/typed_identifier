<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\Component\Serialization\Yaml;
use Drupal\migrate\MigrateExecutable;
use Drupal\migrate\Plugin\MigrationInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests importing identifiers with the example migration.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class MigrateTest extends TypedIdentifierTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['migrate'];

  /**
   * Tests the example migration, with its example data.
   */
  public function testExample(): void {
    $path = $this->container->get('extension.list.module')->getPath('typed_identifier');
    $definition = Yaml::decode(file_get_contents("$path/examples/migrate_plus.migration.typed_identifier_example.yml"));
    foreach (array_keys($definition['process']) as $field) {
      if (str_starts_with($field, 'field_')) {
        $this->createField('article', $field);
      }
    }
    $empty = [
      'doi_url' => '',
      'orcid_id' => '',
      'isbn' => '',
      'identifier_type' => '',
      'identifier_value' => '',
      'multi_identifiers' => '',
    ];
    $definition['source'] = [
      'plugin' => 'embedded_data',
      'ids' => ['id' => ['type' => 'integer']],
      'data_rows' => [
        [
          'id' => 1,
          'title' => 'Sample Paper',
          'doi_url' => 'https://doi.org/10.1234/example',
          'orcid_id' => '0000-0001-2345-6789',
          'isbn' => '9783161484100',
        ] + $empty,
        [
          'id' => 2,
          'title' => 'Another Paper',
          'identifier_type' => 'pmid',
          'identifier_value' => '12345678',
          'multi_identifiers' => '[{"type":"doi","value":"10.5678/test"},{"type":"openalex","value":"W2741809807"}]',
        ] + $empty,
      ],
    ];
    $migration = $this->container->get('plugin.manager.migration')->createStubMigration($definition);
    $this->assertSame(MigrationInterface::RESULT_COMPLETED, (new MigrateExecutable($migration))->import());
    $this->assertSame([], iterator_to_array($migration->getIdMap()->getMessages()));

    $urns = [];
    foreach ($this->container->get('entity_type.manager')->getStorage('node')->loadMultiple() as $node) {
      foreach ($node->getFields() as $name => $items) {
        if ($items->getFieldDefinition()->getType() === 'typed_identifier' && !$items->isEmpty()) {
          $urns[$node->label()][substr($name, 6)] = implode(' ', array_column(iterator_to_array($items), 'urn'));
        }
      }
      ksort($urns[$node->label()]);
    }
    $this->assertSame([
      'Sample Paper' => [
        'conditional_identifier' => 'doi:10.1234/example',
        'doi' => 'doi:10.1234/example',
        'isbn' => 'isbn:9783161484100',
        'orcid' => 'orcid:0000-0001-2345-6789',
        'processed_doi' => 'doi:10.1234/example',
        'static_identifier' => 'generic:custom-id-1:static-id-123',
      ],
      'Another Paper' => [
        'dynamic_identifier' => 'pmid:12345678',
        'identifiers' => 'doi:10.5678/test openalex:w2741809807',
        'static_identifier' => 'generic:custom-id-1:static-id-123',
      ],
    ], $urns);
  }

}
