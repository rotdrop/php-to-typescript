<?php
/**
 * @license AGPL-3.0-or-later
 */

namespace Tests;

use OCA\RotDrop\DevScripts\PhpToTypeScript\Actions\DiscoverSourceFilesAction;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

class DiscoverSourceFilesActionTest extends TestCase
{
  public function test_it_selects_files_from_directories_and_applies_exclusions(): void
  {
    $directory = __DIR__ . '/CompatibilityFixtures';
    $action = new DiscoverSourceFilesAction(new Finder());
    $files = iterator_to_array($action->execute([$directory], [$directory . '/Entity'], null));

    self::assertSame(['Types.php'], array_map(fn($file) => $file->getFilename(), $files));
  }

  public function test_a_file_source_searches_its_directory_and_applies_the_regex(): void
  {
    $directory = __DIR__ . '/CompatibilityFixtures';
    $action = new DiscoverSourceFilesAction(new Finder());
    $files = iterator_to_array($action->execute([$directory . '/Types.php'], [], '/Types\.php$/'));

    self::assertSame(['Entity.php'], array_map(fn($file) => $file->getFilename(), $files));
  }
}
