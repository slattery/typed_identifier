<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldFormatter;

use Drupal\Component\Plugin\Exception\PluginException;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem;

/**
 * Base class for formatters that show the identifiers.
 */
abstract class TypedIdentifierFormatterBase extends FormatterBase {

  /**
   * Whether to show the label of the identifier type before the identifier.
   */
  protected const SHOW_LABEL = TRUE;

  /**
   * Whether to show the identifier with its URL prefix.
   */
  protected const SHOW_PREFIX = TRUE;

  public function __construct(
    string $plugin_id,
    mixed $plugin_definition,
    FieldDefinitionInterface $field_definition,
    array $settings,
    string $label,
    string $view_mode,
    array $third_party_settings,
    protected IdentifierTypePluginManager $identifierTypeManager,
    protected ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $label, $view_mode, $third_party_settings);
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'display_as_link' => TRUE,
      'open_in_new_window' => FALSE,
      'filter_by_types' => [],
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::settingsForm($form, $form_state);

    $element['display_as_link'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display as link'),
      '#default_value' => $this->getSetting('display_as_link'),
    ];

    $element['open_in_new_window'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Open link in new window'),
      '#default_value' => $this->getSetting('open_in_new_window'),
      '#states' => [
        'visible' => [
          ':input[name*="display_as_link"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $element['filter_by_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Filter by identifier types'),
      '#description' => $this->t('Select which identifier types to display. Leave empty to show all types (or use global defaults if configured).'),
      '#options' => $this->identifierTypeManager->getOptions(),
      '#default_value' => $this->getSetting('filter_by_types'),
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];
    if ($this->getSetting('display_as_link')) {
      $summary[] = $this->t('Displayed as link');
      if ($this->getSetting('open_in_new_window')) {
        $summary[] = $this->t('Opens in new window');
      }
    }
    else {
      $summary[] = $this->t('Displayed as plain text');
    }

    $filter_types = array_filter($this->getSetting('filter_by_types'));
    if ($filter_types) {
      $summary[] = $this->t('Filtered to: @types', [
        '@types' => implode(', ', $filter_types),
      ]);
    }
    else {
      $summary[] = $this->t('Showing all types');
    }

    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $types = array_filter($this->getSetting('filter_by_types'));
    if (!$types) {
      $types = $this->configFactory->get('typed_identifier.settings')->get('default_display_types') ?: [];
      // Also if no identifier is shown.
      $elements['#cache']['tags'] = ['config:typed_identifier.settings'];
    }

    foreach ($items as $delta => $item) {
      if (!$item instanceof TypedIdentifierItem || empty($item->itemtype) || empty($item->itemvalue)) {
        continue;
      }
      if (!$types || in_array($item->itemtype, $types)) {
        // For the Twig filter "pluck_types", because the field template numbers
        // the items that are shown again.
        $elements[$delta] = $this->viewIdentifier($item) + ['#identifier_type' => $item->itemtype];
      }
    }
    return $elements;
  }

  /**
   * Shows an identifier.
   *
   * @param \Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem $item
   *   The field item.
   *
   * @return array
   *   A render array.
   */
  protected function viewIdentifier(TypedIdentifierItem $item): array {
    try {
      $plugin = $this->identifierTypeManager->createInstance($item->itemtype);
      $url = $plugin->buildUrl($item->itemvalue);
      $element = ['#plain_text' => static::SHOW_PREFIX ? $url : $item->itemvalue];
      if ($this->getSetting('display_as_link') && $plugin->getPrefix()) {
        $attributes = ['rel' => 'nofollow'];
        if ($this->getSetting('open_in_new_window')) {
          $attributes = ['rel' => 'nofollow noopener', 'target' => '_blank'];
        }
        $element = [
          '#type' => 'link',
          '#title' => $element['#plain_text'],
          '#url' => Url::fromUri($url, ['attributes' => $attributes]),
        ];
      }
    }
    catch (PluginException | \InvalidArgumentException) {
      // The type no longer exists, or the value can't be used in a URL.
      return ['#plain_text' => $item->itemvalue];
    }

    if (!static::SHOW_LABEL) {
      return $element;
    }
    return [
      '#type' => 'inline_template',
      '#template' => '{{ label }}: {{ identifier }}',
      '#context' => [
        'label' => $plugin->getLabel($item, $this->fieldDefinition->getSettings()),
        'identifier' => $element,
      ],
    ];
  }

}
