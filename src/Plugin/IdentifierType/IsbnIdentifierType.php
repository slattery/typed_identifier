<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides an ISBN identifier type.
 */
#[IdentifierType(
  id: 'isbn',
  label: new TranslatableMarkup('ISBN'),
  prefix: 'https://isbnsearch.org/isbn/',
  validation_regex: '^(?:97[89])?\d{9}[\dX]$',
  description: new TranslatableMarkup('International Standard Book Number'),
)]
class IsbnIdentifierType extends IdentifierTypePluginBase {

}
