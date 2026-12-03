<?php

namespace CbastianAraque\SimpleForms\Frontend;

if (!defined('ABSPATH')) exit;

class Recaptcha
{
  public const ACTION = 'simple_forms_submit';

  public static function enqueue(array $settings): void
  {
    wp_enqueue_script('simple-forms-recaptcha', PLUGIN_URL . 'assets/src/frontend/recaptcha.js', [], PLUGIN_VERSION, true);

    $query = $settings['recaptcha_version'] === 'v3'
      ? ['render' => $settings['recaptcha_site_key']]
      : ['render' => 'explicit', 'onload' => 'simpleFormsRenderRecaptcha'];
    $apiUrl = add_query_arg($query, 'https://www.google.com/recaptcha/api.js');
    wp_enqueue_script('simple-forms-recaptcha-api', $apiUrl, ['simple-forms-recaptcha'], null, true);
  }

  public static function verify(array $settings, $token): bool
  {
    if (!$settings['recaptcha_enabled']) {
      return true;
    }
    if (!is_string($token) || trim($token) === '' || $settings['recaptcha_site_key'] === '' || $settings['recaptcha_secret_key'] === '') {
      return false;
    }

    $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
      'timeout' => 8,
      'redirection' => 0,
      'body' => [
        'secret' => $settings['recaptcha_secret_key'],
        'response' => $token,
      ],
    ]);
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
      return false;
    }

    $result = json_decode(wp_remote_retrieve_body($response), true);
    $hostname = wp_parse_url(home_url('/'), PHP_URL_HOST);
    $verifiedHost = $result['hostname'] ?? null;
    if (($result['success'] ?? false) !== true || !$hostname || !is_string($verifiedHost) || strcasecmp($verifiedHost, $hostname) !== 0) {
      return false;
    }

    return $settings['recaptcha_version'] !== 'v3'
      || (($result['action'] ?? '') === self::ACTION && is_numeric($result['score'] ?? null) && (float) $result['score'] >= 0.5);
  }
}
