<?php
// includes/funciones.php

defined('ABSPATH') || exit;

// Cache helpers (WordPress transients)
if (!function_exists('cvp_cache_get')) {
    function cvp_cache_get($key) { return get_transient($key); }
}
if (!function_exists('cvp_cache_set')) {
    function cvp_cache_set($key, $value, $ttl = 120) { set_transient($key, $value, $ttl); }
}
if (!function_exists('cvp_cache_delete')) {
    function cvp_cache_delete($keys) { foreach ((array)$keys as $k) { delete_transient($k); } }
}

// Crear tablas personalizadas
function clipviews_pro_create_tables() {
	global $wpdb;
	
	$charset_collate = $wpdb->get_charset_collate();
	
	// Tabla de campañas
	$table_campaigns = $wpdb->prefix . 'cvp_campaigns';
	$sql_campaigns = "CREATE TABLE $table_campaigns (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		creator_user_id BIGINT(20) UNSIGNED NOT NULL,
		title VARCHAR(255) NOT NULL,
		cpm_json_by_country LONGTEXT NOT NULL,
		budget_total DECIMAL(10,2) NOT NULL,
		budget_spent DECIMAL(10,2) DEFAULT 0.00,
		status VARCHAR(20) NOT NULL DEFAULT 'active',
		brief LONGTEXT,
		created_at DATETIME NOT NULL,
		updated_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		KEY creator_user_id (creator_user_id),
		KEY status (status)
	) $charset_collate;";
	
	// Tabla de reportes
	$table_reports = $wpdb->prefix . 'cvp_reports';
	$sql_reports = "CREATE TABLE $table_reports (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		campaign_id BIGINT(20) UNSIGNED NOT NULL,
		editor_user_id BIGINT(20) UNSIGNED NOT NULL,
		country VARCHAR(3) NOT NULL,
		views INT(10) UNSIGNED NOT NULL,
		validated_views INT(10) UNSIGNED NOT NULL,
		note TEXT,
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		KEY campaign_id (campaign_id),
		KEY editor_user_id (editor_user_id),
		KEY country (country),
		KEY created_at (created_at)
	) $charset_collate;";
	
	require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
	dbDelta($sql_campaigns);
	dbDelta($sql_reports);
}

// Crear roles personalizados
function clipviews_pro_create_roles() {
	// Rol Creador
	add_role('cvp_creator', __('Creador', 'clipviews-pro'), array(
		'read' => true,
		'edit_posts' => false,
		'delete_posts' => false,
		'cvp_create_campaigns' => true,
		'cvp_edit_campaigns' => true,
		'cvp_delete_campaigns' => true,
	));
	
	// Rol Editor
	add_role('cvp_editor', __('Editor', 'clipviews-pro'), array(
		'read' => true,
		'edit_posts' => false,
		'delete_posts' => false,
		'cvp_join_campaigns' => true,
		'cvp_report_views' => true,
	));
}

// Crear páginas necesarias (añadimos /campana para detalle por ID)
function clipviews_pro_create_pages() {
	$pages = array(
		'registro' => '[cvp_auth]',
		'panel-control' => '[cvp_control]',
		'campanas' => '[cvp_campaign_list]',
		'campana' => '[cvp_campaign_detail]',
		'como-funciona' => '[cvp_how_it_works]',
		'creadores' => '[cvp_creators_info]',
		'editores' => '[cvp_editors_info]',
		'ranking' => '[cvp_ranking]',
	);
	
	foreach ($pages as $slug => $shortcode) {
		$page = get_page_by_path($slug);
		
		if (!$page) {
			wp_insert_post(array(
				'post_title' => ucwords(str_replace('-', ' ', $slug)),
				'post_name' => $slug,
				'post_content' => $shortcode,
				'post_status' => 'publish',
				'post_type' => 'page',
				'comment_status' => 'closed'
			));
		}
	}
}

// Validar reporte de vistas (anti-bot básico)
function clipviews_pro_validate_report($views, $campaign_id, $editor_id, $country) {
	global $wpdb;
	
	// Obtener campaña
	$campaign = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}cvp_campaigns WHERE id = %d", $campaign_id
	));
	
	if (!$campaign || $campaign->status !== 'active') {
		return 0;
	}
	
	// Verificar presupuesto restante
	$budget_remaining = $campaign->budget_total - $campaign->budget_spent;
	$cpm_data = json_decode($campaign->cpm_json_by_country, true);
	$cpm = isset($cpm_data[$country]) ? floatval($cpm_data[$country]) : 0;
	
	if ($cpm <= 0) {
		return 0;
	}
	
	// Calcular máximo de vistas permitidas según presupuesto restante
	$max_views_by_budget = floor(($budget_remaining * 1000) / $cpm);
	
	// Limitar por hora
	$max_views_per_hour = intval(get_option('clipviews_max_views_per_hour', 1000));
	$hour_ago = date('Y-m-d H:i:s', strtotime('-1 hour'));
	
	$recent_views = $wpdb->get_var($wpdb->prepare(
		"SELECT SUM(validated_views) FROM {$wpdb->prefix}cvp_reports 
		WHERE editor_user_id = %d AND created_at > %s", 
		$editor_id, $hour_ago
	));
	
	$max_views_by_hour = $max_views_per_hour - ($recent_views ?: 0);
	
	// Aplicar filtros adicionales
	$validated_views = apply_filters('cvp_validate_report', $views, $campaign, $editor_id, $country);
	
	// Aplicar límites
	$validated_views = min($validated_views, $max_views_by_budget, $max_views_by_hour);
	
	return max(0, $validated_views);
}

// Manejar registro de usuario
function clipviews_pro_handle_registration() {
	$username = sanitize_user($_POST['username']);
	$email = sanitize_email($_POST['email']);
	$password = $_POST['password'];
	$role = sanitize_text_field($_POST['role']);
	
	// Validar datos
	if (empty($username) || empty($email) || empty($password) || empty($role)) {
		wp_send_json_error('Todos los campos son obligatorios');
	}
	
	if (!in_array($role, array('cvp_creator', 'cvp_editor'))) {
		wp_send_json_error('Rol no válido');
	}
	
	if (username_exists($username)) {
		wp_send_json_error('El nombre de usuario ya existe');
	}
	
	if (email_exists($email)) {
		wp_send_json_error('El email ya está registrado');
	}
	
	// Crear usuario
	$user_id = wp_create_user($username, $password, $email);
	
	if (is_wp_error($user_id)) {
		wp_send_json_error('Error al crear el usuario');
	}
	
	// Asignar rol
	$user = new WP_User($user_id);
	$user->set_role($role);
	
	// Iniciar sesión automáticamente
	wp_set_current_user($user_id);
	wp_set_auth_cookie($user_id);
	
	wp_send_json_success(array('redirect' => home_url('/panel-control')));
}

// Manejar login de usuario
function clipviews_pro_handle_login() {
	$username = sanitize_user($_POST['username']);
	$password = $_POST['password'];
	
	// Validar datos
	if (empty($username) || empty($password)) {
		wp_send_json_error('Todos los campos son obligatorios');
	}
	
	// Intentar login
	$user = wp_signon(array(
		'user_login' => $username,
		'user_password' => $password,
		'remember' => true,
	));
	
	if (is_wp_error($user)) {
		wp_send_json_error('Credenciales incorrectas');
	}
	
	// Verificar rol
	if (!in_array('cvp_creator', $user->roles) && !in_array('cvp_editor', $user->roles) && !in_array('administrator', $user->roles)) {
		wp_send_json_error('Rol no autorizado');
	}
	
	// Redirigir según rol
	if (in_array('administrator', $user->roles)) {
		wp_send_json_success(array('redirect' => admin_url()));
	} else {
		wp_send_json_success(array('redirect' => home_url('/panel-control')));
	}
}

// Manejar creación de campaña
function clipviews_pro_handle_create_campaign() {
	if (!current_user_can('cvp_create_campaigns')) {
		wp_send_json_error('No tienes permisos para crear campañas');
	}
	
	$title = sanitize_text_field($_POST['title']);
	$cpm_json = isset($_POST['cpm_json']) ? wp_unslash($_POST['cpm_json']) : '';
	$budget_total = floatval($_POST['budget_total']);
	$brief = wp_kses_post($_POST['brief']);
	
	// Validar datos
	if (empty($title) || $budget_total <= 0) { wp_send_json_error('Datos incompletos o inválidos'); }
	
	// Validar JSON
	
	$cpm_data = json_decode($cpm_json, true);
	if (json_last_error() !== JSON_ERROR_NONE || !is_array($cpm_data)) {
		wp_send_json_error('Datos de CPM inválidos o vacíos');
	}
	$clean = array();
	foreach ($cpm_data as $code => $val) {
		$code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$code), 0, 2));
		$val = floatval($val);
		if ($code && strlen($code) === 2 && $val > 0) {
			$clean[$code] = $val;
		}
	}
	if (empty($clean)) {
		wp_send_json_error('Debes agregar al menos un país con CPM');
	}
	$cpm_json = wp_json_encode($clean);
	
	// Crear campaña
	global $wpdb;
	
	$result = $wpdb->insert(
		$wpdb->prefix . 'cvp_campaigns',
		array(
			'creator_user_id' => get_current_user_id(),
			'title' => $title,
			'cpm_json_by_country' => $cpm_json,
			'budget_total' => $budget_total,
			'budget_spent' => 0,
			'status' => 'active',
			'brief' => $brief,
			'created_at' => current_time('mysql'),
			'updated_at' => current_time('mysql'),
		),
		array('%d', '%s', '%s', '%f', '%f', '%s', '%s', '%s', '%s')
	);
	
	if ($result === false) {
		wp_send_json_error('Error al crear la campaña');
	}
	// Invalidate caches
	cvp_cache_delete(array('cvp_active_campaigns_v1'));
	wp_send_json_success(array('campaign_id' => $wpdb->insert_id));
}

// Manejar actualización de campaña
function clipviews_pro_handle_update_campaign() {
	if (!current_user_can('cvp_edit_campaigns')) {
		wp_send_json_error('No tienes permisos para editar campañas');
	}
	
	$campaign_id = intval($_POST['campaign_id']);
	$title = sanitize_text_field($_POST['title']);
	$cpm_json = isset($_POST['cpm_json']) ? wp_unslash($_POST['cpm_json']) : '';
	$budget_total = floatval($_POST['budget_total']);
	$brief = wp_kses_post($_POST['brief']);
	
	// Validar datos
	if (empty($campaign_id) || empty($title) || empty($cpm_json) || $budget_total <= 0) {
		wp_send_json_error('Datos incompletos o inválidos');
	}
	
	// Validar JSON
	
	$cpm_data = json_decode($cpm_json, true);
	if (json_last_error() !== JSON_ERROR_NONE || !is_array($cpm_data)) {
		wp_send_json_error('Datos de CPM inválidos o vacíos');
	}
	$clean = array();
	foreach ($cpm_data as $code => $val) {
		$code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$code), 0, 2));
		$val = floatval($val);
		if ($code && strlen($code) === 2 && $val > 0) {
			$clean[$code] = $val;
		}
	}
	if (empty($clean)) {
		wp_send_json_error('Debes agregar al menos un país con CPM');
	}
	$cpm_json = wp_json_encode($clean);
	
	// Verificar propiedad
	global $wpdb;
	
	$campaign = $wpdb->get_row($wpdb->prepare(
		"SELECT creator_user_id FROM {$wpdb->prefix}cvp_campaigns WHERE id = %d", $campaign_id
	));
	
	if (!$campaign || $campaign->creator_user_id != get_current_user_id()) {
		wp_send_json_error('No puedes editar esta campaña');
	}
	
	// Actualizar campaña
	$result = $wpdb->update(
		$wpdb->prefix . 'cvp_campaigns',
		array(
			'title' => $title,
			'cpm_json_by_country' => $cpm_json,
			'budget_total' => $budget_total,
			'brief' => $brief,
			'updated_at' => current_time('mysql'),
		),
		array('id' => $campaign_id),
		array('%s', '%s', '%f', '%s', '%s'),
		array('%d')
	);
	
	if ($result === false) {
		wp_send_json_error('Error al actualizar la campaña');
	}
	// Invalidate caches
	cvp_cache_delete(array('cvp_active_campaigns_v1', 'cvp_campaign_' . $campaign_id, 'cvp_campaign_reports_' . $campaign_id));
	wp_send_json_success();
}

// Manejar eliminación de campaña
function clipviews_pro_handle_delete_campaign() {
	if (!current_user_can('cvp_delete_campaigns')) {
		wp_send_json_error('No tienes permisos para eliminar campañas');
	}
	
	$campaign_id = intval($_POST['campaign_id']);
	
	if (empty($campaign_id)) {
		wp_send_json_error('ID de campaña no válido');
	}
	
	// Verificar propiedad
	global $wpdb;
	
	$campaign = $wpdb->get_row($wpdb->prepare(
		"SELECT creator_user_id FROM {$wpdb->prefix}cvp_campaigns WHERE id = %d", $campaign_id
	));
	
	if (!$campaign || $campaign->creator_user_id != get_current_user_id()) {
		wp_send_json_error('No puedes eliminar esta campaña');
	}
	
	// Eliminar campaña
	$result = $wpdb->delete(
		$wpdb->prefix . 'cvp_campaigns',
		array('id' => $campaign_id),
		array('%d')
	);
	
	if ($result === false) {
		wp_send_json_error('Error al eliminar la campaña');
	}
	// Invalidate caches
	cvp_cache_delete(array('cvp_active_campaigns_v1', 'cvp_campaign_' . $campaign_id, 'cvp_campaign_reports_' . $campaign_id));
	wp_send_json_success();
}

// Manejar duplicación de campaña
function clipviews_pro_handle_duplicate_campaign() {
	if (!current_user_can('cvp_create_campaigns')) {
		wp_send_json_error('No tienes permisos para crear campañas');
	}
	
	$campaign_id = intval($_POST['campaign_id']);
	
	if (empty($campaign_id)) {
		wp_send_json_error('ID de campaña no válido');
	}
	
	// Obtener campaña original
	global $wpdb;
	
	$campaign = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}cvp_campaigns WHERE id = %d", $campaign_id
	));
	
	if (!$campaign || $campaign->creator_user_id != get_current_user_id()) {
		wp_send_json_error('No puedes duplicar esta campaña');
	}
	
	// Crear nueva campaña
	$result = $wpdb->insert(
		$wpdb->prefix . 'cvp_campaigns',
		array(
			'creator_user_id' => get_current_user_id(),
			'title' => $campaign->title . ' (Copia)',
			'cpm_json_by_country' => $campaign->cpm_json_by_country,
			'budget_total' => $campaign->budget_total,
			'budget_spent' => 0,
			'status' => 'active',
			'brief' => $campaign->brief,
			'created_at' => current_time('mysql'),
			'updated_at' => current_time('mysql'),
		),
		array('%d', '%s', '%s', '%f', '%f', '%s', '%s', '%s', '%s')
	);
	
	if ($result === false) {
		wp_send_json_error('Error al duplicar la campaña');
	}
	// Invalidate caches
	cvp_cache_delete(array('cvp_active_campaigns_v1'));
	wp_send_json_success(array('campaign_id' => $wpdb->insert_id));
}

// Manejar unión a campaña
function clipviews_pro_handle_join_campaign() {
	if (!current_user_can('cvp_join_campaigns')) {
		wp_send_json_error('No tienes permisos para unirte a campañas');
	}
	
	$campaign_id = intval($_POST['campaign_id']);
	
	if (empty($campaign_id)) {
		wp_send_json_error('ID de campaña no válido');
	}
	
	// Verificar que la campaña existe y está activa
	global $wpdb;
	
	$campaign = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}cvp_campaigns WHERE id = %d AND status = 'active'", $campaign_id
	));
	
	if (!$campaign) {
		wp_send_json_error('Campaña no disponible');
	}
	
	// Nota: en esta versión básica no persistimos la membresía,
	// la pertenencia se infiere cuando existen reportes.
	
	// Insertar marca de unión (reporte con 0 vistas) para que cuente como "unido"
	$wpdb->insert(
		$wpdb->prefix . 'cvp_reports',
		array(
			'campaign_id'    => $campaign_id,
			'editor_user_id' => get_current_user_id(),
			'country'        => 'XX',
			'views'          => 0,
			'validated_views'=> 0,
			'note'           => 'JOIN_MARKER',
			'created_at'     => current_time('mysql'),
		),
		array('%d','%d','%s','%d','%d','%s','%s')
	);
	wp_send_json_success();
}

// Manejar salida de campaña
function clipviews_pro_handle_leave_campaign() {
	if (!current_user_can('cvp_join_campaigns')) {
		wp_send_json_error('No tienes permisos para salir de campañas');
	}
	
	$campaign_id = intval($_POST['campaign_id']);
	
	if (empty($campaign_id)) {
		wp_send_json_error('ID de campaña no válido');
	}
	
	// Eliminar reportes del editor en esta campaña
	global $wpdb;
	
	$result = $wpdb->delete(
		$wpdb->prefix . 'cvp_reports',
		array(
			'campaign_id' => $campaign_id,
			'editor_user_id' => get_current_user_id(),
		),
		array('%d', '%d')
	);
	
	if ($result === false) {
		wp_send_json_error('Error al salir de la campaña');
	}
	
	// Insertar marca de unión (reporte con 0 vistas) para que cuente como "unido"
	$wpdb->insert(
		$wpdb->prefix . 'cvp_reports',
		array(
			'campaign_id'    => $campaign_id,
			'editor_user_id' => get_current_user_id(),
			'country'        => 'XX',
			'views'          => 0,
			'validated_views'=> 0,
			'note'           => 'JOIN_MARKER',
			'created_at'     => current_time('mysql'),
		),
		array('%d','%d','%s','%d','%d','%s','%s')
	);
	wp_send_json_success();
}

// Manejar reporte de vistas
function clipviews_pro_handle_report_views() {
	if (!current_user_can('cvp_report_views')) {
		wp_send_json_error('No tienes permisos para reportar vistas');
	}
	
	$campaign_id = intval($_POST['campaign_id']);
	$country = strtoupper(sanitize_text_field($_POST['country']));
	$views = intval($_POST['views']);
	$note = sanitize_textarea_field($_POST['note']);
	
	if (empty($campaign_id) || empty($country) || $views <= 0) {
		wp_send_json_error('Datos incompletos o inválidos');
	}
	
	// Validar reporte
	$validated_views = clipviews_pro_validate_report($views, $campaign_id, get_current_user_id(), $country);
	
	if ($validated_views <= 0) {
		wp_send_json_error('No se pudieron validar las vistas');
	}
	
	// Guardar reporte
	global $wpdb;
	
	$result = $wpdb->insert(
		$wpdb->prefix . 'cvp_reports',
		array(
			'campaign_id' => $campaign_id,
			'editor_user_id' => get_current_user_id(),
			'country' => $country,
			'views' => $views,
			'validated_views' => $validated_views,
			'note' => $note,
			'created_at' => current_time('mysql'),
		),
		array('%d', '%d', '%s', '%d', '%d', '%s', '%s')
	);
	
	if ($result === false) {
		wp_send_json_error('Error al guardar el reporte');
	}
	
	// Actualizar presupuesto gastado
	$campaign = $wpdb->get_row($wpdb->prepare(
		"SELECT cpm_json_by_country, budget_spent, budget_total FROM {$wpdb->prefix}cvp_campaigns WHERE id = %d", $campaign_id
	));
	
	if ($campaign) {
		$cpm_data = json_decode($campaign->cpm_json_by_country, true);
		$cpm = isset($cpm_data[$country]) ? floatval($cpm_data[$country]) : 0;
		
		if ($cpm > 0) {
			$earnings = ($validated_views / 1000) * $cpm;
			$new_budget_spent = $campaign->budget_spent + $earnings;
			
			// Verificar si se agotó el presupuesto
			$status = 'active';
			if ($new_budget_spent >= $campaign->budget_total) {
				$status = 'exhausted';
			}
			
			$wpdb->update(
				$wpdb->prefix . 'cvp_campaigns',
				array(
					'budget_spent' => $new_budget_spent,
					'status' => $status,
					'updated_at' => current_time('mysql'),
				),
				array('id' => $campaign_id),
				array('%f', '%s', '%s'),
				array('%d')
			);
		}
	}
	// Invalidate caches
	cvp_cache_delete(array('cvp_active_campaigns_v1', 'cvp_campaign_' . $campaign_id, 'cvp_campaign_reports_' . $campaign_id));
	wp_send_json_success(array('validated_views' => $validated_views));
}

// Manejar calificación de campaña (placeholder)
function clipviews_pro_handle_rate_campaign() {
	if (!current_user_can('cvp_join_campaigns')) {
		wp_send_json_error('No tienes permisos para calificar campañas');
	}
	
	$campaign_id = intval($_POST['campaign_id']);
	$rating = intval($_POST['rating']);
	
	if (empty($campaign_id) || $rating < 1 || $rating > 5) {
		wp_send_json_error('Datos incompletos o inválidos');
	}
	
	// Insertar marca de unión (reporte con 0 vistas) para que cuente como "unido"
	$wpdb->insert(
		$wpdb->prefix . 'cvp_reports',
		array(
			'campaign_id'    => $campaign_id,
			'editor_user_id' => get_current_user_id(),
			'country'        => 'XX',
			'views'          => 0,
			'validated_views'=> 0,
			'note'           => 'JOIN_MARKER',
			'created_at'     => current_time('mysql'),
		),
		array('%d','%d','%s','%d','%d','%s','%s')
	);
	wp_send_json_success();
}

// -------- AJAX auxiliar: obtener datos de campaña para edición --------
add_action('wp_ajax_cvp_get_campaign_data', 'clipviews_pro_get_campaign_data');
function clipviews_pro_get_campaign_data() {
	check_ajax_referer('clipviews-pro-nonce', 'nonce');
	
	if (!current_user_can('cvp_edit_campaigns')) {
		wp_send_json_error('Sin permisos');
	}
	
	$campaign_id = intval($_POST['campaign_id']);
	if (!$campaign_id) {
		wp_send_json_error('ID inválido');
	}
	
	global $wpdb;
	$campaign = $wpdb->get_row($wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}cvp_campaigns WHERE id = %d", $campaign_id
	));
	
	if (!$campaign || intval($campaign->creator_user_id) !== get_current_user_id()) {
		wp_send_json_error('No puedes editar esta campaña');
	}
	
	wp_send_json_success(array(
		'id' => intval($campaign->id),
		'title' => $campaign->title,
		'cpm_json_by_country' => $campaign->cpm_json_by_country,
		'budget_total' => floatval($campaign->budget_total),
		'brief' => $campaign->brief,
	));
}

// ------------------ Helpers de consulta ------------------
function clipviews_pro_get_active_campaigns() {
	global $wpdb;
	$cache_key = 'cvp_active_campaigns_v1';
	$campaigns = cvp_cache_get($cache_key);
	if ($campaigns !== false) { return $campaigns; }
	
	$campaigns = $wpdb->get_results(
		"SELECT c.*, 
		(SELECT MIN(JSON_UNQUOTE(JSON_EXTRACT(cpm_json_by_country, CONCAT('$.', country)))) 
		FROM (SELECT DISTINCT country FROM {$wpdb->prefix}cvp_reports) AS countries) AS min_cpm,
		(SELECT MAX(JSON_UNQUOTE(JSON_EXTRACT(cpm_json_by_country, CONCAT('$.', country)))) 
		FROM (SELECT DISTINCT country FROM {$wpdb->prefix}cvp_reports) AS countries) AS max_cpm
		FROM {$wpdb->prefix}cvp_campaigns c 
		WHERE status = 'active' 
		ORDER BY created_at DESC"
	);
	
	// Fallback para versiones de MySQL sin JSON_EXTRACT
	if (!$campaigns || empty($campaigns) || !isset($campaigns[0]->min_cpm)) {
		$campaigns = $wpdb->get_results(
			"SELECT c.* FROM {$wpdb->prefix}cvp_campaigns c 
			WHERE status = 'active' 
			ORDER BY created_at DESC"
		);
		
		foreach ($campaigns as $campaign) {
			$cpm_data = json_decode($campaign->cpm_json_by_country, true);
			if ($cpm_data && is_array($cpm_data)) {
				$campaign->min_cpm = min($cpm_data);
				$campaign->max_cpm = max($cpm_data);
			} else {
				$campaign->min_cpm = 0;
				$campaign->max_cpm = 0;
			}
		}
	}
	
	cvp_cache_set($cache_key, $campaigns, 60);
	return $campaigns;
}

function clipviews_pro_get_campaign($campaign_id) {
	global $wpdb;
	$campaign_id = intval($campaign_id);
	$cache_key = 'cvp_campaign_' . $campaign_id;
	$cached = cvp_cache_get($cache_key);
	if ($cached !== false) { return $cached; }
	
	$campaign = $wpdb->get_row($wpdb->prepare(
		"SELECT c.*, u.display_name AS creator_name,
		(SELECT MIN(JSON_UNQUOTE(JSON_EXTRACT(cpm_json_by_country, CONCAT('$.', country)))) 
		FROM (SELECT DISTINCT country FROM {$wpdb->prefix}cvp_reports) AS countries) AS min_cpm,
		(SELECT MAX(JSON_UNQUOTE(JSON_EXTRACT(cpm_json_by_country, CONCAT('$.', country)))) 
		FROM (SELECT DISTINCT country FROM {$wpdb->prefix}cvp_reports) AS countries) AS max_cpm
		FROM {$wpdb->prefix}cvp_campaigns c 
		LEFT JOIN {$wpdb->users} u ON c.creator_user_id = u.ID 
		WHERE c.id = %d", $campaign_id
	));
	
	// Fallback para versiones de MySQL sin JSON_EXTRACT
	if (!$campaign || !isset($campaign->min_cpm)) {
		$campaign = $wpdb->get_row($wpdb->prepare(
			"SELECT c*, u.display_name AS creator_name
			FROM {$wpdb->prefix}cvp_campaigns c 
			LEFT JOIN {$wpdb->users} u ON c.creator_user_id = u.ID 
			WHERE c.id = %d", $campaign_id
		));
		
		if ($campaign) {
			$cpm_data = json_decode($campaign->cpm_json_by_country, true);
			if ($cpm_data && is_array($cpm_data)) {
				$campaign->min_cpm = min($cpm_data);
				$campaign->max_cpm = max($cpm_data);
				$campaign->cpm_by_country = $cpm_data;
			} else {
				$campaign->min_cpm = 0;
				$campaign->max_cpm = 0;
				$campaign->cpm_by_country = array();
			}
		}
	} else {
		$campaign->cpm_by_country = json_decode($campaign->cpm_json_by_country, true);
	}
	
	cvp_cache_set($cache_key, $campaign, 60);
	return $campaign;
}

function clipviews_pro_get_campaign_reports($campaign_id) {
	global $wpdb;
	$campaign_id = intval($campaign_id);
	$cache_key = 'cvp_campaign_reports_' . $campaign_id;
	$cached = cvp_cache_get($cache_key);
	if ($cached !== false) { return $cached; }
	
	$results = $wpdb->get_results($wpdb->prepare(
		"SELECT r*, u.display_name AS editor_name
		FROM {$wpdb->prefix}cvp_reports r 
		LEFT JOIN {$wpdb->users} u ON r.editor_user_id = u.ID 
		WHERE r.campaign_id = %d 
		ORDER BY r.created_at DESC 
		LIMIT 20", $campaign_id
	));
	cvp_cache_set($cache_key, $results, 45);
	return $results;
}

function clipviews_pro_is_editor_in_campaign($campaign_id, $editor_id) {
	global $wpdb;
	
	$count = $wpdb->get_var($wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->prefix}cvp_reports 
		WHERE campaign_id = %d AND editor_user_id = %d", $campaign_id, $editor_id
	));
	
	return $count > 0;
}

function clipviews_pro_get_creator_campaigns() {
	global $wpdb;
	
	return $wpdb->get_results($wpdb->prepare(
		"SELECT * FROM {$wpdb->prefix}cvp_campaigns 
		WHERE creator_user_id = %d 
		ORDER BY created_at DESC", get_current_user_id()
	));
}

function clipviews_pro_get_creator_active_campaigns_count() {
	global $wpdb;
	
	return $wpdb->get_var($wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->prefix}cvp_campaigns 
		WHERE creator_user_id = %d AND status = 'active'", get_current_user_id()
	));
}

function clipviews_pro_get_creator_total_budget() {
	global $wpdb;
	
	$result = $wpdb->get_var($wpdb->prepare(
		"SELECT SUM(budget_total) FROM {$wpdb->prefix}cvp_campaigns 
		WHERE creator_user_id = %d", get_current_user_id()
	));
	
	return $result ? floatval($result) : 0;
}

function clipviews_pro_get_creator_total_spent() {
	global $wpdb;
	
	$result = $wpdb->get_var($wpdb->prepare(
		"SELECT SUM(budget_spent) FROM {$wpdb->prefix}cvp_campaigns 
		WHERE creator_user_id = %d", get_current_user_id()
	));
	
	return $result ? floatval($result) : 0;
}

function clipviews_pro_get_creator_average_cpm() {
	global $wpdb;
	
	$campaigns = $wpdb->get_results($wpdb->prepare(
		"SELECT cpm_json_by_country FROM {$wpdb->prefix}cvp_campaigns 
		WHERE creator_user_id = %d", get_current_user_id()
	));
	
	$all_cpms = array();
	
	foreach ($campaigns as $campaign) {
		$cpm_data = json_decode($campaign->cpm_json_by_country, true);
		if ($cpm_data && is_array($cpm_data)) {
			$all_cpms = array_merge($all_cpms, array_values($cpm_data));
		}
	}
	
	if (empty($all_cpms)) {
		return 0;
	}
	
	return array_sum($all_cpms) / count($all_cpms);
}

function clipviews_pro_get_editor_campaigns() {
	global $wpdb;
	$uid = get_current_user_id();
	$cache_key = 'cvp_editor_campaigns_' . $uid;
	$cached = cvp_cache_get($cache_key);
	if ($cached !== false) { return $cached; }
	
	$campaigns = $wpdb->get_results($wpdb->prepare(
		"SELECT c*, SUM(r.views) AS views, SUM(r.validated_views) AS validated_views,
		SUM((r.validated_views / 1000) * JSON_UNQUOTE(JSON_EXTRACT(c.cpm_json_by_country, CONCAT('$.', r.country)))) AS earnings
		FROM {$wpdb->prefix}cvp_campaigns c 
		INNER JOIN {$wpdb->prefix}cvp_reports r ON c.id = r.campaign_id 
		WHERE r.editor_user_id = %d 
		GROUP BY c.id 
		ORDER BY r.created_at DESC", $uid
	));
	
	// Fallback para versiones de MySQL sin JSON_EXTRACT
	if (!$campaigns || empty($campaigns)) {
		$campaigns = $wpdb->get_results($wpdb->prepare(
			"SELECT c*, SUM(r.views) AS views, SUM(r.validated_views) AS validated_views
			FROM {$wpdb->prefix}cvp_campaigns c 
			INNER JOIN {$wpdb->prefix}cvp_reports r ON c.id = r.campaign_id 
			WHERE r.editor_user_id = %d 
			GROUP BY c.id 
			ORDER BY r.created_at DESC", $uid
		));
		
		foreach ($campaigns as $campaign) {
			$cpm_data = json_decode($campaign->cpm_json_by_country, true);
			$earnings = 0;
			
			if ($cpm_data && is_array($cpm_data)) {
				$reports = $wpdb->get_results($wpdb->prepare(
					"SELECT country, validated_views FROM {$wpdb->prefix}cvp_reports 
					WHERE campaign_id = %d AND editor_user_id = %d", $campaign->id, $uid
				));
				
				foreach ($reports as $report) {
					$cpm = isset($cpm_data[$report->country]) ? floatval($cpm_data[$report->country]) : 0;
					$earnings += ($report->validated_views / 1000) * $cpm;
				}
			}
			
			$campaign->earnings = $earnings;
		}
	}
	
	cvp_cache_set($cache_key, $campaigns, 45);
	return $campaigns;
}

function clipviews_pro_get_editor_joined_campaigns_count() {
	global $wpdb;
	$uid = get_current_user_id();
	$cache_key = 'cvp_editor_joined_count_' . $uid;
	$cached = cvp_cache_get($cache_key);
	if ($cached !== false) { return intval($cached); }
	
	$val = $wpdb->get_var($wpdb->prepare(
		"SELECT COUNT(DISTINCT campaign_id) FROM {$wpdb->prefix}cvp_reports 
		WHERE editor_user_id = %d", $uid
	));
	$val = $val ? intval($val) : 0;
	cvp_cache_set($cache_key, $val, 60);
	return $val;
}

function clipviews_pro_get_editor_total_views() {
	global $wpdb;
	$uid = get_current_user_id();
	$cache_key = 'cvp_editor_total_views_' . $uid;
	$cached = cvp_cache_get($cache_key);
	if ($cached !== false) { return intval($cached); }
	
	$result = $wpdb->get_var($wpdb->prepare(
		"SELECT SUM(validated_views) FROM {$wpdb->prefix}cvp_reports 
		WHERE editor_user_id = %d", $uid
	));
	$result = $result ? intval($result) : 0;
	cvp_cache_set($cache_key, $result, 60);
	return $result;
}

function clipviews_pro_get_editor_estimated_earnings() {
	global $wpdb;
	$uid = get_current_user_id();
	$cache_key = 'cvp_editor_estimated_earnings_' . $uid;
	$cached = cvp_cache_get($cache_key);
	if ($cached !== false) { return floatval($cached); }
	
	$reports = $wpdb->get_results($wpdb->prepare(
		"SELECT r.country, r.validated_views, c.cpm_json_by_country
		FROM {$wpdb->prefix}cvp_reports r 
		INNER JOIN {$wpdb->prefix}cvp_campaigns c ON r.campaign_id = c.id 
		WHERE r.editor_user_id = %d", $uid
	));
	
	$earnings = 0;
	
	foreach ($reports as $report) {
		$cpm_data = json_decode($report->cpm_json_by_country, true);
		if ($cpm_data && isset($cpm_data[$report->country])) {
			$cpm = floatval($cpm_data[$report->country]);
			$earnings += ($report->validated_views / 1000) * $cpm;
		}
	}
	cvp_cache_set($cache_key, $earnings, 60);
	return $earnings;
}

function clipviews_pro_get_editor_reports() {
	global $wpdb;
	$uid = get_current_user_id();
	$cache_key = 'cvp_editor_reports_' . $uid;
	$cached = cvp_cache_get($cache_key);
	if ($cached !== false) { return $cached; }
	
	$results = $wpdb->get_results($wpdb->prepare(
		"SELECT r*, c.title 
		FROM {$wpdb->prefix}cvp_reports r 
		INNER JOIN {$wpdb->prefix}cvp_campaigns c ON r.campaign_id = c.id 
		WHERE r.editor_user_id = %d 
		ORDER BY r.created_at DESC 
		LIMIT 50", $uid
	));
	cvp_cache_set($cache_key, $results, 45);
	return $results;
}

function clipviews_pro_get_top_creators() {
	global $wpdb;
	
	return $wpdb->get_results(
		"SELECT u.ID, u.display_name, 
		SUM(c.budget_total) AS total_investment,
		COUNT(c.id) AS campaigns_count
		FROM {$wpdb->users} u 
		INNER JOIN {$wpdb->prefix}cvp_campaigns c ON u.ID = c.creator_user_id 
		GROUP BY u.ID 
		ORDER BY total_investment DESC 
		LIMIT 10"
	);
}

function clipviews_pro_get_top_editors() {
	global $wpdb;
	
	$editors = $wpdb->get_results(
		"SELECT u.ID, u.display_name, 
		SUM(r.validated_views) AS total_views,
		SUM((r.validated_views / 1000) * JSON_UNQUOTE(JSON_EXTRACT(c.cpm_json_by_country, CONCAT('$.', r.country)))) AS estimated_earnings
		FROM {$wpdb->users} u 
		INNER JOIN {$wpdb->prefix}cvp_reports r ON u.ID = r.editor_user_id 
		INNER JOIN {$wpdb->prefix}cvp_campaigns c ON r.campaign_id = c.id 
		GROUP BY u.ID 
		ORDER BY total_views DESC 
		LIMIT 10"
	);
	
	// Fallback para versiones de MySQL sin JSON_EXTRACT
	if (!$editors || empty($editors)) {
		$editors = $wpdb->get_results(
			"SELECT u.ID, u.display_name, 
			SUM(r.validated_views) AS total_views
			FROM {$wpdb->users} u 
			INNER JOIN {$wpdb->prefix}cvp_reports r ON u.ID = r.editor_user_id 
			GROUP BY u.ID 
			ORDER BY total_views DESC 
			LIMIT 10"
		);
		
		foreach ($editors as $editor) {
			$reports = $wpdb->get_results($wpdb->prepare(
				"SELECT r.country, r.validated_views, c.cpm_json_by_country
				FROM {$wpdb->prefix}cvp_reports r 
				INNER JOIN {$wpdb->prefix}cvp_campaigns c ON r.campaign_id = c.id 
				WHERE r.editor_user_id = %d", $editor->ID
			));
			
			$earnings = 0;
			
			foreach ($reports as $report) {
				$cpm_data = json_decode($report->cpm_json_by_country, true);
				if ($cpm_data && isset($cpm_data[$report->country])) {
					$cpm = floatval($cpm_data[$report->country]);
					$earnings += ($report->validated_views / 1000) * $cpm;
				}
			}
			
			$editor->estimated_earnings = $earnings;
		}
	}
	
	return $editors;
}

function clipviews_pro_get_country_flag($country_code) {
	// Placeholder: mostrar código (podrías mapear a emojis 🇪🇸 etc.)
	return $country_code;
}

function clipviews_pro_get_country_name($country_code) {
	// Placeholder: devolver código
	return $country_code;
}

// === Resolver robusto de URLs ===
function cvp_resolve_page_url($slug, $shortcode = '') {
	if ($shortcode) {
		global $wpdb;
		$like = '%' . $wpdb->esc_like('[' . $shortcode) . '%';
		$post_id = $wpdb->get_var( $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type='page' AND post_status='publish' AND post_content LIKE %s LIMIT 1",
			$like
		) );
		if ($post_id) return get_permalink($post_id);
	}
	$page = get_page_by_path($slug);
	if ($page) return get_permalink($page->ID);
	return cvp_home_path($slug);
}

function cvp_url_panel(){ $u = cvp_resolve_page_url('panel-control','cvp_control'); if ($u && $u !== home_url('/panel-control')) return $u; $u2 = cvp_resolve_page_url('panel-de-control','cvp_control'); return $u2 ? $u2 : cvp_home_path('panel-control'); }
function cvp_url_registro(){ $u=cvp_resolve_page_url('registro','cvp_auth'); return $u ? $u : cvp_home_path('registro'); }
function cvp_url_campanas(){ $u=cvp_resolve_page_url('campanas','cvp_campaign_list'); return $u ? $u : cvp_home_path('campanas'); }
function cvp_url_campana(){ $u=cvp_resolve_page_url('campana','cvp_campaign_detail'); return $u ? $u : cvp_home_path('campana'); }
function cvp_url_inicio(){ $front=(int)get_option('page_on_front'); if($front) return get_permalink($front); return home_url(cvp_needs_index_prefix()?'/index.php/':'/'); }
function cvp_url_como(){ $u=cvp_resolve_page_url('como-funciona','cvp_how_it_works'); return $u ? $u : cvp_home_path('como-funciona'); }
function cvp_url_creadores(){ $u=cvp_resolve_page_url('creadores','cvp_creators_info'); return $u ? $u : cvp_home_path('creadores'); }
function cvp_url_editores(){ $u=cvp_resolve_page_url('editores','cvp_editors_info'); return $u ? $u : cvp_home_path('editores'); }
function cvp_url_ranking(){ $u=cvp_resolve_page_url('ranking','cvp_ranking'); return $u ? $u : cvp_home_path('ranking'); }

// ¿La estructura de enlaces usa index.php?
function cvp_needs_index_prefix() {
	$structure = get_option('permalink_structure');
	return (is_string($structure) && strpos($structure, 'index.php') !== false);
}

// Construye rutas respetando index.php si es necesario
function cvp_home_path($slug = '') {
	$slug = ltrim($slug, '/');
	$prefix = cvp_needs_index_prefix() ? '/index.php/' : '/';
	return home_url($prefix . $slug . (substr($slug, -1) === '/' ? '' : '/'));
}