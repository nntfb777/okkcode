<?php
function theme_styles(){ 
	wp_enqueue_style('wordpress-alert', get_stylesheet_directory_uri() . '/assets/alert/css/cf7simplepopup-core.css', array(), 1, 'all' );
}
add_action('wp_print_styles', 'theme_styles',99);

function theme_js() {
    wp_enqueue_script('wordpress-jquery_alert_main', get_stylesheet_directory_uri() . '/assets/alert/js/sweetalert2.all.min.js','','',true);
    if (class_exists('WPCF7')) {
      wp_enqueue_script('wordpress-jquery_alert', get_stylesheet_directory_uri() . '/assets/alert/js/cf7simplepopup-core.js','','',true);
    }
}
add_action('wp_enqueue_scripts', 'theme_js');

// Tạo menu
add_action('admin_menu', function() {
    add_menu_page(
        'Quản lý mã CODE',
        'Mã xác thực',
        'manage_options', // <-- Quan trọng
        'verification-codes',
        'render_verification_code_page',
        'dashicons-shield',
        25
    );
    add_submenu_page(
        'verification-codes',
         'Nhập / Xuất CSV', 
         'Nhập / Xuất CSV', 
         'manage_options', 
         'verification-codes-csv', 
         'render_verification_csv_page'
    );
    add_submenu_page(
        'verification-codes',              
        'Cài đặt Thông báo AJAX',         
        'Cài đặt Thông báo',               
        'manage_options',
        'ajax-message-settings',           
        'render_ajax_message_settings_page'
    );
	add_submenu_page(
        'verification-codes',
        'Lịch sử xác thực',
        'Lịch sử nhập CODE',
        'manage_options',
        'verification-history',
        'render_verification_history_page'
    );
});


function render_verification_code_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'verification_codes';
    $codes = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC");

    // Xử lý xóa mã nếu có yêu cầu từ form
    if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['code_id'])) {
        $code_id = intval($_GET['code_id']);
        $wpdb->delete($table, ['id' => $code_id]);
        wp_redirect(admin_url('admin.php?page=verification-codes&status=deleted'));
        exit;
    }

    // Xử lý thêm mã mới
    if (isset($_POST['add_manual_code'])) {
        $new_code = strtoupper(sanitize_text_field($_POST['manual_code']));
        if (!empty($new_code)) {
            $exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE code = %s", $new_code));
            if (!$exists) {
                $wpdb->insert($table, ['code' => $new_code, 'used' => 0]);
                wp_redirect(admin_url('admin.php?page=verification-codes&status=success&code=' . urlencode($new_code)));
                exit;
            } else {
                wp_redirect(admin_url('admin.php?page=verification-codes&status=exists&code=' . urlencode($new_code)));
                exit;
            }
        }
    }

    ?>
    <div class="wrap">
        <h1>Quản lý mã xác thực</h1> 
        <form method="post" style="margin-bottom: 20px;">
            <input type="text" name="manual_code" placeholder="Nhập mã mới (ví dụ: ABC123)" required>
            <input type="submit" name="add_manual_code" class="button button-secondary" value="➕ Thêm mã">
        </form>
		
        <?php 
            if (isset($_GET['status'])) {
                $code = esc_html($_GET['code']);
                if ($_GET['status'] === 'success') {
                    echo '<div class="notice notice-success"><p>✅ Đã thêm mã <strong>' . $code . '</strong>.</p></div>';
                } elseif ($_GET['status'] === 'exists') {
                    echo '<div class="notice notice-error"><p>⚠️ Mã <strong>' . $code . '</strong> đã tồn tại.</p></div>';
                } elseif ($_GET['status'] === 'deleted') {
                    echo '<div class="notice notice-success"><p>✅ Đã xóa mã thành công.</p></div>';
                }
            }
			// Xử lý xóa nhiều mã nếu submit
if (isset($_POST['delete_selected_codes']) && !empty($_POST['code_ids'])) {
    global $wpdb;
    $table = $wpdb->prefix . 'verification_codes';

    $code_ids = array_map('intval', $_POST['code_ids']);
    if (!empty($code_ids)) {
        $placeholders = implode(',', array_fill(0, count($code_ids), '%d'));
        $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id IN ($placeholders)", ...$code_ids));
        
		 // Redirect về trang hiện tại với thông báo thành công
        wp_redirect(admin_url('admin.php?page=verification-codes&deleted_count=' . count($code_ids)));
        exit; // rất quan trọng phải exit sau redirect
		
		if (isset($_GET['deleted_count'])) {
    		$count = intval($_GET['deleted_count']);
    		if ($count > 0) {
        		echo '<div class="notice notice-success is-dismissible"><p>✅ Đã xóa ' . $count . ' mã.</p></div>';
	    	}
		}
    }
}

        ?>
        
		<form method="post" onsubmit="return confirm('Bạn có chắc chắn muốn xóa các mã đã chọn?');">

<table class="widefat striped">
    <thead>
        <tr>
            <th><input type="checkbox" id="check_all"></th>
            <th>STT</th>
            <th>Mã</th>
            <th>Đã dùng?</th>
<!--             <th>Hành động</th> -->
        </tr>
    </thead>
    <tbody>
        <?php $i=0; foreach ($codes as $code): $i++; ?>
        <tr>
            <td><input type="checkbox" name="code_ids[]" value="<?php echo intval($code->id); ?>"></td>
            <td><?php echo $i; ?></td>
            <td><?php echo esc_html($code->code); ?></td>
            <td><?php echo $code->used ? '✅ Đã dùng' : '❌ Chưa dùng'; ?></td>
            <td>
<!--                 <a href="<?php echo admin_url('admin.php?page=verification-codes&action=delete&code_id=' . $code->id); ?>" onclick="return confirm('Bạn có chắc chắn muốn xóa mã này?');" class="button button-small button-secondary">Xóa</a> -->
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<input type="submit" name="delete_selected_codes" class="button button-danger" value="Xóa các mã đã chọn">

</form>

<script>
jQuery(document).ready(function($) {
    $('#check_all').on('change', function() {
        $('input[name="code_ids[]"]').prop('checked', this.checked);
    });
});
</script>

    </div>
    <?php
}


function render_verification_csv_page() {
    ?>
    <div class="wrap">
        <h1>📂 Nhập / Xuất Mã Xác Thực</h1>

        <style>
            #progress-bar {
                width: 100%;
                background: #f3f3f3;
                height: 25px;
                border-radius: 5px;
                overflow: hidden;
                margin: 10px 0;
            }
            #progress-bar-fill {
                height: 100%;
                background: #007cba;
                width: 0%;
                color: #fff;
                text-align: center;
                line-height: 25px;
                transition: width 0.4s ease;
            }
        </style>

        <button id="export_csv_btn" class="button button-primary">⬇️ Xuất CSV</button>

        <hr>

        <h2>⬆️ Nhập Mã từ CSV</h2>
        <input type="file" id="import_csv_file">
        <button id="import_csv_btn" class="button">Bắt đầu nhập</button>

        <div id="progress-bar" style="display:none;">
            <div id="progress-bar-fill">0%</div>
        </div>

        <div id="csv_result"></div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        $('#export_csv_btn').click(function() {
            window.location.href = ajaxurl + '?action=export_verification_csv';
        });

        $('#import_csv_btn').click(function() {
            var file_data = $('#import_csv_file').prop('files')[0];
            if (!file_data) {
                alert('Vui lòng chọn file CSV!');
                return;
            }

            var form_data = new FormData();
            form_data.append('file', file_data);
            form_data.append('action', 'import_verification_csv');

            $('#progress-bar').show();
            $('#progress-bar-fill').width('0%').text('0%');
            $('#csv_result').html('');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: form_data,
                contentType: false,
                processData: false,
                xhr: function() {
                    var xhr = $.ajaxSettings.xhr();
                    if (xhr.upload) {
                        xhr.upload.addEventListener('progress', function(e) {
                            if (e.lengthComputable) {
                                var percent = Math.round((e.loaded / e.total) * 100);
                                $('#progress-bar-fill').width(percent + '%').text(percent + '%');
                            }
                        }, false);
                    }
                    return xhr;
                },
                success: function(res) {
                    $('#csv_result').html(res);
                    $('#progress-bar-fill').width('100%').text('100%');
                }
            });
        });
    });
    </script>
    <?php
}

// 3. Tạo bảng khi kích hoạt theme
function create_verification_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'verification_codes';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(20) NOT NULL UNIQUE,
        used TINYINT DEFAULT 0
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
add_action('after_switch_theme', 'create_verification_table');

// 4. Xuất CSV

add_action('wp_ajax_export_verification_csv', function() {
    global $wpdb;
    $table = $wpdb->prefix . 'verification_codes';
    $codes = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC");

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="ma_xac_thuc.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, [ 'Code', 'Used']);

    foreach ($codes as $code) {
        fputcsv($output, [ $code->code, $code->used]);
    }
    fclose($output);
    exit;
});

add_action('wp_ajax_import_verification_csv', function() {


    global $wpdb;
    $table = $wpdb->prefix . 'verification_codes';

    // Kiểm tra file CSV hợp lệ
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo '❌ Lỗi khi tải file lên.';
        wp_die();
    }

    $handle = fopen($_FILES['file']['tmp_name'], 'r');
    if (!$handle) {
        echo '❌ Không thể đọc file CSV.';
        wp_die();
    }

    $row = 0;
    $added = 0;
    $updated = 0;
    $errors = [];

    // Đọc file CSV và xử lý từng dòng
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $row++;

        // Bỏ qua dòng tiêu đề
        if ($row === 1) continue;

        // Kiểm tra số lượng cột và mã code
        if (empty($data) || !isset($data[1]) || trim($data[1]) === '') {
            $data[1] = 0;
        }

        $code = strtoupper(trim($data[0]));


        // Thêm hoặc cập nhật mã
        $exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE code = %s", $code));
        if ($exists) {
            $wpdb->update($table, ['used' => 0], ['code' => $code]);
            $updated++;
        } else {
            $wpdb->insert($table, ['code' => $code, 'used' => 0]);
            $added++;
        }

        // Optionally, send progress updates using JavaScript (AJAX)
        if ($row % 10 == 0) {
            // Update progress (or simply log)
            // Example: echo "<script>progressUpdate($row, $totalRows);</script>";
        }
    }

    fclose($handle);

    // Hiển thị kết quả
    echo "<div class='notice notice-success'><p>✅ Đã thêm <strong>$added</strong> mã mới, cập nhật <strong>$updated</strong> mã cũ.</p></div>";

    if (!empty($errors)) {
        echo "<div class='notice notice-warning'><ul><li>" . implode("</li><li>", $errors) . "</li></ul></div>";
    }

    wp_die();
});
add_action('init', function() {
    if (!session_id()) {
        session_start();
    }
});
add_shortcode('form-main', function () {
   if (!session_id()) session_start();

    $should_generate_new_captcha = false;

    if (isset($_POST['captcha_submit'])) {
        $input = trim($_POST['captcha_input']);
        if (strcasecmp($input, $_SESSION['captcha_code']) === 0) {
            unset($_SESSION['captcha_code']);
            $should_generate_new_captcha = true;
            // Xử lý khi CAPTCHA đúng (ví dụ: lưu form, chuyển trang...)
        } else {
            $should_generate_new_captcha = true;
            // Xử lý khi CAPTCHA sai (hiện lỗi, giữ form...)
        }
    }

    // Luôn tạo mã CAPTCHA mới mỗi lần tải trang
    $captcha_code = substr(str_shuffle("ABCDEFGHJKLMNPQRSTUVWXYZ23456789"), 0, 5);
    $_SESSION['captcha_code'] = $captcha_code;

    $width = 150;
    $height = 50;
    $image = imagecreatetruecolor($width, $height);
    $bg_color = imagecolorallocate($image, 255, 255, 255);
    $text_color = imagecolorallocate($image, 255, 255, 255);
    $stroke_color = imagecolorallocate($image, 0, 0, 0);
    $shadow_color = imagecolorallocate($image, 0, 0, 0);
    $line_color = imagecolorallocate($image, 100, 100, 100);
    imagefill($image, 0, 0, $bg_color);

    for ($i = 0; $i < 5; $i++) {
        imageline($image, rand(0, $width), rand(0, $height),
                  rand(0, $width), rand(0, $height), $line_color);
    }

    $font_path = get_stylesheet_directory() . '/assets/font/Poppins-Medium.ttf';
    $x = 10; $y = 35; $font_size = 24;

    for ($i = 0; $i < strlen($captcha_code); $i++) {
        imagettftext($image, $font_size, 0, $x + 3, $y + 3, $shadow_color, $font_path, $captcha_code[$i]);
        imagettftext($image, $font_size, 0, $x - 1, $y - 1, $stroke_color, $font_path, $captcha_code[$i]);
        imagettftext($image, $font_size, 0, $x + 1, $y - 1, $stroke_color, $font_path, $captcha_code[$i]);
        imagettftext($image, $font_size, 0, $x - 1, $y + 1, $stroke_color, $font_path, $captcha_code[$i]);
        imagettftext($image, $font_size, 0, $x + 1, $y + 1, $stroke_color, $font_path, $captcha_code[$i]);
        imagettftext($image, $font_size, 0, $x, $y, $text_color, $font_path, $captcha_code[$i]);
        $x += 22;
    }

    ob_start();
    imagepng($image);
    $image_data = ob_get_clean();
    imagedestroy($image);
    $captcha_base64 = 'data:image/png;base64,' . base64_encode($image_data);
    $opt = function($key, $default = '') {
        return get_option($key, $default);
    };
    ob_start(); ?>
    <div class="form-container">
        <form id="captchaForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="account">Tên tài khoản</label>
                    <input type="text" id="account" name="account" required>
                </div>
                <div class="form-group">
                    <label for="promo-info">Nhập mã CODE</label>
                    <input type="text" id="promo-info" name="promo-info" required>
                </div>
                <div class="form-group">
                    <label for="captcha">Mã Xác Thực</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <img src="<?php echo $captcha_base64; ?>" alt="captcha" >
                        <input type="text" name="captcha_input" id="captcha_input" placeholder="Nhập mã" required>
                    </div>
                </div>
            </div>
            <button type="submit" class="submit-btn" style="margin-top: 15px;">XÁC THỰC</button>
        </form>
    </div>
    <script>
   
    </script>
    <script> 
        jQuery(document).ready(function ($) {
            $('#captchaForm').on('submit', function (e) {
                e.preventDefault();
                  let account = $('#account').val();
                  let promoInfo = $('#promo-info').val();
                  let captcha = $('#captcha_input').val();
  					const regex = /^[a-zA-Z0-9_]+$/;

                  if (!regex.test(account)) {
                      Swal.fire('❌ Lỗi', "<?php echo $opt('ajax_msg_user_not', '')?>" , 'error');
                      return;
                  }
  
                  if (!regex.test(promoInfo)) {
                      Swal.fire('❌ Lỗi',"<?php echo $opt('ajax_msg_code_not', '')?>", 'error');
                      return;
                  }
  
                  if (captcha === "") {
                          Swal.fire('❌ Lỗi',"<?php echo $opt('ajax_msg_captcha_not', '')?>", 'error');
                      return;
                  }

                $.ajax({
                    type: "POST",
                    url: '/wp-admin/admin-ajax.php',
                    data: {
                        action: 'check_captcha',
                        captcha: captcha,
                        promoInfo: promoInfo,
                        account: account,
                    },
                    dataType: "json",
					
					//hiện popup báo đợi
					beforeSend: function () {
        				Swal.fire({
            				title: '⏳ Mã ngon đang nấu...',
            				text: 'Ní đợi mình chút nhé!',
            				allowOutsideClick: false,
            				didOpen: () => {
                				Swal.showLoading();
            				}
        				});
    				},
					
					
                    success: function (response) {
                        if (response.success) {
                            Swal
                                .fire('✅ Thành công', response.data.message, 'success')
                                .then(function() {
                                    location.reload();
                                });
                        } else {
                            Swal
                                .fire('❌ Lỗi', response.data.message, 'error')
                                .then(function() {
                                    location.reload();
                                });
                        }

                    },
                    error: function () {
                        Swal.fire('Lỗi hệ thống', 'Vui lòng thử lại sau.', 'error');
                    }
                });
            });
        });
    </script>
    <?php return ob_get_clean();
});

add_action('wp_ajax_check_captcha', 'handle_check_captcha');
add_action('wp_ajax_nopriv_check_captcha', 'handle_check_captcha');
//
//
//
//
//
function handle_check_captcha() {
    session_start();
    global $wpdb;

    $captcha = trim($_POST['captcha'] ?? '');
    $input_code = trim($_POST['promoInfo'] ?? '');
    $account_name = trim($_POST['account'] ?? '');

    $opt = function($key, $default = '') {
        return get_option($key, $default);
    };

    // Kiểm tra CAPTCHA
    if (strcasecmp($captcha, $_SESSION['captcha_code'] ?? '') !== 0) {
        unset($_SESSION['captcha_code']);
        wp_send_json_error(['message' => $opt('ajax_msg_captcha_wrong', 'Sai mã xác thực CAPTCHA')]);
        exit;
    }

    $table = $wpdb->prefix . 'verification_codes';

    // Kiểm tra mã tồn tại và chưa dùng
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE code = %s", $input_code));

    if (!$row) {
        wp_send_json_error(['message' => $opt('ajax_msg_code_not_found', 'Mã CODE không tồn tại')]);
        exit;
    }

//     // Kiểm tra trạng thái khóa
//     if ((int)$row->used === 1) {
//         wp_send_json_error(['message' => $opt('ajax_msg_code_used', 'Mã CODE đã được sử dụng')]);
//         exit;
//     }
//     if ((int)$row->used === 2) {
//         wp_send_json_error(['message' => 'Mã CODE đang được xử lý, vui lòng thử lại sau.']);
//         exit;
//     }

//     // Cập nhật trạng thái khóa (đang xử lý)
//     $wpdb->update($table, ['used' => 2], ['code' => $input_code]);

	
	// Cố gắng chiếm quyền xử lý mã (atomic update)
    $updated = $wpdb->query(
        $wpdb->prepare("UPDATE $table SET used = 2 WHERE code = %s AND used = 0", $input_code)
    );

    if ($updated === 0) {
        wp_send_json_error(['message' => 'Mã CODE bị lỗi hoặc có người khác đang sử dụng mã này. Vui lòng nhập lại hoặc sử dụng mã khác.']);
        exit;
    }
	
	//Gửi lên gg
    $google_script_url = $opt('google_script_url', '');

    $response = wp_remote_post($google_script_url, [
        'body' => [
            'name' => $account_name,
            'code' => $input_code
        ]
    ]);

    if (is_wp_error($response)) {
        // Trả lại trạng thái chưa dùng để thử lại sau
        $wpdb->update($table, ['used' => 0], ['code' => $input_code]);
        wp_send_json_error(['message' => $opt('ajax_msg_google_error', 'Không thể gửi dữ liệu đến Google Sheet')]);
    } else {
        // Thành công, đánh dấu đã dùng
        $wpdb->update($table, ['used' => 1], ['code' => $input_code]);
		
		// Thêm dòng lưu lịch sử
    $history_table = $wpdb->prefix . 'verification_history';
    $wpdb->insert($history_table, [
        'account' => $account_name,
        'code' => $input_code,
        'submitted_at' => current_time('mysql'),
    ]);
		
		
        wp_send_json_success(['message' => $opt('ajax_msg_success', 'Xác thực thành công và đã ghi dữ liệu lên Google Sheet!')]);
    }

    unset($_SESSION['captcha_code']);
}


///
//
//
//
//
//
//
//
//
//
function render_ajax_message_settings_page() {
    $fields = [
        'ajax_msg_user_not'  => 'Thông báo nhập sai tài khoản',
        'ajax_msg_code_not'  => 'Thông báo nhập sai mã code',
        'ajax_msg_captcha_not'  => 'Thông báo chưa nhập CAPTCHA',
        'ajax_msg_captcha_wrong'  => 'Thông báo CAPTCHA sai',
        'ajax_msg_code_not_found' => 'Thông báo CODE không tồn tại',
        'ajax_msg_code_used'      => 'Thông báo CODE đã sử dụng',
        'ajax_msg_google_error'   => 'Thông báo lỗi Google Sheet',
        'ajax_msg_success'        => 'Thông báo thành công',
        'google_script_url'        => 'Mã google_script_url',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($fields as $key => $label) {
            if (isset($_POST[$key])) {
                update_option($key, sanitize_text_field($_POST[$key]));
            }
        }
        echo '<div class="updated"><p>Đã lưu các thay đổi!</p></div>';
    }

    ?>
    <div class="wrap">
        <h1>Cài đặt Thông báo </h1>
        <form method="post">
            <table class="form-table">
                <?php foreach ($fields as $key => $label): ?>
                    <tr valign="top">
                        <th scope="row"><?php echo esc_html($label); ?></th>
                        <td><input type="text" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr(get_option($key)); ?>" class="regular-text" /></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php submit_button('Lưu'); ?>
        </form>
    </div>
    <?php
}

function create_verification_history_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'verification_history';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        account VARCHAR(100) NOT NULL,
        code VARCHAR(20) NOT NULL
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
add_action('after_switch_theme', 'create_verification_history_table');



function render_verification_history_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'verification_history';

    // Xử lý xóa (đơn lẻ hoặc hàng loạt)
    if (isset($_POST['delete_records']) && !empty($_POST['record_ids'])) {
        $record_ids = array_map('intval', $_POST['record_ids']);
        $placeholders = implode(',', array_fill(0, count($record_ids), '%d'));
        $wpdb->query(
            $wpdb->prepare("DELETE FROM $table WHERE id IN ($placeholders)", ...$record_ids)
        );
        echo '<div class="notice notice-success is-dismissible"><p>Đã xóa ' . count($record_ids) . ' bản ghi.</p></div>';
    }

    // Xử lý tìm kiếm
    $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';

    $where = '';
    $params = [];
    if ($search) {
        $where = " WHERE account LIKE %s OR code LIKE %s ";
        $search_like = '%' . $wpdb->esc_like($search) . '%';
        $params = [$search_like, $search_like];
    }

    // Lấy toàn bộ dữ liệu không phân trang
    if ($where) {
        $query = $wpdb->prepare("SELECT * FROM $table $where ORDER BY submitted_at ASC", ...$params);
    } else {
        $query = "SELECT * FROM $table ORDER BY submitted_at DESC";
    }
    $records = $wpdb->get_results($query);

    ?>
    <div class="wrap">
        <h1>Lịch sử xác thực</h1>
        <button id="export_history_csv" class="button button-primary" style="margin-bottom:15px;">⬇️ Xuất CSV</button>
        <form method="get" style="margin-bottom: 15px;">
            <input type="hidden" name="page" value="verification-history" />
            <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Tìm theo tài khoản hoặc mã CODE" />
            <button type="submit" class="button">Tìm kiếm</button>
            <?php if ($search): ?>
                <a href="<?php echo admin_url('admin.php?page=verification-history'); ?>" class="button">Xóa</a>
            <?php endif; ?>
        </form>

        <form method="post" onsubmit="return confirm('Bạn có chắc chắn muốn xóa các bản ghi đã chọn?');">
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th style="width: 30px;"><input type="checkbox" id="check_all"></th>
                        <th>STT</th>
                        <th>Tài khoản</th>
                        <th>Mã CODE</th>
                        <th>Thời gian xác thực</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($records) {
                        $i = 0;
                        foreach ($records as $record) {
                            $i++;
                            ?>
                            <tr>
                                <td><input type="checkbox" name="record_ids[]" value="<?php echo intval($record->id); ?>"></td>
                                <td><?php echo esc_html($i); ?></td>
                                <td><?php echo esc_html($record->account); ?></td>
                                <td><?php echo esc_html($record->code); ?></td>
                                <td><?php echo esc_html(date_i18n('d/m/Y H:i:s', strtotime($record->submitted_at))); ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="6" style="text-align:center;">Không có dữ liệu lịch sử</td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>

            <br>
            <input type="submit" name="delete_records" class="button button-danger" value="Xóa các bản ghi đã chọn">
        </form>
    </div>

    <script>
    jQuery(document).ready(function($) {
        $('#export_history_csv').on('click', function() {
            window.location.href = ajaxurl + '?action=export_verification_history_csv';
        });

        $('#check_all').on('change', function() {
            $('input[name="record_ids[]"]').prop('checked', this.checked);
        });
    });
    </script>
    <?php
}


// Xuất file lịch sử
add_action('wp_ajax_export_verification_history_csv', function() {
    

    global $wpdb;
    $table = $wpdb->prefix . 'verification_history';
    $records = $wpdb->get_results("SELECT * FROM $table ORDER BY submitted_at DESC");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=lich_su_xac_thuc.csv');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['STT', 'Thời gian xác thực', 'Tài khoản', 'Mã CODE']);

$counter = 1;
foreach ($records as $record) {
    fputcsv($output, [
        $counter++,           // STT tự tạo bắt đầu từ 1
        date('Y-m-d H:i:s', strtotime($record->submitted_at)),

        $record->account,
        $record->code
    ]);
}

    fclose($output);
    exit;
});
