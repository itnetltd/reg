<?php

namespace Drupal\Tests\reg_core\Unit;

use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\node\NodeInterface;
use Drupal\reg_core\Translation\SharedTranslationFields;
use PHPUnit\Framework\TestCase;

/**
 * Tests preservation of hidden shared custom fields without broad rewrites.
 */
final class SharedTranslationFieldsTest extends TestCase {

  public function testRestoresOnlyHiddenSharedRegFields(): void {
    $fields = [
      'field_reg_source_url' => FALSE,
      'field_reg_outage_status' => FALSE,
      'field_reg_reason' => TRUE,
      'field_reg_visible' => FALSE,
      'uid' => FALSE,
    ];
    $definitions = [];
    foreach ($fields as $name => $translatable) {
      $definition = $this->createMock(FieldDefinitionInterface::class);
      $definition->method('isTranslatable')->willReturn($translatable);
      $definition->method('isComputed')->willReturn(FALSE);
      $definitions[$name] = $definition;
    }
    $stored = $this->createMock(FieldItemListInterface::class);
    $stored->method('getValue')->willReturn([['uri' => 'https://www.reg.rw/']]);
    $submitted = $this->createMock(FieldItemListInterface::class);
    $submitted->method('getValue')->willReturn([]);
    $original = $this->createMock(NodeInterface::class);
    $original->method('hasField')->willReturn(TRUE);
    $original->method('get')->willReturn($stored);
    $entity = $this->createMock(NodeInterface::class);
    $entity->method('getFieldDefinitions')->willReturn($definitions);
    $entity->method('get')->willReturn($submitted);
    $restored = [];
    $entity->expects(self::exactly(2))->method('set')->willReturnCallback(
      function ($name, $value) use (&$restored, $entity): NodeInterface {
        $restored[$name] = $value;
        return $entity;
      }
    );
    SharedTranslationFields::restore($entity, $original, [
      'field_reg_outage_status' => ['#access' => FALSE],
      'field_reg_visible' => ['#access' => TRUE],
    ]);
    self::assertSame(['field_reg_source_url', 'field_reg_outage_status'], array_keys($restored));
    self::assertSame([['uri' => 'https://www.reg.rw/']], $restored['field_reg_source_url']);
  }

}
