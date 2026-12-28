<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\Core\Field\FormatterInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Render\Element;
use Drupal\node\NodeInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the formatters that show content with the same identifiers.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class EntityFormatterTest extends TypedIdentifierTestBase {

  protected const ORCID = '0000-0001-2345-6789';

  protected const SETTINGS = ['target_bundle' => 'profile', 'target_field' => 'field_profile_ids'];

  /**
   * Builds the identifiers of an output or a profile.
   */
  protected function build(NodeInterface $node, string $formatter, array $settings = []): array {
    return $node->get('field_' . $node->bundle() . '_ids')
      ->view(['type' => $formatter, 'settings' => $settings + self::SETTINGS, 'label' => 'hidden']);
  }

  /**
   * Returns the IDs of the content that is shown.
   */
  protected function ids(NodeInterface $node, array $settings = []): array {
    $build = $this->build($node, 'typed_identifier_entity_id', $settings);
    return array_map(fn ($delta): string => $build[$delta]['#plain_text'], Element::children($build));
  }

  /**
   * Tests what the three formatters show.
   */
  public function testFormats(): void {
    $ann = $this->createNode('profile', 'Ann', [['orcid', self::ORCID], ['netid', 'ann1']]);
    $bob = $this->createNode('profile', 'Bob', [['netid', 'bob1']]);
    $output = $this->createNode('output', 'Output', [
      ['doi', '10.1234/x'],
      ['orcid', 'https://orcid.org/' . self::ORCID],
      ['netid', 'ANN1'],
      ['netid', 'bob1'],
    ]);
    // Ann is only shown once.
    $this->assertSame([$ann->id(), $bob->id()], $this->ids($output));
    $this->assertSame([$ann->id()], $this->ids($output, ['identifier_type' => 'orcid']));

    $render = fn (array $build): string => (string) $this->container->get('renderer')->renderInIsolation($build);
    $html = $render($this->build($output, 'typed_identifier_entity_label'));
    $this->assertStringContainsString('<a href="' . $ann->toUrl()->toString() . '" hreflang="en">Ann</a>', $html);
    $html = $render($this->build($output, 'typed_identifier_entity_label', ['link_label' => FALSE]));
    $this->assertStringContainsString('Ann', $html);
    $this->assertStringNotContainsString('<a ', $html);
    $build = $this->build($output, 'typed_identifier_entity', ['view_mode' => 'teaser']);
    $this->assertSame('teaser', $build[0]['#view_mode']);
    $this->assertStringContainsString('Ann', $render($build));
  }

  /**
   * Tests that only the content that the user may view is shown.
   */
  public function testAccess(): void {
    $hidden = $this->createNode('profile', 'Hidden', [['orcid', self::ORCID]], ['status' => NodeInterface::NOT_PUBLISHED]);
    $output = $this->createNode('output', 'Output', [['orcid', self::ORCID]]);
    foreach (['typed_identifier_entity', 'typed_identifier_entity_id', 'typed_identifier_entity_label'] as $formatter) {
      $build = $this->build($output, $formatter);
      $this->assertSame([], Element::children($build), $formatter);
      // The page is updated when the profile is published.
      $this->assertContains('node:' . $hidden->id(), $build['#cache']['tags']);
      $this->assertContains('user.permissions', $build['#cache']['contexts']);
    }
    // The next one is shown instead.
    $visible = $this->createNode('profile', 'Visible', [['orcid', self::ORCID]]);
    $this->assertSame([$visible->id()], $this->ids($output));
    $this->setUpCurrentUser([], ['access content', 'bypass node access']);
    $this->container->get('entity_type.manager')->getAccessControlHandler('node')->resetCache();
    $this->assertSame([$hidden->id()], $this->ids($output));
  }

  /**
   * Tests that matches in other content types don't hide those in the target.
   */
  public function testOtherMatches(): void {
    $this->createField('team', 'field_profile_ids');
    $team = $this->newNode('team', 'Team');
    $team->set('field_profile_ids', [['itemtype' => 'orcid', 'itemvalue' => self::ORCID]])->save();
    $ann = $this->createNode('profile', 'Ann', [['orcid', self::ORCID]]);
    $output = $this->createNode('output', 'Output', [['orcid', self::ORCID]]);
    $this->assertSame([$ann->id()], $this->ids($output));

    // Content is not shown in itself.
    $this->assertSame([], $this->ids($ann));
    $other = $this->createNode('profile', 'Other', [['orcid', self::ORCID]]);
    $this->assertSame([$other->id()], $this->ids($ann));
  }

  /**
   * Tests pages without matches.
   */
  public function testNoMatches(): void {
    $output = $this->createNode('output', 'Output', [['orcid', self::ORCID]]);
    $build = $this->build($output, 'typed_identifier_entity_id');
    $this->assertSame([], Element::children($build));
    // A new profile can match.
    $this->assertContains('node_list:profile', $build['#cache']['tags']);
    $this->assertSame([], $this->ids($output, ['target_bundle' => '']));
    $this->assertSame([], $this->ids($output, ['target_field' => 'field_deleted']));
  }

  /**
   * Tests saving the settings, which checks the config schema.
   */
  public function testSettings(): void {
    foreach (['typed_identifier_entity', 'typed_identifier_entity_id', 'typed_identifier_entity_label'] as $type) {
      $display = $this->container->get('entity_display.repository')->getViewDisplay('node', 'output');
      $display->setComponent('field_output_ids', ['type' => $type, 'settings' => self::SETTINGS])->save();
      $formatter = $display->getRenderer('field_output_ids');
      $this->assertInstanceOf(FormatterInterface::class, $formatter);
      $this->assertSame('Matching field: profile → field_profile_ids', (string) $formatter->settingsSummary()[0]);
      $form = $formatter->settingsForm([], new FormState());
      $this->assertSame([
        'Output' => ['field_output_ids' => 'Identifiers'],
        'Profile' => ['field_profile_ids' => 'Identifiers'],
      ], $form['target_field']['#options']);
      $bundles = $form['target_bundle']['#options'];
      ksort($bundles);
      $this->assertSame(['output' => 'Output', 'profile' => 'Profile'], $bundles);
    }
  }

}
