<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides a Web URL identifier type.
 */
#[IdentifierType(
  id: 'url',
  label: new TranslatableMarkup('URL'),
  validation_regex: '^https?:\/\/[^\s]*$',
  description: new TranslatableMarkup('Full web URL (no ftp etc., no prefix)'),
)]
class UrlIdentifierType extends IdentifierTypePluginBase {

}
