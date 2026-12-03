<?php

namespace CbastianAraque\SimpleForms;

use WP_Error;

if (!defined('ABSPATH')) exit;

class TimeField
{
  public static function settings(array $field): ?array
  {
    $settings = $field['extras']['time'] ?? null;
    if (($field['type'] ?? '') !== 'time' || !is_array($settings)) {
      return null;
    }

    return $settings + ['min' => '', 'max' => '', 'step' => 1, 'role' => 'standalone', 'start_field' => ''];
  }

  public static function limits(array $settings): array
  {
    return [$settings['min'] === '' ? '00:00' : $settings['min'], $settings['max'] === '' ? '23:59' : $settings['max'], max(1, (int) $settings['step'])];
  }

  public static function slots(array $settings): array
  {
    [$minimum, $maximum, $step] = self::limits($settings);
    $min = self::minutes($minimum);
    $max = self::minutes($maximum);
    // Los intervalos cortos conservan el selector nativo de hora.
    if ($step === 1 || $min === null || $max === null || ($max - $min) / $step >= 96) {
      return [];
    }

    $slots = [];
    for ($minute = $min; $minute <= $max; $minute += $step) {
      $slots[] = sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
    }

    return $slots;
  }

  public static function validateSettings(array $fields): ?WP_Error
  {
    $ranges = [];
    foreach ($fields as $id => $field) {
      if (($field['type'] ?? '') !== 'time' || !isset($field['extras']['time'])) {
        continue;
      }

      $settings = self::settings($field);
      if ($settings === null) {
        return self::error($fields, $id, __('La configuración de hora no es válida.', 'simple-forms'));
      }

      [$minimum, $maximum] = self::limits($settings);
      $min = self::minutes($minimum);
      $max = self::minutes($maximum);
      if ($min === null || $max === null || $min > $max) {
        return self::error($fields, $id, __('Define un rango válido dentro del mismo día.', 'simple-forms'));
      }

      $step = filter_var($settings['step'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1440]]);
      if ($step === false || !in_array($settings['role'], ['standalone', 'start', 'end'], true)) {
        return self::error($fields, $id, __('Revisa el intervalo en minutos y el tipo de hora.', 'simple-forms'));
      }

      $ranges[$id] = [
        'min' => $min,
        'latest' => $min + intdiv($max - $min, $step) * $step,
        'role' => $settings['role'],
        'start_field' => $settings['start_field'],
      ];
    }

    foreach ($ranges as $id => $range) {
      if ($range['role'] !== 'end') {
        continue;
      }

      $startId = $range['start_field'];
      if (!is_string($startId) || ($ranges[$startId]['role'] ?? '') !== 'start') {
        return self::error($fields, $id, __('Selecciona un campo configurado como hora de inicio.', 'simple-forms'));
      }
      if ($range['latest'] <= $ranges[$startId]['min']) {
        return self::error($fields, $id, __('Ajusta el rango para que exista una hora de fin posterior al inicio.', 'simple-forms'));
      }
    }

    return null;
  }

  public static function validateSubmission(array $fields, array $submission): ?WP_Error
  {
    foreach ($fields as $id => $field) {
      $settings = self::settings($field);
      if ($settings === null) {
        continue;
      }

      $value = $submission[$id] ?? '';
      if ($value === '' && !in_array($field['required'] ?? false, [true, 'true'], true)) {
        continue;
      }

      [$minimum, $maximum, $step] = self::limits($settings);
      $min = self::minutes($minimum);
      $max = self::minutes($maximum);
      $minutes = self::minutes($value);
      if ($min === null || $max === null || $minutes === null || $minutes < $min || $minutes > $max || ($minutes - $min) % $step !== 0) {
        return self::error($fields, $id, sprintf(
          __('Ingresa una hora entre %1$s y %2$s en intervalos de %3$d minutos.', 'simple-forms'),
          $minimum,
          $maximum,
          $step
        ));
      }

      if ($settings['role'] === 'end') {
        $startId = $settings['start_field'];
        $start = is_string($startId) ? self::minutes($submission[$startId] ?? '') : null;
        if ($start === null || $minutes <= $start) {
          return self::error($fields, $id, __('La hora de fin debe ser posterior a la hora de inicio.', 'simple-forms'));
        }
      }
    }

    return null;
  }

  private static function minutes($value): ?int
  {
    if (!is_string($value) || !preg_match('/\A([01][0-9]|2[0-3]):([0-5][0-9])(?::00(?:\.0{1,3})?)?\z/', $value, $parts)) {
      return null;
    }

    return (int) $parts[1] * 60 + (int) $parts[2];
  }

  private static function error(array $fields, $id, string $message): WP_Error
  {
    $label = wp_strip_all_tags($fields[$id]['label'] ?? (string) $id, true);
    return new WP_Error('invalid_time_field', $label . ': ' . $message);
  }
}
