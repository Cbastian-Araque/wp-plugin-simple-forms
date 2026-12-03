<?php

/**
 * Clase que Renderiza el JSON (desde DB) del formulario
 */

namespace CbastianAraque\SimpleForms\Frontend;

use SimpleForms_Options;

class FormRenderer
{
    public function render($form, $fields)
    {
        if (!is_array($fields)) {
            return "<p>Error: los campos del formulario no son válidos.</p>";
        }

        $mail = json_decode($form['mail_settings'] ?? '', true);
        $recipientField = in_array($mail['recipient'] ?? '', ['user', 'both'], true) ? ($mail['email_field'] ?? null) : null;

        $settings = SimpleForms_Options::settings();
        $captchaAttributes = '';
        if ($settings['recaptcha_enabled']) {
            Recaptcha::enqueue($settings);
            $captchaAttributes = ' data-recaptcha="' . esc_attr($settings['recaptcha_version']) . '"'
                . ' data-recaptcha-site-key="' . esc_attr($settings['recaptcha_site_key']) . '"'
                . ' data-recaptcha-action="' . esc_attr(Recaptcha::ACTION) . '"';
        }

        ob_start();

        echo '<form class="simple-form" action="' . esc_url(admin_url('admin-post.php')) . '" method="post" enctype="multipart/form-data"' . $captchaAttributes . '>';

        echo "<div class='wrapper-fields'>";

        foreach ($fields as $field_id => $field) {

            // Valores seguros y con fallback
            $type        = $field['type']        ?? 'text';
            $label       = strip_tags($field['label'] ?? '');
            $required    = (!empty($field['required']) && $field['required'] === 'true') ? 'required' : '';
            $placeholder = isset($field['placeholder']) ? esc_attr($field['placeholder']) : '';
            $value       = isset($field['value']) ? esc_attr($field['value']) : '';
            $class       = isset($field['class']) ? esc_attr($field['class']) : '';
            $multiple    = ($field['extras']['multiple'] ?? false) === 'true' ? 'multiple' : '';
            $single_checkbox = ($field['extras']['is_tos'] ?? false) === 'true';

            echo "<fieldset class='sf-field ". ($single_checkbox ? 'single-checkbox' : '') ."'>";

            if ($label) {
                echo "<label for='$field_id'>$label</label>";
            }

            switch ($type) {

                /* ---------------------------
                   CAMPOS DE TEXTO BÁSICOS
                ---------------------------- */
                case 'text':
                case 'email':
                case 'number':
                case 'url':
                case 'tel':
                case 'password':
                case 'date':
                case 'time':
                    $emailList = '';
                    $hintId = '';
                    if ($type === 'email' && (string) $field_id === $recipientField) {
                        $hintId = wp_unique_id('simple-forms-email-hint-');
                        $emailList = "multiple aria-describedby='$hintId'";
                    }

                    echo "<input 
                            type='$type' 
                            id='$field_id' 
                            name='$field_id'
                            value='$value'
                            placeholder='$placeholder'
                            class='$class'
                            $emailList
                            $required
                          >";
                    if ($hintId !== '') {
                        echo "<small id='$hintId'>" . esc_html__('Puedes ingresar varios correos separados por comas.', 'simple-forms') . '</small>';
                    }
                    break;


                /* ---------------------------
                   TEXTAREA
                ---------------------------- */
                case 'textarea':
                    echo "<textarea 
                            id='$field_id' 
                            name='$field_id' 
                            placeholder='$placeholder'
                            class='$class'
                            $required
                          >$value</textarea>";
                    break;


                /* ---------------------------
                   SELECT
                ---------------------------- */
                case 'select':
                    $options = $field['extras']['options'] ?? [];

                    echo "<select id='$field_id' name='$field_id' class='$class' $required>";
                    echo "<option value=''>Seleccione...</option>";

                    foreach ($options as $opt_value => $opt_label) {
                        $opt_value = esc_attr($opt_value);
                        $opt_label = esc_html($opt_label);
                        $selected  = ($value == $opt_value) ? 'selected' : '';

                        echo "<option value='$opt_value' $selected>$opt_label</option>";
                    }

                    echo "</select>";
                    break;


                /* ---------------------------
                   CHECKBOX
                ---------------------------- */
                case 'checkbox':
                    $options = $field['extras']['options'] ?? [];

                    if ($single_checkbox) {
                        echo "<div class='sf-checkbox-group $class'>";
                        echo "<input 
                        type='checkbox' 
                        id='$field_id' 
                        name='$field_id'
                        class='$class'
                        $required
                      >";
                        echo "</div>";
                    } else {
                        echo "<div class='sf-checkbox-group $class'>";

                        foreach ($options as $opt_value => $opt_label) {
                            $opt_value = esc_attr($opt_value);
                            $opt_label = esc_html($opt_label);

                            echo "
                            <p class='sf-checkbox-option'>
                                <input type='checkbox' 
                                       name='{$field_id}[]'
                                       value='$opt_value'>
                                $opt_label
                            </p>
                        ";
                        }

                        echo "</div>";
                    }
                    break;


                /* ---------------------------
                   RADIO GROUP
                ---------------------------- */
                case 'radio':
                    $options = $field['extras']['options'] ?? [];

                    echo "<div class='sf-radio-group $class'>";

                    foreach ($options as $opt_value => $opt_label) {
                        $checked = ($value == $opt_value) ? 'checked' : '';
                        $opt_value = esc_attr($opt_value);
                        $opt_label = esc_html($opt_label);

                        echo "
                            <label class='sf-radio-option'>
                                <input type='radio' 
                                       name='$field_id' 
                                       value='$opt_value'
                                       $checked 
                                       $required>
                                $opt_label
                            </label>
                        ";
                    }

                    echo "</div>";
                    break;


                /* ---------------------------
                   ARCHIVOS
                ---------------------------- */
                case 'file':
                    echo "<input 
                            type='file' 
                            id='$field_id' 
                            name='{$field_id}[]'
                            class='$class'
                            $required $multiple
                          >";
                    break;


                /* ---------------------------
                   DEFAULT
                ---------------------------- */
                default:
                    echo "<p>Tipo de campo no soportado: $type</p>";
            }

            echo "</fieldset>";
        }

        if ($settings['recaptcha_enabled']) {
            if ($settings['recaptcha_version'] === 'v2') {
                echo '<div class="simpleforms-recaptcha-widget"></div>';
            } else {
                echo '<input type="hidden" name="g-recaptcha-response" value="">';
            }
            echo '<p class="simpleforms-recaptcha-error" role="alert" hidden>'
                . esc_html__('Completa la verificación reCAPTCHA o inténtalo nuevamente.', 'simple-forms') . '</p>';
        }
        if (!empty($form['show_prefooter']) && $settings['prefooter'] !== '') {
            echo '<div class="simpleforms-prefooter">' . wp_kses_post(wpautop($settings['prefooter'])) . '</div>';
        }

        echo '<button type="submit">Enviar</button>';
        echo '</div>';
        echo '<input type="hidden" name="simple_form_id" value="' . $form['form_name'] . '">';
        echo '<input type="hidden" name="simple_form_submit" value="1">';
        echo '<input type="hidden" name="action" value="simple_forms_submit">';
        echo '</form>';

        return ob_get_clean();
    }
}
