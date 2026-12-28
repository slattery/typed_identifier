<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides a Scopus Author ID identifier type.
 */
#[IdentifierType(
  id: 'scopus',
  label: new TranslatableMarkup('Scopus'),
  prefix: 'https://www.scopus.com/authid/detail.uri?authorId=',
  validation_regex: '^\d+$',
  description: new TranslatableMarkup('Scopus Author Identifier'),
)]
class ScopusIdentifierType extends IdentifierTypePluginBase {

}
