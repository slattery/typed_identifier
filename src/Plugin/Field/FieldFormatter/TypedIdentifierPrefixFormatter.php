<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Formatter that displays prefix + itemvalue.
 */
#[FieldFormatter(
  id: 'typed_identifier_prefix',
  label: new TranslatableMarkup('Prefix'),
  field_types: ['typed_identifier'],
)]
class TypedIdentifierPrefixFormatter extends TypedIdentifierFormatterBase {

  /**
   * {@inheritdoc}
   */
  protected const SHOW_LABEL = FALSE;

}
