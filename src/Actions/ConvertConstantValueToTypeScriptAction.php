<?php
/**
 * Some PHP utility functions for Nextcloud apps.
 *
 * @author Claus-Justus Heine <himself@claus-justus-heine.de>
 * @copyright 2026 Claus-Justus Heine <himself@claus-justus-heine.de>
 * @license AGPL-3.0-or-later
 */

namespace OCA\RotDrop\DevScripts\PhpToTypeScript\Actions;

use InvalidArgumentException;

/**
 * Render a PHP constant value using the converter's TypeScript literal format.
 */
class ConvertConstantValueToTypeScriptAction
{
  /**
   * @param mixed $value
   * @param int $level
   *
   * @return string
   */
  public function execute(mixed $value, int $level = 1): string
  {
    if (is_array($value)) {
      if (array_is_list($value)) {
        $result = '[' . PHP_EOL;
        foreach ($value as $member) {
          $member = $this->execute($member, $level + 1);
          $result .= str_pad('', ($level + 1) * 2) . "{$member}," . PHP_EOL;
        }
        $result .= str_pad('', $level * 2) . '] as const';
      } else {
        $result = '{' . PHP_EOL;
        foreach ($value as $key => $member) {
          $member = $this->execute($member, $level + 1);
          if (str_contains($key, ' ')) {
            $key = "'{$key}'";
          }
          $asConst = $member == 'null' || str_ends_with($member, 'as const') ? '' : ' as const';
          $result .= str_pad('', ($level + 1) * 2) . "{$key}: {$member}{$asConst}," . PHP_EOL;
        }
        $result .= str_pad('', $level * 2) . '}';
      }
      return $result;
    }
    if (is_string($value)) {
      if (str_contains($value, '\\')) {
        $value = str_replace('\\', '\\\\', $value);
      }
      if (str_contains($value, "\n")) {
        return '`' . $value . '`';
      } else {
        return "'" . $value . "'";
      }
    } elseif ($value === null) {
      $value = 'null';
    } elseif ($value === true) {
      $value = 'true';
    } elseif ($value === false) {
      $value = 'false';
    }
    if (!is_scalar($value)) {
      throw new InvalidArgumentException('Value is not scalar: ' . print_r($value, true) . ' NULL ' . (int)($value === null));
    }
    return $value;
  }
}
