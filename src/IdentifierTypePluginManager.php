<?php

namespace Drupal\typed_identifier;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\typed_identifier\Attribute\IdentifierType;

/**
 * Provides the IdentifierType plugin manager.
 *
 * @method \Drupal\typed_identifier\IdentifierTypeInterface createInstance($plugin_id, array $configuration = [])
 */
class IdentifierTypePluginManager extends DefaultPluginManager {

  /**
   * Constructs a new IdentifierTypePluginManager object.
   *
   * @param \Traversable $namespaces
   *   An object that implements \Traversable which contains the root paths
   *   keyed by the corresponding namespace to look for plugin implementations.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache_backend
   *   Cache backend instance to use.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler to invoke the alter hook with.
   */
  public function __construct(\Traversable $namespaces, CacheBackendInterface $cache_backend, ModuleHandlerInterface $module_handler) {
    parent::__construct(
      'Plugin/IdentifierType',
      $namespaces,
      $module_handler,
      IdentifierTypeInterface::class,
      IdentifierType::class,
      // For identifier types in other modules that still use annotations.
      'Drupal\typed_identifier\Annotation\IdentifierType',
    );

    $this->alterInfo('typed_identifier_identifier_type_info');
    $this->setCacheBackend($cache_backend, 'typed_identifier_identifier_types');
  }

  /**
   * Returns the identifier types as options for a form.
   *
   * @return array
   *   The labels, keyed by plugin ID.
   */
  public function getOptions(): array {
    return array_map(fn (array $definition) => $definition['label'], $this->getDefinitions());
  }

}
