<?php
/**
 * Some PHP utility functions for Nextcloud apps.
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 */

namespace OCA\RotDrop\DevScripts\PhpToTypeScript\Actions;

use Generator;
use Symfony\Component\Finder\Finder;

/**
 * Select source files using the converter's existing path and exclusion rules.
 */
class DiscoverSourceFilesAction
{
  /** @param Finder $finder */
  public function __construct(private Finder $finder)
  {
  }

  /**
   * @param array $paths Source directories or files.
   * @param array $exclude Path prefixes to exclude.
   * @param ?string $excludeRegExp Pattern applied to complete paths.
   *
   * @return Generator
   */
  public function execute(array $paths, array $exclude, ?string $excludeRegExp): Generator
  {
    $paths = array_map(
      fn (string $path) => is_dir($path) ? $path : dirname($path),
      $paths
    );

    foreach ($this->finder->files()->in($paths) as $fileInfo) {
      $path = $fileInfo->getPathname();
      foreach ($exclude as $dir) {
        if (str_starts_with($path, $dir)) {
          continue 2;
        }
      }
      if (!empty($excludeRegExp) && preg_match($excludeRegExp, $path)) {
        continue;
      }
      yield $fileInfo;
    }
  }
}
