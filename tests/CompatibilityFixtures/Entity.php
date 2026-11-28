<?php
/**
 * @license AGPL-3.0-or-later
 */

namespace Tests\CompatibilityFixtures;

use Doctrine\ORM\Mapping\Entity;
use OCA\RotDrop\DevScripts\PhpToTypeScript\Attributes\LiteralTypeScriptProperty;
use OCA\RotDrop\DevScripts\PhpToTypeScript\Attributes\TypeScriptPropertyName;

#[Entity]
#[LiteralTypeScriptProperty('extra', 'string', true)]
class ExampleEntity
{
  public const KIND = 'example';

  #[TypeScriptPropertyName('displayName')]
  private string $name;

  protected ?int $count;

  private string $_internal;

  private static string $shared;
}
