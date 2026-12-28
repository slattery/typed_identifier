<?php

namespace Drupal\typed_identifier\Plugin\views\relationship;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Service\TypedIdentifierFieldOptions;
use Drupal\views\Attribute\ViewsRelationship;
use Drupal\views\Plugin\views\display\DisplayPluginBase;
use Drupal\views\Plugin\views\query\Sql;
use Drupal\views\Plugin\views\relationship\RelationshipPluginBase;
use Drupal\views\Plugin\ViewsHandlerManager;
use Drupal\views\ViewExecutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Relationship handler for typed identifiers.
 */
#[ViewsRelationship('typed_identifier_relationship')]
class TypedIdentifierRelationship extends RelationshipPluginBase {

  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected IdentifierTypePluginManager $identifierTypeManager,
    protected TypedIdentifierFieldOptions $fieldOptions,
    protected EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'plugin.manager.views.join')]
    protected ViewsHandlerManager $joinManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public function init(ViewExecutable $view, DisplayPluginBase $display, ?array &$options = NULL) {
    parent::init($view, $display, $options);

    // Store the source field table name.
    // This is $this->table which is the field table (e.g., node__field_authors_typed_ids).
    // We need this later in query() to build the correct alias.
    $this->definition['source_field_table'] = $this->table;
    $this->definition['source_field'] = $this->definition['field_name'] ?? $this->definition['base field'];

    // Dynamically set the 'base' and 'entity_type' in the definition
    // based on the configured target entity type.
    // This tells Views which entity's fields to expose in the UI.
    if (!empty($this->options['target_entity_type'])) {
      try {
        $target_entity_definition = $this->entityTypeManager->getDefinition($this->options['target_entity_type']);
        $this->definition['base'] = $target_entity_definition->getDataTable() ?: $target_entity_definition->getBaseTable();
        $this->definition['entity_type'] = $this->options['target_entity_type'];
        $this->definition['base field'] = $target_entity_definition->getKey('id');
      }
      catch (\Exception $e) {
        // Entity type doesn't exist, leave definition as-is.
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function defineOptions() {
    $options = parent::defineOptions();
    $options['identifier_type'] = ['default' => ''];
    $options['target_entity_type'] = ['default' => 'node'];
    $options['target_bundle'] = ['default' => ''];
    $options['target_field'] = ['default' => ''];
    $options['require_published'] = ['default' => FALSE];
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function buildOptionsForm(&$form, FormStateInterface $form_state) {
    parent::buildOptionsForm($form, $form_state);

    $form['identifier_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Identifier type'),
      '#description' => $this->t('Optionally filter to match only a specific identifier type. Leave empty to match all types via URN.'),
      '#options' => $this->identifierTypeManager->getOptions(),
      '#empty_option' => $this->t('- Any type -'),
      '#default_value' => $this->options['identifier_type'],
      '#required' => FALSE,
      '#weight' => -10,
    ];

    // Limit to nodes only for simplicity.
    $form['target_entity_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Target entity type'),
      '#description' => $this->t('Select the entity type to relate to.'),
      '#options' => ['node' => $this->t('Content')],
      '#default_value' => 'node',
      '#required' => TRUE,
      '#weight' => -9,
    ];

    $form['target_bundle'] = [
      '#type' => 'select',
      '#title' => $this->t('Target bundle'),
      '#description' => $this->t('Select the content type to relate to.'),
      '#options' => $this->fieldOptions->getBundles('node'),
      '#default_value' => $this->options['target_bundle'],
      '#required' => TRUE,
      '#weight' => -8,
    ];

    $form['target_field'] = [
      '#type' => 'select',
      '#title' => $this->t('Target field'),
      '#description' => $this->t('Select which typed_identifier field on the target entity to join to. Fields are grouped by content type.'),
      '#options' => $this->fieldOptions->getFields('node'),
      '#default_value' => $this->options['target_field'],
      '#required' => TRUE,
      '#weight' => -7,
      '#empty_option' => $this->t('- Select -'),
    ];

    $form['require_published'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Require published content'),
      '#description' => $this->t('If checked, only join to published nodes (status = 1).'),
      '#default_value' => $this->options['require_published'],
      '#weight' => -6,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function query() {
    // Get configuration.
    $identifier_type = $this->options['identifier_type'];
    $target_entity_type = $this->options['target_entity_type'];
    $target_bundle = $this->options['target_bundle'];
    $target_field = $this->options['target_field'];
    $require_published = $this->options['require_published'];

    // Validate configuration. Only nodes supported.
    if (!$this->query instanceof Sql || $target_entity_type !== 'node' || empty($target_field)) {
      return;
    }

    // Get the SOURCE field table (stored in init()).
    $source_field_table = $this->definition['source_field_table'] ?? $this->table;
    $source_field = $this->definition['source_field'] ?? $this->definition['field_name'];
    $source_urn_field = $source_field . '_urn';

    // Calculate target entity base table and key field.
    $target_entity_definition = $this->entityTypeManager->getDefinition($target_entity_type);
    $target_base_table = $target_entity_definition->getDataTable() ?: $target_entity_definition->getBaseTable();
    $target_base_field = $target_entity_definition->getKey('id');

    // Build target field table name.
    $target_field_table = 'node__' . $target_field;
    $target_urn_field = $target_field . '_urn';
    $target_itemtype_field = $target_field . '_itemtype';

    // Ensure the relationship's source table (source field table) is in the query.
    // This call adds the source field table and returns its alias.
    $source_alias = $this->query->ensureTable($source_field_table, $this->relationship);

    // Determine join type based on required option.
    $join_type = !empty($this->options['required']) ? 'INNER' : 'LEFT';

    // FIRST JOIN: Source field table to target field table (via URN matching).
    // Build join definition.
    $first_join_def = [
      'table' => $target_field_table,
      'field' => $target_urn_field,
      'left_table' => $source_alias,
      'left_field' => $source_urn_field,
      'type' => $join_type,
      'extra' => [
        [
          'field' => 'deleted',
          'value' => 0,
          'numeric' => TRUE,
        ],
        // Identifiers that are not valid have no URN.
        [
          'field' => $target_urn_field,
          'value' => '',
          'operator' => '<>',
        ],
      ],
    ];

    // Add itemtype filtering if specified.
    if (!empty($identifier_type)) {
      $first_join_def['extra'][] = [
        'field' => $target_itemtype_field,
        'value' => $identifier_type,
      ];
    }

    // Create the join and add the table to the query.
    $first_join = $this->joinManager->createInstance('standard', $first_join_def);
    $target_field_alias = $this->query->addTable($target_field_table, $this->relationship, $first_join);

    // SECOND JOIN: Target field table to target entity base table.
    // This is the join that exposes the related entity's fields.

    // Build join definition.
    $second_join_def = [
      'table' => $target_base_table,
      'field' => $target_base_field,
      'left_table' => $target_field_alias,
      'left_field' => 'entity_id',
      'type' => $join_type,
      'adjusted' => TRUE,
      'extra' => [],
    ];

    // Add bundle condition.
    if (!empty($target_bundle)) {
      $second_join_def['extra'][] = [
        'field' => 'type',
        'value' => $target_bundle,
      ];
    }

    // Add published status condition.
    if ($require_published) {
      $second_join_def['extra'][] = [
        'field' => 'status',
        'value' => 1,
        'numeric' => TRUE,
      ];
    }

    // Create the join.
    $second_join = $this->joinManager->createInstance('standard', $second_join_def);

    // Build the alias following Drupal's standard pattern.
    // Format: {target_base_table}_{source_field_table}
    $relationship_alias = $target_base_table . '_' . $source_field_table;

    // Use addRelationship() to register this and make fields available.
    $this->alias = $this->query->addRelationship(
      $relationship_alias,
      $second_join,
      $this->definition['base'],
      NULL
    );
  }

}
