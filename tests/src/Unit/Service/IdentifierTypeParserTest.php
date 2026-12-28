<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Unit\Service;

use Drupal\Tests\UnitTestCase;
use Drupal\typed_identifier\IdentifierTypeInterface;
use Drupal\typed_identifier\IdentifierTypePluginBase;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Service\IdentifierTypeParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the IdentifierTypeParser service.
 */
#[Group('typed_identifier')]
#[CoversClass(IdentifierTypeParser::class)]
class IdentifierTypeParserTest extends UnitTestCase {

  /**
   * The identifier types: prefix and validation pattern by plugin ID.
   */
  protected const TYPES = [
    'doi' => ['https://doi.org/', '^10\.\d{4,}\/[^\s]+$'],
    'generic' => ['', ''],
    'openalex' => ['https://openalex.org/', '^[WAICVPFS]\d{2,10}$'],
    'orcid' => ['https://orcid.org/', '^\d{4}-\d{4}-\d{4}-\d{3}[0-9X]$'],
  ];

  /**
   * The parser service under test.
   */
  protected IdentifierTypeParser $parser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $definitions = array_map(fn (array $type): array => [
      'prefix' => $type[0],
      'validation_regex' => $type[1],
    ], self::TYPES);
    $manager = $this->createStub(IdentifierTypePluginManager::class);
    $manager->method('getDefinitions')->willReturn($definitions);
    $manager->method('hasDefinition')->willReturnCallback(fn ($id): bool => isset($definitions[$id]));
    $manager->method('createInstance')->willReturnCallback(
      fn ($id): IdentifierTypeInterface => new class([], $id, $definitions[$id]) extends IdentifierTypePluginBase {},
    );
    $this->parser = new IdentifierTypeParser($manager);
  }

  /**
   * Tests input that is recognized.
   */
  #[DataProvider('providerRecognized')]
  public function testRecognized(string $input, string $type, string $value): void {
    $this->assertSame(['itemtype' => $type, 'itemvalue' => $value], $this->parser->parse($input));
  }

  /**
   * Provides input that is recognized.
   */
  public static function providerRecognized(): array {
    return [
      'type and value' => ['openalex:W00000000', 'openalex', 'W00000000'],
      'type in capitals' => ['ORCID:0000-0001-2345-6789', 'orcid', '0000-0001-2345-6789'],
      'type before address' => ['doi:10.1234/a:b', 'doi', '10.1234/a:b'],
      'https address' => ['https://doi.org/10.1234/example', 'doi', '10.1234/example'],
      'http address' => ['http://openalex.org/W00000000', 'openalex', 'W00000000'],
      'key before address' => ['id:https://openalex.org/W00000000', 'openalex', 'W00000000'],
      'key before type' => ['key:openalex:W00000000', 'openalex', 'W00000000'],
      'bare DOI' => ['10.1234/example', 'doi', '10.1234/example'],
      'bare ORCID' => ['0000-0001-2345-678X', 'orcid', '0000-0001-2345-678X'],
    ];
  }

  /**
   * Tests input that is not recognized.
   */
  #[DataProvider('providerNotRecognized')]
  public function testNotRecognized(mixed $input): void {
    $this->assertNull($this->parser->parse($input));
  }

  /**
   * Provides input that is not recognized.
   */
  public static function providerNotRecognized(): array {
    return [
      'empty' => [''],
      'NULL' => [NULL],
      'spaces' => ['   '],
      'unknown type' => ['unknown:value123'],
      'type without value' => ['doi:'],
      'custom types are never guessed' => ['generic:custom_value'],
      'unknown text' => ['some text'],
    ];
  }

}
