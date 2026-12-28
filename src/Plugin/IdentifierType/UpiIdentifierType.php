<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides a UPI identifier type.
 */
#[IdentifierType(
  id: 'upi',
  label: new TranslatableMarkup('UPI'),
  validation_regex: '^\d+$',
  description: new TranslatableMarkup('UPI Number'),
)]
class UpiIdentifierType extends IdentifierTypePluginBase {

}
