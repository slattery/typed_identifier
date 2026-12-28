<?php

namespace Drupal\typed_identifier\Plugin\Validation\Constraint;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\typed_identifier\IdentifierTypePluginManager;
use Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Validates the TypedIdentifier constraint.
 */
class TypedIdentifierValidationValidator extends ConstraintValidator implements ContainerInjectionInterface {

  use AutowireTrait;

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected IdentifierTypePluginManager $identifierTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $item, Constraint $constraint): void {
    if (!$constraint instanceof TypedIdentifierValidation) {
      throw new UnexpectedTypeException($constraint, TypedIdentifierValidation::class);
    }
    if (!$item instanceof TypedIdentifierItem) {
      return;
    }

    $type = $item->get('itemtype')->getValue();
    $value = $item->get('itemvalue')->getValue();
    $identifier = $item->getNormalized();
    if ($identifier === NULL) {
      // At most one of them has a value.
      if (!empty($type)) {
        $this->context->addViolation($constraint->emptyValue);
      }
      elseif (!empty($value)) {
        $this->context->addViolation($constraint->emptyType);
      }
      return;
    }

    if (!$this->identifierTypeManager->hasDefinition($identifier['itemtype'])) {
      $this->context->addViolation($constraint->unknownType, ['%type' => $type]);
      return;
    }
    if ($identifier['urn'] === '') {
      $this->context->addViolation($constraint->invalidFormat, ['%type' => $type, '%value' => $value]);
      return;
    }

    $scope = $item->getFieldDefinition()->getSetting('uniqueness_scope') ?? 'entity';
    $arguments = ['%type' => $identifier['itemtype'], '%value' => $identifier['itemvalue']];
    if ($scope !== 'none' && $this->isRepeated($item, $identifier['urn'])) {
      $this->context->addViolation($constraint->notUniquePerEntity, $arguments);
    }
    if ($scope === 'bundle' && $this->existsInBundle($item, $identifier['urn'])) {
      $this->context->addViolation($constraint->notUniqueBundle, $arguments);
    }
  }

  /**
   * Checks whether the field has an identifier more than once.
   *
   * @param \Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem $item
   *   The field item being validated.
   * @param string $urn
   *   The URN of the identifier.
   *
   * @return bool
   *   TRUE if another item of the same field has the same URN.
   */
  protected function isRepeated(TypedIdentifierItem $item, string $urn): bool {
    $count = 0;
    foreach ($item->getEntity()->get($item->getFieldDefinition()->getName()) as $other) {
      if ($other instanceof TypedIdentifierItem && ($other->getNormalized()['urn'] ?? '') === $urn) {
        $count++;
      }
    }
    return $count > 1;
  }

  /**
   * Checks whether another entity in the same bundle has an identifier.
   *
   * @param \Drupal\typed_identifier\Plugin\Field\FieldType\TypedIdentifierItem $item
   *   The field item being validated.
   * @param string $urn
   *   The URN of the identifier.
   *
   * @return bool
   *   TRUE if there is such an entity, even if the user may not view it.
   */
  protected function existsInBundle(TypedIdentifierItem $item, string $urn): bool {
    $entity = $item->getEntity();
    $entity_type = $entity->getEntityType();
    $query = $this->entityTypeManager->getStorage($entity->getEntityTypeId())->getQuery()
      ->accessCheck(FALSE)
      ->condition($item->getFieldDefinition()->getName() . '.urn', $urn)
      ->range(0, 1);
    if (!$entity->isNew()) {
      $query->condition($entity_type->getKey('id'), $entity->id(), '<>');
    }
    if ($entity_type->hasKey('bundle')) {
      $query->condition($entity_type->getKey('bundle'), $entity->bundle());
    }
    return (bool) $query->execute();
  }

}
