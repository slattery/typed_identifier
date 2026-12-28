<?php

namespace Drupal\typed_identifier\Plugin\IdentifierType;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\typed_identifier\Attribute\IdentifierType;
use Drupal\typed_identifier\IdentifierTypePluginBase;

/**
 * Provides a generic identifier type, with custom labels in each field.
 *
 * The URN of an identifier has the key of its label: "generic:key:value". The
 * key is stored in lowercase, and characters other than letters and digits are
 * replaced with hyphens. So a stored key can differ from the one in the field
 * settings, and must be compared with ::sanitizeKey().
 */
#[IdentifierType(
  id: 'generic',
  label: new TranslatableMarkup('Custom'),
  description: new TranslatableMarkup('Custom identifier type with configurable labels'),
)]
class GenericIdentifierType extends IdentifierTypePluginBase {

  /**
   * {@inheritdoc}
   *
   * Returns the custom label, based on the URN and the field settings.
   */
  public function getLabel($field_item = NULL, array $field_settings = []) {
    if ($field_item && preg_match('/^generic:([^:]+):/', (string) $field_item->urn, $matches)) {
      foreach (static::getCustomLabels($field_settings) as $custom) {
        if (static::sanitizeKey($custom['key']) === $matches[1]) {
          return $custom['label'];
        }
      }
    }
    return parent::getLabel();
  }

  /**
   * Returns the custom labels from the settings of a field.
   *
   * @param array $field_settings
   *   The field settings.
   *
   * @return string[][]
   *   A list of arrays with a 'key' and a 'label'.
   */
  public static function getCustomLabels(array $field_settings): array {
    $labels = $field_settings['custom_generic_labels'] ?? [];
    // Old versions could store the text of the settings form.
    if (is_string($labels)) {
      return static::parseCustomLabels($labels);
    }
    return array_values(array_filter($labels, fn ($label): bool => isset($label['key'], $label['label'])));
  }

  /**
   * Reads custom labels from the text of a settings form.
   *
   * @param string $text
   *   The text, with a "key|Label" on each line.
   *
   * @return string[][]
   *   A list of arrays with a 'key' and a 'label'. Lines without a key or a
   *   label are ignored.
   */
  public static function parseCustomLabels(string $text): array {
    $labels = [];
    foreach (explode("\n", $text) as $line) {
      [$key, $label] = array_map(trim(...), explode('|', $line, 2) + [1 => '']);
      if ($key !== '' && $label !== '') {
        $labels[] = ['key' => $key, 'label' => $label];
      }
    }
    return $labels;
  }

  /**
   * Formats custom labels as the text for a settings form.
   *
   * @param string[][] $labels
   *   A list of arrays with a 'key' and a 'label'.
   *
   * @return string
   *   The text, with a "key|Label" on each line.
   */
  public static function formatCustomLabels(array $labels): string {
    return implode("\n", array_map(fn (array $label): string => $label['key'] . '|' . $label['label'], $labels));
  }

  /**
   * Returns the key of a custom label as it is stored in URNs.
   *
   * @param string $key
   *   The key from the field settings.
   *
   * @return string
   *   The key in lowercase, with only letters, digits and hyphens.
   */
  public static function sanitizeKey(string $key): string {
    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $key), '-'));
  }

}
