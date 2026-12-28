<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Plugin\IdentifierType\GenericIdentifierType;

/**
 * Provides a field type for typed identifiers.
 *
 * @property string|null $itemtype
 * @property string|null $itemvalue
 * @property string|null $urn
 */
#[FieldType(
  id: 'typed_identifier',
  label: new TranslatableMarkup('Typed Identifier'),
  description: new TranslatableMarkup('Store typed identifier pairs with validation.'),
  default_widget: 'typed_identifier_widget',
  default_formatter: 'typed_identifier_prefix',
  list_class: TypedIdentifierItemList::class,
  constraints: ['TypedIdentifierValidation' => []],
)]
class TypedIdentifierItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    return [
      'columns' => [
        'itemtype' => [
          'type' => 'varchar',
          'length' => 255,
          'not null' => TRUE,
          'default' => '',
          'description' => 'The identifier type (e.g., orcid, doi)',
        ],
        'itemvalue' => [
          'type' => 'varchar',
          'length' => 255,
          'not null' => TRUE,
          'default' => '',
          'description' => 'The identifier value',
        ],
        'urn' => [
          'type' => 'varchar',
          'length' => 512,
          'not null' => TRUE,
          'default' => '',
          'description' => 'Lowercase composite URN: type:value or type:label:value',
        ],
      ],
      'indexes' => [
        'itemtype' => ['itemtype'],
        'itemvalue' => ['itemvalue'],
        'itemtype_itemvalue' => ['itemtype', 'itemvalue'],
        'urn' => ['urn'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['itemtype'] = DataDefinition::create('string')
      ->setLabel(t('Item Type'))
      ->setRequired(TRUE);

    $properties['itemvalue'] = DataDefinition::create('string')
      ->setLabel(t('Item Value'))
      ->setRequired(TRUE);

    $properties['urn'] = DataDefinition::create('string')
      ->setLabel(t('URN'))
      ->setDescription(t('Lowercase composite identifier'))
      ->setComputed(TRUE)
      ->setReadOnly(TRUE);

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    $itemtype = $this->get('itemtype')->getValue();
    $itemvalue = $this->get('itemvalue')->getValue();
    // Both must be empty for field to be considered empty.
    return empty($itemtype) && empty($itemvalue);
  }

  /**
   * {@inheritdoc}
   *
   * Includes the URN of generic identifiers, because only the URN has the key
   * of the custom label. Otherwise the label would get lost when the values are
   * copied, for example to a new translation.
   */
  public function getValue() {
    $values = parent::getValue();
    if (($values['itemtype'] ?? NULL) === 'generic' && $this->get('urn')->getValue()) {
      $values['urn'] = $this->get('urn')->getValue();
    }
    return $values;
  }

  /**
   * Returns the identifier as it is stored, without changing the item.
   *
   * @return string[]|null
   *   An array with the 'itemtype', 'itemvalue' and 'urn', or NULL if there is
   *   no type or no value. The URN is empty if the type is unknown or the value
   *   is not valid, so that such identifiers never match others.
   */
  public function getNormalized(): ?array {
    $type = $this->get('itemtype')->getValue();
    $value = $this->get('itemvalue')->getValue();
    if (empty($type) || empty($value)) {
      return NULL;
    }

    // The widget adds the key of the custom label: "generic:key".
    $label_key = NULL;
    if (str_starts_with($type, 'generic:') && $type !== 'generic:') {
      [$type, $label_key] = explode(':', $type, 2);
    }

    $urn = '';
    $plugin_manager = \Drupal::service(IdentifierTypePluginManager::class);
    if ($plugin_manager->hasDefinition($type)) {
      $plugin = $plugin_manager->createInstance($type);
      $value = $plugin->normalize($value);
      if ($plugin->validate($value)) {
        $label_key ??= $type === 'generic' ? $this->getCustomLabelKey($value) : NULL;
        // URNs are in lowercase, for case-insensitive matching.
        $urn = strtolower($value);
        if ($label_key !== NULL) {
          $urn = 'generic:' . GenericIdentifierType::sanitizeKey($label_key) . ":$urn";
        }
        // The value of the type "urn" already is a complete URN.
        elseif ($type !== 'urn') {
          $urn = strtolower($type) . ":$urn";
        }
      }
    }
    return ['itemtype' => $type, 'itemvalue' => $value, 'urn' => $urn];
  }

  /**
   * {@inheritdoc}
   */
  public function preSave() {
    parent::preSave();
    foreach ($this->getNormalized() ?? ['urn' => ''] as $name => $value) {
      $this->set($name, $value);
    }
  }

  /**
   * Returns the key of the custom label of a generic identifier.
   *
   * @param string $value
   *   The identifier.
   *
   * @return string|null
   *   The key in the current URN or, for new identifiers, that of the first
   *   custom label. NULL if there are no custom labels.
   */
  protected function getCustomLabelKey(string $value): ?string {
    $keys = array_column(GenericIdentifierType::getCustomLabels($this->getFieldDefinition()->getSettings()), 'key');
    $urn = (string) $this->get('urn')->getValue();
    $value = strtolower($value);
    if (str_starts_with($urn, 'generic:') && $urn !== "generic:$value") {
      // The value is the same as before. The label may have been removed from
      // the settings.
      if (str_ends_with($urn, ":$value")) {
        return substr($urn, strlen('generic:'), -strlen(":$value"));
      }
      // The value has changed.
      foreach ($keys as $key) {
        if (str_starts_with($urn, 'generic:' . GenericIdentifierType::sanitizeKey($key) . ':')) {
          return $key;
        }
      }
    }
    return $keys[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultFieldSettings() {
    return [
      'uniqueness_scope' => 'entity',
      'allowed_identifier_types' => [],
      'custom_generic_labels' => [],
    ] + parent::defaultFieldSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function fieldSettingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::fieldSettingsForm($form, $form_state);

    $element['uniqueness_scope'] = [
      '#type' => 'radios',
      '#title' => $this->t('Uniqueness scope'),
      '#description' => $this->t('Define where itemtype:itemvalue pairs must be unique. Use widget settings to control UX behavior (e.g., disable already-used types).'),
      '#options' => [
        'none' => $this->t('None - allow duplicates'),
        'entity' => $this->t('Per-entity - prevent duplicates within the same entity'),
        'bundle' => $this->t('Bundle - prevent duplicates across all entities in this bundle'),
      ],
      '#default_value' => $this->getSetting('uniqueness_scope'),
    ];

    $element['allowed_identifier_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Allowed identifier types'),
      '#options' => \Drupal::service(IdentifierTypePluginManager::class)->getOptions(),
      '#default_value' => $this->getSetting('allowed_identifier_types'),
      '#description' => $this->t('Leave empty to allow all types.'),
    ];

    $element['custom_generic_labels'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Custom labels for Generic identifier type'),
      '#description' => $this->t('One per line, in the format: key|Label. Example: custom_id_1|My Custom Type'),
      '#default_value' => GenericIdentifierType::formatCustomLabels(GenericIdentifierType::getCustomLabels($this->getSettings())),
      '#element_validate' => [[static::class, 'validateCustomGenericLabels']],
    ];

    return $element;
  }

  /**
   * Element validation callback for custom_generic_labels textarea.
   *
   * Parses the textarea string into proper array format for storage.
   *
   * @param array $element
   *   The form element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param array $form
   *   The complete form.
   */
  public static function validateCustomGenericLabels(array $element, FormStateInterface $form_state, array $form) {
    $form_state->setValueForElement($element, GenericIdentifierType::parseCustomLabels($element['#value']));
  }

}
