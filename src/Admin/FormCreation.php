<?php

use CbastianAraque\SimpleForms\Database\FormRepository;

// Callback que renderiza el contenido de la página
function simple_forms_render_page()
{
  $forms = [];
  $form_id = null;
  $form_title = '';
  $mail = [];

  // Tipos de campos
  $arr_type_fields = [
    "text" => "Texto",
    "email" => "Correo",
    "number" => "Número",
    "radio" => "Radio",
    "checkbox" => "Caja de verificación",
    "textarea" => "Texto largo",
    "select" => "Selección",
    "date" => "Fecha",
    "time" => "Hora",
    "file" => "Archivo",
  ];
  asort($arr_type_fields);

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sf_handle_form_submission($_POST);
  }

  if (isset($_GET['form_id'])) :
    global $wpdb;

    $table = $wpdb->prefix . TABLE_PREFIX . TABLE_FORMS_SCHEMAS;
    $form_id = absint($_GET['form_id']);

    // Obtener los formularios desde la base de datos
    $results = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $form_id), ARRAY_A);

    if (empty($results)) {
      echo "<h3>No hay formularios para mostrar.</h3>";
      return;
    }

    // Convertir cada form_fields (que es JSON en la DB)
    foreach ($results as &$form) {
      $form['form_fields'] = json_decode($form['form_fields'], true);
    }

    $forms = $results;
    $form_title = $forms[0]['form_title'];
    $mail = json_decode($forms[0]['mail_settings'] ?? '', true) ?: [];

  endif;
?>

  <div class="wrapper-form wrapper-create-form">
    <div class="container-head">
      <h1><?php echo isset($_GET['form_id']) ? 'Editando' : 'Crear' ?> formulario</h1>
    </div>

    <div class="preview-form">
      <?php
      $jsonInit = '';
      foreach ($forms as $form) {
        if ((int) $form['id'] === $form_id) {
          $jsonInit .= json_encode($form);
        }
      }
      ?>
      <form method="POST" action="" id="form-generate-json" data-json-form="<?php echo htmlspecialchars($jsonInit, ENT_QUOTES, 'UTF-8') ?>">
        <div>
          <input type="text" placeholder="Nombre del formulario" class="title-form info-form" id="title-form" value="<?php echo esc_attr($form_title); ?>" <?php disabled($form_id !== null); ?>>
        </div>

        <div>
          <label for="simpleforms-mail-recipient"><?php esc_html_e('Enviar notificaciones a', 'simple-forms'); ?></label>
          <select id="simpleforms-mail-recipient" name="mail[recipient]">
            <?php foreach ([
              'none' => __('Nadie', 'simple-forms'),
              'user' => __('Usuario que envía el formulario', 'simple-forms'),
              'admin' => __('Administrador del sitio', 'simple-forms'),
              'both' => __('Usuario y administrador del sitio', 'simple-forms'),
            ] as $recipient => $label) : ?>
              <option value="<?php echo esc_attr($recipient); ?>" <?php selected($mail['recipient'] ?? 'none', $recipient); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="nav-tab-wrapper simpleforms-editor-tabs" role="tablist" aria-label="<?php esc_attr_e('Editor del formulario', 'simple-forms'); ?>">
          <button type="button" id="simpleforms-tab-fields" class="nav-tab nav-tab-active" role="tab" aria-selected="true" aria-controls="simpleforms-panel-fields"><?php esc_html_e('Campos', 'simple-forms'); ?></button>
          <button type="button" id="simpleforms-tab-user-mail" class="nav-tab" role="tab" aria-selected="false" aria-controls="simpleforms-panel-user-mail" tabindex="-1"><?php esc_html_e('Correo al usuario', 'simple-forms'); ?></button>
          <button type="button" id="simpleforms-tab-admin-mail" class="nav-tab" role="tab" aria-selected="false" aria-controls="simpleforms-panel-admin-mail" tabindex="-1"><?php esc_html_e('Correo al administrador', 'simple-forms'); ?></button>
        </div>

        <div id="simpleforms-panel-fields" class="fields-added" role="tabpanel" aria-labelledby="simpleforms-tab-fields" tabindex="0">
          <?php foreach ($forms as $form) {
            if ((int) $form['id'] === $form_id) {

              $field_schema = "";
              $data_field = [];

              // Recorrer los campos del formulario
              if ($form['form_fields']) {
                foreach ($form['form_fields'] as $field_id => $field_data) {
                  $data_field = [];  // Alamcenar el data de cada campo

                  // Convierte el array a JSON
                  $field_json = json_encode($field_data);

                  // Manejo de errores en la codificación JSON (IMPORTANTE)
                  if ($field_json === false) {
                    error_log("Error al codificar JSON para el campo " . $field_id . ": " . json_last_error_msg());
                    $field_json = '{"error": "Error al procesar datos"}'; // Valor por defecto en caso de error
                  }

                  $data_field[$field_id] = json_decode($field_json);

                  $icon_up = PLUGIN_URL . 'assets/src/images/up.svg';
                  $icon_down = PLUGIN_URL . 'assets/src/images/down.svg';
                  $icon_directions = PLUGIN_URL . 'assets/src/images/directions.svg';

                  $field_schema .= '
                        <div class="field-form" draggable="true" data-field-id="' . $field_id . '" data-info-field="' . htmlspecialchars(json_encode($data_field)) . '">
                          <div class="form-field">
                            <div class="field-label">' . $field_data['label'] . '</div>
                            <span class="field-type">' . $field_data['type'] . '</span>
                          </div>
                          <button class="btn-primary btn-edit-field" type="button">Editar</button>
                          <button class="btn-caution btn-delete-field" type="button">Borrar</button>
                        </div>';
                }
              }

              echo $field_schema;

              break;
            }
          }
          ?>
        </div>
        <p id="simpleforms-prefooter-setting">
          <label><input type="checkbox" id="simpleforms-show-prefooter" name="show_prefooter" value="1" <?php checked(!empty($forms[0]['show_prefooter'])); ?>> <?php esc_html_e('Mostrar el texto general antes del botón Enviar', 'simple-forms'); ?></label>
        </p>

        <div id="simpleforms-panel-user-mail" role="tabpanel" aria-labelledby="simpleforms-tab-user-mail" hidden>
            <p>
              <label for="simpleforms-mail-email-field"><?php esc_html_e('Campo de correo del usuario', 'simple-forms'); ?></label><br>
              <select id="simpleforms-mail-email-field" name="mail[email_field]" data-selected="<?php echo esc_attr($mail['email_field'] ?? ''); ?>">
                <option value=""><?php esc_html_e('Selecciona o agrega un campo de tipo Correo', 'simple-forms'); ?></option>
              </select>
            </p>
            <p>
              <label for="simpleforms-mail-user-subject"><?php esc_html_e('Asunto', 'simple-forms'); ?></label><br>
              <input id="simpleforms-mail-user-subject" name="mail[user_subject]" type="text" class="regular-text" value="<?php echo esc_attr($mail['user_subject'] ?? ''); ?>">
            </p>
            <div>
              <label for="simpleforms-mail-user-message"><?php esc_html_e('Mensaje', 'simple-forms'); ?></label><br>
              <?php simple_forms_mail_editor($mail, 'user'); ?>
              <?php simple_forms_mail_placeholders('user'); ?>
            </div>
            <p class="description"><?php esc_html_e('Deja el asunto o el mensaje en blanco para usar el texto predeterminado.', 'simple-forms'); ?></p>
        </div>
        <div id="simpleforms-panel-admin-mail" role="tabpanel" aria-labelledby="simpleforms-tab-admin-mail" hidden>
            <p>
              <label for="simpleforms-mail-admin-recipients"><?php esc_html_e('Destinatarios', 'simple-forms'); ?></label><br>
              <input id="simpleforms-mail-admin-recipients" name="mail[admin_recipients]" type="email" multiple class="regular-text" aria-describedby="simpleforms-mail-admin-help" value="<?php echo esc_attr($mail['admin_recipients'] ?? ''); ?>">
              <span id="simpleforms-mail-admin-help" class="description"><?php esc_html_e('Separa las direcciones con comas. Si dejas el campo vacío, se usará el correo del administrador de WordPress.', 'simple-forms'); ?></span>
            </p>
            <p>
              <label for="simpleforms-mail-admin-subject"><?php esc_html_e('Asunto', 'simple-forms'); ?></label><br>
              <input id="simpleforms-mail-admin-subject" name="mail[admin_subject]" type="text" class="regular-text" value="<?php echo esc_attr($mail['admin_subject'] ?? ''); ?>">
            </p>
            <div>
              <label for="simpleforms-mail-admin-message"><?php esc_html_e('Mensaje', 'simple-forms'); ?></label><br>
              <?php simple_forms_mail_editor($mail, 'admin'); ?>
              <?php simple_forms_mail_placeholders('admin'); ?>
            </div>
            <p class="description"><?php esc_html_e('Deja el asunto o el mensaje en blanco para usar el texto predeterminado.', 'simple-forms'); ?></p>
        </div>

        <div class="fields-hidden">
          <input type="hidden" id="simpleforms-edit-form-id" value="<?php echo esc_attr($form_id ?? ''); ?>">

          <!-- <div class="form-settings form-btn-label">
            <span>Etiqueta del botón</span>
            <input
              type="text"
              placeholder="Enviar"
              class="label-button info-form"
              id="label-button"
              value="">
          </div> -->
        </div>

        <?php wp_nonce_field('simple_forms_save_action', 'simple_forms_nonce'); ?>
        <input type="hidden" name="mail[message_format]" value="html">

        <button type="submit" class="save-json-form btn-primary">Guardar Formulario</button>
      </form>

      <sidebar class="sidebar-settings-fields">
        <h4>Agregar campo</h4>

        <fieldset class="container-add-field">
          <div class="basic-field">
            <label>Etiqueta del campo</label>
            <?php
            $args  =  array(
              'textarea_rows'  =>  5,
              'teeny'  =>  true,
              'quicktags'  =>  false
            );
            wp_editor('', 'labelfield', $args); ?>
            <!-- <textarea id="label-field" placeholder="Etiqueta del campo" rows="3"></textarea> -->
          </div>
          <div class="basic-field">
            <label>Tipo de campo</label>
            <select id="type-field">
              <?php foreach ($arr_type_fields as $key => $value) : ?>
                <option value="<?php echo $key ?>" <?php echo $key === 'text' ? 'selected' : '' ?>><?php echo $value ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="flex-row basic-field">
            <input type="checkbox" id="required-field">
            <label for="required-field">Requerido</label>
          </div>
          <div class="basic-field">
            <label for="class-field">Clases personalizada</label>
            <input type="text" placeholder="clase-1 clase-2" id="class-field">
          </div>

          <div class="extra-fields">
            <div class="extra extra-text">
              <div class="flex-extra">
                <p>
                  <label>Validaciones del texto</label>
                <div class="flex-row basic-field">
                  <input type="checkbox" name="rules_validation" value="LETERS_ONLY">
                  <label>Solo letras</label>
                </div>
                <div class="flex-row basic-field">
                  <input type="checkbox" name="rules_validation" value="PHONE">
                  <label>Teléfono</label>
                </div>
                <div class="flex-row basic-field">
                  <input type="checkbox" name="rules_validation" value="LETERS_NUMBERS_ONLY">
                  <label>Letras y números</label>
                </div>
                <div class="flex-row basic-field">
                  <input type="checkbox" name="rules_validation" value="DIGITS">
                  <label>Dígitos</label>
                </div>
                </p>
              </div>
            </div>
            <div class="extra extra-select">
              <div class="flex-extra">
                <p>
                  <label for="default-option">Opción por defecto</label>
                  <input type="text" placeholder="Opción por defecto" id="default-option" class="default-select" value="--Selecciona una opción">
                </p>
              </div>
              <button class="btn-black btn-add-option">Agregar opción</button>
              <div class="options-select wrapper-items-fields"></div>
            </div>
            <div class="extra extra-checkbox">
              <p>
                <input type="checkbox" class="enable-tyc"> ¿Campo para términos y condiciones?
              </p>
            </div>
            <div class="extra extra-radio extra-checkbox">
              <button class="btn-black btn-add-checkradio">Agregar elemento</button>
              <div class="options-checkbox-radio options-checkbox options-radio wrapper-items-fields"></div>
            </div>
            <div class="extra extra-file">
              <div class="flex-extra">
                <p>
                  <label>Tipos de archivo</label>
                  <input type="text" value="pdf,png" placeholder="MimeTypes separados por (,)" class="file-mimetypes">
                </p>
                <p>
                  <label>Tamaño del archivo en MB</label>
                  <input type="number" value="2" placeholder="Ejemplo: 2" class="file-size">
                </p>
              </div>
              <p>
                <input type="checkbox" class="file-multiple">
                Múltiples archivos
              </p>
            </div>
            <div class="extra extra-textarea">
              <div class="flex-extra">
                <p>
                  <label for="default-textarea">Valor por defecto</label>
                  <input type="text" id="default-textarea" placeholder="Valor por defecto para la caja de texto" class="textarea-value-default">
                </p>
                <p>
                  <label>Columnas</label>
                  <input type="number" value="8" placeholder="Número de columnas" class="textarea-cols">
                </p>
                <p>
                  <label>Filas</label>
                  <input type="number" value="3" placeholder="Número de filas" class="textarea-rows">
                </p>
              </div>
            </div>
            <div class="extra extra-date">
              <div class="flex-extra">
                <label>Restricciones para el campo</label>
                <select id="validate-date">
                  <option value="">Ningúna</option>
                  <option value="FUTURE_DATES_ONLY">Solo fechas futuras</option>
                  <option value="PREVIOUS_DATES_ONLY">Solo fechas anteriores</option>
                </select>
              </div>
            </div>
            <div class="extra extra-time">
              <div class="basic-field">
                <label for="simpleforms-time-role">Uso de la hora</label>
                <select id="simpleforms-time-role">
                  <option value="standalone">Hora independiente</option>
                  <option value="start">Hora de inicio</option>
                  <option value="end">Hora de fin</option>
                </select>
              </div>
              <div id="simpleforms-time-start-settings" hidden>
                <div class="basic-field">
                  <label for="simpleforms-time-start-field">Campo de inicio</label>
                  <select id="simpleforms-time-start-field">
                    <option value="">Selecciona un campo de inicio</option>
                  </select>
                  <span class="description">La hora de fin debe ser posterior al inicio del mismo día.</span>
                </div>
              </div>
              <div class="basic-field">
                <label for="simpleforms-time-min">Primera hora permitida</label>
                <input type="time" id="simpleforms-time-min">
              </div>
              <div class="basic-field">
                <label for="simpleforms-time-max">Última hora permitida</label>
                <input type="time" id="simpleforms-time-max">
                <span class="description">Deja los límites en blanco para permitir todo el día.</span>
              </div>
              <div class="basic-field">
                <label for="simpleforms-time-step">Intervalo en minutos</label>
                <input type="number" id="simpleforms-time-step" min="1" max="1440" step="1" value="1" list="simpleforms-time-intervals">
                <datalist id="simpleforms-time-intervals">
                  <option value="1"></option>
                  <option value="15"></option>
                  <option value="30"></option>
                  <option value="60"></option>
                </datalist>
                <span class="description">Usa 60 para ofrecer una opción cada hora a partir de la primera hora permitida.</span>
              </div>
              <div id="simpleforms-time-settings-error" class="notice notice-error inline" role="alert" hidden></div>
            </div>
          </div>

          <button class="btn-add-field btn-secondary">Crear campo</button>
          <div class="actions-edit-field">
            <button class="btn-edit btn btn-warning">Editar campo</button>
            <button class="btn-cancel  btn btn-secondary">Cancelar</button>
          </div>
        </fieldset>
      </sidebar>
    </div>
  </div>

<?php }


function simple_forms_mail_editor(array $mail, string $recipient, string $group = 'mail'): void
{
  $message = $mail[$recipient . '_message'] ?? '';
  if (($mail['message_format'] ?? '') !== 'html') {
    $message = wpautop(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
  }

  wp_editor($message, 'simpleforms-mail-' . $recipient . '-message', [
    'textarea_name' => $group . '[' . $recipient . '_message]',
    'textarea_rows' => 8,
    'media_buttons' => false,
    'wpautop' => false,
    'tinymce' => ['convert_urls' => false],
    'quicktags' => true,
  ]);
}

function simple_forms_mail_placeholders(string $recipient): void
{
  $selectId = 'simpleforms-mail-' . $recipient . '-placeholder';
  ?>
  <p class="simpleforms-mail-placeholders" data-editor="<?php echo esc_attr('simpleforms-mail-' . $recipient . '-message'); ?>">
    <label for="<?php echo esc_attr($selectId); ?>"><?php esc_html_e('Campo del formulario', 'simple-forms'); ?></label>
    <select id="<?php echo esc_attr($selectId); ?>">
      <option value=""><?php esc_html_e('Selecciona un campo', 'simple-forms'); ?></option>
    </select>
    <button type="button" class="button" disabled><?php esc_html_e('Insertar marcador', 'simple-forms'); ?></button>
  </p>
  <p class="description"><?php esc_html_e('También puedes escribir el nombre del campo entre corchetes, por ejemplo [nombre_usuario] o [Salón o espacio].', 'simple-forms'); ?></p>
  <?php
}

function sf_handle_form_submission($data)
{
  if (!current_user_can('manage_options')) {
    wp_die('No tienes permisos para guardar formularios.', '', ['response' => 403]);
  }
  check_admin_referer('simple_forms_save_action', 'simple_forms_nonce');

  // Sanitizar los campos básicos
  $form_id     = sanitize_text_field($data['form_id']);
  $form_title  = sanitize_text_field($data['form_title']);

  // Decodificar el JSON de los campos
  $form_fields = json_decode(stripslashes($data['form_fields']), true);

  if (json_last_error() !== JSON_ERROR_NONE) {
    wp_die('El JSON de los campos es inválido.');
  }

  // Estructurar el formulario para guardar
  $form = [
    'id'       => $form_id,
    'version'  => 1,
    'fields'   => $form_fields,
    'settings' => [
      'titulo' => $form_title,
      'show_prefooter' => !empty($data['show_prefooter']),
    ]
  ];
  if (isset($data['mail']) && is_array($data['mail'])) {
    $form['settings']['mail'] = wp_unslash($data['mail']);
  }

  // Guardar el formulario
  $repo = new FormRepository();
  $result = $repo->save_form($form);
  if (is_wp_error($result)) {
    wp_die(esc_html($result->get_error_message()));
  }
  if ($result === false) {
    wp_die('No se pudo guardar el formulario.');
  }

  // Redirigir al listado después de guardar
  wp_redirect(admin_url('admin.php?page=form-listing&status=saved'));
  exit;
}
