<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\node\NodeInterface;

/**
 * Formatter that displays the title of matching content.
 */
#[FieldFormatter(
  id: 'typed_identifier_entity_label',
  label: new TranslatableMarkup('Entity Label/Link (via typed identifier)'),
  field_types: ['typed_identifier'],
)]
class TypedIdentifierEntityLabelFormatter extends TypedIdentifierEntityFormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return ['link_label' => TRUE] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::settingsForm($form, $form_state);

    $element['link_label'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Link to matched entity'),
      '#description' => $this->t('If enabled, wrap the entity label with a link to the entity.'),
      '#default_value' => $this->getSetting('link_label'),
      '#weight' => -6,
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = parent::settingsSummary();
    if ($this->getSetting('target_bundle') && $this->getSetting('target_field') && $this->getSetting('link_label')) {
      $summary[] = $this->t('Entity label linked');
    }
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  protected function viewMatch(NodeInterface $node): array {
    if ($this->getSetting('link_label')) {
      return ['#type' => 'link', '#title' => $node->label(), '#url' => $node->toUrl()];
    }
    return ['#plain_text' => $node->label()];
  }

}
