<?php

namespace Drupal\typed_identifier\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\node\NodeInterface;

/**
 * Formatter that displays a view mode of matching content.
 */
#[FieldFormatter(
  id: 'typed_identifier_entity',
  label: new TranslatableMarkup('Entity Reference (via typed identifier)'),
  field_types: ['typed_identifier'],
)]
class TypedIdentifierEntityFormatter extends TypedIdentifierEntityFormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'view_mode' => 'default',
      // This setting has no effect.
      'link_label' => FALSE,
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::settingsForm($form, $form_state);

    $element['view_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('View mode'),
      '#description' => $this->t('Choose how to display the matched entity.'),
      '#options' => $this->entityDisplayRepository->getViewModeOptions('node'),
      '#default_value' => $this->getSetting('view_mode'),
      '#required' => TRUE,
      '#weight' => -7,
    ];

    $element['link_label'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Link to matched entity'),
      '#description' => $this->t('If enabled, wrap the entity title with a link to the entity. Only applies to simple view modes like "default".'),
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
    if ($this->getSetting('target_bundle') && $this->getSetting('target_field')) {
      if ($this->getSetting('view_mode')) {
        $summary[] = $this->t('View mode: @mode', ['@mode' => $this->getSetting('view_mode')]);
      }
      if ($this->getSetting('link_label')) {
        $summary[] = $this->t('Entity title linked');
      }
    }
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  protected function viewMatch(NodeInterface $node): array {
    return $this->entityTypeManager->getViewBuilder('node')->view($node, $this->getSetting('view_mode'), $node->language()->getId());
  }

}
