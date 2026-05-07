<?php
/**
 * Plugin Name: OTP Lead Capture Pro
 * Plugin URI: https://yoursite.com
 * Description: Firebase OTP verification popup with lead submission to any CRM/webhook
 * Version: 1.0.2
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: otp-lead-plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

define('OTP_LEAD_VERSION', '1.0.2');
define('OTP_LEAD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('OTP_LEAD_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once OTP_LEAD_PLUGIN_DIR . 'includes/ajax-handler.php';

class OTP_Lead_Plugin {

    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_footer', [$this, 'render_modal']); // Modal renders globally in footer
        add_shortcode('otp_lead_button', [$this, 'render_button']);
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function enqueue_assets() {
        wp_enqueue_style(
            'otp-lead-style',
            OTP_LEAD_PLUGIN_URL . 'assets/css/popup.css',
            [],
            OTP_LEAD_VERSION
        );

        wp_enqueue_script(
            'otp-lead-script',
            OTP_LEAD_PLUGIN_URL . 'assets/js/popup.js',
            [],
            OTP_LEAD_VERSION,
            true
        );

        $settings = get_option('otp_lead_settings', []);

        wp_localize_script('otp-lead-script', 'otpLeadConfig', [
            'ajaxUrl'            => admin_url('admin-ajax.php'),
            'nonce'              => wp_create_nonce('otp_lead_nonce'),
            'firebaseApiKey'     => $settings['firebase_api_key'] ?? '',
            'firebaseAuthDomain' => $settings['firebase_auth_domain'] ?? '',
            'firebaseProjectId'  => $settings['firebase_project_id'] ?? '',
            'firebaseAppId'      => $settings['firebase_app_id'] ?? '',
            'successMessage'     => $settings['success_message'] ?? 'Your form has been submitted successfully! Our team will contact you soon.',
        ]);
    }

    /**
     * Render button only (no modal HTML here)
     * Modal is rendered globally via wp_footer hook
     * Any element with class "otp-lead-open" will trigger the popup
     */
    public function render_button($atts) {
        $atts = shortcode_atts([
            'text'  => 'Contact Us Now',
            'class' => '',
            'id'    => '',
            'style' => 'primary',
            'size'  => 'medium',
        ], $atts, 'otp_lead_button');

        $btn_id    = !empty($atts['id']) ? 'id="' . esc_attr($atts['id']) . '"' : '';
        $btn_class = 'otp-lead-trigger-btn otp-lead-open otp-btn-' . esc_attr($atts['style']) . ' otp-btn-' . esc_attr($atts['size']);
        if (!empty($atts['class'])) {
            $btn_class .= ' ' . esc_attr($atts['class']);
        }

        ob_start();
        ?>
        <button <?php echo $btn_id; ?> class="<?php echo $btn_class; ?>">
            <span class="otp-btn-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 10.8a19.79 19.79 0 01-3.07-8.63A2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 7.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 14.92z" fill="currentColor"/>
                </svg>
            </span>
            <?php echo esc_html($atts['text']); ?>
        </button>
        <?php
        return ob_get_clean();
    }

    /**
     * Render the popup modal once in the footer — available site-wide
     * Triggered by any element with class "otp-lead-open"
     */
    public function render_modal() {
        ?>
        <div id="otp-lead-overlay" class="otp-lead-overlay" onclick="OTPLeadPopup.closeOnOverlay(event)">
            <div class="otp-lead-modal">

                <!-- Header -->
                <div class="otp-modal-header">
                  
                    
                    <p class="otp-modal-subtitle">Our expert will contact you shortly</p>
                    <button class="otp-modal-close" onclick="OTPLeadPopup.close()" aria-label="Close">
                        X
                    </button>
                </div>

                <!-- Step 1: Name & Phone -->
                <div id="otp-step-1" class="otp-step otp-step-active">
                    <div class="otp-modal-body">
                        <div id="otp-form-error" class="otp-alert otp-alert-error" style="display:none;"></div>

                        <div class="otp-field-group">
                            <label class="otp-label">
                                Full Name
                            </label>
                            <input type="text" id="otp-name-input" class="otp-input"
                                placeholder="Enter your full name" autocomplete="name" />
                        </div>

                        <div class="otp-field-group">
                            <label class="otp-label">
                             Mobile Number
                            </label>
                            <div class="otp-phone-wrapper">
                                <div class="otp-country-code">&#127470;&#127475; +91</div>
                                <input type="tel" id="otp-phone-input" class="otp-input otp-phone-input"
                                    placeholder="10 digit mobile number" maxlength="10" autocomplete="tel" />
                            </div>
                        </div>

                        <div id="recaptcha-container"></div>

                        <button id="otp-send-btn" class="otp-primary-btn" onclick="OTPLeadPopup.sendOTP()">
                            <span class="btn-text">Send OTP</span>
                            <span class="btn-loader" style="display:none;">
                                <svg class="otp-spinner" width="20" height="20" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10" stroke="white" stroke-width="3" fill="none" stroke-dasharray="31.4" stroke-dashoffset="10"/>
                                </svg>
                            </span>
                        </button>

                       
                    </div>
                </div>

                <!-- Step 2: OTP Verify -->
                <div id="otp-step-2" class="otp-step">
                    <div class="otp-modal-body">
                        <div class="otp-sent-info">
                            <div class="otp-sent-icon">&#128242;</div>
                            <p>OTP has been sent to</p>
                            <strong id="otp-sent-number"></strong>
                        </div>

                        <div id="otp-verify-error" class="otp-alert otp-alert-error" style="display:none;"></div>

                        <div class="otp-field-group">
                           <label class="otp-label" style="text-align: center;">
                                <span class="otp-label-icon">&#128273;</span> Enter OTP
                            </label>
                            <div class="otp-boxes-wrapper">
                                <input type="tel" class="otp-box" maxlength="1" data-index="0" />
                                <input type="tel" class="otp-box" maxlength="1" data-index="1" />
                                <input type="tel" class="otp-box" maxlength="1" data-index="2" />
                                <input type="tel" class="otp-box" maxlength="1" data-index="3" />
                                <input type="tel" class="otp-box" maxlength="1" data-index="4" />
                                <input type="tel" class="otp-box" maxlength="1" data-index="5" />
                            </div>
                        </div>

                        <div class="otp-timer-wrapper">
                            <span id="otp-timer-text">Resend OTP</span>
                            <span id="otp-countdown" class="otp-countdown"></span>
                        </div>

                        <button id="otp-verify-btn" class="otp-primary-btn" onclick="OTPLeadPopup.verifyOTP()">
                            <span class="btn-text">&#10003; Verify &amp; Submit</span>
                            <span class="btn-loader" style="display:none;">
                                <svg class="otp-spinner" width="20" height="20" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10" stroke="white" stroke-width="3" fill="none" stroke-dasharray="31.4" stroke-dashoffset="10"/>
                                </svg>
                            </span>
                        </button>

                        <button class="otp-back-btn" onclick="OTPLeadPopup.goBack()">
                            &larr; Go Back
                        </button>
                    </div>
                </div>

                <!-- Step 3: Success -->
                <div id="otp-step-3" class="otp-step">
                    <div class="otp-modal-body otp-success-body">
                        <div class="otp-success-animation">
                            <div class="otp-success-circle">
                                <svg class="otp-checkmark" width="60" height="60" viewBox="0 0 52 52">
                                    <circle class="otp-checkmark-circle" cx="26" cy="26" r="25" fill="none"/>
                                    <path class="otp-checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                                </svg>
                            </div>
                        </div>
                        <h3 class="otp-success-title">Congratulations! &#127881;</h3>
                        <p class="otp-success-msg" id="otp-success-message"></p>
                        <div class="otp-success-details">
                            <div class="otp-detail-item">
                                <span class="otp-detail-icon">&#128100;</span>
                                <span id="otp-success-name"></span>
                            </div>
                            <div class="otp-detail-item">
                                <span class="otp-detail-icon">&#128241;</span>
                                <span id="otp-success-phone"></span>
                            </div>
                        </div>
                        <button class="otp-primary-btn" onclick="OTPLeadPopup.close()" style="margin-top: 24px;">
                            OK, Thank You!
                        </button>
                    </div>
                </div>

            </div>
        </div>
        <?php
    }

    public function admin_menu() {
        add_options_page(
            'OTP Lead Plugin Settings',
            'OTP Lead Plugin',
            'manage_options',
            'otp-lead-settings',
            [$this, 'settings_page']
        );

        add_submenu_page(
            'otp-lead-settings',
            'Captured Leads',
            'View Leads',
            'manage_options',
            'otp-lead-list',
            'otp_leads_list_page'
        );
    }

    public function register_settings() {
        register_setting('otp_lead_settings_group', 'otp_lead_settings', [
            'sanitize_callback' => [$this, 'sanitize_settings']
        ]);
    }

    public function sanitize_settings($input) {
        $sanitized = [];
        $text_fields = [
            'firebase_api_key', 'firebase_auth_domain', 'firebase_project_id',
            'firebase_app_id', 'lead_webhook_url', 'lead_api_key',
            'lead_source', 'success_message', 'notification_email'
        ];
        foreach ($text_fields as $field) {
            $sanitized[$field] = sanitize_text_field($input[$field] ?? '');
        }
        return $sanitized;
    }

    public function settings_page() {
        include OTP_LEAD_PLUGIN_DIR . 'includes/admin-settings.php';
    }
}

new OTP_Lead_Plugin();
