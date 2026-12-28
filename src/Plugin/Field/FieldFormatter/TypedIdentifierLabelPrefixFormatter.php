<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Formatter that displays label: prefix + itemvalue.
 */
#[FieldFormatter(
  id: 'typed_identifier_label_prefix',
  label: new TranslatableMarkup('Label + Prefix'),
  field_types: ['typed_identifier'],
)]
class TypedIdentifierLabelPrefixFormatter extends TypedIdentifierFormatterBase {

}
