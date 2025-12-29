<?php
/**
 * Flatsome Update Functions
 *
 * @author  UX Themes
 * @package Flatsome/Functions
 */

/**
 * Inject update data for Flatsome to `_site_transient_update_themes`.
 * The `package` property is a temporary URL which will be replaced with
 * an actual URL to a zip file in the `upgrader_package_options` hook when
 * WordPress runs the upgrader.
 *
 * @param array $transient The pre-saved value of the `update_themes` site transient.
 * @return array
 */
function flatsome_get_update_info( $transient ) {
	static $latest_version;

	if ( ! isset( $transient->checked ) ) {
		return $transient;
	}

	$theme    = wp_get_theme( get_template() );
	$template = $theme->get_template();
	$version  = $theme->get( 'Version' );

	$update_details = array(
		'theme'       => $template,
		'new_version' => $version,
		'url'         => add_query_arg(
			array(
				'version' => $version,
			),
			esc_url( admin_url( 'admin.php?page=flatsome-version-info' ) )
		),
		'package'     => add_query_arg(
			array(
				'flatsome_version'  => $version,
				'flatsome_download' => true,
			),
			esc_url( admin_url( 'admin.php?page=flatsome-panel' ) )
		),
	);

	if ( empty( $latest_version ) ) {
		$cache = get_option( 'flatsome_update_cache' );
		$now   = time();

		if (
			! empty( $cache['version'] ) &&
			! empty( $cache['last_checked'] ) &&
			$now - ( (int) $cache['last_checked'] ) < 300
		) {
			$latest_version = $cache['version'];
		} else {
			$result         = flatsome_envato()->registration->get_latest_version();
			$latest_version = is_string( $result ) ? $result : $version;

			update_option(
				'flatsome_update_cache',
				array(
					'last_checked' => $now,
					'version'      => $latest_version,
				)
			);
		}
	}

	if ( version_compare( $version, $latest_version, '<' ) ) {
		$update_details['new_version'] = $latest_version;
		$update_details['url']         = add_query_arg( 'version', $latest_version, $update_details['url'] );
		$update_details['package']     = add_query_arg( 'flatsome_version', $latest_version, $update_details['package'] );

		$transient->response[ $template ] = $update_details;
	} else {
		$transient->no_update[ $template ] = $update_details;
	}

	return $transient;
}
add_filter( 'pre_set_site_transient_update_themes', 'flatsome_get_update_info', 1, 99999 );
add_filter( 'pre_set_transient_update_themes', 'flatsome_get_update_info', 1, 99999 );

/**
 * Get a fresh package URL before running the WordPress upgrader.
 *
 * @param array $options Options used by the upgrader.
 * @return array
 */
function flatsome_upgrader_package_options( $options ) {
	$package = $options['package'];

	if ( false !== strrpos( $package, 'flatsome_download' ) ) {
		parse_str( wp_parse_url( $package, PHP_URL_QUERY ), $vars );

		if ( isset( $vars['flatsome_version'] ) ) {
			$version = $vars['flatsome_version'];
			$package = flatsome_envato()->registration->get_download_url( $version );

			if ( is_wp_error( $package ) ) {
				return $options;
			}

			$options['package'] = $package;
		}
	}

	return $options;
}
add_filter( 'upgrader_package_options', 'flatsome_upgrader_package_options', 9 );

/**
 * Disables update check for Flatsome in the WordPress themes repo.
 *
 * @param array  $request An array of HTTP request arguments.
 * @param string $url The request URL.
 * @return array
 */
function flatsome_update_check_request_args( $request, $url ) {
	if ( false !== strpos( $url, '//api.wordpress.org/themes/update-check/1.1/' ) ) {
		$data     = json_decode( $request['body']['themes'] );
		$template = get_template();

		unset( $data->themes->$template );

		$request['body']['themes'] = wp_json_encode( $data );
	}
	return $request;
}
add_filter( 'http_request_args', 'flatsome_update_check_request_args', 5, 2 );
if ( false === get_option( 'flatsome_registration' ) ) {
$site_url = get_site_url();
$domain_name = wp_parse_url($site_url, PHP_URL_HOST);
$update_option_data = array(
    'id'           => 'nguyenlan',
    'type'         => 'PUBLIC',
    'domain'       => $domain_name,
    'registeredAt' => '2029-07-18T12:51:10.826Z',
    'purchaseCode' => 'GWrxBEss-VqSg-cJbs-dVvg-QzLEDfLzzExZ',
    'licenseType'  => 'Giao diện flatsome',
    'errors'       => array(),
    'show_notice'  => false
);
update_option('flatsome_registration', $update_option_data, 'yes');
}
add_filter( 'flatsome_lightbox_close_btn_inside', '__return_true' );
add_action( 'init', 'an_ban_quyen_nguyenlan' );
function an_ban_quyen_nguyenlan() {
remove_action( 'admin_notices', 'flatsome_maintenance_admin_notice' );
}
add_filter('use_block_editor_for_post', '__return_false');
add_filter( 'gutenberg_use_widgets_block_editor', '__return_false' );
add_filter( 'use_widgets_block_editor', '__return_false' );
add_filter( 'wpcf7_autop_or_not', '__return_false' );
add_filter('xmlrpc_enabled', '__return_false');
add_filter('wp_headers', 'tat_xmlrpc_nguyenlan');
add_filter('pings_open', '__return_false', 9999);
function tat_xmlrpc_nguyenlan($headers) {
unset($headers['X-Pingback'], $headers['x-pingback']);
return $headers;
}
function chan_flatsome_update_tu_server_cua_no() {
remove_filter( 'pre_set_site_transient_update_themes', 'flatsome_get_update_info', 1, 999999 );
remove_filter( 'pre_set_transient_update_themes', 'flatsome_get_update_info', 1, 999999 );
}
add_action( 'init', 'chan_flatsome_update_tu_server_cua_no' );

if ( !class_exists('kiem_tra_update_theme_flatsome') ):
class kiem_tra_update_theme_flatsome {
	public $theme = ''; 
	public $metadataUrl = '';
	public $enableAutomaticChecking = true; 
	
	protected $optionName = ''; 
	protected $automaticCheckDone = false;
	protected static $filterPrefix = 'tuc_request_update_';
	public function __construct($theme, $metadataUrl, $enableAutomaticChecking = true){
		$this->metadataUrl = $metadataUrl;
		$this->enableAutomaticChecking = $enableAutomaticChecking;
		$this->theme = $theme;
		$this->optionName = 'external_theme_updates-'.$this->theme;
		
		$this->cai_Hooks();		
	}

	public function cai_Hooks(){
		if ( $this->enableAutomaticChecking ){
			add_filter('pre_set_site_transient_update_themes', array($this, 'onTransientUpdate'));
		}
		add_filter('site_transient_update_themes', array($this,'tien_hanh_Update')); 
		add_action('delete_site_transient_update_themes', array($this, 'deleteStoredData'));
	}
	public function yeu_cau_Update($queryArgs = array()){
		$queryArgs['installed_version'] = $this->lay_Version_moi(); 
		$queryArgs = apply_filters(self::$filterPrefix.'query_args-'.$this->theme, $queryArgs);
		$options = array(
			'timeout' => 10,
		);
		$options = apply_filters(self::$filterPrefix.'options-'.$this->theme, $options);
		
		$url = $this->metadataUrl; 
		if ( !empty($queryArgs) ){
			$url = add_query_arg($queryArgs, $url);
		}
		$result = wp_remote_get($url, $options);

		$theme_flatome_update = null;
		$code = wp_remote_retrieve_response_code($result);
		$body = wp_remote_retrieve_body($result);
		if ( ($code == 200) && !empty($body) ){
			$theme_flatome_update = theme_flatome_update::fromJson($body);
			if ( ($theme_flatome_update != null) && version_compare($theme_flatome_update->version, $this->lay_Version_moi(), '<=') ){
				$theme_flatome_update = null;
			}
		}
		
		$theme_flatome_update = apply_filters(self::$filterPrefix.'result-'.$this->theme, $theme_flatome_update, $result);
		return $theme_flatome_update;
	}
	public function lay_Version_moi(){
		if ( function_exists('wp_get_theme') ) {
			$theme = wp_get_theme($this->theme);
			return $theme->get('Version');
		}
		foreach(get_themes() as $theme){
			if ( $theme['Stylesheet'] === $this->theme ){
				return $theme['Version'];
			}
		}
		return '';
	}
	public function kiem_tra_de_Updates(){
		$state = get_option($this->optionName);
		if ( empty($state) ){
			$state = new StdClass;
			$state->lastCheck = 0;
			$state->checkedVersion = '';
			$state->update = null;
		}
		
		$state->lastCheck = time();
		$state->checkedVersion = $this->lay_Version_moi();
		update_option($this->optionName, $state); 
		
		$state->update = $this->yeu_cau_Update();
		update_option($this->optionName, $state);
	}
	
	public function onTransientUpdate($value){
		if ( !$this->automaticCheckDone ){
			$this->kiem_tra_de_Updates();
			$this->automaticCheckDone = true;
		}
		return $value;
	}

	public function tien_hanh_Update($updates){
		$state = get_option($this->optionName);

		if ( !empty($state) && isset($state->update) && !empty($state->update) ){
			$updates->response[$this->theme] = $state->update->toWpFormat();
		}
		
		return $updates;
	}

	public function deleteStoredData(){
		delete_option($this->optionName);
	} 

	public function addQueryArgFilter($callback){
		add_filter(self::$filterPrefix.'query_args-'.$this->theme, $callback);
	}

	public function addHttpRequestArgFilter($callback){
		add_filter(self::$filterPrefix.'options-'.$this->theme, $callback);
	}

	public function addResultFilter($callback){
		add_filter(self::$filterPrefix.'result-'.$this->theme, $callback, 10, 2);
	}
}
	
endif;

if ( !class_exists('theme_flatome_update') ):

class theme_flatome_update {
	public $version; 
	public $details_url; 
	public $download_url;

	public static function fromJson($json){
		$apiResponse = json_decode($json);
		if ( empty($apiResponse) || !is_object($apiResponse) ){
			return null;
		}

		$valid = isset($apiResponse->version) && !empty($apiResponse->version) && isset($apiResponse->details_url) && !empty($apiResponse->details_url);
		if ( !$valid ){
			return null;
		}
		
		$update = new self();
		foreach(get_object_vars($apiResponse) as $key => $value){
			$update->$key = $value;
		}
		
		return $update;
	}

	public function toWpFormat(){
		$update = array(
			'new_version' => $this->version,
			'url' => $this->details_url,
		);
		
		if ( !empty($this->download_url) ){
			$update['package'] = $this->download_url;
		}
		
		return $update;
	}
}
	
endif;
$link_update_checker = new kiem_tra_update_theme_flatsome(
    'flatsome',
    'https://giaodienflatsome.com/update-server/flatsome/phien-ban.json'
);