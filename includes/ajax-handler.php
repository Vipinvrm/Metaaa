<?php
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_otp_submit_lead', 'otp_submit_lead_handler');
add_action('wp_ajax_nopriv_otp_submit_lead', 'otp_submit_lead_handler');

function otp_submit_lead_handler() {
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'otp_lead_nonce')) {
        wp_send_json_error(['message' => 'Security check failed']);
    }

    $name     = sanitize_text_field($_POST['name'] ?? '');
    $phone    = sanitize_text_field($_POST['phone'] ?? '');
    $page_url = sanitize_text_field($_POST['page_url'] ?? '');

    if (empty($name) || empty($phone)) {
        wp_send_json_error(['message' => 'Name and phone are required']);
    }

    $settings        = get_option('otp_lead_settings', []);
    $webhook_url     = $settings['lead_webhook_url'] ?? '';
    $api_key         = $settings['lead_api_key'] ?? '';
    $source          = $settings['lead_source'] ?? 'Website';
    $success_message = $settings['success_message'] ?? 'Your form has been submitted successfully!';
    $notify_email    = $settings['notification_email'] ?? '';

    $lead_data = [
        'name'      => $name,
        'phone'     => $phone,
        'source'    => $source,
        'verified'  => true,
        'timestamp' => gmdate('c'),
        'page_url'  => $page_url,
    ];

    // 1. Send to webhook / CRM
    if (!empty($webhook_url)) {
        $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json'];
        if (!empty($api_key)) $headers['Authorization'] = 'Bearer ' . $api_key;
        $response = wp_remote_post($webhook_url, [
            'headers' => $headers,
            'body'    => wp_json_encode($lead_data),
            'timeout' => 15,
        ]);
        if (is_wp_error($response)) {
            error_log('OTP Lead - Webhook Error: ' . $response->get_error_message());
        }
    }

    // 2. Save to database
    otp_save_lead_to_db($lead_data);

    // 3. Send email notification
    if (!empty($notify_email)) {
        otp_send_lead_email($notify_email, $name, $phone, $source, $page_url);
    }

    wp_send_json_success([
        'message' => $success_message,
        'name'    => $name,
        'phone'   => $phone,
    ]);
}

// ============ EMAIL NOTIFICATION ============
function otp_send_lead_email($to, $name, $phone, $source, $page_url) {
    $site_name = get_bloginfo('name');
    $time      = current_time('d M Y, h:i A');

    $subject = "New Lead - {$name} | {$site_name}";

    $message = "
    <html>
    <body style='margin:0;padding:0;background:#f4f6f9;font-family:Arial,sans-serif;'>
      <table width='100%' cellpadding='0' cellspacing='0' style='background:#f4f6f9;padding:30px 0;'>
        <tr><td align='center'>
          <table width='560' cellpadding='0' cellspacing='0' style='background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);'>

            <!-- Header -->
            <tr>
              <td style='background:linear-gradient(135deg,#667eea,#764ba2);padding:28px 32px;text-align:center;'>
                <div style='font-size:36px;margin-bottom:8px;'>&#128276;</div>
                <h1 style='color:white;margin:0;font-size:22px;font-weight:700;'>New Lead Received!</h1>
                <p style='color:rgba(255,255,255,0.85);margin:6px 0 0;font-size:14px;'>{$site_name}</p>
              </td>
            </tr>

            <!-- Lead Details -->
            <tr>
              <td style='padding:32px;'>
                <p style='color:#555;font-size:15px;margin:0 0 24px;'>A new verified lead has been submitted. Details below:</p>

                <table width='100%' cellpadding='0' cellspacing='0'>
                  <tr>
                    <td style='padding:14px 16px;background:#f8f9ff;border-radius:8px;margin-bottom:10px;display:block;'>
                      <span style='font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;'>&#128100; Name</span><br>
                      <strong style='font-size:18px;color:#333;'>{$name}</strong>
                    </td>
                  </tr>
                  <tr><td style='height:10px;'></td></tr>
                  <tr>
                    <td style='padding:14px 16px;background:#f0fff4;border-radius:8px;'>
                      <span style='font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;'>&#128241; Phone</span><br>
                      <strong style='font-size:22px;color:#2ecc71;'>{$phone}</strong>
                    </td>
                  </tr>
                  <tr><td style='height:10px;'></td></tr>
                  <tr>
                    <td style='padding:14px 16px;background:#fff8e1;border-radius:8px;'>
                      <span style='font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;'>&#128202; Source</span><br>
                      <strong style='font-size:15px;color:#333;'>{$source}</strong>
                    </td>
                  </tr>
                  <tr><td style='height:10px;'></td></tr>
                  <tr>
                    <td style='padding:14px 16px;background:#f8f9fa;border-radius:8px;'>
                      <span style='font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;'>&#128336; Time</span><br>
                      <strong style='font-size:15px;color:#333;'>{$time}</strong>
                    </td>
                  </tr>
                  <tr><td style='height:10px;'></td></tr>
                  <tr>
                    <td style='padding:14px 16px;background:#f8f9fa;border-radius:8px;'>
                      <span style='font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;'>&#127760; Page</span><br>
                      <a href='{$page_url}' style='font-size:13px;color:#667eea;word-break:break-all;'>{$page_url}</a>
                    </td>
                  </tr>
                </table>

                <div style='margin-top:24px;padding:14px 16px;background:#eef2ff;border-radius:8px;border-left:4px solid #667eea;'>
                  &#9989; <strong>OTP Verified</strong> — This is a genuine lead with a verified phone number.
                </div>
              </td>
            </tr>

            <!-- Footer -->
            <tr>
              <td style='background:#f8f9fa;padding:16px 32px;text-align:center;border-top:1px solid #eee;'>
                <p style='color:#aaa;font-size:12px;margin:0;'>OTP Lead Capture Pro | {$site_name}</p>
              </td>
            </tr>

          </table>
        </td></tr>
      </table>
    </body>
    </html>
    ";

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $site_name . ' <' . get_option('admin_email') . '>',
    ];

    wp_mail($to, $subject, $message, $headers);
}

// ============ SAVE TO DATABASE ============
function otp_save_lead_to_db($data) {
    global $wpdb;
    $table = $wpdb->prefix . 'otp_leads';

    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(200) NOT NULL,
        phone varchar(20) NOT NULL,
        source varchar(100),
        page_url text,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    $wpdb->insert($table, [
        'name'     => $data['name'],
        'phone'    => $data['phone'],
        'source'   => $data['source'],
        'page_url' => $data['page_url'] ?? '',
    ]);
}

// ============ LEADS ADMIN PAGE ============
function otp_leads_list_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'otp_leads';

    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
    $leads = $table_exists
        ? $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC LIMIT 500")
        : [];

    $total = count($leads);
    $today = array_filter($leads, fn($l) => date('Y-m-d', strtotime($l->created_at)) === date('Y-m-d'));
    $today_count = count($today);
    ?>
    <div class="wrap" style="max-width:1100px;">

        <!-- Header -->
        <div style="display:flex;align-items:center;gap:16px;margin:20px 0 24px;padding:24px;background:linear-gradient(135deg,#667eea,#764ba2);border-radius:12px;color:white;">
            <div style="font-size:42px;">&#128202;</div>
            <div>
                <h1 style="color:white;margin:0;font-size:24px;">Captured Leads</h1>
                <p style="color:rgba(255,255,255,0.85);margin:4px 0 0;font-size:14px;">OTP Verified — Genuine Leads</p>
            </div>
        </div>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
            <div style="background:white;border-radius:10px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,0.07);text-align:center;">
                <div style="font-size:36px;font-weight:800;color:#667eea;"><?php echo $total; ?></div>
                <div style="color:#888;font-size:14px;margin-top:4px;">Total Leads</div>
            </div>
            <div style="background:white;border-radius:10px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,0.07);text-align:center;">
                <div style="font-size:36px;font-weight:800;color:#2ecc71;"><?php echo $today_count; ?></div>
                <div style="color:#888;font-size:14px;margin-top:4px;">Today's Leads</div>
            </div>
            <div style="background:white;border-radius:10px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,0.07);text-align:center;">
                <div style="font-size:36px;font-weight:800;color:#f39c12;">&#9989;</div>
                <div style="color:#888;font-size:14px;margin-top:4px;">All OTP Verified</div>
            </div>
        </div>

        <?php if (empty($leads)): ?>
            <div style="background:white;border-radius:12px;padding:48px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,0.07);">
                <div style="font-size:48px;margin-bottom:16px;">&#128237;</div>
                <h3 style="color:#555;margin:0 0 8px;">No Leads Yet</h3>
                <p style="color:#888;">Add a button with the shortcode and capture your first lead!</p>
                <code style="background:#f4f6f9;padding:8px 16px;border-radius:6px;font-size:14px;">[otp_lead_button text="Contact Us"]</code>
            </div>
        <?php else: ?>

        <!-- Leads Table -->
        <div style="background:white;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.07);overflow:hidden;">
            <table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr style="background:#f8f9fa;border-bottom:2px solid #eee;">
                        <th style="padding:14px 16px;text-align:left;font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;">#</th>
                        <th style="padding:14px 16px;text-align:left;font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;">&#128100; Name</th>
                        <th style="padding:14px 16px;text-align:left;font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;">&#128241; Phone</th>
                        <th style="padding:14px 16px;text-align:left;font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;">&#128202; Source</th>
                        <th style="padding:14px 16px;text-align:left;font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;">&#127760; Page</th>
                        <th style="padding:14px 16px;text-align:left;font-size:12px;color:#888;text-transform:uppercase;letter-spacing:0.5px;">&#128336; Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leads as $i => $lead):
                        $bg = $i % 2 === 0 ? '#ffffff' : '#fafbff';
                        $page_path = parse_url($lead->page_url, PHP_URL_PATH) ?: '/';
                        $date = date('d M Y', strtotime($lead->created_at));
                        $time = date('h:i A', strtotime($lead->created_at));
                    ?>
                    <tr style="background:<?php echo $bg; ?>;border-bottom:1px solid #f0f0f0;">
                        <td style="padding:14px 16px;color:#bbb;font-size:13px;"><?php echo $lead->id; ?></td>
                        <td style="padding:14px 16px;">
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div style="width:36px;height:36px;background:linear-gradient(135deg,#667eea,#764ba2);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:14px;flex-shrink:0;">
                                    <?php echo strtoupper(mb_substr($lead->name, 0, 1)); ?>
                                </div>
                                <strong style="color:#333;font-size:14px;"><?php echo esc_html($lead->name); ?></strong>
                            </div>
                        </td>
                        <td style="padding:14px 16px;">
                            <a href="tel:<?php echo esc_attr($lead->phone); ?>" style="color:#2ecc71;font-weight:700;font-size:15px;text-decoration:none;">
                                <?php echo esc_html($lead->phone); ?>
                            </a>
                        </td>
                        <td style="padding:14px 16px;">
                            <span style="background:#eef2ff;color:#667eea;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                                <?php echo esc_html($lead->source); ?>
                            </span>
                        </td>
                        <td style="padding:14px 16px;color:#888;font-size:12px;" title="<?php echo esc_attr($lead->page_url); ?>">
                            <?php echo esc_html($page_path); ?>
                        </td>
                        <td style="padding:14px 16px;">
                            <div style="color:#333;font-size:13px;"><?php echo $date; ?></div>
                            <div style="color:#aaa;font-size:12px;"><?php echo $time; ?></div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p style="color:#aaa;font-size:12px;margin-top:12px;text-align:right;">
            Showing last <?php echo $total; ?> leads | Database table: <code><?php echo $wpdb->prefix; ?>otp_leads</code>
        </p>

        <?php endif; ?>
    </div>
    <?php
}
