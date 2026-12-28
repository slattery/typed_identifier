<?php

namespace Drupal\typed_identifier\Service;

use Drupal\typed_identifier\IdentifierTypePluginManager;

/**
 * Service to parse strings and identify their identifier type.
 *
 * Parses a string to detect which identifier type it matches, handling
 * multiple input formats (URN, URL, bare ID) and returning the identified
 * itemtype and normalized itemvalue.
 */
class IdentifierTypeParser {

  /**
   * Constructs the IdentifierTypeParser.
   *
   * @param \Drupal\typed_identifier\IdentifierTypePluginManager $pluginManager
   *   The identifier type plugin manager.
   */
  public function __construct(protected IdentifierTypePluginManager $pluginManager) {}

  /**
   * Parse a string to identify its type and value.
   *
   * Accepts multiple input formats and returns the identified itemtype
   * and normalized itemvalue. Returns NULL if no match found.
   *
   * Supported formats:
   * - URN: "openalex:W00000000" or "OPENALEX:W00000000"
   * - URL (HTTPS): "https://openalex.org/W00000000"
   * - URL (HTTP): "http://openalex.org/W00000000"
   * - Prefixed key: "id:https://openalex.org/W00000000"
   * - Bare ID: "W00000000" (limited, requires regex match to identify type)
   *
   * @param string $input
   *   The input string to parse.
   *
   * @return array|null
   *   An array with 'itemtype' and 'itemvalue' keys if a match is found,
   *   or NULL if no match is found.
   */
  public function parse($input) {
    if (empty($input) || !is_string($input)) {
      return NULL;
    }

    // Attempt to match by URN format first (highest confidence).
    // E.g., "openalex:W123456" or "doi:10.1234/example".
    $result = $this->matchByUrn($input);
    if ($result) {
      return $result;
    }

    // Attempt to match by URL prefix (high confidence).
    // E.g., "https://openalex.org/W123456"
    $result = $this->matchByPrefix($input);
    if ($result) {
      return $result;
    }

    // Attempt to match without a key in front of the identifier.
    // E.g., "id:https://openalex.org/W123456".
    [, $rest] = explode(':', $input, 2) + [1 => ''];
    $result = $this->matchByUrn($rest) ?? $this->matchByPrefix($rest);
    if ($result) {
      return $result;
    }

    // Attempt to match by regex validation (lower confidence).
    // E.g., bare IDs like "W123456".
    $result = $this->matchByRegex($input);
    if ($result) {
      return $result;
    }

    return NULL;
  }

  /**
   * Match by URN format (plugin_id:value).
   *
   * @param string $value
   *   The value to match.
   *
   * @return array|null
   *   An array with 'itemtype' and 'itemvalue' keys if matched.
   */
  protected function matchByUrn($value) {
    // Check for "plugin_id:value" format (case insensitive for plugin_id).
    if (!str_contains($value, ':')) {
      return NULL;
    }

    $parts = explode(':', $value, 2);
    $potential_type = strtolower($parts[0]);
    $potential_value = $parts[1] ?? '';

    if (empty($potential_value)) {
      return NULL;
    }

    // Check if this plugin exists (and is not generic).
    if ($this->pluginManager->hasDefinition($potential_type) && $potential_type !== 'generic') {
      return [
        'itemtype' => $potential_type,
        'itemvalue' => $this->pluginManager->createInstance($potential_type)->normalize($value),
      ];
    }

    return NULL;
  }

  /**
   * Match by URL prefix.
   *
   * Checks if the value starts with any plugin's prefix URL.
   *
   * @param string $value
   *   The value to match.
   *
   * @return array|null
   *   An array with 'itemtype' and 'itemvalue' keys if matched.
   */
  protected function matchByPrefix($value) {
    $definitions = $this->pluginManager->getDefinitions();

    foreach ($definitions as $plugin_id => $definition) {
      // Skip generic type.
      if ($plugin_id === 'generic') {
        continue;
      }

      // Get the plugin to access its prefix.
      $plugin = $this->pluginManager->createInstance($plugin_id);
      $prefix = $plugin->getPrefix();

      if (empty($prefix)) {
        continue;
      }

      // The prefix can also start with "http://".
      if (str_starts_with($value, $prefix) || str_starts_with($value, str_replace('https://', 'http://', $prefix))) {
        return [
          'itemtype' => $plugin_id,
          'itemvalue' => $plugin->normalize($value),
        ];
      }
    }

    return NULL;
  }

  /**
   * Match by validation regex.
   *
   * Tries regex validation against each plugin to identify the type.
   * This is lower confidence than URN or prefix matching as it may match
   * multiple types. Which of them is returned is not defined.
   *
   * @param string $value
   *   The value to match.
   *
   * @return array|null
   *   An array with 'itemtype' and 'itemvalue' keys if matched.
   */
  protected function matchByRegex($value) {
    $definitions = $this->pluginManager->getDefinitions();

    foreach ($definitions as $plugin_id => $definition) {
      // Skip generic type.
      if ($plugin_id === 'generic') {
        continue;
      }

      $plugin = $this->pluginManager->createInstance($plugin_id);
      $regex = $plugin->getValidationRegex();

      // Skip plugins without regex validation.
      if (empty($regex)) {
        continue;
      }

      // Test if value matches regex.
      if ($plugin->validate($value)) {
        return [
          'itemtype' => $plugin_id,
          'itemvalue' => $value,
        ];
      }
    }

    return NULL;
  }

}
