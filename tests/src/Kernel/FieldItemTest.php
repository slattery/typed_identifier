<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests storing and validating identifiers.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class FieldItemTest extends TypedIdentifierTestBase {

  /**
   * Saves an identifier and returns the stored type, value and URN.
   */
  protected function store(string $type, string $value): array {
    $item = $this->createNode('output', 'Output', [[$type, $value]])->get('field_output_ids')->first();
    return [$item->itemtype, $item->itemvalue, (string) $item->urn];
  }

  /**
   * Returns the validation messages for a new node with these identifiers.
   */
  protected function messages(array $identifiers, string $bundle = 'output'): array {
    $messages = [];
    foreach ($this->newNode($bundle, 'New', $identifiers)->validate() as $violation) {
      $messages[] = strip_tags((string) $violation->getMessage());
    }
    return array_values(array_unique($messages));
  }

  /**
   * Tests that all ways to enter an identifier are stored the same way.
   */
  public function testNormalization(): void {
    $expected = ['doi', '10.1234/AbC', 'doi:10.1234/abc'];
    foreach (['10.1234/AbC', 'doi:10.1234/AbC', 'DOI:10.1234/AbC', 'https://doi.org/10.1234/AbC', 'http://doi.org/10.1234/AbC'] as $value) {
      $this->assertSame([], $this->messages([['doi', $value]]), $value);
      $this->assertSame($expected, $this->store('doi', $value), $value);
    }
    // Values that are not valid have no URN, so that they never match.
    $this->assertSame(['doi', 'nope', ''], $this->store('doi', 'nope'));
    $this->assertSame(['unknown', 'nope', ''], $this->store('unknown', 'nope'));
  }

  /**
   * Tests identifiers with a custom label.
   */
  public function testCustomLabels(): void {
    $this->assertSame(['generic', '2301.12345', 'generic:arxiv:2301.12345'], $this->store('generic:arxiv', '2301.12345'));
    $this->assertSame(['generic', 'Ab 1', 'generic:custom-id-1:ab 1'], $this->store('generic:custom_id_1', 'Ab 1'));
    // Without a label, the first one is used.
    $this->assertSame(['generic', '1', 'generic:arxiv:1'], $this->store('generic', '1'));
    $this->createField('plain', 'field_plain_ids', ['custom_generic_labels' => []]);
    $node = $this->createNode('plain', 'Plain', [['generic', 'a:b']]);
    $this->assertSame('generic:a:b', $node->get('field_plain_ids')->first()->urn);
  }

  /**
   * Tests the validation of single identifiers.
   */
  public function testValidation(): void {
    $this->assertSame([], $this->messages([]));
    $this->assertSame([], $this->messages([['', '']]));
    $this->assertSame([], $this->messages([['generic:arxiv', 'anything']]));
    $this->assertSame(['The value "nope" is not a valid orcid identifier.'], $this->messages([['orcid', 'nope']]));
    $this->assertSame(['Unknown identifier type: unknown'], $this->messages([['unknown', '1']]));
    $this->assertContains('The identifier value cannot be empty when an identifier type is selected.', $this->messages([['doi', '']]));
    $this->assertContains('The identifier type cannot be empty when an identifier value is provided.', $this->messages([['', '1']]));
  }

  /**
   * Tests a valid and an invalid value for each type.
   */
  public function testTypes(): void {
    $values = [
      'doi' => ['10.1021/acs.joc.3c02691', '11.1021/x'],
      'isbn' => ['9780123456789', '978-0-12-345678-9'],
      'issn' => ['1234-567X', '12345678'],
      'netid' => ['xyz14', 'xyz 14'],
      'openalex' => ['W1234567890', 'X1234567890'],
      'orcid' => ['0000-0003-4777-5172', '0000-0003-4777'],
      'pmid' => ['12345678', 'PMC1'],
      'researcherid' => ['A-1234-2023', 'A-1234'],
      'scopus' => ['12345678900', 'x'],
      'upi' => ['0123456789', 'x'],
      'url' => ['https://example.org/a?b=c', 'ftp://example.org'],
    ];
    foreach ($values as $type => [$valid, $invalid]) {
      $this->assertSame([], $this->messages([[$type, $valid]]), $type);
      $this->assertCount(1, $this->messages([[$type, $invalid]]), $type);
    }
    $ids = array_keys($this->container->get('plugin.manager.typed_identifier.identifier_type')->getDefinitions());
    sort($ids);
    $this->assertSame(['doi', 'generic', 'isbn', 'issn', 'netid', 'openalex', 'orcid', 'pmid', 'researcherid', 'scopus', 'upi', 'url', 'urn'], $ids);
  }

  /**
   * Tests the three scopes of the uniqueness check.
   */
  public function testUniqueness(): void {
    $twice = [['doi', '10.1234/x'], ['doi', '10.1234/x']];
    $in_entity = "The identifier doi:10.1234/x already exists in this entity's field.";
    $in_bundle = 'The identifier doi:10.1234/x already exists in another entity in this bundle.';

    // The default scope is the entity.
    $this->createNode('output', 'Other', [['doi', '10.1234/x']]);
    $this->assertSame([], $this->messages([['doi', '10.1234/x']]));
    $this->assertSame([$in_entity], $this->messages($twice));

    $this->createField('free', 'field_free_ids', ['uniqueness_scope' => 'none']);
    $this->assertSame([], $this->messages($twice, 'free'));

    $this->createField('strict', 'field_strict_ids', ['uniqueness_scope' => 'bundle']);
    $this->assertSame([], $this->messages([['doi', '10.1234/x']], 'strict'));
    $this->assertSame([$in_entity], $this->messages($twice, 'strict'));
    $node = $this->createNode('strict', 'First', [['doi', '10.1234/x']]);
    $this->assertCount(0, $node->validate());
    $this->assertSame([$in_bundle], $this->messages([['doi', '10.1234/x']], 'strict'));
  }

}
