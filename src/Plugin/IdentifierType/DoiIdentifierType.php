<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides a DOI identifier type.
 */
#[IdentifierType(
  id: 'doi',
  label: new TranslatableMarkup('DOI'),
  prefix: 'https://doi.org/',
  validation_regex: '^10\.\d{4,}\/[^\s]+$',
  description: new TranslatableMarkup('Digital Object Identifier'),
)]
class DoiIdentifierType extends IdentifierTypePluginBase {

}
