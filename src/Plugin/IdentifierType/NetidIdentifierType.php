<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides a NetID identifier type.
 */
#[IdentifierType(
  id: 'netid',
  label: new TranslatableMarkup('NetID'),
  validation_regex: '^[a-zA-Z0-9_]*$',
  description: new TranslatableMarkup('NetID'),
)]
class NetidIdentifierType extends IdentifierTypePluginBase {

}
