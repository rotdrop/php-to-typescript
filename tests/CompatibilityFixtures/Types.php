<?php
/**
 * @license AGPL-3.0-or-later
 */

namespace Tests\CompatibilityFixtures;

use OCA\RotDrop\DevScripts\PhpToTypeScript\Attributes\LiteralTypeScriptType;
use OCA\RotDrop\DevScripts\PhpToTypeScript\Attributes\TemplateParameters;
use OCA\RotDrop\DevScripts\PhpToTypeScript\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\Optional;

#[TypeScript]
#[TemplateParameters('T')]
class Payload
{
  public string $name;

  public ?int $count;

  #[Optional]
  public bool $enabled;

  #[Hidden]
  public string $secret;

  public mixed $data;

  #[LiteralTypeScriptType('T')]
  public mixed $item;

  public \DateTimeImmutable $created;
}

#[TypeScript]
class Settings
{
  public const LABEL = 'ready';
  public const COUNT = 3;
  public const CHOICES = ['first', 'second'];
}

enum State: string
{
  case Ready = 'ready';
  case Closed = 'closed';
}

#[TypeScript(options: ['nativeEnums' => true])]
enum NativeState: string
{
  case Ready = 'ready';
}

class ToolkitPayload extends \OCA\RotDrop\Toolkit\DTO\AbstractDTO
{
  public string $value;
}
