<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\Core\Render\Element;
use Drupal\Core\Render\RenderContext;
use Drupal\node\NodeInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the formatters that show the identifiers.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class FormatterTest extends TypedIdentifierTestBase {

  /**
   * Shows the identifiers of an output and returns the HTML of each.
   */
  protected function show(NodeInterface $node, string $formatter, array $settings = []): array {
    $build = $node->get('field_output_ids')->view(['type' => $formatter, 'settings' => $settings, 'label' => 'hidden']);
    $renderer = $this->container->get('renderer');
    $result = [];
    foreach ($build as $delta => $item) {
      if (is_int($delta)) {
        $result[] = (string) $renderer->executeInRenderContext(new RenderContext(), fn () => $renderer->render($item));
      }
    }
    return $result;
  }

  /**
   * Tests the formats, as links and as text.
   */
  public function testFormats(): void {
    $node = $this->createNode('output', 'Output', [['doi', '10.1234/x'], ['netid', 'xyz14'], ['generic:arxiv', '1']]);
    $link = fn (string $text): string => '<a href="https://doi.org/10.1234/x" rel="nofollow">' . $text . '</a>';
    $url = 'https://doi.org/10.1234/x';

    $this->assertSame([$link($url), 'xyz14', '1'], $this->show($node, 'typed_identifier_prefix'));
    $this->assertSame(['DOI: ' . $link('10.1234/x'), 'NetID: xyz14', 'arXiv Preprint: 1'], $this->show($node, 'typed_identifier_label'));
    $this->assertSame(['DOI: ' . $link($url), 'NetID: xyz14', 'arXiv Preprint: 1'], $this->show($node, 'typed_identifier_label_prefix'));

    $text = ['display_as_link' => FALSE];
    $this->assertSame([$url, 'xyz14', '1'], $this->show($node, 'typed_identifier_prefix', $text));
    $this->assertSame(['DOI: 10.1234/x', 'NetID: xyz14', 'arXiv Preprint: 1'], $this->show($node, 'typed_identifier_label', $text));
    $this->assertSame(["DOI: $url", 'NetID: xyz14', 'arXiv Preprint: 1'], $this->show($node, 'typed_identifier_label_prefix', $text));

    $html = $this->show($node, 'typed_identifier_prefix', ['open_in_new_window' => TRUE])[0];
    $this->assertStringContainsString('target="_blank"', $html);
    $this->assertStringContainsString('rel="nofollow noopener"', $html);
  }

  /**
   * Tests choosing the types, in the formatter and for the whole site.
   */
  public function testTypes(): void {
    $node = $this->createNode('output', 'Output', [['doi', '10.1234/x'], ['netid', 'xyz14'], ['upi', '123']]);
    $settings = ['display_as_link' => FALSE, 'filter_by_types' => ['netid' => 'netid', 'doi' => 0]];
    $this->assertSame(['NetID: xyz14'], $this->show($node, 'typed_identifier_label', $settings));

    $this->config('typed_identifier.settings')->set('default_display_types', ['upi'])->save();
    $this->assertSame(['UPI: 123'], $this->show($node, 'typed_identifier_label'));
    $this->assertSame(['NetID: xyz14'], $this->show($node, 'typed_identifier_label', $settings));
  }

  /**
   * Tests a value whose type no longer exists.
   */
  public function testUnknownType(): void {
    $node = $this->createNode('output', 'Output', [['gone', 'a & b']]);
    $this->assertSame(['a &amp; b'], $this->show($node, 'typed_identifier_label'));
  }

  /**
   * Tests that markup in identifiers and labels is shown as text.
   */
  public function testMarkup(): void {
    $node = $this->createNode('output', 'Output', [['generic:custom_id_1', '<b>AB</b> & 1']]);
    $value = '&lt;b&gt;AB&lt;/b&gt; &amp; 1';
    $this->assertSame([$value], $this->show($node, 'typed_identifier_prefix'));
    $this->assertSame(["My Custom Type: $value"], $this->show($node, 'typed_identifier_label'));
    $this->assertSame(["My Custom Type: $value"], $this->show($node, 'typed_identifier_label_prefix'));
  }

  /**
   * Tests that the page is updated when the types for the site change.
   */
  public function testCacheTags(): void {
    $this->config('typed_identifier.settings')->set('default_display_types', ['upi'])->save();
    $node = $this->createNode('output', 'Output', [['doi', '10.1234/x']]);
    $build = $node->get('field_output_ids')->view(['type' => 'typed_identifier_label']);
    $this->assertContains('config:typed_identifier.settings', $build['#cache']['tags']);
    $this->assertSame([], Element::children($build));
  }

  /**
   * Tests the Twig filter that selects types.
   */
  public function testTwigFilter(): void {
    $node = $this->createNode('output', 'Output', [['doi', '10.1234/x'], ['netid', 'xyz14']]);
    $settings = ['display_as_link' => FALSE];
    $render = function (string $template) use ($node, &$settings): string {
      $build = [
        '#type' => 'inline_template',
        '#template' => $template,
        '#context' => [
          'field' => $node->get('field_output_ids')->view(['type' => 'typed_identifier_prefix', 'settings' => $settings]),
          'node' => $node,
        ],
      ];
      $html = (string) $this->container->get('renderer')->renderInIsolation($build);
      return implode(' ', preg_split('/\s+/', strip_tags($html), -1, PREG_SPLIT_NO_EMPTY));
    };
    $this->assertSame('Identifiers xyz14', $render("{{ field|pluck_types('netid') }}"));
    $this->assertSame('Identifiers https://doi.org/10.1234/x xyz14', $render("{{ field|pluck_types(['netid', 'doi']) }}"));
    $this->assertSame('', $render("{{ field|pluck_types('isbn') }}"));
    $this->assertSame('no', $render("{{ field|pluck_types('isbn')|length > 0 ? 'yes' : 'no' }}"));
    $this->assertSame('10.1234/x', $render("{% for item in node.field_output_ids|pluck_types('doi') %}{{ item.itemvalue }}{% endfor %}"));
    $this->assertSame('', $render("{{ missing|pluck_types('doi') }}"));
    // Together with the types of the formatter.
    $settings['filter_by_types'] = ['netid' => 'netid'];
    $this->assertSame('Identifiers xyz14', $render("{{ field|pluck_types('netid') }}"));
    $this->assertSame('', $render("{{ field|pluck_types('doi') }}"));
  }

}
