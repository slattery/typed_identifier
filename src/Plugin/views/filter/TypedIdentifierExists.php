<?php

namespace Drupal\typed_identifier\Plugin\views\filter;

use Drupal\Core\Form\FormStateInterface;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Service\TypedIdentifierFieldOptions;
use Drupal\views\Attribute\ViewsFilter;
use Drupal\views\Plugin\views\filter\FilterPluginBase;
use Drupal\views\Plugin\views\query\Sql;

/**
 * Filter by typed identifier existence in related entities.
 *
 * Uses an EXISTS subquery to efficiently filter entities that have matching
 * typed identifiers in a configurable target entity/field.
 */
#[ViewsFilter('typed_identifier_exists')]
class TypedIdentifierExists extends FilterPluginBase {

  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected IdentifierTypePluginManager $identifierTypeManager,
    protected TypedIdentifierFieldOptions $fieldOptions,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  protected function defineOptions() {
    $options = parent::defineOptions();
    $options['target_entity_type'] = ['default' => ''];
    $options['target_bundle'] = ['default' => ''];
    $options['target_field'] = ['default' => ''];
    $options['identifier_type'] = ['default' => ''];
    $options['require_published'] = ['default' => FALSE];
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function buildOptionsForm(&$form, FormStateInterface $form_state) {
    parent::buildOptionsForm($form, $form_state);

    // Entity type dropdown.
    // Only content is supported.
    $entity_type_options = $this->fieldOptions->getFields('node') ? ['node' => $this->t('Content')] : [];

    // If there's only one entity type, auto-select it and populate
    // dependent fields.
    $selected_entity_type = $this->options['target_entity_type'];
    if (empty($selected_entity_type) && count($entity_type_options) === 1) {
      $selected_entity_type = key($entity_type_options);
    }

    $form['target_entity_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Target entity type'),
      '#description' => $this->t('Select the entity type to check for matching identifiers.'),
      '#options' => $entity_type_options,
      '#default_value' => $selected_entity_type,
      '#required' => TRUE,
      '#weight' => -10,
    ];

    // Bundle dropdown.
    // Use the selected entity type (which may have been auto-selected above).
    $bundle_options = $selected_entity_type ? $this->fieldOptions->getBundles($selected_entity_type) : [];

    // If there's only one bundle, auto-select it.
    $selected_bundle = $this->options['target_bundle'];
    if (empty($selected_bundle) && count($bundle_options) === 1 && !empty($selected_entity_type)) {
      $selected_bundle = key($bundle_options);
    }

    $form['target_bundle'] = [
      '#type' => 'select',
      '#title' => $this->t('Target bundle'),
      '#description' => $this->t('Select the bundle to check for matching identifiers.'),
      '#options' => $bundle_options,
      '#default_value' => $selected_bundle,
      '#required' => TRUE,
      '#weight' => -9,
      '#empty_option' => $this->t('- Select an entity type first -'),
    ];

    // Field dropdown with ALL fields organized by bundle.
    $all_field_options = $selected_entity_type ? $this->fieldOptions->getFields($selected_entity_type) : [];

    $form['target_field'] = [
      '#type' => 'select',
      '#title' => $this->t('Target field'),
      '#description' => $this->t('Select the typed_identifier field to check for matching identifiers. Fields are grouped by content type.'),
      '#options' => $all_field_options,
      '#default_value' => $this->options['target_field'],
      '#required' => TRUE,
      '#weight' => -8,
      '#empty_option' => $this->t('- Select -'),
    ];

    $form['identifier_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Identifier type'),
      '#description' => $this->t('Optionally filter to match only a specific identifier type. Leave empty to match all types.'),
      '#options' => $this->identifierTypeManager->getOptions(),
      '#empty_option' => $this->t('- Any type -'),
      '#default_value' => $this->options['identifier_type'],
      '#required' => FALSE,
      '#weight' => -7,
    ];

    $form['require_published'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Limit to published content only'),
      '#description' => $this->t('If checked, only match identifiers from published nodes (status = 1).'),
      '#default_value' => $this->options['require_published'],
      '#weight' => -6,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function query() {
    $this->ensureMyTable();

    // Get configuration.
    $target_entity_type = $this->options['target_entity_type'];
    $target_bundle = $this->options['target_bundle'];
    $target_field = $this->options['target_field'];
    $identifier_type = $this->options['identifier_type'];

    // Validate configuration. Only entity type is 'node' for now.
    if (!$this->query instanceof Sql || $target_entity_type !== 'node' || empty($target_field)) {
      return;
    }

    // The name of this filter is that of the URN column with a suffix.
    $source_urn = $this->tableAlias . '.' . preg_replace('/_exists$/', '', $this->realField);

    // Placeholders from the query, so that a view can have several of these
    // filters.
    $args = [];
    $sql = "SELECT 1 FROM {node__$target_field} t2";
    if ($this->options['require_published']) {
      $sql .= " INNER JOIN {node_field_data} nfd ON t2.entity_id = nfd.nid AND nfd.status = 1";
    }
    $sql .= " WHERE t2.{$target_field}_urn = $source_urn";
    // Identifiers that are not valid have no URN.
    $sql .= " AND $source_urn <> ''";
    if (!empty($target_bundle)) {
      $placeholder = $this->placeholder();
      $sql .= " AND t2.bundle = $placeholder";
      $args[$placeholder] = $target_bundle;
    }
    if (!empty($identifier_type)) {
      $placeholder = $this->placeholder();
      $sql .= " AND t2.{$target_field}_itemtype = $placeholder";
      $args[$placeholder] = $identifier_type;
    }
    $this->query->addWhereExpression($this->options['group'], "EXISTS ($sql)", $args);
  }

}
