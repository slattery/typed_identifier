<?php

namespace Drupal\typed_identifier\Plugin\views\field;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\views\Attribute\ViewsField;
use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;

/**
 * Field handler for typed identifier itemvalue.
 */
#[ViewsField('typed_identifier_itemvalue')]
class TypedIdentifierItemvalue extends FieldPluginBase {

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
  protected function defineOptions() {
    $options = parent::defineOptions();
    $options['display_format'] = ['default' => 'raw'];
    // Not in the form, and without effect.
    $options['display_as_link'] = ['default' => FALSE];
    $options['filter_types'] = ['default' => []];
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function buildOptionsForm(&$form, FormStateInterface $form_state) {
    parent::buildOptionsForm($form, $form_state);

    $form['display_format'] = [
      '#type' => 'select',
      '#title' => $this->t('Display format'),
      '#options' => [
        'raw' => $this->t('Raw value'),
        'prefix' => $this->t('Formatted with prefix'),
        'link' => $this->t('Formatted as link'),
      ],
      '#default_value' => $this->options['display_format'],
    ];

    $form['filter_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Filter by identifier types'),
      '#description' => $this->t('Select which identifier types to display. Leave empty to show all types. <strong>Note:</strong> This filters which VALUES are shown within the field, not which ROWS appear in the view.'),
      '#options' => $this->identifierTypeManager->getOptions(),
      '#default_value' => $this->options['filter_types'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    $value = $this->getValue($values);

    if (empty($value)) {
      return '';
    }

    // Apply type filtering.
    $type = $this->getValue($values, 'itemtype');
    $filter_types = array_filter($this->options['filter_types']);
    if ($filter_types && !in_array($type, $filter_types)) {
      return '';
    }

    if ($this->options['display_format'] !== 'raw' && $this->identifierTypeManager->hasDefinition($type)) {
      $plugin = $this->identifierTypeManager->createInstance($type);
      $url = $plugin->buildUrl($value);
      if ($this->options['display_format'] === 'prefix') {
        return $this->sanitizeValue($url);
      }
      if ($plugin->getPrefix()) {
        return [
          '#type' => 'link',
          '#title' => $value,
          '#url' => Url::fromUri($url),
          '#attributes' => ['rel' => 'nofollow'],
        ];
      }
    }
    return $this->sanitizeValue($value);
  }

}
