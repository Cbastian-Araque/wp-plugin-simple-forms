<?php

/**
 * CRUD para formularios
 */
namespace CbastianAraque\SimpleForms\Database;

use CbastianAraque\SimpleForms\MailRecipients;
use CbastianAraque\SimpleForms\TimeField;

if (!defined('ABSPATH')) exit;

class FormRepository
{
  private $prefix;
  private $table_schemas;

  public function __construct()
  {
    global $wpdb;
    $this->prefix = $wpdb->prefix . TABLE_PREFIX;
    $this->table_schemas = $this->prefix . TABLE_FORMS_SCHEMAS;
  }

  /**
   * Guarda o actualiza un formulario en la DB
   */
  public function save_form($form)
  {
    global $wpdb;

    $fields = $form['fields'] ?? [];
    if (!is_array($fields)) {
      return new \WP_Error('invalid_fields', 'Los campos del formulario son inválidos.');
    }
    $timeError = TimeField::validateSettings($fields);
    if ($timeError !== null) {
      return $timeError;
    }

    $formName = to_slug(sanitize_text_field($form['settings']['titulo']));
    $data = [
      'form_name'   => $formName,
      'form_title'  => sanitize_text_field($form['settings']['titulo']),
      'version'     => intval($form['version']),
      'form_fields' => wp_json_encode($fields, JSON_UNESCAPED_UNICODE),
      'shortcode'   => '[simple_form id="' . $formName . '"]',
      'updated_at'  => current_time('mysql'),
    ];
    $formats = ['%s', '%s', '%d', '%s', '%s', '%s'];

    if (isset($form['settings']['show_prefooter'])) {
      $data['show_prefooter'] = (int) in_array($form['settings']['show_prefooter'], [1, '1', true], true);
      $formats[] = '%d';
    }

    $mail = $form['settings']['mail'] ?? null;
    if ($mail !== null) {
      $recipient = $mail['recipient'] ?? '';
      $emailField = $mail['email_field'] ?? '';
      $sendToUser = in_array($recipient, ['user', 'both'], true);
      $validEmailField = is_string($emailField) && ($fields[$emailField]['type'] ?? '') === 'email';
      if (!in_array($recipient, ['none', 'user', 'admin', 'both'], true)) {
        return new \WP_Error('invalid_mail_recipient', 'Selecciona un destinatario válido para los correos.');
      }
      if ($sendToUser && !$validEmailField) {
        return new \WP_Error('invalid_mail_field', 'Selecciona un campo de tipo Correo para enviar la confirmación.');
      }

      $adminList = $mail['admin_recipients'] ?? '';
      if (!is_string($adminList)) {
        return new \WP_Error('invalid_mail_address', 'Ingresa los correos del administrador separados por comas.');
      }
      $adminAddresses = MailRecipients::split($adminList);
      foreach ($adminAddresses as $address) {
        if (!is_email($address)) {
          return new \WP_Error('invalid_mail_address', sprintf('Revisa la dirección de correo %s.', $address));
        }
      }

      $messageFormat = ($mail['message_format'] ?? '') === 'html' ? 'html' : 'text';
      $data['mail_settings'] = wp_json_encode([
        'recipient' => $recipient,
        'email_field' => $validEmailField ? $emailField : '',
        'admin_recipients' => implode(', ', $adminAddresses),
        'admin_subject' => sanitize_text_field($mail['admin_subject'] ?? ''),
        'admin_message' => $this->sanitize_mail_message($mail['admin_message'] ?? '', $messageFormat),
        'user_subject' => sanitize_text_field($mail['user_subject'] ?? ''),
        'user_message' => $this->sanitize_mail_message($mail['user_message'] ?? '', $messageFormat),
        'message_format' => $messageFormat,
      ]);
      $formats[] = '%s';
    }

    $exists = $wpdb->get_var(
      $wpdb->prepare(
        "SELECT id FROM {$this->table_schemas} WHERE form_name = %s",
        $data['form_name']
      )
    );

    if ($exists) {
      return $wpdb->update(
        $this->table_schemas,
        $data,
        ['form_name' => $data['form_name']],
        $formats,
        ['%s']
      );
    }

    $data['created_at'] = current_time('mysql');
    $formats[] = '%s';
    return $wpdb->insert($this->table_schemas, $data, $formats);
  }

  private function sanitize_mail_message($message, string $format): string
  {
    if (!is_string($message)) {
      return '';
    }

    return $format === 'html' ? trim(wp_kses_post($message)) : sanitize_textarea_field($message);
  }

  /**
   * Obtiene todos los formularios
   */
  public function get_all_forms()
  {
    global $wpdb;
    return $wpdb->get_results("SELECT * FROM {$this->table_schemas}", ARRAY_A);
  }

  /**
   * Obtiene un formulario por su form_name
   */
  public function get_form($form_name)
  {
    global $wpdb;

    $row = $wpdb->get_row(
      $wpdb->prepare(
        "SELECT * FROM {$this->table_schemas} WHERE form_name = %s",
        $form_name
      ),
      ARRAY_A
    );

    if ($row) {
      $row['form_fields'] = json_decode($row['form_fields'], true);
    }

    return $row;
  }

  /**
   * Elimina un formulario + todos sus registros asociados (cascada)
   */
  public function delete_form_cascade_by_id($form_id)
  {
    global $wpdb;

    $form_id = intval($form_id);
    if ($form_id <= 0) {
      return false; // ID inválido
    }

    // Obtener el ID del formulario
    $form = $wpdb->get_row(
      $wpdb->prepare("SELECT * FROM {$this->table_schemas} WHERE id = %d", $form_id),
      ARRAY_A
    );

    // Verificar si el formulario existe
    if (!$form) {
      return false;
    }

    // Tablas secundarias
    $table_records      = $this->prefix . TABLE_PREFIX . TABLE_RECORDS;
    $table_records_meta = $this->prefix . TABLE_PREFIX . TABLE_ENTRY_META;
    $table_files        = $this->prefix . TABLE_PREFIX . TABLE_FILES;

    // Obtener todos los registros del formulario
    $entries = $wpdb->get_col(
      $wpdb->prepare("SELECT id FROM {$table_records} WHERE form_id = %d", $form_id)
    );

    if (!empty($entries)) {

      // Crear lista segura de IDs
      $entries_list = implode(',', array_map('intval', $entries));

      // Eliminar metadata
      $wpdb->query("DELETE FROM {$table_records_meta} WHERE entry_id IN ($entries_list)");

      // Eliminar archivos
      $wpdb->query("DELETE FROM {$table_files} WHERE entry_id IN ($entries_list)");

      // Eliminar registros principales
      $wpdb->query("DELETE FROM {$table_records} WHERE id IN ($entries_list)");
    }

    // Eliminar el formulario
    return $wpdb->delete(
      $this->table_schemas,
      ['id' => $form_id],
      ['%d']
    );
  }

  /**
   * Obtener el sortcode del formulario
   */
  public function get_form_by_shortcode($shortcode)
  {
    global $wpdb;

    $row = $wpdb->get_row(
      $wpdb->prepare("SELECT * FROM {$this->table_schemas} WHERE form_name = %s", $shortcode),
      ARRAY_A
    );

    if ($row) {
      $row['form_fields'] = json_decode($row['form_fields'], true);
    }

    return $row;
  }
}
