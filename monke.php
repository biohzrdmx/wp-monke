<?php

declare(strict_types = 1);

/**
 * Plugin Name:   Monke
 * Plugin URI:    https://github.com/biohzrdmx/wp-monke
 * Description:   Yet another Mailchimp integration, but this time for developers
 * Version:       1.1.0
 * Requires       PHP: 8.3
 * Author:        biohzrdmx
 * Author         URI: https://github.com/biohzrdmx
 * License:       MIT
 * License URI:   https://mit-license.org/
 */

if( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if (! class_exists('WP_Monke_Plugin') ) {

    class WP_Monke_Plugin {

        public function __construct() {
            $this->hook();
        }

        protected function hook() {
            add_action('admin_menu', function() {
                $page_hook = add_options_page(
                    __('Mailchimp', 'monke'),
                    __('Mailchimp', 'monke'),
                    'manage_options',
                    'monke',
                    fn() => $this->renderOptionsPage(),
                    10
                );
            }, 99);
        }

        protected function renderOptionsPage() {
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( __( 'Not enough permissions', 'monke'), __( 'Error', 'monke'));
            }
            $refresh = $_GET['refresh'] ?? null;
            if ($refresh) {
                delete_transient('mailchimp_audience');
            }
            $has_credentials = defined('MAILCHIMP_API_KEY') && defined('MAILCHIMP_DATACENTER') && defined('MAILCHIMP_AUDIENCE');
            $audience = defined('MAILCHIMP_AUDIENCE') ? $this->getAudience(MAILCHIMP_AUDIENCE) : null;
            $led = sprintf('<span class="led %s"></span>', $has_credentials ? ($audience === null ? 'led-warning' : 'led-success') : 'led-error');
            ?>
                <div class="wrap">
                    <h2><?php _e('Mailchimp'); ?></h2>
                    <p><?php printf('%s%s', $led, $has_credentials ? ($audience ? 'Connected' : 'Invalid credentials') : 'No credentials') ?></p>
                    <?php if ($audience): ?>
                        <div class="card">
                            <h3 class="title"><?php echo $audience['name'] ?></h3>
                            <p><?php echo $audience['stats']['total_contacts'] ?? 0 ?> <?php _e('contact(s)', 'monke') ?></p>
                            <p><?php _e('Subscribe link', 'monke') ?> <a href="<?php echo $audience['subscribe_url_short'] ?? 0 ?>" target="_blank"><?php echo $audience['subscribe_url_short'] ?? 0 ?></a></p>
                            <p>
                                <a class="button-secondary" href="<?php echo admin_url('options-general.php?page=monke&refresh=1') ?>"><?php _e('Refresh', 'monke') ?></a>
                                <a class="button-primary" href="<?php printf('https://%s.admin.mailchimp.com/lists/members/?id=%s', MAILCHIMP_DATACENTER, MAILCHIMP_AUDIENCE) ?>" target="_blank"><?php _e('View in Mailchimp', 'monke') ?></a>
                            </p>
                        </div>
                        <div class="card">
                            <h3 class="title"><?php _e('How to use?', 'monke') ?></h3>
                            <p><?php _e('Simply call the <code>subscribe</code> method of the <code>$wp_mailchimp</code> object, passing the <code>$email</code>, <code>$fields</code> and <code>$tags</code> variables. It returns an <code>array</code> with the newly created contact data:', 'monke') ?></p>
                            <pre>$email = 'chiefwiggum@example.com';
$fields = [
    'FNAME' => 'Clancy',
    'LNAME' => 'Wiggum',
    'PHONE' => '213-555-0123'
];
$tags = ['newsletter', 'landing'];
$result = $wp_mailchimp->subscribe($email, $fields, $tags);</pre>
                            <p><?php _e('If you are calling it from inside a function you will need to import the variable with <code>global $wp_mailchimp</code>.', 'monke') ?></p>
                        </div>
                    <?php endif ?>
                    <?php if(! $has_credentials ): ?>
                        <div class="notice notice-warning inline">
                            <p><?php _e('Missing configuration values.', 'monke') ?></p>
                            <p><?php _e('Please add the <code>MAILCHIMP_API_KEY</code>, <code>MAILCHIMP_DATACENTER</code> and <code>MAILCHIMP_AUDIENCE</code> constants to your <code>wp-config.php</code> file.', 'monke') ?></p>
                        </div>
                    <?php endif ?>
                    <style>
                        .led {
                            display: inline-block;
                            width: 6px;
                            height: 6px;
                            border-radius: 6px;
                            margin-right: 6px;
                            position: relative;
                            top: -2px;
                            margin-left: 0.25rem;
                        }
                        .led.led-warning { background: #FFB900; }
                        .led.led-success { background: #00CC6A; }
                        .led.led-error   { background: #D13438; }
                        pre {
                            background: #F0F0F0;
                            border-radius: 0.25rem;
                            padding: 1rem 1.25rem;
                        }
                        .button-secondary {
                            margin-right: 0.25rem !important;
                        }
                    </style>
                </div>
            <?php
        }

        protected function getAudience(string $audience): array {
            $data = get_transient('mailchimp_audience');
            if ($data === false) {
                $response = $this->apiRequest('GET', "lists/{$audience}?fields=id,name,web_id,stats,subscribe_url_short&include_total_contacts=1");
                $data = $response['data'] ?? '[]';
                set_transient('mailchimp_audience', $data, HOUR_IN_SECONDS);
            }
            return json_decode($data, true);
        }

        public function subscribe(string $email, array $merge_fields = [], array $tags = []): array {
            $audience = defined('MAILCHIMP_AUDIENCE') ? $this->getAudience(MAILCHIMP_AUDIENCE) : null;
            if ($audience) {
                $data = [
                    'email_address' => $email,
                    'status' => 'subscribed',
                ];
                if ($merge_fields) {
                    $data['merge_fields'] = $merge_fields;
                }
                if ($tags) {
                    $data['tags'] = $tags;
                }
                $response = $this->apiRequest('POST', "lists/{$audience['id']}/members", $data);
                $data = $response['data'] ?? '[]';
                return json_decode($data, true);
            } else {
                throw new RuntimeException('Invalid audience');
            }
        }

        protected function apiRequest(string $method, string $endpoint, array $data = []): array {
            $data_center = MAILCHIMP_DATACENTER;
            $api_key = MAILCHIMP_API_KEY;
            $args = [
                'timeout' => 5,
                'headers' => [
                    'Authorization' => "Bearer {$api_key}",
                ],
            ];
            $url = "https://{$data_center}.api.mailchimp.com/3.0/{$endpoint}";
            switch($method) {
                case 'GET':
                    $response = wp_remote_get($url, $args);
                break;
                case 'POST':
                    if ($data) {
                        $args['headers']['Content-Type'] = 'application/json';
                        $args['body'] = json_encode($data);
                    }
                    $response = wp_remote_post($url, $args);
                break;
                case 'PUT':
                    $args['method'] = 'PUT';
                    $response = wp_remote_request($url, $args);
                break;
                default:
                    throw new RuntimeException("Unsupported method: {$method}");
            }
            if ( !is_wp_error($response) ) {
                return [
                    'code' => wp_remote_retrieve_response_code($response),
                    'data' => wp_remote_retrieve_body($response),
                ];
            } else {
                throw new RuntimeException($response->get_error_message());
            }
        }
    }

    $wp_mailchimp = new WP_Monke_Plugin();
}
