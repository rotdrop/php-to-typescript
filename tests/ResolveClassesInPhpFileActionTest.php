<?php
/**
 * @license AGPL-3.0-or-later
 */

namespace Tests;

use OCA\RotDrop\DevScripts\PhpToTypeScript\Actions\ResolveClassesInPhpFileAction;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\SplFileInfo;

class ResolveClassesInPhpFileActionTest extends TestCase
{
  public function test_it_finds_named_structures_and_ignores_anonymous_classes(): void
  {
    $file = tempnam(sys_get_temp_dir(), 'typescript-discovery-');
    file_put_contents($file, <<<'PHP'
<?php
namespace Example\Types;
interface AnInterface {}
trait ATrait {}
class AClass {}
enum AnEnum: string { case Value = 'value'; }
$anonymous = new class {};
PHP);

    try {
      $action = new ResolveClassesInPhpFileAction();
      self::assertSame(
        ['Example\\Types\\AnInterface', 'Example\\Types\\ATrait', 'Example\\Types\\AClass', 'Example\\Types\\AnEnum'],
        $action->execute(new SplFileInfo($file, '', basename($file))),
      );
    } finally {
      unlink($file);
    }
  }

  public function test_it_finds_global_classes(): void
  {
    $file = tempnam(sys_get_temp_dir(), 'typescript-discovery-');
    file_put_contents($file, '<?php class RootClass {}');
    try {
      $action = new ResolveClassesInPhpFileAction();
      self::assertSame(['RootClass'], $action->execute(new SplFileInfo($file, '', basename($file))));
    } finally {
      unlink($file);
    }
  }
}
