# Changelog

## v3.0.0

Requires Drupal 11.5 and PHP 8.3 or later. Sites on Drupal 10 should stay on
v0.8. There are no database updates. Clear caches after updating.

### Security

- The *Entity Reference*, *Entity Label/Link* and *Entity ID* formatters showed
  unpublished and other restricted content to everyone. They now only show what
  the visitor may view.

### Changed

- The uniqueness check compares identifiers as they are stored. It now finds
  duplicates that are entered as an address or in other letter case, and no
  longer reports the same value with different custom labels. Content that has
  such duplicates shows an error when it is next edited.
- In Views, the format and the types that are selected for an identifier value
  now have an effect. Check views that use them.
- Several *Exists in other entity* filters in one view each use their own
  settings. Before, all used those of the last one.
- Identifiers that are not valid no longer match each other in Views.
- The formatters for matching content no longer show the content itself, and
  find matches if other content types have the same identifier.
- HTML in custom identifiers and labels is shown as text.
- The migrate process plugin reads `itemtype` and `itemvalue` from the source
  if it has properties with these names, as documented. Before, it stored the
  names themselves. A row without the identifier now fails: use `skip_on_empty`.
- The `pluck_types` filter returns an empty array if nothing matches.
- The parser returns complete URNs: `urn:isbn:1`, not `isbn:1`.

### Fixed

- Saving an entity again, or translating it, changed custom labels to the first
  one of the field. **Labels that have already changed are not restored.**
- A change of only the custom label was not saved without a new revision.
- Custom labels with a key such as `my_id` or `arXiv` were not selected in the
  form and not shown.
- The URN type did not accept any value.
- The parser recognizes a key in front: `id:https://openalex.org/W123`.
- *Match all values* found nothing if an identifier was entered twice.
- The allowed types are also shown below fields with one value.
- Pages are updated when new content matches, and when the types for the whole
  site change.
- The settings of all formatters and Views plugins have a config schema.

### For developers

- Identifier types are defined with the attribute
  `Drupal\typed_identifier\Attribute\IdentifierType`. Annotations still work.
- `IdentifierTypeInterface` has a new method, `normalize()`. Classes that extend
  `IdentifierTypePluginBase` have it already.
- The formatters and Views plugins have new constructors and base classes.
  Classes that extend them may need changes.
- The Text module is no longer a dependency.
