<?php

declare(strict_types=1);

namespace Drupal\typed_identifier\Service;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Lists bundles and typed identifier fields, as options for settings forms.
 */
class TypedIdentifierFieldOptions {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityFieldManagerInterface $entityFieldManager,
    protected EntityTypeBundleInfoInterface $bundleInfo,
  ) {}

  /**
   * Returns the bundles of an entity type.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   *
   * @return array
   *   The labels, keyed by bundle.
   */
  public function getBundles(string $entity_type_id): array {
    return array_map(fn (array $info) => $info['label'], $this->bundleInfo->getBundleInfo($entity_type_id));
  }

  /**
   * Returns the typed identifier fields of an entity type.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   *
   * @return array
   *   The field labels, keyed by field name and grouped by the label of the
   *   bundle. If the entity type has no bundles, they are not grouped.
   */
  public function getFields(string $entity_type_id): array {
    $entity_type = $this->entityTypeManager->getDefinition($entity_type_id, FALSE);
    if (!$entity_type) {
      return [];
    }
    $options = [];
    foreach ($this->entityFieldManager->getFieldMapByFieldType('typed_identifier')[$entity_type_id] ?? [] as $name => $info) {
      foreach ($info['bundles'] as $bundle) {
        $label = $this->entityFieldManager->getFieldDefinitions($entity_type_id, $bundle)[$name]->getLabel();
        if ($entity_type->getBundleEntityType()) {
          $options[(string) ($this->getBundles($entity_type_id)[$bundle] ?? $bundle)][$name] = $label;
        }
        else {
          $options[$name] = $label;
        }
      }
    }
    ksort($options);
    return $options;
  }

}
