<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;

/**
 * Base class: profiles and outputs that share typed identifiers.
 */
abstract class TypedIdentifierTestBase extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'node',
    'typed_identifier',
  ];

  /**
   * The custom labels of the fields.
   */
  protected const LABELS = [
    ['key' => 'arxiv', 'label' => 'arXiv Preprint'],
    ['key' => 'custom_id_1', 'label' => 'My Custom Type'],
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'filter', 'node', 'typed_identifier']);
    $this->createField('profile', 'field_profile_ids');
    $this->createField('output', 'field_output_ids');
    // Not user 1, who may see everything.
    $this->setUpCurrentUser(['uid' => 2], ['access content']);
  }

  /**
   * Creates a content type, if needed, with a typed identifier field.
   */
  protected function createField(string $bundle, string $name, array $settings = []): FieldConfig {
    if (!NodeType::load($bundle)) {
      NodeType::create(['type' => $bundle, 'name' => ucfirst($bundle)])->save();
    }
    if (!FieldStorageConfig::loadByName('node', $name)) {
      FieldStorageConfig::create([
        'field_name' => $name,
        'entity_type' => 'node',
        'type' => 'typed_identifier',
        'cardinality' => -1,
      ])->save();
    }
    $field = FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => $bundle,
      'label' => 'Identifiers',
      'settings' => $settings + ['custom_generic_labels' => self::LABELS],
    ]);
    $field->save();
    return $field;
  }

  /**
   * Creates a node with identifiers, without saving it.
   *
   * @param string $bundle
   *   The content type: profile or output.
   * @param string $title
   *   The title.
   * @param string[][] $identifiers
   *   Pairs of a type and a value.
   * @param array $values
   *   Other values for the node.
   */
  protected function newNode(string $bundle, string $title, array $identifiers = [], array $values = []): NodeInterface {
    return Node::create($values + [
      'type' => $bundle,
      'title' => $title,
      "field_{$bundle}_ids" => array_map(fn (array $pair): array => [
        'itemtype' => $pair[0],
        'itemvalue' => $pair[1],
      ], $identifiers),
    ]);
  }

  /**
   * Creates and saves a node with identifiers.
   *
   * @see ::newNode()
   */
  protected function createNode(string $bundle, string $title, array $identifiers = [], array $values = []): NodeInterface {
    $node = $this->newNode($bundle, $title, $identifiers, $values);
    $node->save();
    return $this->reload($node);
  }

  /**
   * Loads a node again from the database.
   */
  protected function reload(NodeInterface $node): NodeInterface {
    $storage = $this->container->get('entity_type.manager')->getStorage('node');
    $storage->resetCache();
    $node = $storage->load($node->id());
    $this->assertInstanceOf(NodeInterface::class, $node);
    return $node;
  }

}
