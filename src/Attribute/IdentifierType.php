<?php

declare(strict_types=1);

namespace Drupal\typed_identifier\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines an identifier type.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class IdentifierType extends Plugin {

  /**
   * Constructs an IdentifierType attribute.
   *
   * @param string $id
   *   The plugin ID, in lowercase. It is stored with each identifier.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable name.
   * @param string $prefix
   *   (optional) The start of the web address of an identifier.
   * @param string $validation_regex
   *   (optional) The pattern that valid identifiers match, without delimiters.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|null $description
   *   (optional) A description.
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly string $prefix = '',
    public readonly string $validation_regex = '',
    public readonly ?TranslatableMarkup $description = NULL,
    public readonly ?string $deriver = NULL,
  ) {}

}
