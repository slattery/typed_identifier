# Typed Identifier

## Introduction

This module provides a field for identifiers such as ORCID, DOI and ISBN. Each
identifier has a type and a value. The module:

- checks identifiers when they are entered, and stores them in one form
- shows them as text or links
- finds content that shares identifiers, in the display of a field or in Views
- lets other modules define more types


## Requirements

- Drupal 11.5 or later
- PHP 8.3 or later

The Views plugins need the core Views module. Matching content works with nodes
only.


## Installation

Install as you would normally install a contributed Drupal module. For further
information, see
[Installing Drupal Modules](https://www.drupal.org/docs/extending-drupal/installing-drupal-modules).

When updating from v0.8, see [CHANGELOG.md](CHANGELOG.md).


## Configuration

Add a field of the type *Typed Identifier* to a content type or another entity
type. In its settings:

- **Uniqueness scope**: where the same identifier may not be used twice. *None*,
  *Per-entity* (the default) or *Bundle*, for all entities of this type.
- **Allowed identifier types**: the types that editors can choose. Without a
  selection, they can choose all.
- **Custom labels**: see [Custom types](#custom-types).

At `/admin/config/content/typed-identifier`, you can choose the types that are
shown if a formatter has no selection of its own.

### Identifier types

| ID | Type | Example | Link |
|---|---|---|---|
| `doi` | DOI | 10.1021/acs.joc.3c02691 | `https://doi.org/` |
| `generic` | Custom | (any text) | |
| `isbn` | ISBN | 9780123456789 | `https://isbnsearch.org/isbn/` |
| `issn` | ISSN | 1234-5678 | `https://portal.issn.org/resource/ISSN/` |
| `netid` | NetID | xyz14 | |
| `openalex` | OpenAlex | W1234567890 | `https://openalex.org/` |
| `orcid` | ORCID | 0000-0003-4777-5172 | `https://orcid.org/` |
| `pmid` | PubMed | 12345678 | `https://pubmed.ncbi.nlm.nih.gov/` |
| `researcherid` | ResearcherID | A-1234-2023 | `https://www.webofscience.com/wos/author/record/` |
| `scopus` | Scopus | 12345678900 | `https://www.scopus.com/authid/detail.uri?authorId=` |
| `upi` | UPI | 0123456789 | |
| `url` | URL | `https://example.org/a` | |
| `urn` | URN | urn:isbn:0451450523 | |

An identifier can be entered alone (`10.1234/x`), with its type
(`doi:10.1234/x`) or as an address (`https://doi.org/10.1234/x`). Only the first
form is stored. ISBNs are entered without hyphens.

### Custom types

For identifiers without a type of their own, enter labels in the field settings,
one on each line, as `key|Label`:

```
arxiv|arXiv Preprint
hal|HAL Repository
```

Editors can then choose *Custom: arXiv Preprint*. Without labels, they can't
choose a custom type. Keys should only have letters, digits and hyphens. Don't
change the key of a label that is in use.

### Showing identifiers

These formatters can be used in *Manage display*:

| Formatter | Shows |
|---|---|
| Prefix | `https://doi.org/10.1234/x` |
| Label | `DOI: 10.1234/x` |
| Label + Prefix | `DOI: https://doi.org/10.1234/x` |
| Entity Reference | Matching content, in a view mode |
| Entity Label/Link | The title of matching content |
| Entity ID | The ID of matching content |

The last three show, for each identifier, the first content of the chosen type
with the same identifier that the visitor may view. To list all matching
content, use a view. Don't show two types of content in each other with the
same view modes: Drupal stops the loop, but logs a warning.

### Views

Each field adds to Views:

- **Fields, filters, sorts and contextual filters** for the type and the value.
- **Entity Match**, a contextual filter: content that shares identifiers with
  another entity, for example the one in the address of the page. Add it for the
  field of the content that is listed. *Source field* is the field of the other
  entity.
- **Exists in other entity**, a filter: content whose identifiers are also used
  in other content.
- **Typed Identifier relationship**: the content with the same identifier.

Content with several matching identifiers is listed several times, unless
*Distinct* is selected in the query settings of the view. The relationship does
not check access to the related content: select *Require published content* if
visitors should not see fields of unpublished content.

[An example view](examples/views.view.research_outputs_by_profile.yml) lists
publications on the page of a profile.

### Twig

The filter `pluck_types` selects types, in a rendered field or in its items:

```twig
{{ content.field_identifiers|pluck_types('doi') }}

{% if content.field_identifiers|pluck_types(['doi', 'isbn']) %}
  <h3>{{ 'Publications'|t }}</h3>
{% endif %}

{% for item in node.field_identifiers|pluck_types('orcid') %}
  {{ item.itemvalue }}
{% endfor %}
```

### Settings without effect

These settings are still in the forms, but do nothing:

- *Custom labels for Generic identifier type* on the settings page. Enter the
  labels in the settings of each field.
- *Link to matched entity* of the *Entity Reference* formatter. The view mode
  decides if the title is a link.
- *Placeholder for item type field* of the widget.


## For developers

- [Defining an identifier type](docs/PLUGIN_DEVELOPMENT.md)
- [Recognizing the type of an identifier](docs/PARSER_SERVICE.md)
- [Importing identifiers with Migrate](docs/MIGRATION_PLUGIN.md)
- [Formatters](docs/FIELD_FORMATTERS.md)
- [Usage examples](docs/USAGE_EXAMPLES.md)

Each identifier also has a `urn` property, such as `doi:10.1234/x`, always in
lowercase. Use it in queries to find an identifier. It is empty for values that
are not valid.


## Maintainers

- [slattery](https://github.com/slattery)
