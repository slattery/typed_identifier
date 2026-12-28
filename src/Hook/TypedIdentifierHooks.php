<?php

declare(strict_types=1);

namespace Drupal\typed_identifier\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for typed_identifier.
 */
class TypedIdentifierHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.typed_identifier') {
      return NULL;
    }
    $topic = fn (string $id): string => Url::fromRoute('help.help_topic', ['id' => "typed_identifier.$id"])->toString();
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The Typed Identifier module provides a field for identifiers such as ORCID, DOI and ISBN. It checks them, links them, and finds content that shares them. See <a href=":field">Adding identifiers to content</a> and <a href=":matching">Showing content with the same identifiers</a> for details.', [
        ':field' => $topic('field'),
        ':matching' => $topic('matching'),
      ]) . '</p>';
  }

}
