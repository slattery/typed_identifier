<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldType;

use Drupal\Core\Field\FieldItemList;
use Drupal\Core\Field\FieldItemListInterface;

/**
 * A list of typed identifiers.
 */
class TypedIdentifierItemList extends FieldItemList {

  /**
   * {@inheritdoc}
   *
   * Compares the identifiers as they are stored. Core ignores the URN, which is
   * a computed property, so it would not save a change of the custom label.
   */
  public function equals(FieldItemListInterface $list_to_compare) {
    $normalize = function (FieldItemListInterface $list): array {
      $values = [];
      foreach ($list as $item) {
        $values[] = ($item instanceof TypedIdentifierItem ? $item->getNormalized() : NULL) ?? $item->getValue();
      }
      return $values;
    };
    return $normalize($this) == $normalize($list_to_compare);
  }

}
