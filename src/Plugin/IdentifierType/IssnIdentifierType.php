<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides an ISSN identifier type.
 */
#[IdentifierType(
  id: 'issn',
  label: new TranslatableMarkup('ISSN'),
  prefix: 'https://portal.issn.org/resource/ISSN/',
  validation_regex: '^\d{4}-\d{3}[0-9X]$',
  description: new TranslatableMarkup('International Standard Serial Number'),
)]
class IssnIdentifierType extends IdentifierTypePluginBase {

}
