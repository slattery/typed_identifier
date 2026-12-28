<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the contextual filter for matching entities.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class ViewsArgumentTest extends ViewsTestBase {

  /**
   * Tests the contextual filter for matching entities.
   */
  public function testEntityMatch(): void {
    $titles = fn (array $options, mixed $argument): array => $this->titles([
      'arguments' => [
        'field_output_ids_entity_match' => $options + [
          'source_field' => 'field_profile_ids',
          'identifier_type' => 'orcid',
        ],
      ],
    ], [$argument]);

    $this->assertSame(['By Ann', 'By Ann and Bob'], $titles([], $this->profiles['Ann']->id()));
    $this->assertSame(['By Ann and Bob'], $titles([], $this->profiles['Bob']->id()));
    $this->assertSame(['By Ann and Bob'], $titles(['identifier_type' => 'netid'], $this->profiles['Ann']->id()));
    $this->assertSame(['By Eve'], $titles([], $this->profiles['Eve']->id()));
    $this->assertSame([], $titles(['require_published' => TRUE], $this->profiles['Eve']->id()));
    // Nothing is found without a profile, its field or its identifiers.
    $this->assertSame([], $titles([], 999));
    $this->assertSame([], $titles([], 'x'));
    $this->assertSame([], $titles(['source_field' => ''], $this->profiles['Ann']->id()));
    $this->assertSame([], $titles(['source_field' => 'field_output_ids'], $this->profiles['Ann']->id()));
    $this->assertSame([], $titles(['identifier_type' => 'isbn'], $this->profiles['Ann']->id()));
  }

  /**
   * Tests matching all identifiers of the entity.
   */
  public function testEntityMatchAll(): void {
    $titles = $this->titles([
      'arguments' => ['field_output_ids_entity_match' => ['source_field' => 'field_profile_ids', 'match_all' => TRUE]],
    ], [$this->profiles['Ann']->id()]);
    $this->assertSame(['By Ann and Bob'], array_values(array_unique($titles)));
    // The same identifier twice in the profile.
    $twice = $this->createNode('profile', 'Twice', [['orcid', self::ORCID_BOB], ['orcid', self::ORCID_BOB]]);
    $titles = $this->titles([
      'arguments' => ['field_output_ids_entity_match' => ['source_field' => 'field_profile_ids', 'match_all' => TRUE]],
    ], [$twice->id()]);
    $this->assertSame(['By Ann and Bob'], array_values(array_unique($titles)));
  }

}
