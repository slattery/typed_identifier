<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides an OpenAlex ID identifier type.
 */
#[IdentifierType(
  id: 'openalex',
  label: new TranslatableMarkup('OpenAlex'),
  prefix: 'https://openalex.org/',
  validation_regex: '^[WAICVPFS]\d{2,10}$',
  description: new TranslatableMarkup('OpenAlex Identifier'),
)]
class OpenAlexIdentifierType extends IdentifierTypePluginBase {

}
