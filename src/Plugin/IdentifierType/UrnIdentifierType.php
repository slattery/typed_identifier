<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides a URN identifier type.
 */
#[IdentifierType(
  id: 'urn',
  label: new TranslatableMarkup('URN'),
  validation_regex: '^urn:[a-z0-9][a-z0-9-]{0,31}:[A-Za-z0-9()+,\-.:=@;$_!*\'%/?#]+$',
  description: new TranslatableMarkup('Uniform Resource Name'),
)]
class UrnIdentifierType extends IdentifierTypePluginBase {

  /**
   * {@inheritdoc}
   *
   * Here "urn:" is a part of the identifier. Only what follows the namespace
   * can be case-sensitive.
   */
  public function normalize(string $value): string {
    return preg_replace_callback('/^urn:[^:]*:/i', fn (array $matches): string => strtolower($matches[0]), $value);
  }

}
