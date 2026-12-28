<?php

namespace Drupal\typed_identifier\Plugin\migrate\process;

use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\migrate\Attribute\MigrateProcess;
use Drupal\migrate\MigrateException;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;
use Drupal\typed_identifier\IdentifierTypePluginManager;

/**
 * Transforms data into typed_identifier field format.
 *
 * This plugin creates the proper structure for typed_identifier fields by
 * accepting itemtype and itemvalue parameters. The field's preSave() method
 * will automatically normalize URLs, validate values, and generate the URN.
 *
 * Available configuration keys:
 * - itemtype: The identifier type plugin ID (e.g., 'doi', 'orcid', 'isbn'), or
 *   the name of a source property that has it. For custom types, add the key of
 *   the label: 'generic:key'.
 * - itemvalue: (optional) The name of the source property that has the
 *   identifier, or the identifier itself if there is no such property. If not
 *   set, the value from the pipeline is used.
 *
 * A row without a type or an identifier fails. Use skip_on_empty before this
 * plugin if that is not an error.
 *
 * Examples:
 *
 * With a fixed type:
 * @code
 * process:
 *   field_doi:
 *     plugin: typed_identifier
 *     itemtype: doi
 *     itemvalue: source_doi_value
 * @endcode
 *
 * With the type from the source:
 * @code
 * process:
 *   field_identifiers:
 *     plugin: typed_identifier
 *     itemtype: source_identifier_type
 *     itemvalue: source_identifier_value
 * @endcode
 *
 * With the value from the pipeline:
 * @code
 * process:
 *   field_doi:
 *     -
 *       plugin: skip_on_empty
 *       method: process
 *       source: doi_url
 *     -
 *       plugin: typed_identifier
 *       itemtype: doi
 * @endcode
 *
 * For a source property with a list of arrays, each with a 'type' and a
 * 'value', sub_process is enough:
 * @code
 * process:
 *   field_identifiers:
 *     plugin: sub_process
 *     source: identifier_array
 *     process:
 *       itemtype: type
 *       itemvalue: value
 * @endcode
 *
 * The field will automatically:
 * - Normalize URLs (https://doi.org/10.1234 -> 10.1234).
 * - Validate against the identifier type's regex pattern.
 * - Generate the URN (e.g., 'doi:10.1234').
 *
 * @see \Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem
 * @see \Drupal\migrate\Plugin\MigrateProcessInterface
 */
#[MigrateProcess(
  id: "typed_identifier",
  handle_multiples: FALSE,
)]
class TypedIdentifier extends ProcessPluginBase implements ContainerFactoryPluginInterface {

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
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    // When used within sub_process, $value is the current array item.
    // When used standalone, $value is the pipeline value.
    // Determine itemtype.
    if (isset($this->configuration['itemtype'])) {
      $itemtype = $this->configuration['itemtype'];
    }
    elseif (is_array($value) && isset($value['itemtype'])) {
      // Extract from value array (e.g., within sub_process).
      $itemtype = $value['itemtype'];
    }
    else {
      throw new MigrateException('The "itemtype" must be specified in configuration or present in the value array.');
    }

    // Determine itemvalue.
    if (isset($this->configuration['itemvalue'])) {
      $itemvalue = $this->configuration['itemvalue'];
    }
    elseif (is_array($value) && isset($value['itemvalue'])) {
      // Extract from value array (e.g., within sub_process).
      $itemvalue = $value['itemvalue'];
    }
    elseif (!is_array($value)) {
      // Use the current pipeline value as itemvalue.
      $itemvalue = $value;
    }
    else {
      throw new MigrateException('The "itemvalue" must be specified in configuration, present in the value array, or provided via pipeline.');
    }

    // For values in configuration, check if they reference keys in the value.
    // This handles sub_process scenarios where config references array keys.
    if (is_array($value)) {
      if (is_string($itemtype) && isset($value[$itemtype])) {
        $itemtype = $value[$itemtype];
      }
      if (is_string($itemvalue) && isset($value[$itemvalue])) {
        $itemvalue = $value[$itemvalue];
      }
    }

    // Otherwise, they can be the names of source properties. An identifier type
    // is never read as such a name, because a source can have a property "doi".
    if (isset($this->configuration['itemtype']) && $itemtype === $this->configuration['itemtype']) {
      $is_type = $this->identifierTypeManager->hasDefinition(explode(':', $itemtype, 2)[0]);
      if (!$is_type && $row->hasSourceProperty($itemtype)) {
        $itemtype = $row->getSourceProperty($itemtype);
      }
    }
    if (isset($this->configuration['itemvalue']) && $itemvalue === $this->configuration['itemvalue'] && $row->hasSourceProperty($itemvalue)) {
      $itemvalue = $row->getSourceProperty($itemvalue);
    }

    // Validate that both values are present and not empty.
    if (empty($itemtype)) {
      throw new MigrateException('The itemtype value is empty or could not be determined.');
    }

    if (empty($itemvalue)) {
      throw new MigrateException('The itemvalue is empty or could not be determined.');
    }

    // Return the structure expected by typed_identifier field.
    // The field's preSave() method will handle normalization and URN.
    return [
      'itemtype' => $itemtype,
      'itemvalue' => $itemvalue,
    ];
  }

}
