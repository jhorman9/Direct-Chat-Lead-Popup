<?php
/**
 * Plugin Name: Direct Chat Lead Popup
 * Description: Agrega un botón flotante personalizable que abre un formulario obligatorio y prepara una conversación mediante mensajería instantánea.
 * Version:     1.2.2
 * Author:      Jhorman Nieto P
 * Author URI:  https://jhorman.com/
 * License:     GPL-2.0-or-later
 * Text Domain: direct-chat-lead-popup
 */

defined( 'ABSPATH' ) || exit;

final class JNP_Direct_Chat_Lead_Popup {
    private const VERSION     = '1.2.2';
    private const OPTION_NAME = 'jnp_direct_chat_lead_popup_settings';
    private const PAGE_SLUG   = 'jnp-direct-chat-lead-popup';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_notices', array( $this, 'render_missing_phone_notice' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'wp_footer', array( $this, 'render_popup' ) );
    }

    /**
     * Centraliza los valores iniciales para que el frontend tenga una apariencia
     * funcional incluso antes de personalizar el plugin.
     */
    private function get_default_settings(): array {
        return array(
            'phone'                      => '',
            'position'                   => 'right',
            'initial_message'            => 'Hola, deseo recibir más información.',
            'button_label'               => 'Abrir formulario de contacto',
            'floating_title'             => 'Atención al cliente',
            'floating_subtitle'          => 'Escríbenos ahora',
            'popup_title'                => '¿Cómo podemos ayudarte?',
            'popup_description'          => 'Completa todos los campos para iniciar la conversación.',
            'submit_button_text'         => 'Enviar mensaje',
            'floating_background_color'  => '#25d366',
            'floating_text_color'        => '#ffffff',
            'header_start_color'         => '#075e54',
            'header_end_color'           => '#128c7e',
            'header_text_color'          => '#ffffff',
            'body_background_color'      => '#ffffff',
            'body_text_color'            => '#172033',
            'submit_background_color'    => '#25d366',
            'submit_text_color'          => '#ffffff',
        );
    }

    /**
     * Devuelve la configuración guardada y aplica valores predeterminados.
     */
    private function get_settings(): array {
        $saved_settings = get_option( self::OPTION_NAME, array() );

        return wp_parse_args(
            is_array( $saved_settings ) ? $saved_settings : array(),
            $this->get_default_settings()
        );
    }

    /**
     * Registra la página del plugin dentro de Ajustes.
     */
    public function register_settings_page(): void {
        add_options_page(
            'Direct Chat Lead Popup',
            'Direct Chat Popup',
            'manage_options',
            self::PAGE_SLUG,
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Registra todos los campos mediante la Settings API de WordPress.
     */
    public function register_settings(): void {
        register_setting(
            'jnp_direct_chat_lead_popup_group',
            self::OPTION_NAME,
            array(
                'type'              => 'array',
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default'           => array(),
            )
        );

        $this->register_general_settings_section();
        $this->register_text_settings_section();
        $this->register_color_settings_section();
    }

    /**
     * Registra los ajustes generales: número receptor y posición del widget.
     */
    private function register_general_settings_section(): void {
        add_settings_section(
            'jnp_direct_chat_general_section',
            'Configuración general',
            array( $this, 'render_general_section_description' ),
            self::PAGE_SLUG
        );

        add_settings_field(
            'jnp_direct_chat_phone',
            'Número de destino',
            array( $this, 'render_phone_field' ),
            self::PAGE_SLUG,
            'jnp_direct_chat_general_section'
        );

        add_settings_field(
            'jnp_direct_chat_position',
            'Posición del chat',
            array( $this, 'render_position_field' ),
            self::PAGE_SLUG,
            'jnp_direct_chat_general_section'
        );
    }

    /**
     * Registra los textos editables del botón flotante y del popup.
     */
    private function register_text_settings_section(): void {
        add_settings_section(
            'jnp_direct_chat_text_section',
            'Textos editables',
            array( $this, 'render_text_section_description' ),
            self::PAGE_SLUG
        );

        $fields = array(
            'floating_title' => array(
                'label'       => 'Título del botón flotante',
                'description' => 'Ejemplo: Atención al cliente.',
            ),
            'floating_subtitle' => array(
                'label'       => 'Subtítulo del botón flotante',
                'description' => 'Ejemplo: Escríbenos ahora.',
            ),
            'popup_title' => array(
                'label'       => 'Título del popup',
                'description' => 'Texto que reemplaza “¿Cómo podemos ayudarte?”.',
            ),
            'popup_description' => array(
                'label'       => 'Descripción del popup',
                'description' => 'Texto que aparece debajo del título del popup.',
            ),
            'submit_button_text' => array(
                'label'       => 'Texto del botón de envío',
                'description' => 'Ejemplo: Enviar mensaje.',
            ),
            'initial_message' => array(
                'label'       => 'Mensaje inicial de la conversación',
                'description' => 'Este texto aparecerá antes de los datos completados por el usuario.',
                'type'        => 'textarea',
            ),
            'button_label' => array(
                'label'       => 'Etiqueta accesible del botón',
                'description' => 'Se utiliza para lectores de pantalla. No se muestra visualmente.',
            ),
        );

        foreach ( $fields as $key => $field ) {
            add_settings_field(
                'jnp_direct_chat_' . $key,
                $field['label'],
                array( $this, 'render_text_field' ),
                self::PAGE_SLUG,
                'jnp_direct_chat_text_section',
                array(
                    'key'         => $key,
                    'type'        => $field['type'] ?? 'text',
                    'description' => $field['description'],
                )
            );
        }
    }

    /**
     * Registra la paleta de colores personalizable.
     */
    private function register_color_settings_section(): void {
        add_settings_section(
            'jnp_direct_chat_color_section',
            'Colores',
            array( $this, 'render_color_section_description' ),
            self::PAGE_SLUG
        );

        $color_fields = array(
            'floating_background_color' => 'Fondo del botón flotante',
            'floating_text_color'       => 'Texto e ícono del botón flotante',
            'header_start_color'        => 'Inicio del degradado del header',
            'header_end_color'          => 'Final del degradado del header',
            'header_text_color'         => 'Texto del header',
            'body_background_color'     => 'Fondo del body del chat',
            'body_text_color'           => 'Texto del body del chat',
            'submit_background_color'   => 'Fondo del botón de envío',
            'submit_text_color'         => 'Texto e ícono del botón de envío',
        );

        foreach ( $color_fields as $key => $label ) {
            add_settings_field(
                'jnp_direct_chat_' . $key,
                $label,
                array( $this, 'render_color_field' ),
                self::PAGE_SLUG,
                'jnp_direct_chat_color_section',
                array( 'key' => $key )
            );
        }
    }

    /**
     * Sanitiza los valores antes de guardarlos en la base de datos.
     */
    public function sanitize_settings( $input ): array {
        $input    = is_array( $input ) ? $input : array();
        $defaults = $this->get_default_settings();

        return array(
            'phone'                     => $this->sanitize_phone( $input['phone'] ?? '' ),
            'position'                  => $this->sanitize_position( $input['position'] ?? $defaults['position'] ),
            'initial_message'           => sanitize_textarea_field( $input['initial_message'] ?? $defaults['initial_message'] ),
            'button_label'              => sanitize_text_field( $input['button_label'] ?? $defaults['button_label'] ),
            'floating_title'            => sanitize_text_field( $input['floating_title'] ?? $defaults['floating_title'] ),
            'floating_subtitle'         => sanitize_text_field( $input['floating_subtitle'] ?? $defaults['floating_subtitle'] ),
            'popup_title'               => sanitize_text_field( $input['popup_title'] ?? $defaults['popup_title'] ),
            'popup_description'         => sanitize_text_field( $input['popup_description'] ?? $defaults['popup_description'] ),
            'submit_button_text'        => sanitize_text_field( $input['submit_button_text'] ?? $defaults['submit_button_text'] ),
            'floating_background_color' => $this->sanitize_color( $input['floating_background_color'] ?? '', $defaults['floating_background_color'] ),
            'floating_text_color'       => $this->sanitize_color( $input['floating_text_color'] ?? '', $defaults['floating_text_color'] ),
            'header_start_color'        => $this->sanitize_color( $input['header_start_color'] ?? '', $defaults['header_start_color'] ),
            'header_end_color'          => $this->sanitize_color( $input['header_end_color'] ?? '', $defaults['header_end_color'] ),
            'header_text_color'         => $this->sanitize_color( $input['header_text_color'] ?? '', $defaults['header_text_color'] ),
            'body_background_color'     => $this->sanitize_color( $input['body_background_color'] ?? '', $defaults['body_background_color'] ),
            'body_text_color'           => $this->sanitize_color( $input['body_text_color'] ?? '', $defaults['body_text_color'] ),
            'submit_background_color'   => $this->sanitize_color( $input['submit_background_color'] ?? '', $defaults['submit_background_color'] ),
            'submit_text_color'         => $this->sanitize_color( $input['submit_text_color'] ?? '', $defaults['submit_text_color'] ),
        );
    }

    /**
     * Conserva únicamente dígitos en el número telefónico.
     */
    private function sanitize_phone( string $phone ): string {
        return preg_replace( '/\D+/', '', $phone ) ?? '';
    }

    /**
     * Permite exclusivamente las dos posiciones disponibles.
     */
    private function sanitize_position( string $position ): string {
        return in_array( $position, array( 'left', 'right' ), true ) ? $position : 'right';
    }

    /**
     * Valida colores hexadecimales y conserva un fallback seguro.
     */
    private function sanitize_color( string $color, string $fallback ): string {
        $sanitized_color = sanitize_hex_color( $color );

        return $sanitized_color ?: $fallback;
    }

    public function render_general_section_description(): void {
        echo '<p>Configura el número receptor y la ubicación del widget flotante.</p>';
    }

    public function render_text_section_description(): void {
        echo '<p>Personaliza libremente los textos visibles del botón flotante y del formulario.</p>';
    }

    public function render_color_section_description(): void {
        echo '<p>Los colores actuales funcionan como valores predeterminados. Puedes modificarlos sin editar CSS.</p>';
    }

    public function render_phone_field(): void {
        $settings = $this->get_settings();
        ?>
        <input
            type="text"
            name="<?php echo esc_attr( self::OPTION_NAME ); ?>[phone]"
            value="<?php echo esc_attr( $settings['phone'] ); ?>"
            class="regular-text"
            inputmode="numeric"
            autocomplete="tel"
            placeholder="50760000000"
        />
        <p class="description">Incluye el código de país. No utilices el símbolo +, espacios ni guiones.</p>
        <?php
    }

    public function render_position_field(): void {
        $settings = $this->get_settings();
        ?>
        <select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[position]">
            <option value="right" <?php selected( $settings['position'], 'right' ); ?>>Derecha</option>
            <option value="left" <?php selected( $settings['position'], 'left' ); ?>>Izquierda</option>
        </select>
        <?php
    }

    /**
     * Renderiza inputs y textareas para evitar repetir HTML administrativo.
     */
    public function render_text_field( array $args ): void {
        $settings    = $this->get_settings();
        $key         = $args['key'];
        $type        = $args['type'] ?? 'text';
        $description = $args['description'] ?? '';

        if ( 'textarea' === $type ) {
            ?>
            <textarea
                name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]"
                rows="4"
                class="large-text"
            ><?php echo esc_textarea( $settings[ $key ] ); ?></textarea>
            <?php
        } else {
            ?>
            <input
                type="text"
                name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]"
                value="<?php echo esc_attr( $settings[ $key ] ); ?>"
                class="regular-text"
            />
            <?php
        }

        if ( '' !== $description ) {
            echo '<p class="description">' . esc_html( $description ) . '</p>';
        }
    }

    /**
     * Renderiza selectores de color nativos y su valor hexadecimal.
     */
    public function render_color_field( array $args ): void {
        $settings = $this->get_settings();
        $key      = $args['key'];
        ?>
        <input
            type="color"
            name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]"
            value="<?php echo esc_attr( $settings[ $key ] ); ?>"
        />
        <code><?php echo esc_html( $settings[ $key ] ); ?></code>
        <?php
    }

    public function render_settings_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1>Direct Chat Lead Popup</h1>
            <p>Configura el botón flotante, los textos del popup y la identidad visual sin tocar código.</p>

            <form action="options.php" method="post">
                <?php
                settings_fields( 'jnp_direct_chat_lead_popup_group' );
                do_settings_sections( self::PAGE_SLUG );
                submit_button( 'Guardar configuración' );
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Advierte al administrador cuando todavía no existe un número configurado.
     */
    public function render_missing_phone_notice(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $settings = $this->get_settings();

        if ( '' !== $settings['phone'] ) {
            return;
        }

        $settings_url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <strong>Direct Chat Lead Popup:</strong>
                configura el número receptor para mostrar el botón en el sitio.
                <a href="<?php echo esc_url( $settings_url ); ?>">Ir a la configuración</a>.
            </p>
        </div>
        <?php
    }

    /**
     * Registra CSS y JS solamente cuando el plugin tiene un número configurado.
     */
    public function enqueue_frontend_assets(): void {
        $settings = $this->get_settings();

        if ( '' === $settings['phone'] ) {
            return;
        }

        wp_enqueue_style(
            'jnp-direct-chat-lead-popup',
            plugin_dir_url( __FILE__ ) . 'assets/css/direct-chat-lead-popup.css',
            array(),
            self::VERSION
        );

        wp_enqueue_script(
            'jnp-direct-chat-lead-popup',
            plugin_dir_url( __FILE__ ) . 'assets/js/direct-chat-lead-popup.js',
            array(),
            self::VERSION,
            true
        );

        wp_localize_script(
            'jnp-direct-chat-lead-popup',
            'JNPDirectChatPopupConfig',
            array(
                'phone'          => $settings['phone'],
                'initialMessage' => $settings['initial_message'],
            )
        );
    }

    /**
     * Genera variables CSS para mantener los estilos dinámicos fuera del JS.
     */
    private function get_frontend_css_variables( array $settings ): string {
        $variables = array(
            '--jnp-floating-bg'   => $settings['floating_background_color'],
            '--jnp-floating-text' => $settings['floating_text_color'],
            '--jnp-header-start'  => $settings['header_start_color'],
            '--jnp-header-end'    => $settings['header_end_color'],
            '--jnp-header-text'   => $settings['header_text_color'],
            '--jnp-body-bg'       => $settings['body_background_color'],
            '--jnp-body-text'     => $settings['body_text_color'],
            '--jnp-submit-bg'     => $settings['submit_background_color'],
            '--jnp-submit-text'   => $settings['submit_text_color'],
        );

        $css_variables = array();

        foreach ( $variables as $name => $value ) {
            $css_variables[] = $name . ':' . $value;
        }

        return implode( ';', $css_variables );
    }

    /**
     * Imprime el botón flotante y el modal al final del sitio.
     */
    public function render_popup(): void {
        $settings = $this->get_settings();

        if ( '' === $settings['phone'] ) {
            return;
        }

        $position_class = 'jnp-direct-chat-popup--' . $settings['position'];
        $css_variables  = $this->get_frontend_css_variables( $settings );
        ?>
        <div
            class="jnp-direct-chat-popup <?php echo esc_attr( $position_class ); ?>"
            data-jnp-popup
            style="<?php echo esc_attr( $css_variables ); ?>"
        >
            <button
                type="button"
                class="jnp-direct-chat-popup__floating-button"
                data-jnp-open
                aria-label="<?php echo esc_attr( $settings['button_label'] ); ?>"
                aria-haspopup="dialog"
                aria-controls="jnp-direct-chat-popup-dialog"
                aria-expanded="false"
            >
                <?php echo $this->get_chat_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span class="jnp-direct-chat-popup__floating-copy">
                    <?php if ( '' !== $settings['floating_title'] ) : ?>
                        <strong><?php echo esc_html( $settings['floating_title'] ); ?></strong>
                    <?php endif; ?>
                    <?php if ( '' !== $settings['floating_subtitle'] ) : ?>
                        <span><?php echo esc_html( $settings['floating_subtitle'] ); ?></span>
                    <?php endif; ?>
                </span>
            </button>

            <div class="jnp-direct-chat-popup__backdrop" data-jnp-backdrop hidden></div>

            <section
                id="jnp-direct-chat-popup-dialog"
                class="jnp-direct-chat-popup__dialog"
                data-jnp-dialog
                role="dialog"
                aria-modal="true"
                aria-labelledby="jnp-direct-chat-popup-title"
                hidden
            >
                <div class="jnp-direct-chat-popup__header">
                    <div>
                        <span class="jnp-direct-chat-popup__eyebrow">Chat</span>
                        <h2 id="jnp-direct-chat-popup-title"><?php echo esc_html( $settings['popup_title'] ); ?></h2>
                        <?php if ( '' !== $settings['popup_description'] ) : ?>
                            <p><?php echo esc_html( $settings['popup_description'] ); ?></p>
                        <?php endif; ?>
                    </div>

                    <button
                        type="button"
                        class="jnp-direct-chat-popup__close"
                        data-jnp-close
                        aria-label="Cerrar formulario"
                    >
                        <span aria-hidden="true">×</span>
                    </button>
                </div>

                <form class="jnp-direct-chat-popup__form" data-jnp-form novalidate>
                    <div class="jnp-direct-chat-popup__grid">
                        <label class="jnp-direct-chat-popup__field">
                            <span>Nombre <strong aria-hidden="true">*</strong></span>
                            <input type="text" name="firstName" autocomplete="given-name" required />
                        </label>

                        <label class="jnp-direct-chat-popup__field">
                            <span>Apellido <strong aria-hidden="true">*</strong></span>
                            <input type="text" name="lastName" autocomplete="family-name" required />
                        </label>
                    </div>

                    <label class="jnp-direct-chat-popup__field">
                        <span>Correo electrónico <strong aria-hidden="true">*</strong></span>
                        <input type="email" name="email" autocomplete="email" required />
                    </label>

                    <label class="jnp-direct-chat-popup__field">
                        <span>Asunto <strong aria-hidden="true">*</strong></span>
                        <textarea name="subject" rows="4" required></textarea>
                    </label>

                    <p class="jnp-direct-chat-popup__error" data-jnp-error role="alert" hidden></p>

                    <button type="submit" class="jnp-direct-chat-popup__submit">
                        <?php echo $this->get_chat_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <span><?php echo esc_html( $settings['submit_button_text'] ); ?></span>
                    </button>
                </form>
            </section>
        </div>
        <?php
    }

    /**
     * Reutiliza un único SVG local: evita dependencias externas y solicitudes extra.
     */
    private function get_chat_svg(): string {
        return '<svg aria-hidden="true" viewBox="0 0 32 32" focusable="false"><path d="M16.04 3C9.39 3 4 8.33 4 14.91c0 2.31.67 4.57 1.93 6.5L4 29l7.82-1.87a12.2 12.2 0 0 0 4.21.75h.01c6.64 0 12.04-5.34 12.04-11.91C28.08 9.34 22.68 3 16.04 3Zm0 22.87h-.01c-1.32 0-2.62-.35-3.75-1.01l-.45-.26-4.64 1.11 1.17-4.5-.29-.46a9.82 9.82 0 0 1-1.54-5.26c0-5.43 4.45-9.84 9.91-9.84 5.46 0 9.9 4.41 9.9 9.84 0 5.43-4.44 9.84-9.9 9.84Zm5.43-7.36c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.38-1.46-.88-.78-1.48-1.74-1.65-2.04-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.59-.92-2.18-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.01-1.04 2.45 0 1.44 1.06 2.84 1.21 3.04.15.2 2.09 3.16 5.06 4.43.71.3 1.26.48 1.69.62.71.22 1.36.19 1.87.12.57-.08 1.75-.71 2-1.4.25-.69.25-1.28.17-1.4-.07-.12-.27-.2-.57-.34Z" /></svg>';
    }
}

new JNP_Direct_Chat_Lead_Popup();
