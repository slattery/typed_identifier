<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides a PubMed ID identifier type.
 */
#[IdentifierType(
  id: 'pmid',
  label: new TranslatableMarkup('PubMed'),
  prefix: 'https://pubmed.ncbi.nlm.nih.gov/',
  validation_regex: '^\d+$',
  description: new TranslatableMarkup('PubMed Unique Identifier'),
)]
class PubmedIdentifierType extends IdentifierTypePluginBase {

}
