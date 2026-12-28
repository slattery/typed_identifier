<?php

declare(strict_types=1);

namespace Drupal\Tests\typed_identifier\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\typed_identifier\Form\TypedIdentifierSettingsForm;
use Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the widget and the settings forms.
 */
#[Group('typed_identifier')]
#[RunTestsInSeparateProcesses]
class FormTest extends TypedIdentifierTestBase {

  /**
   * Returns the widget in the form of a new or existing output.
   */
  protected function widget(array $identifiers = []): array {
    $this->container->get('entity_display.repository')->getFormDisplay('node', 'output')
      ->setComponent('field_output_ids', [
        'type' => 'typed_identifier_widget',
        'settings' => ['placeholder_itemvalue' => 'Enter an ID'],
      ])
      ->save();
    $node = $identifiers ? $this->createNode('output', 'Output', $identifiers) : $this->newNode('output', 'Output');
    return $this->container->get('entity.form_builder')->getForm($node)['field_output_ids']['widget'];
  }

  /**
   * Tests the choices in the widget.
   */
  public function testWidgetOptions(): void {
    $widget = $this->widget();
    $options = array_map('strval', $widget[0]['itemtype']['#options']);
    $this->assertSame('DOI', $options['doi']);
    $this->assertSame('Custom: arXiv Preprint', $options['generic:arxiv']);
    $this->assertArrayNotHasKey('generic', $options);
    $this->assertSame('Enter an ID', $widget[0]['itemvalue']['#placeholder']);

    $this->config('field.field.node.output.field_output_ids')
      ->set('settings.allowed_identifier_types', ['doi' => 'doi', 'orcid' => 'orcid', 'generic' => '0'])
      ->save();
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
    $this->container->get('entity_type.manager')->getStorage('field_config')->resetCache();
    $options = array_keys($this->widget()[0]['itemtype']['#options']);
    sort($options);
    $this->assertSame(['', 'doi', 'orcid'], $options);
  }

  /**
   * Tests the stored identifiers in the widget.
   */
  public function testWidgetValues(): void {
    $widget = $this->widget([['doi', 'https://doi.org/10.1234/x'], ['generic:arxiv', '1']]);
    $this->assertSame('doi', $widget[0]['itemtype']['#default_value']);
    $this->assertSame('10.1234/x', $widget[0]['itemvalue']['#default_value']);
    $this->assertSame('generic:arxiv', $widget[1]['itemtype']['#default_value']);
    $this->assertSame('1', $widget[1]['itemvalue']['#default_value']);
    // The key is stored as "custom-id-1".
    $widget = $this->widget([['generic:custom_id_1', '1']]);
    $this->assertSame('generic:custom_id_1', $widget[0]['itemtype']['#default_value']);
    $this->assertArrayHasKey('generic:custom_id_1', $widget[0]['itemtype']['#options']);
  }

  /**
   * Tests the help text with the allowed types.
   */
  public function testWidgetHelp(): void {
    foreach ([[], [['doi', '10.1234/x']]] as $identifiers) {
      $widget = $this->widget($identifiers);
      $html = (string) $this->container->get('renderer')->renderInIsolation($widget);
      $this->assertSame(1, substr_count($html, 'Allowed Types: '));
      $this->assertMatchesRegularExpression('/aria-describedby="([^"]+--description)".*id="\1"/s', $html);
    }
  }

  /**
   * Tests reading the custom labels from the field settings form.
   */
  public function testFieldSettings(): void {
    $parse = function (string $text): array {
      $element = ['#value' => $text, '#parents' => ['labels']];
      $form_state = new FormState();
      TypedIdentifierItem::validateCustomGenericLabels($element, $form_state, []);
      return $form_state->getValue('labels');
    };
    $this->assertSame([], $parse(''));
    $this->assertSame([
      ['key' => 'a', 'label' => 'A label'],
      ['key' => 'b', 'label' => 'B | b'],
    ], $parse("a | A label\r\n\r\nno label\n|x\nb|B | b\n"));
  }

  /**
   * Tests the settings page.
   */
  public function testSettingsForm(): void {
    $form_state = (new FormState())->setValues([
      'default_display_types' => ['doi' => 'doi'],
      'generic_custom_labels' => "a|A label\r\nb|B label",
    ]);
    $this->container->get('form_builder')->submitForm(TypedIdentifierSettingsForm::class, $form_state);
    $this->assertSame([], $form_state->getErrors());
    $config = $this->config('typed_identifier.settings');
    $this->assertSame(['doi'], $config->get('default_display_types'));
    $this->assertSame([['key' => 'a', 'label' => 'A label'], ['key' => 'b', 'label' => 'B label']], $config->get('generic_custom_labels'));
  }

}
