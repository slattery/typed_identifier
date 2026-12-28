<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Database\DatabaseException;
use Drupal\Core\Entity\EntityDisplayRepositoryInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\Query\QueryException;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\NodeInterface;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem;
use Drupal\typed_identifier\Service\TypedIdentifierFieldOptions;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for formatters that show content with the same identifiers.
 *
 * For each identifier, they show the first content that has it in the target
 * field and that the user may view.
 */
abstract class TypedIdentifierEntityFormatterBase extends FormatterBase {

  public function __construct(
    string $plugin_id,
    mixed $plugin_definition,
    FieldDefinitionInterface $field_definition,
    array $settings,
    string $label,
    string $view_mode,
    array $third_party_settings,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityRepositoryInterface $entityRepository,
    protected EntityDisplayRepositoryInterface $entityDisplayRepository,
    protected IdentifierTypePluginManager $identifierTypeManager,
    protected TypedIdentifierFieldOptions $fieldOptions,
    #[Autowire(service: 'logger.channel.typed_identifier')]
    protected LoggerInterface $logger,
  ) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $label, $view_mode, $third_party_settings);
  }

  /**
   * Shows matching content.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The content, in the language of the page if it is translated.
   *
   * @return array
   *   A render array. The cacheability of the content is added to the field.
   */
  abstract protected function viewMatch(NodeInterface $node): array;

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition) {
    // Only content can be matched.
    return \Drupal::moduleHandler()->moduleExists('node');
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'target_bundle' => '',
      'target_field' => '',
      'identifier_type' => '',
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::settingsForm($form, $form_state);

    $element['identifier_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Identifier type'),
      '#description' => $this->t('Optionally filter to match only a specific identifier type. Leave empty to match all types via URN.'),
      '#options' => $this->identifierTypeManager->getOptions(),
      '#empty_option' => $this->t('- Any type -'),
      '#default_value' => $this->getSetting('identifier_type'),
      '#required' => FALSE,
      '#weight' => -10,
    ];

    $element['target_bundle'] = [
      '#type' => 'select',
      '#title' => $this->t('Target bundle'),
      '#description' => $this->t('Select the content type to match entities from.'),
      '#options' => $this->fieldOptions->getBundles('node'),
      '#default_value' => $this->getSetting('target_bundle'),
      '#required' => TRUE,
      '#weight' => -9,
    ];

    $element['target_field'] = [
      '#type' => 'select',
      '#title' => $this->t('Target field'),
      '#description' => $this->t('Select which typed_identifier field on the target entity to match against. Fields are grouped by content type.'),
      '#options' => $this->fieldOptions->getFields('node'),
      '#default_value' => $this->getSetting('target_field'),
      '#required' => TRUE,
      '#weight' => -8,
      '#empty_option' => $this->t('- Select -'),
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];

    $target_field = $this->getSetting('target_field');
    $target_bundle = $this->getSetting('target_bundle');

    if (!empty($target_bundle) && !empty($target_field)) {
      $summary[] = $this->t('Matching field: @bundle → @field', [
        '@bundle' => $target_bundle,
        '@field' => $target_field,
      ]);
    }
    else {
      $summary[] = $this->t('Not configured');
      return $summary;
    }

    $identifier_type = $this->getSetting('identifier_type');
    if (!empty($identifier_type)) {
      $summary[] = $this->t('Identifier type: @type', [
        '@type' => $identifier_type,
      ]);
    }
    else {
      $summary[] = $this->t('All identifier types');
    }

    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $target_bundle = $this->getSetting('target_bundle');
    $target_field = $this->getSetting('target_field');
    $identifier_type = $this->getSetting('identifier_type');
    if (empty($target_bundle) || empty($target_field)) {
      return $elements;
    }

    // New or changed content can match, too.
    $cacheability = (new CacheableMetadata())->addCacheTags(["node_list:$target_bundle"]);
    $shown = [];
    foreach ($items as $delta => $item) {
      // Identifiers without a URN are not valid.
      if (!$item instanceof TypedIdentifierItem || empty($item->urn)) {
        continue;
      }
      if ($identifier_type && $item->itemtype !== $identifier_type) {
        continue;
      }
      try {
        $node = $this->findMatch($item, $target_bundle, $target_field, $cacheability);
      }
      catch (QueryException | DatabaseException $e) {
        // For example, the target field was deleted.
        $this->logger->error('Error finding matched entity for typed_identifier: @error', ['@error' => $e->getMessage()]);
        continue;
      }
      // Content with several of the identifiers is only shown once.
      if ($node && !isset($shown[$node->id()])) {
        $shown[$node->id()] = TRUE;
        $node = $this->entityRepository->getTranslationFromContext($node, $langcode);
        assert($node instanceof NodeInterface);
        $elements[$delta] = $this->viewMatch($node) + ['#identifier_type' => $item->itemtype];
      }
    }
    $cacheability->applyTo($elements);
    return $elements;
  }

  /**
   * Finds the first other content with an identifier that the user may view.
   *
   * @param \Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem $item
   *   The identifier.
   * @param string $bundle
   *   The content type to search.
   * @param string $field
   *   The typed identifier field to search.
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Collects the cacheability of the content and of the access to it.
   *
   * @return \Drupal\node\NodeInterface|null
   *   The content, or NULL if there is none.
   */
  protected function findMatch(TypedIdentifierItem $item, string $bundle, string $field, CacheableMetadata $cacheability): ?NodeInterface {
    $storage = $this->entityTypeManager->getStorage('node');
    // Access is checked below, to have its cacheability.
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', $bundle)
      ->condition("$field.urn", $item->urn)
      ->sort('nid')
      ->execute();
    $entity = $item->getEntity();
    foreach ($ids as $id) {
      if ($entity->getEntityTypeId() === 'node' && $entity->id() == $id) {
        continue;
      }
      $node = $storage->load($id);
      if ($node instanceof NodeInterface) {
        $access = $node->access('view', NULL, TRUE);
        $cacheability->addCacheableDependency($node)->addCacheableDependency($access);
        if ($access->isAllowed()) {
          return $node;
        }
      }
    }
    return NULL;
  }

}
