<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\node\NodeInterface;

/**
 * Formatter that displays the ID of matching content.
 */
#[FieldFormatter(
  id: 'typed_identifier_entity_id',
  label: new TranslatableMarkup('Entity ID (via typed identifier)'),
  field_types: ['typed_identifier'],
)]
class TypedIdentifierEntityIdFormatter extends TypedIdentifierEntityFormatterBase {

  /**
   * {@inheritdoc}
   */
  protected function viewMatch(NodeInterface $node): array {
    return ['#plain_text' => $node->id()];
  }

}
