<?php

namespace CbastianAraque\SimpleForms\Frontend;

if (!defined('ABSPATH')) exit;

class FormPlaceholders
{
  private array $values = [];
  private array $aliases = [];

  public function __construct(array $fields, array $submission)
  {
    foreach ($fields as $id => $field) {
      $value = $submission[$id] ?? '';
      $parts = is_array($value) ? $value : [$value];
      $parts = array_filter($parts, 'is_string');
      $this->values[$id] = implode(', ', array_map('sanitize_textarea_field', wp_unslash($parts)));

      $label = $field['label'] ?? '';
      $alias = is_string($label) ? $this->normalize($label) : '';
      if ($alias !== '') {
        // Si dos campos comparten etiqueta, sus identificadores siguen siendo únicos.
        $this->aliases[$alias] = array_key_exists($alias, $this->aliases) ? null : $id;
      }
    }
  }

  public function render(string $message, bool $html): string
  {
    if (!str_contains($message, '[')) {
      return $message;
    }

    // Conserva etiquetas y atributos completos, incluso si una comilla contiene «>».
    $pattern = <<<'REGEX'
~(<!--[\s\S]*?(?:-->|$)|<(?:[^"'<>]++|"[^"]*+"|'[^']*+')*+>)~
REGEX;
    $parts = $html ? preg_split($pattern, $message, -1, PREG_SPLIT_DELIM_CAPTURE) : [$message];
    if ($parts === false) {
      return $message;
    }

    for ($index = 0, $count = count($parts); $index < $count; $index += 2) {
      $parts[$index] = preg_replace_callback('/\[([^\[\]\r\n]+)\]/u', function (array $match) use ($html) {
        $key = trim($match[1]);
        $id = array_key_exists($key, $this->values) ? $key : ($this->aliases[$this->normalize($key)] ?? null);
        if ($id === null) {
          return $match[0];
        }

        $value = $this->values[$id];
        return $html ? esc_html($value) : $value;
      }, $parts[$index]) ?? $parts[$index];
    }

    return implode('', $parts);
  }

  private function normalize(string $label): string
  {
    $label = html_entity_decode(wp_strip_all_tags($label), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return str_replace('-', '_', sanitize_title(remove_accents($label)));
  }
}
