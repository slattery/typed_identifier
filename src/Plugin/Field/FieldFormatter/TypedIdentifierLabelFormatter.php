<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Formatter that displays label: itemvalue.
 */
#[FieldFormatter(
  id: 'typed_identifier_label',
  label: new TranslatableMarkup('Label'),
  field_types: ['typed_identifier'],
)]
class TypedIdentifierLabelFormatter extends TypedIdentifierFormatterBase {

  /**
   * {@inheritdoc}
   */
  protected const SHOW_PREFIX = FALSE;

}
