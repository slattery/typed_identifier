<?php

namespace Drupal\typed_identifier\Plugin\views\filter;

use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\views\Attribute\ViewsFilter;
use Drupal\views\Plugin\views\filter\InOperator;

/**
 * Filter handler for typed identifier itemtype.
 */
#[ViewsFilter('typed_identifier_itemtype')]
class TypedIdentifierItemtype extends InOperator {

  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected IdentifierTypePluginManager $identifierTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public function getValueOptions() {
    $this->valueOptions ??= $this->identifierTypeManager->getOptions();
    return $this->valueOptions;
  }

}
