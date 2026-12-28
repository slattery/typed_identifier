<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem;
use Drupal\typed_identifier\Plugin\IdentifierType\GenericIdentifierType;

/**
 * Provides a widget for typed identifier fields.
 */
#[FieldWidget(
  id: 'typed_identifier_widget',
  label: new TranslatableMarkup('Typed Identifier'),
  field_types: ['typed_identifier'],
)]
class TypedIdentifierWidget extends WidgetBase {

  public function __construct(
    string $plugin_id,
    mixed $plugin_definition,
    FieldDefinitionInterface $field_definition,
    array $settings,
    array $third_party_settings,
    protected IdentifierTypePluginManager $identifierTypeManager,
  ) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $third_party_settings);
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'placeholder_itemtype' => '',
      'placeholder_itemvalue' => '',
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::settingsForm($form, $form_state);

    // Note: Only select dropdown is currently supported.
    // Autocomplete may be added in future versions after implementing the
    // autocomplete callback route.
    $element['placeholder_itemtype'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Placeholder for item type field'),
      '#default_value' => $this->getSetting('placeholder_itemtype'),
    ];

    $element['placeholder_itemvalue'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Placeholder for item value field'),
      '#default_value' => $this->getSetting('placeholder_itemvalue'),
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];
    $summary[] = $this->t('Identifier Type widget: Select dropdown');
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $item = $items[$delta];
    $settings = $this->fieldDefinition->getSettings();
    $options = $this->identifierTypeManager->getOptions();

    // All types are in the setting, those that are not allowed with the value 0.
    // If none is selected, all are allowed.
    $allowed_types = array_filter($settings['allowed_identifier_types'] ?? []);
    if ($allowed_types) {
      $options = array_intersect_key($options, array_flip($allowed_types));
    }

    // Replace the generic type with the custom labels. Without labels, there is
    // no option for it, because "Custom" alone would not mean anything.
    $custom_types = [];
    if (isset($options['generic'])) {
      foreach (GenericIdentifierType::getCustomLabels($settings) as $custom) {
        $options['generic:' . $custom['key']] = $this->t('Custom: @label', ['@label' => $custom['label']]);
        $custom_types['generic:' . GenericIdentifierType::sanitizeKey($custom['key'])] ??= 'generic:' . $custom['key'];
      }
      unset($options['generic']);
    }

    // For a stored generic identifier, the URN has the key of the label.
    $default_itemtype = $item->itemtype ?? '';
    if ($item instanceof TypedIdentifierItem && $default_itemtype === 'generic' && preg_match('/^generic:[^:]+(?=:)/', (string) $item->urn, $matches)) {
      $default_itemtype = $custom_types[$matches[0]] ?? $matches[0];
    }

    $element['itemtype'] = [
      '#type' => 'select',
      '#title' => $this->t('Identifier Type'),
      '#options' => ['' => $this->t('- Select -')] + $options,
      '#default_value' => $default_itemtype,
      '#required' => $element['#required'],
    ];

    $element['itemvalue'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Identifier Value'),
      '#default_value' => $item->itemvalue ?? '',
      '#required' => $element['#required'],
      '#placeholder' => $this->getSetting('placeholder_itemvalue'),
      '#maxlength' => 255,
    ];

    // Add help text showing allowed identifier types. It is shown below the
    // table of a field with several values.
    // @see typed_identifier_preprocess_field_multiple_value_form()
    if ($options) {
      $element['#description'] = $this->t('Allowed Types: @types', ['@types' => implode(', ', $options)]);
    }

    return $element;
  }

}
