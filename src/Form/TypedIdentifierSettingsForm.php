<?php

namespace Drupal\typed_identifier\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Plugin\IdentifierType\GenericIdentifierType;

/**
 * Configuration form for typed identifier settings.
 */
class TypedIdentifierSettingsForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typedConfigManager,
    protected IdentifierTypePluginManager $identifierTypeManager,
  ) {
    parent::__construct($config_factory, $typedConfigManager);
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'typed_identifier_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['typed_identifier.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('typed_identifier.settings');

    $form['default_display_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Default identifier types to display'),
      '#description' => $this->t('Select which identifier types should be displayed by default in formatters. Leave empty to show all types. Individual formatters can override this setting.'),
      '#options' => $this->identifierTypeManager->getOptions(),
      '#default_value' => $config->get('default_display_types') ?: [],
    ];

    $form['generic_custom_labels'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Custom labels for Generic identifier type'),
      '#description' => $this->t('One per line, in the format: key|Label. Example: custom_id_1|My Custom Type'),
      '#default_value' => GenericIdentifierType::formatCustomLabels($config->get('generic_custom_labels') ?: []),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Filter out unchecked values from checkboxes.
    $display_types = array_filter($form_state->getValue('default_display_types'));

    $this->config('typed_identifier.settings')
      ->set('default_display_types', array_values($display_types))
      ->set('generic_custom_labels', GenericIdentifierType::parseCustomLabels($form_state->getValue('generic_custom_labels')))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
