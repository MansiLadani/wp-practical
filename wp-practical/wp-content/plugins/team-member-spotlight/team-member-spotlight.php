<?php
/**
 * Plugin Name: Team Member Spotlight
 * Description: Manage spotlighted team members in a custom DB table with an admin page, AJAX add, and a shortcode.
 * Version: 1.0.0
 * Author: Your Name
 * Requires at least: 5.2
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

class TeamMemberSpotlight {
    private static $instance = null;
    private $table;

    public static function instance() {
        if (self::$instance === null) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table = $wpdb->prefix . 'team_members';

        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);

        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('wp_ajax_tms_add_member', [$this, 'ajax_add_member']);

        add_shortcode('team_spotlight', [$this, 'shortcode']);
    }

    // ---------------- Activation: create table ----------------
    public function activate() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $table = $this->table;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $sql = "CREATE TABLE $table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            member_name varchar(100) NOT NULL,
            position varchar(100) NOT NULL,
            bio text NOT NULL,
            featured_until datetime NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        dbDelta($sql);
    }

    
    public function deactivate() {
      
    }

    // ---------------- Admin Menu ----------------
    public function admin_menu() {
        add_menu_page(
            'Team Member Spotlight',
            'Team Spotlight',
            'manage_options',
            'team-member-spotlight',
            [$this, 'render_admin_page'],
            'dashicons-groups',
            26
        );
    }

    // ---------------- Admin Page ----------------
    public function render_admin_page() {
        if (!current_user_can('manage_options')) return;
        global $wpdb;
        $members = $wpdb->get_results("SELECT * FROM {$this->table} ORDER BY featured_until DESC, id DESC");
        $nonce = wp_create_nonce('tms_add_member');
        ?>
        <div class="wrap">
            <h1>Team Member Spotlight</h1>

            <h2>Add New Member</h2>
            <form id="tms-add-form" method="post">
                <table class="form-table" role="presentation">
                    <tbody>
                    <tr>
                        <th scope="row"><label for="tms_member_name">Member Name</label></th>
                        <td><input type="text" id="tms_member_name" name="member_name" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tms_position">Position</label></th>
                        <td><input type="text" id="tms_position" name="position" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tms_bio">Bio</label></th>
                        <td><textarea id="tms_bio" name="bio" class="large-text" rows="5" required></textarea></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tms_featured_until">Featured Until</label></th>
                        <td>
                            <input type="datetime-local" id="tms_featured_until" name="featured_until" required>
                            <p class="description">Must be in the future.</p>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <input type="hidden" name="action" value="tms_add_member">
                <input type="hidden" id="tms_nonce" name="tms_nonce" value="<?php echo esc_attr($nonce); ?>">
                <p>
                    <button type="submit" class="button button-primary">Add Member</button>
                    <span id="tms-status" style="margin-left:8px;"></span>
                </p>
            </form>

            <hr>

            <h2>All Team Members</h2>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Featured Until</th>
                        <th>Bio</th>
                    </tr>
                </thead>
                <tbody id="tms-table-body">
                    <?php if ($members): foreach ($members as $m): ?>
                        <tr>
                            <td><?php echo (int) $m->id; ?></td>
                            <td><?php echo esc_html($m->member_name); ?></td>
                            <td><?php echo esc_html($m->position); ?></td>
                            <td><?php echo esc_html($m->featured_until); ?></td>
                            <td><?php echo wp_kses_post(nl2br(esc_html($m->bio))); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="5">No members yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <script>
        (function(){
            const form = document.getElementById('tms-add-form');
            const statusEl = document.getElementById('tms-status');

            function nowLocalISO() {
                const d = new Date();
                const pad = (n)=> String(n).padStart(2,'0');
                return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate())+'T'+pad(d.getHours())+':'+pad(d.getMinutes());
            }

            form.addEventListener('submit', function(e){
                e.preventDefault();
                statusEl.textContent = '';

                const until = document.getElementById('tms_featured_until').value;
                if (!until) { alert('Please choose a Featured Until date/time.'); return; }
                if (until <= nowLocalISO()) {
                    alert('Featured Until must be in the future.');
                    return;
                }

                const data = new FormData(form);
                fetch(ajaxurl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: data
                })
                .then(r => r.json())
                .then(json => {
                    if (json.success) {
                        statusEl.textContent = 'Added!';
                        // Prepend row
                        const m = json.data;
                        const tr = document.createElement('tr');
                        tr.innerHTML =
                            '<td>'+m.id+'</td>'+
                            '<td>'+m.member_name+'</td>'+
                            '<td>'+m.position+'</td>'+
                            '<td>'+m.featured_until+'</td>'+
                            '<td>'+m.bio.replace(/\n/g,'<br>')+'</td>';
                        document.getElementById('tms-table-body').prepend(tr);
                        form.reset();
                    } else {
                        alert(json.data || 'Error adding member.');
                    }
                })
                .catch(()=> alert('Request failed. Please try again.'));
            });
        })();
        </script>
        <?php
    }

 
    public function ajax_add_member() {
        if (!current_user_can('manage_options')) wp_send_json_error('Permission denied.');
        check_ajax_referer('tms_add_member', 'tms_nonce');

        $name   = isset($_POST['member_name']) ? sanitize_text_field(wp_unslash($_POST['member_name'])) : '';
        $pos    = isset($_POST['position'])    ? sanitize_text_field(wp_unslash($_POST['position']))    : '';
        $bio    = isset($_POST['bio'])         ? wp_kses_post(wp_unslash($_POST['bio']))                 : '';
        $until  = isset($_POST['featured_until']) ? sanitize_text_field(wp_unslash($_POST['featured_until'])) : '';

        if (!$name || !$pos || !$bio || !$until) wp_send_json_error('All fields are required.');

        
        $until_mysql = str_replace('T', ' ', $until);
        if (strlen($until_mysql) === 16) $until_mysql .= ':00';

        $until_ts = strtotime($until_mysql);
        if (!$until_ts) wp_send_json_error('Invalid date.');
        
        $now = current_time('timestamp');
        if ($until_ts <= $now) wp_send_json_error('Featured Until must be in the future.');

        global $wpdb;
        $inserted = $wpdb->insert(
            $this->table,
            [
                'member_name'    => $name,
                'position'       => $pos,
                'bio'            => $bio,
                'featured_until' => gmdate('Y-m-d H:i:s', $until_ts - (get_option('gmt_offset') * HOUR_IN_SECONDS)),
            ],
            ['%s','%s','%s','%s']
        );

        if (!$inserted) wp_send_json_error('DB insert failed.');

        $id = $wpdb->insert_id;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table} WHERE id = %d", $id));
        if (!$row) wp_send_json_error('Could not load inserted row.');

        wp_send_json_success([
            'id'             => (int) $row->id,
            'member_name'    => esc_html($row->member_name),
            'position'       => esc_html($row->position),
            'featured_until' => esc_html($row->featured_until),
            'bio'            => esc_html($row->bio),
        ]);
    }

    // ---------------- Shortcode: [team_spotlight count="3" position="developer"] ----------------
    public function shortcode($atts) {
        $atts = shortcode_atts([
            'count'    => 3,
            'position' => '',
        ], $atts, 'team_spotlight');

        $count = max(1, (int) $atts['count']);
        $position = trim(sanitize_text_field($atts['position']));

        global $wpdb;
        $table = $this->table;

        $now_mysql = current_time('mysql'); // site local MySQL time
        if ($position !== '') {
            $sql = $wpdb->prepare(
                "SELECT * FROM $table WHERE featured_until > %s AND position = %s ORDER BY featured_until DESC LIMIT %d",
                $now_mysql,
                $position,
                $count
            );
        } else {
            $sql = $wpdb->prepare(
                "SELECT * FROM $table WHERE featured_until > %s ORDER BY featured_until DESC LIMIT %d",
                $now_mysql,
                $count
            );
        }

        $rows = $wpdb->get_results($sql);
        if (!$rows) return 'No featured members';

        ob_start();
        echo '<div class="team-spotlight"><ul>';
        foreach ($rows as $r) {
            echo '<li class="team-spotlight__item">';
            echo '<strong>' . esc_html($r->member_name) . '</strong> — ' . esc_html($r->position) . '<br>';
            echo '<small>Featured until: ' . esc_html($r->featured_until) . '</small>';
            echo '<div class="team-spotlight__bio">' . wp_kses_post(wpautop(esc_html($r->bio))) . '</div>';
            echo '</li>';
        }
        echo '</ul></div>';
        return ob_get_clean();
    }
}

TeamMemberSpotlight::instance();
