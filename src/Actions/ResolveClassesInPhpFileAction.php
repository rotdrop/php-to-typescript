<?php
/**
 * Some PHP utility functions for Nextcloud apps.
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace OCA\RotDrop\DevScripts\PhpToTypeScript\Actions;

use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Find named classes, interfaces, traits and enums in a source file.
 */
class ResolveClassesInPhpFileAction
{
  private Parser $parser;

  /** Create a parser for the newest supported PHP version. */
  public function __construct()
  {
    $factory = new ParserFactory();
    $this->parser = method_exists($factory, 'createForNewestSupportedVersion')
      ? $factory->createForNewestSupportedVersion()
      : $factory->create(ParserFactory::PREFER_PHP7);
  }

  /**
   * @param SplFileInfo $file
   *
   * @return array
   */
  public function execute(SplFileInfo $file): array
  {
    $statements = $this->parser->parse($file->getContents()) ?? [];
    $finder = new NodeFinder();
    $namespace = $finder->findFirstInstanceOf($statements, Namespace_::class);
    $prefix = $namespace?->name ? $namespace->name->toString() . '\\' : '';
    $names = [];
    foreach ($finder->findInstanceOf($statements, ClassLike::class) as $class) {
      if ($class->name !== null) {
        $names[] = $prefix . $class->name->toString();
      }
    }

    return $names;
  }
}
