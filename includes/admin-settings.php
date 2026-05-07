<?php
if (!defined('ABSPATH')) exit;
if (!current_user_can('manage_options')) return;

$settings = get_option('otp_lead_settings', []);
$saved = isset($_GET['settings-updated']) && $_GET['settings-updated'];
?>

<div class="wrap otp-admin-wrap">
    <div class="otp-admin-header">
        <div class="otp-admin-logo">&#128272;</div>
        <div>
            <h1>OTP Lead Capture Pro</h1>
            <p class="otp-admin-subtitle">Firebase OTP + Lead Submission Configuration</p>
        </div>
    </div>

    <?php if ($saved): ?>
    <div class="notice notice-success is-dismissible">
        <p>&#9989; <strong>Settings saved successfully!</strong></p>
    </div>
    <?php endif; ?>

    <form method="post" action="options.php">
        <?php settings_fields('otp_lead_settings_group'); ?>

        <div class="otp-admin-grid">

            <!-- Firebase Section -->
            <div class="otp-admin-card">
                <div class="otp-card-header">
                    <span class="otp-card-icon">&#128293;</span>
                    <h2>Firebase Configuration</h2>
                </div>
                <div class="otp-card-body">
                    <p class="otp-help-text">
                        Firebase Console &rarr; Project Settings &rarr; General &rarr; Your apps &rarr; Firebase SDK snippet
                    </p>
                    <table class="form-table">
                        <tr>
                            <th><label for="firebase_api_key">API Key <span class="required">*</span></label></th>
                            <td>
                                <input type="text" id="firebase_api_key" name="otp_lead_settings[firebase_api_key]"
                                       value="<?php echo esc_attr($settings['firebase_api_key'] ?? ''); ?>"
                                       class="regular-text" placeholder="AIzaSy..." />
                            </td>
                        </tr>
                        <tr>
                            <th><label for="firebase_auth_domain">Auth Domain <span class="required">*</span></label></th>
                            <td>
                                <input type="text" id="firebase_auth_domain" name="otp_lead_settings[firebase_auth_domain]"
                                       value="<?php echo esc_attr($settings['firebase_auth_domain'] ?? ''); ?>"
                                       class="regular-text" placeholder="your-project.firebaseapp.com" />
                            </td>
                        </tr>
                        <tr>
                            <th><label for="firebase_project_id">Project ID <span class="required">*</span></label></th>
                            <td>
                                <input type="text" id="firebase_project_id" name="otp_lead_settings[firebase_project_id]"
                                       value="<?php echo esc_attr($settings['firebase_project_id'] ?? ''); ?>"
                                       class="regular-text" placeholder="your-project-id" />
                            </td>
                        </tr>
                        <tr>
                            <th><label for="firebase_app_id">App ID <span class="required">*</span></label></th>
                            <td>
                                <input type="text" id="firebase_app_id" name="otp_lead_settings[firebase_app_id]"
                                       value="<?php echo esc_attr($settings['firebase_app_id'] ?? ''); ?>"
                                       class="regular-text" placeholder="1:xxx:web:xxx" />
                            </td>
                        </tr>
                    </table>
                    <div class="otp-info-box">
                        <strong>&#9888;&#65039; Firebase Setup Steps:</strong>
                        <ol>
                            <li>Firebase Console &rarr; Authentication &rarr; Sign-in method</li>
                            <li>Enable <strong>Phone</strong> provider</li>
                            <li>Add your domain under Authorized domains</li>
                        </ol>
                    </div>
                </div>
            </div>

            <!-- Lead & Notification Section -->
            <div class="otp-admin-card">
                <div class="otp-card-header">
                    <span class="otp-card-icon">&#128231;</span>
                    <h2>Lead & Notification Settings</h2>
                </div>
                <div class="otp-card-body">
                    <table class="form-table">
                        <tr>
                            <th><label for="notification_email">Notification Email <span class="required">*</span></label></th>
                            <td>
                                <input type="email" id="notification_email" name="otp_lead_settings[notification_email]"
                                       value="<?php echo esc_attr($settings['notification_email'] ?? ''); ?>"
                                       class="regular-text" placeholder="you@yourdomain.com" />
                                <p class="description">You will receive an email notification for every new lead.</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="lead_webhook_url">Webhook / API URL</label></th>
                            <td>
                                <input type="url" id="lead_webhook_url" name="otp_lead_settings[lead_webhook_url]"
                                       value="<?php echo esc_attr($settings['lead_webhook_url'] ?? ''); ?>"
                                       class="regular-text" placeholder="https://your-crm.com/api/leads" />
                                <p class="description">Your CRM API endpoint (optional)</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="lead_api_key">API Key / Token</label></th>
                            <td>
                                <input type="text" id="lead_api_key" name="otp_lead_settings[lead_api_key]"
                                       value="<?php echo esc_attr($settings['lead_api_key'] ?? ''); ?>"
                                       class="regular-text" placeholder="Bearer token or API key" />
                            </td>
                        </tr>
                        <tr>
                            <th><label for="lead_source">Lead Source</label></th>
                            <td>
                                <input type="text" id="lead_source" name="otp_lead_settings[lead_source]"
                                       value="<?php echo esc_attr($settings['lead_source'] ?? 'Website'); ?>"
                                       class="regular-text" placeholder="Website" />
                            </td>
                        </tr>
                        <tr>
                            <th><label for="success_message">Success Message</label></th>
                            <td>
                                <textarea id="success_message" name="otp_lead_settings[success_message]"
                                          class="regular-text" rows="2"><?php echo esc_textarea($settings['success_message'] ?? 'Your form has been submitted successfully! Our team will contact you soon.'); ?></textarea>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Shortcode Usage -->
            <div class="otp-admin-card">
                <div class="otp-card-header">
                    <span class="otp-card-icon">&#128203;</span>
                    <h2>Shortcode & Class Usage</h2>
                </div>
                <div class="otp-card-body">
                    <div class="otp-shortcode-examples">
                        <div class="otp-shortcode-item">
                            <strong>Basic Button:</strong>
                            <code>[otp_lead_button]</code>
                        </div>
                        <div class="otp-shortcode-item">
                            <strong>Custom Text:</strong>
                            <code>[otp_lead_button text="Call Us Now"]</code>
                        </div>
                        <div class="otp-shortcode-item">
                            <strong>Large Button:</strong>
                            <code>[otp_lead_button text="Free Demo" size="large"]</code>
                        </div>
                        <div class="otp-shortcode-item">
                            <strong>Custom button/link:</strong>
                            <code>class="otp-lead-open"</code>
                        </div>
                    </div>
                    <div class="otp-info-box otp-info-green" style="margin-top:16px;">
                        <strong>&#128161; Trigger popup from any button or link:</strong><br>
                        Just add the <code>otp-lead-open</code> class to any existing button or link — the popup will open automatically!<br><br>
                        <strong>Example (Elementor):</strong><br>
                        <code>class="elementor-button elementor-size-sm otp-lead-open"</code>
                    </div>
                </div>
            </div>

        </div>

        <?php submit_button('Save Settings', 'primary large', 'submit', true, ['style' => 'font-size: 16px; padding: 10px 30px;']); ?>
    </form>
</div>

<style>
.otp-admin-wrap { max-width: 1100px; }
.otp-admin-header { display: flex; align-items: center; gap: 16px; margin: 20px 0 30px; padding: 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; color: white; }
.otp-admin-logo { font-size: 48px; }
.otp-admin-header h1 { color: white; margin: 0; font-size: 28px; }
.otp-admin-subtitle { color: rgba(255,255,255,0.85); margin: 4px 0 0; font-size: 15px; }
.otp-admin-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
.otp-admin-grid .otp-admin-card:last-child { grid-column: 1 / -1; }
.otp-admin-card { background: white; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.08); overflow: hidden; }
.otp-card-header { display: flex; align-items: center; gap: 12px; padding: 18px 24px; background: #f8f9fa; border-bottom: 1px solid #e9ecef; }
.otp-card-icon { font-size: 24px; }
.otp-card-header h2 { margin: 0; font-size: 18px; color: #333; }
.otp-card-body { padding: 24px; }
.otp-help-text { color: #666; margin-top: 0; padding: 10px; background: #f8f9fa; border-left: 3px solid #667eea; border-radius: 4px; }
.otp-info-box { background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; padding: 16px; margin-top: 20px; }
.otp-info-box.otp-info-green { background: #e8f5e9; border-color: #4caf50; }
.otp-info-box ol { margin: 8px 0 0 20px; }
.otp-shortcode-examples { display: flex; flex-direction: column; gap: 12px; }
.otp-shortcode-item { display: flex; align-items: center; gap: 16px; padding: 12px; background: #f8f9fa; border-radius: 8px; }
.otp-shortcode-item strong { min-width: 160px; color: #555; font-size: 13px; }
.otp-shortcode-item code { background: #2d3748; color: #e2e8f0; padding: 6px 12px; border-radius: 6px; font-size: 13px; }
.required { color: red; }
.form-table td input.regular-text, .form-table td textarea.regular-text { width: 100%; max-width: 500px; }
</style>
