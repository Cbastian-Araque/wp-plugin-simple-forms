<?php

use CbastianAraque\SimpleForms\MailRecipients;

if (!defined('ABSPATH')) exit;

add_action('admin_init', function () {
  register_setting('simple_forms_settings', SimpleForms_Options::SETTINGS_KEY, [
    'type' => 'array',
    'sanitize_callback' => 'simple_forms_sanitize_settings',
  ]);
});

function simple_forms_sanitize_settings($data): array
{
  $previous = SimpleForms_Options::settings();
  if (!is_array($data)) {
    return $previous;
  }

  $siteKey = sanitize_text_field($data['recaptcha_site_key'] ?? '');
  $secretKey = sanitize_text_field($data['recaptcha_secret_key'] ?? '');
  if ($secretKey === '') {
    $secretKey = $previous['recaptcha_secret_key'];
  }
  $captchaEnabled = !empty($data['recaptcha_enabled']);
  if ($captchaEnabled && ($siteKey === '' || $secretKey === '')) {
    add_settings_error(SimpleForms_Options::SETTINGS_KEY, 'recaptcha_keys', 'Completa la clave pública y la clave secreta para activar reCAPTCHA.');
    return $previous;
  }

  $addressList = $data['admin_recipients'] ?? '';
  $addresses = MailRecipients::split(is_string($addressList) ? $addressList : '');
  foreach ($addresses as $address) {
    if (!is_email($address)) {
      add_settings_error(SimpleForms_Options::SETTINGS_KEY, 'invalid_admin_address', 'Revisa los destinatarios del administrador. Usa direcciones de correo separadas por comas.');
      return $previous;
    }
  }

  $html = static fn ($value) => is_string($value) ? trim(wp_kses_post($value)) : '';
  return [
    'mail_enabled' => !empty($data['mail_enabled']),
    'admin_recipients' => implode(', ', $addresses),
    'user_subject' => sanitize_text_field($data['user_subject'] ?? ''),
    'user_message' => $html($data['user_message'] ?? ''),
    'admin_subject' => sanitize_text_field($data['admin_subject'] ?? ''),
    'admin_message' => $html($data['admin_message'] ?? ''),
    'message_format' => 'html',
    'prefooter' => $html($data['prefooter'] ?? ''),
    'recaptcha_enabled' => $captchaEnabled,
    'recaptcha_version' => ($data['recaptcha_version'] ?? '') === 'v3' ? 'v3' : 'v2',
    'recaptcha_site_key' => $siteKey,
    'recaptcha_secret_key' => $secretKey,
  ];
}

function simple_forms_render_settings(): void
{
  if (!current_user_can('manage_options')) {
    wp_die(esc_html__('No tienes permisos para cambiar estos ajustes.', 'simple-forms'), '', ['response' => 403]);
  }

  $settings = SimpleForms_Options::settings();
  $option = SimpleForms_Options::SETTINGS_KEY;
  ?>
  <div class="wrap">
    <h1><?php esc_html_e('Ajustes de Simple Forms', 'simple-forms'); ?></h1>
    <?php settings_errors(); ?>
    <form action="options.php" method="post">
      <?php settings_fields('simple_forms_settings'); ?>

      <h2>reCAPTCHA</h2>
      <p><label><input type="checkbox" name="<?php echo esc_attr($option); ?>[recaptcha_enabled]" value="1" <?php checked($settings['recaptcha_enabled']); ?>> <?php esc_html_e('Proteger los formularios con reCAPTCHA', 'simple-forms'); ?></label></p>
      <p>
        <label for="simpleforms-recaptcha-version"><?php esc_html_e('Versión', 'simple-forms'); ?></label><br>
        <select id="simpleforms-recaptcha-version" name="<?php echo esc_attr($option); ?>[recaptcha_version]">
          <option value="v2" <?php selected($settings['recaptcha_version'], 'v2'); ?>><?php esc_html_e('v2 con casilla', 'simple-forms'); ?></option>
          <option value="v3" <?php selected($settings['recaptcha_version'], 'v3'); ?>><?php esc_html_e('v3 con puntuación', 'simple-forms'); ?></option>
        </select>
      </p>
      <p>
        <label for="simpleforms-recaptcha-site-key"><?php esc_html_e('Clave pública', 'simple-forms'); ?></label><br>
        <input type="text" id="simpleforms-recaptcha-site-key" name="<?php echo esc_attr($option); ?>[recaptcha_site_key]" class="regular-text" value="<?php echo esc_attr($settings['recaptcha_site_key']); ?>">
      </p>
      <p>
        <label for="simpleforms-recaptcha-secret-key"><?php esc_html_e('Clave secreta', 'simple-forms'); ?></label><br>
        <input type="password" id="simpleforms-recaptcha-secret-key" name="<?php echo esc_attr($option); ?>[recaptcha_secret_key]" class="regular-text" autocomplete="new-password" <?php if ($settings['recaptcha_secret_key'] !== '') : ?>placeholder="<?php esc_attr_e('Clave guardada', 'simple-forms'); ?>"<?php endif; ?>>
      </p>

      <h2><label for="simpleforms-general-prefooter"><?php esc_html_e('Texto antes del botón Enviar', 'simple-forms'); ?></label></h2>
      <p class="description"><?php esc_html_e('Se muestra en los formularios que activan esta opción. Puedes incluir enlaces HTML.', 'simple-forms'); ?></p>
      <textarea id="simpleforms-general-prefooter" name="<?php echo esc_attr($option); ?>[prefooter]" class="large-text" rows="4"><?php echo esc_textarea($settings['prefooter']); ?></textarea>

      <h2><?php esc_html_e('Notificaciones por correo', 'simple-forms'); ?></h2>
      <p><label><input type="checkbox" name="<?php echo esc_attr($option); ?>[mail_enabled]" value="1" <?php checked($settings['mail_enabled']); ?>> <?php esc_html_e('Permitir el envío de correos desde Simple Forms', 'simple-forms'); ?></label></p>
      <p class="description"><?php esc_html_e('Estas plantillas se usan cuando un formulario deja vacío el asunto o mensaje. En el cuerpo puedes usar marcadores con el nombre o el identificador de un campo, como [nombre_usuario] o [field_1].', 'simple-forms'); ?></p>
      <p>
        <label for="simpleforms-default-admin-recipients"><?php esc_html_e('Destinatarios predeterminados del administrador', 'simple-forms'); ?></label><br>
        <input type="email" multiple id="simpleforms-default-admin-recipients" name="<?php echo esc_attr($option); ?>[admin_recipients]" class="regular-text" value="<?php echo esc_attr($settings['admin_recipients']); ?>">
        <span class="description"><?php esc_html_e('Separa las direcciones con comas. Si no indicas ninguna, se usa el correo del administrador de WordPress.', 'simple-forms'); ?></span>
      </p>
      <?php foreach (['user' => __('Correo al usuario', 'simple-forms'), 'admin' => __('Correo al administrador', 'simple-forms')] as $recipient => $label) : ?>
        <h3><?php echo esc_html($label); ?></h3>
        <p>
          <label for="simpleforms-default-<?php echo esc_attr($recipient); ?>-subject"><?php esc_html_e('Asunto', 'simple-forms'); ?></label><br>
          <input type="text" id="simpleforms-default-<?php echo esc_attr($recipient); ?>-subject" name="<?php echo esc_attr($option); ?>[<?php echo esc_attr($recipient); ?>_subject]" class="regular-text" value="<?php echo esc_attr($settings[$recipient . '_subject']); ?>">
        </p>
        <label for="simpleforms-mail-<?php echo esc_attr($recipient); ?>-message"><?php esc_html_e('Mensaje', 'simple-forms'); ?></label>
        <?php simple_forms_mail_editor($settings, $recipient, $option); ?>
      <?php endforeach; ?>
      <?php submit_button(); ?>
    </form>
  </div>
  <?php
}
