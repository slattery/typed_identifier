<?php

namespace Drupal\typed_identifier\TwigExtension;

use Drupal\Core\Render\Element;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Twig extension for typed identifier field filtering.
 */
class TypedIdentifierTwigExtension extends AbstractExtension {

  /**
   * {@inheritdoc}
   */
  public function getFilters() {
    return [
      new TwigFilter('pluck_types', $this->pluckTypes(...)),
    ];
  }

  /**
   * Filters a typed identifier field by specific identifier types.
   *
   * This filter accepts a field item list and returns only items that match
   * the specified identifier type(s). The result can be printed or used in a
   * loop.
   *
   * @param mixed $field_items
   *   The field item list (FieldItemListInterface) or renderable array.
   * @param string|array $types
   *   A single type string (e.g., 'doi') or array of types (e.g., ['doi',
   *   'openalex']).
   *
   * @return array
   *   The filtered field items, or the filtered render array. Empty if there
   *   are no identifiers of these types.
   *
   * @code
   * {# Filter to show only DOI identifiers #}
   * {{ content.field_identifiers|pluck_types('doi') }}
   *
   * {# Filter to show DOI and OpenAlex identifiers #}
   * {{ content.field_identifiers|pluck_types(['doi', 'openalex']) }}
   *
   * {# Without content, for access to the values #}
   * {% for item in node.field_identifiers|pluck_types('orcid') %}
   *   {{ item.itemvalue }}
   * {% endfor %}
   * @endcode
   */
  public function pluckTypes($field_items, $types) {
    $types = (array) $types;
    if (empty($field_items) || !is_iterable($field_items)) {
      return [];
    }

    $filtered = [];
    // The items of a field.
    if (!is_array($field_items) || !isset($field_items['#items'])) {
      foreach ($field_items as $delta => $item) {
        if (is_object($item) && isset($item->itemtype) && in_array($item->itemtype, $types)) {
          $filtered[$delta] = $item;
        }
      }
      return $filtered;
    }

    // A render array. Other formatters don't add the type.
    foreach (Element::children($field_items) as $delta) {
      $type = $field_items[$delta]['#identifier_type'] ?? $field_items['#items'][$delta]->itemtype ?? NULL;
      if (in_array($type, $types, TRUE)) {
        // The field template needs items that are numbered from 0.
        $filtered[] = $field_items[$delta];
      }
    }
    // Keep the properties that the field template needs. Without identifiers,
    // the result is empty, so that templates can check it.
    if ($filtered) {
      $filtered += array_filter($field_items, fn ($key): bool => is_string($key) && str_starts_with($key, '#'), ARRAY_FILTER_USE_KEY);
    }
    return $filtered;
  }

}
