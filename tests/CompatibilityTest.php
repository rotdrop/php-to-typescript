<?php
/**
 * @license AGPL-3.0-or-later
 */

namespace Tests;

use OCA\RotDrop\DevScripts\PhpToTypeScript\Collectors\DatabaseEntityCollector;
use OCA\RotDrop\DevScripts\PhpToTypeScript\Collectors\DefaultCollector;
use OCA\RotDrop\DevScripts\PhpToTypeScript\Collectors\DTOCollector;
use OCA\RotDrop\DevScripts\PhpToTypeScript\PhpToTypeScript;
use PHPUnit\Framework\TestCase;
use Spatie\TypeScriptTransformer\Collectors\EnumCollector;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

require_once __DIR__ . '/Stubs/Toolkit.php';
require_once __DIR__ . '/Stubs/Doctrine.php';
require_once __DIR__ . '/CompatibilityFixtures/Types.php';
require_once __DIR__ . '/CompatibilityFixtures/Entity.php';

class CompatibilityTest extends TestCase
{
  private string $outputDir;

  protected function setUp(): void
  {
    $this->outputDir = sys_get_temp_dir() . '/php-to-typescript-compat-' . bin2hex(random_bytes(8));
    mkdir($this->outputDir);
  }

  protected function tearDown(): void
  {
    $files = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($this->outputDir, \FilesystemIterator::SKIP_DOTS),
      \RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($files as $file) {
      $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($this->outputDir);
  }

  private function generate(array $collectors, array $options = []): string
  {
    $command = new PhpToTypeScript(devScriptsFolder: __DIR__, collectors: $collectors);
    $input = new ArrayInput(array_merge([
      '--output-prefix' => $this->outputDir,
      '--source-dir' => [__DIR__ . '/CompatibilityFixtures'],
      '--ns-prefix' => 'Tests',
    ], $options), $command->getDefinition());

    self::assertSame(0, $command->run($input, new ConsoleOutput()));
    $types = file_get_contents($this->outputDir . '/php-types.d.ts');
    self::assertIsString($types);
    return $types;
  }

  public function test_app_collector_configuration_preserves_types_and_modules(): void
  {
    $types = $this->generate(
      [DTOCollector::class, DefaultCollector::class, EnumCollector::class],
      ['--as-modules' => true],
    );

    foreach ([
      'export type Payload<T> = {',
      'name: string;',
      'count?: number;',
      'enabled?: boolean;',
      'data?: unknown;',
      'item?: T;',
      'created: { date: string, timezone_type: number, timezone: string };',
      'export type ToolkitPayload = {',
      "export type State = 'ready' | 'closed';",
      "export enum NativeState { Ready = 'ready' }",
      "export const LABEL = 'ready';",
    ] as $expected) {
      self::assertStringContainsString($expected, $types);
    }
    self::assertStringNotContainsString('secret:', $types);
    self::assertStringNotContainsString('ExampleEntity', $types);

    $module = file_get_contents($this->outputDir . '/php-modules/CompatibilityFixtures.ts');
    self::assertIsString($module);
    self::assertStringContainsString('export type Payload<T>', $module);
    self::assertStringContainsString('export enum NativeState', $module);
    $constantsModule = file_get_contents($this->outputDir . '/php-modules/CompatibilityFixtures/Settings.ts');
    self::assertIsString($constantsModule);
    self::assertStringContainsString("export const LABEL = 'ready';", $constantsModule);
  }

  public function test_database_collector_preserves_entity_properties_and_constants(): void
  {
    $types = $this->generate([DTOCollector::class, EnumCollector::class, DatabaseEntityCollector::class]);

    foreach ([
      'export type ExampleEntity = {',
      'displayName: string;',
      'count: number | null;',
      'extra?: string;',
      "export const KIND = 'example';",
    ] as $expected) {
      self::assertStringContainsString($expected, $types);
    }
    self::assertStringNotContainsString('_internal:', $types);
    self::assertStringNotContainsString('shared:', $types);
  }

  public function test_constants_can_be_emitted_as_literal_typed_properties(): void
  {
    $types = $this->generate([DefaultCollector::class], ['--constants' => 'properties']);
    self::assertStringContainsString('export interface Settings {', $types);
    self::assertStringContainsString("LABEL: 'ready',", $types);
    self::assertStringContainsString('COUNT: 3,', $types);
    self::assertStringNotContainsString('CHOICES:', $types);
    self::assertStringNotContainsString("export const LABEL = 'ready';", $types);
  }
}
