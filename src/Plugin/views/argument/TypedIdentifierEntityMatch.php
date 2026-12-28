<?php

namespace Drupal\typed_identifier\Plugin\views\argument;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityPublishedInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem;
use Drupal\typed_identifier\Service\TypedIdentifierFieldOptions;
use Drupal\views\Attribute\ViewsArgument;
use Drupal\views\Plugin\views\argument\ArgumentPluginBase;
use Drupal\views\Plugin\views\query\Sql;

/**
 * Contextual filter for matching typed identifier values from an entity.
 *
 * This allows filtering a view based on typed identifier values from a
 * context entity (e.g., show research outputs that share ORCID values with
 * the profile node being viewed).
 *
 * IMPORTANT USAGE:
 * - Add this filter on the FIELD BEING FILTERED (target field on base entity).
 * - Set 'source_field' to the field on the context entity (where to GET
 *   values FROM).
 *
 * Example: Show research outputs for a profile page
 * - Base entity: research_output nodes
 * - Contextual filter: On field_author_typed_ids (the author field)
 * - source_field: field_profile_typed_ids (the profile's identifier field)
 * - The view reads identifiers FROM the profile and filters research outputs.
 *
 * Common mistake:
 * - DON'T add filter on source field (profile's field).
 * - DO add filter on target field (research output's field).
 */
#[ViewsArgument('typed_identifier_entity_match')]
class TypedIdentifierEntityMatch extends ArgumentPluginBase {

  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected IdentifierTypePluginManager $identifierTypeManager,
    protected TypedIdentifierFieldOptions $fieldOptions,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected Connection $database,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  protected function defineOptions() {
    $options = parent::defineOptions();
    $options['identifier_type'] = ['default' => ''];
    $options['source_entity_type'] = ['default' => 'node'];
    $options['source_field'] = ['default' => ''];
    $options['match_all'] = ['default' => FALSE];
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
      '#title' => $this->t('Identifier type to match'),
      '#description' => $this->t('Select a specific identifier type to match only that type, or select "Any type" to match across all types.'),
      '#options' => $this->identifierTypeManager->getOptions(),
      '#empty_option' => $this->t('- Any type -'),
      '#default_value' => $this->options['identifier_type'],
      '#required' => FALSE,
    ];

    // Get available entity types.
    $entity_types = $this->entityTypeManager->getDefinitions();
    $entity_type_options = [];
    foreach ($entity_types as $id => $entity_type) {
      if ($entity_type->entityClassImplements(ContentEntityInterface::class)) {
        $entity_type_options[$id] = $entity_type->getLabel();
      }
    }

    $form['source_entity_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Source entity type'),
      '#description' => $this->t('The entity type of the context entity (usually "node" for content).'),
      '#options' => $entity_type_options,
      '#default_value' => $this->options['source_entity_type'],
      '#required' => TRUE,
    ];

    // Get typed_identifier fields on source entity with optgroups by bundle.
    $source_field_options = $this->fieldOptions->getFields($this->options['source_entity_type']);

    $form['source_field'] = [
      '#type' => 'select',
      '#title' => $this->t('Source field'),
      '#description' => $this->t('The typed_identifier field on the source entity to get values from. Fields are grouped by content type.'),
      '#options' => $source_field_options,
      '#default_value' => $this->options['source_field'],
      '#required' => TRUE,
      '#empty_option' => $this->t('- Select -'),
    ];

    $form['match_all'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Match all values'),
      '#description' => $this->t('If checked, results must match ALL identifier values from the source entity. If unchecked, results match ANY value (default).'),
      '#default_value' => $this->options['match_all'],
    ];

    $form['require_published'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Require published source content'),
      '#description' => $this->t('If checked, only extract identifiers from the source entity if it is published (status = 1).'),
      '#default_value' => $this->options['require_published'],
    ];

    // Add guidance for typical usage.
    $form['usage_info'] = [
      '#type' => 'markup',
      '#markup' => '<div class="messages messages--info">' .
        '<strong>' . $this->t('Typical Usage:') . '</strong><br>' .
        $this->t('When providing default value:') . '<ul>' .
        '<li>' . $this->t('Select "Content ID from URL" to use the node being viewed') . '</li>' .
        '<li>' . $this->t('Or select "Raw value from URL" and use path like /research-outputs/%node') . '</li>' .
        '</ul></div>',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function query($group_by = FALSE) {
    $this->ensureMyTable();
    if (!$this->query instanceof Sql) {
      return;
    }
    // Arguments have no group option, so this is the default group.
    $group = $this->options['group'] ?? 0;
    $urns = $this->getUrns();
    if (!$urns) {
      // Without identifiers to match, there are no results.
      $this->query->addWhereExpression($group, '1 = 0');
      return;
    }

    $urn_column = $this->definition['field_name'] . '_urn';
    if ($this->options['match_all']) {
      // The entity must have all URNs.
      $subquery = $this->database->select($this->table, 'sub');
      $subquery->addField('sub', 'entity_id');
      $subquery->condition("sub.$urn_column", $urns, 'IN');
      $subquery->groupBy('sub.entity_id');
      $subquery->having("COUNT(DISTINCT sub.$urn_column) = :match_count", [':match_count' => count($urns)]);
      $this->query->addWhere($group, "$this->tableAlias.entity_id", $subquery, 'IN');
    }
    else {
      $this->query->addWhere($group, "$this->tableAlias.$urn_column", $urns, 'IN');
    }
  }

  /**
   * Returns the entity from the argument.
   *
   * @return \Drupal\Core\Entity\ContentEntityInterface|null
   *   The entity, or NULL if there is none.
   */
  protected function getSourceEntity(): ?ContentEntityInterface {
    $entity_type_id = $this->options['source_entity_type'];
    if (!is_numeric($this->argument) || !$this->entityTypeManager->hasDefinition($entity_type_id)) {
      return NULL;
    }
    $entity = $this->entityTypeManager->getStorage($entity_type_id)->load($this->argument);
    return $entity instanceof ContentEntityInterface ? $entity : NULL;
  }

  /**
   * Returns the URNs to match.
   *
   * @return string[]
   *   The different URNs of the source entity.
   */
  protected function getUrns(): array {
    $source_field = $this->options['source_field'];
    $entity = $this->getSourceEntity();
    if (!$entity || !$source_field || !$entity->hasField($source_field)) {
      return [];
    }
    if ($this->options['require_published'] && $entity instanceof EntityPublishedInterface && !$entity->isPublished()) {
      return [];
    }
    $urns = [];
    foreach ($entity->get($source_field) as $item) {
      // Without an identifier type, all types match.
      $type = $this->options['identifier_type'];
      if ($item instanceof TypedIdentifierItem && $item->urn && (!$type || $item->itemtype === $type)) {
        $urns[$item->urn] = $item->urn;
      }
    }
    return array_values($urns);
  }

  /**
   * {@inheritdoc}
   */
  public function title() {
    $entity = $this->getSourceEntity();
    if (!$entity) {
      return $this->t('Matching identifiers');
    }
    if ($entity->hasField('title')) {
      return $this->t('Matches identifiers from: @title', ['@title' => $entity->label()]);
    }
    return $this->t('Matches identifiers from: @type @id', [
      '@type' => $entity->getEntityTypeId(),
      '@id' => $entity->id(),
    ]);
  }

}
