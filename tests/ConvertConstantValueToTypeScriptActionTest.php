<?php
/**
 * @license AGPL-3.0-or-later
 */

namespace Tests;

use InvalidArgumentException;
use OCA\RotDrop\DevScripts\PhpToTypeScript\Actions\ConvertConstantValueToTypeScriptAction;
use PHPUnit\Framework\TestCase;

class ConvertConstantValueToTypeScriptActionTest extends TestCase
{
  public function test_it_preserves_nested_constant_literals(): void
  {
    $action = new ConvertConstantValueToTypeScriptAction();
    $literal = $action->execute([
      'spaced key' => ['a', 'b'],
      'enabled' => true,
      'empty' => null,
      'path' => 'a\\b',
      'lines' => "a\nb",
    ]);

    self::assertSame(
      "{\n"
      . "    'spaced key': [\n"
      . "      'a',\n"
      . "      'b',\n"
      . "    ] as const,\n"
      . "    enabled: true as const,\n"
      . "    empty: null,\n"
      . "    path: 'a\\\\b' as const,\n"
      . "    lines: `a\nb` as const,\n"
      . "  }",
      $literal,
    );
  }

  public function test_it_rejects_non_scalar_non_array_values(): void
  {
    $this->expectException(InvalidArgumentException::class);
    (new ConvertConstantValueToTypeScriptAction())->execute(new \stdClass());
  }
}
