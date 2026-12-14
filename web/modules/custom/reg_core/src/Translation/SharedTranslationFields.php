<?php

namespace Drupal\reg_core\Translation;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\NodeInterface;

/**
 * Preserves shared REG metadata when building a secondary-language form.
 *
 * Core continues to validate all fields and moderation transitions. This is
 * not a validator override, permission grant or revision migration.
 */
final class SharedTranslationFields {

  /**
   * Entity builder called after widget extraction and before core validation.
   */
  public static function build(string $entityTypeId, EntityInterface $entity, array $form, FormStateInterface $formState): void {
    if ($entityTypeId !== 'node' || !$entity instanceof NodeInterface
      || $entity->isNew() || $entity->isDefaultTranslation()
      || !$entity->isDefaultTranslationAffectedOnly()) {
      return;
    }

    // Use the same original/revision reference as core's shared-field check.
    // Never substitute the latest default revision for the loaded revision.
    $original = $entity->getOriginal();
    if (!$original && $entity->getLoadedRevisionId()) {
      $original = \Drupal::entityTypeManager()->getStorage('node')->loadRevision($entity->getLoadedRevisionId());
    }
    if (!$original instanceof NodeInterface || (string) $original->id() !== (string) $entity->id()
      || (string) $original->getRevisionId() !== (string) $entity->getLoadedRevisionId()) {
      // Let native validation handle an unknown or mismatched revision.
      return;
    }
    self::restore($entity, $original, $form);
  }

  /**
   * Restores only hidden/absent, non-translatable REG custom fields.
   */
  public static function restore(NodeInterface $entity, NodeInterface $original, array $form): void {
    foreach ($entity->getFieldDefinitions() as $name => $definition) {
      if (!str_starts_with($name, 'field_reg_') || $definition->isTranslatable()
        || $definition->isComputed() || !$original->hasField($name)) {
        continue;
      }
      // Do not discard edits to visible widgets. Core must reject such edits.
      if (isset($form[$name]) && ($form[$name]['#access'] ?? TRUE) !== FALSE) {
        continue;
      }
      $stored = $original->get($name)->getValue();
      if ($entity->get($name)->getValue() !== $stored) {
        $entity->set($name, $stored);
      }
    }
  }

}
