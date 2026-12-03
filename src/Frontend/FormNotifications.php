<?php

namespace CbastianAraque\SimpleForms\Frontend;

use CbastianAraque\SimpleForms\MailRecipients;

if (!defined('ABSPATH')) exit;

class FormNotifications
{
  public function send($form, array $fields, array $submission, int $entryId): void
  {
    $settings = json_decode($form->mail_settings ?? '', true);
    $recipient = $settings['recipient'] ?? 'none';
    if (!in_array($recipient, ['admin', 'user', 'both'], true)) {
      return;
    }

    $title = wp_strip_all_tags($form->form_title);
    $templates = array_filter($settings, static fn ($value) => is_string($value) && $value !== '');

    if (in_array($recipient, ['admin', 'both'], true)) {
      $adminAddresses = MailRecipients::split($templates['admin_recipients'] ?? '');
      if ($adminAddresses === []) {
        $adminAddresses = [get_option('admin_email')];
      }
      $reportUrl = admin_url('admin.php?page=forms-reports&form_id=' . (int) $form->id);
      $this->sendToAddresses(
        $adminAddresses,
        $templates['admin_subject'] ?? sprintf(__('Nuevo envío de %s', 'simple-forms'), $title),
        $templates['admin_message'] ?? sprintf(__("Se recibió el registro #%1\$d del formulario %2\$s.\n\nConsulta los registros en %3\$s", 'simple-forms'), $entryId, $title, $reportUrl)
      );
    }

    if (in_array($recipient, ['user', 'both'], true)) {
      $fieldId = $settings['email_field'] ?? '';
      if (!is_string($fieldId) || ($fields[$fieldId]['type'] ?? '') !== 'email') {
        return;
      }

      $emails = $submission[$fieldId] ?? '';
      $this->sendToAddresses(
        MailRecipients::split(is_string($emails) ? wp_unslash($emails) : ''),
        $templates['user_subject'] ?? sprintf(__('Confirmación de envío de %s', 'simple-forms'), $title),
        $templates['user_message'] ?? sprintf(__('Gracias. Recibimos tu respuesta al formulario %s.', 'simple-forms'), $title)
      );
    }
  }

  private function sendToAddresses(array $addresses, string $subject, string $message): void
  {
    foreach ($addresses as $address) {
      if (is_string($address) && is_email($address)) {
        wp_mail($address, $subject, $message);
      }
    }
  }
}
