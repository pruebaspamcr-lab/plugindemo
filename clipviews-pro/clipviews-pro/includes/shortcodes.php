<?php
// includes/shortcodes.php

defined('ABSPATH') || exit;

// Helper local para construir URL de detalle de campaña
if (!function_exists('clipviews_pro_campaign_detail_url')) {
    function clipviews_pro_campaign_detail_url($campaign_id){
        $page = get_page_by_path('campana');
        if ($page) {
            $base = trailingslashit(get_permalink($page->ID));
        } else {
            $base = trailingslashit(home_url('/index.php/campana/'));
        }
        $id = intval($campaign_id);
        return esc_url($base . $id . '/');
    }
}


// Shortcode para autenticación [cvp_auth]
function clipviews_pro_auth_shortcode() {
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <?php if (is_user_logged_in()): ?>
                        <a href="<?php echo esc_url( cvp_url_panel() ); ?>" class="cvp-btn cvp-btn-primary">Panel de control</a>
                    <?php else: ?>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registro / Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="cvp-container cvp-auth-container">
            <div class="cvp-card">
                <div class="cvp-tabs">
                    <button class="cvp-tab-btn active" data-tab="register">📝 Registro</button>
                    <button class="cvp-tab-btn" data-tab="login">🔐 Login</button>
                </div>
                
                <div class="cvp-tab-content active" id="register-tab">
                    <form id="cvp-register-form" class="cvp-form">
                        <div class="cvp-form-group">
                            <label for="reg-username">Usuario</label>
                            <input type="text" id="reg-username" name="username" required>
                        </div>
                        <div class="cvp-form-group">
                            <label for="reg-email">Email</label>
                            <input type="email" id="reg-email" name="email" required>
                        </div>
                        <div class="cvp-form-group">
                            <label for="reg-password">Contraseña</label>
                            <input type="password" id="reg-password" name="password" required>
                        </div>
                        <div class="cvp-form-group">
                            <label>Rol</label>
                            <div class="cvp-radio-group">
                                <label>
                                    <input type="radio" name="role" value="cvp_creator" checked> 📽️ Creador
                                </label>
                                <label>
                                    <input type="radio" name="role" value="cvp_editor"> ✂️ Editor
                                </label>
                            </div>
                        </div>
                        <button type="submit" class="cvp-btn cvp-btn-primary cvp-btn-full">Registrarse</button>
                    </form>
                </div>
                
                <div class="cvp-tab-content active" id="login-tab">
                    <form id="cvp-login-form" class="cvp-form">
                        <div class="cvp-form-group">
                            <label for="login-username">Usuario o Email</label>
                            <input type="text" id="login-username" name="username" required>
                        </div>
                        <div class="cvp-form-group">
                            <label for="login-password">Contraseña</label>
                            <input type="password" id="login-password" name="password" required>
                        </div>
                        <button type="submit" class="cvp-btn cvp-btn-primary cvp-btn-full">Iniciar sesión</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_auth', 'clipviews_pro_auth_shortcode');

// Shortcode para panel de control [cvp_control]
function clipviews_pro_control_shortcode() {
    if (!is_user_logged_in()) {
        wp_redirect(esc_url( cvp_url_registro() ));
        exit;
    }
    
    $user = wp_get_current_user();
    
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <a href="<?php echo wp_logout_url(home_url()); ?>" class="cvp-btn cvp-btn-secondary">Cerrar sesión</a>
                </div>
            </div>
        </div>
        
        <div class="cvp-container">
            <?php $cvp_role_label = in_array('cvp_creator',(array)$user->roles) ? 'Creador' : (in_array('cvp_editor',(array)$user->roles) ? 'Editor' : ''); ?>
<h1 class="cvp-page-title">Panel de Control<?php echo $cvp_role_label ? ' ('.$cvp_role_label.')' : ''; ?></h1>
            
            <?php if (in_array('cvp_creator', (array) $user->roles)): ?>
                <!-- Panel del Creador -->
                <div class="cvp-dashboard">
                    <div class="cvp-cards-grid">
                        <div class="cvp-card">
                            <h3>Campañas Activas</h3>
                            <div class="cvp-stat"><?php echo clipviews_pro_get_creator_active_campaigns_count(); ?></div>
                        </div>
                        <div class="cvp-card">
                            <h3>Presupuesto Total</h3>
                            <div class="cvp-stat">€<?php echo number_format(clipviews_pro_get_creator_total_budget(), 2); ?></div>
                        </div>
                        <div class="cvp-card">
                            <h3>Gasto Acumulado</h3>
                            <div class="cvp-stat">€<?php echo number_format(clipviews_pro_get_creator_total_spent(), 2); ?></div>
                        </div>
                        <div class="cvp-card">
                            <h3>CPM Medio</h3>
                            <div class="cvp-stat">€<?php echo number_format(clipviews_pro_get_creator_average_cpm(), 2); ?></div>
                        </div>
                    </div>
                    
                    <div class="cvp-card">
                        <div class="cvp-card-header">
                            <h2>Mis Campañas</h2>
                            <button class="cvp-btn cvp-btn-primary" id="cvp-create-campaign-btn">Nueva Campaña</button>
                        </div>
                        
                        <div class="cvp-table-responsive">
                            <table class="cvp-table">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Presupuesto</th>
                                        <th>Gastado</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (clipviews_pro_get_creator_campaigns() as $campaign): ?>
                                        <tr>
                                            <td><?php echo esc_html($campaign->title); ?></td>
                                            <td>€<?php echo number_format($campaign->budget_total, 2); ?></td>
                                            <td>€<?php echo number_format($campaign->budget_spent, 2); ?></td>
                                            <td>
                                                <span class="cvp-badge cvp-badge--<?php echo $campaign->status; ?>">
                                                    <?php echo $campaign->status === 'active' ? 'Activa' : ($campaign->status === 'paused' ? 'Pausada' : 'Agotada'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="cvp-actions">
                                                    <a href="<?php echo add_query_arg('campaign_id', $campaign->id, cvp_url_campana()); ?>" class="cvp-btn cvp-btn-sm">Ver</a>
                                                    <button class="cvp-btn cvp-btn-sm cvp-btn-secondary cvp-edit-campaign-btn" data-id="<?php echo $campaign->id; ?>">Editar</button>
                                                    <button class="cvp-btn cvp-btn-sm cvp-btn-danger cvp-delete-campaign-btn" data-id="<?php echo $campaign->id; ?>">Eliminar</button>
                                                    <button class="cvp-btn cvp-btn-sm cvp-btn-secondary cvp-duplicate-campaign-btn" data-id="<?php echo $campaign->id; ?>">Duplicar</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php elseif (in_array('cvp_editor', (array) $user->roles)): ?>
                <!-- Panel del Editor -->
                <div class="cvp-dashboard">
                    <div class="cvp-cards-grid">
                        <div class="cvp-card">
                            <h3>Campañas Unidas</h3>
                            <div class="cvp-stat"><?php echo clipviews_pro_get_editor_joined_campaigns_count(); ?></div>
                        </div>
                        <div class="cvp-card">
                            <h3>Vistas Reportadas</h3>
                            <div class="cvp-stat"><?php echo number_format(clipviews_pro_get_editor_total_views()); ?></div>
                        </div>
                        <div class="cvp-card">
                            <h3>Ganancias Estimadas</h3>
                            <div class="cvp-stat">€<?php echo number_format(clipviews_pro_get_editor_estimated_earnings(), 2); ?></div>
                        </div>
                        <div class="cvp-card">
                            <h3>Reputación</h3>
                            <div class="cvp-stat"><?php echo clipviews_pro_get_editor_rating(); ?> ⭐</div>
                        </div>
                    </div>
                    
                    <div class="cvp-card">
                        <div class="cvp-card-header">
                            <h2>Mis Campañas</h2>
                        </div>
                        
                        <div class="cvp-table-responsive">
                            <table class="cvp-table">
                                <thead>
                                    <tr>
                                        <th>Campaña</th>
                                        <th>Vistas Reportadas</th>
                                        <th>Ganancias</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (clipviews_pro_get_editor_campaigns() as $campaign): ?>
                                        <tr>
                                            <td><?php echo esc_html($campaign->title); ?></td>
                                            <td><?php echo number_format($campaign->views); ?></td>
                                            <td>€<?php echo number_format($campaign->earnings, 2); ?></td>
                                            <td>
                                                <span class="cvp-badge cvp-badge--<?php echo $campaign->status; ?>">
                                                    <?php echo $campaign->status === 'active' ? 'Activa' : ($campaign->status === 'paused' ? 'Pausada' : 'Agotada'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="cvp-actions">
                                                    <a href="<?php echo add_query_arg('campaign_id', $campaign->id, cvp_url_campana()); ?>" class="cvp-btn cvp-btn-sm">Ver</a>
                                                    <button class="cvp-btn cvp-btn-sm cvp-btn-secondary cvp-report-views-btn" data-id="<?php echo $campaign->id; ?>">Reportar</button>
                                                    <button class="cvp-btn cvp-btn-sm cvp-btn-danger cvp-leave-campaign-btn" data-id="<?php echo $campaign->id; ?>">Salir</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="cvp-card">
                        <div class="cvp-card-header">
                            <h2>Historial de Reportes</h2>
                        </div>
                        
                        <div class="cvp-table-responsive">
                            <table class="cvp-table">
                                <thead>
                                    <tr>
                                        <th>Campaña</th>
                                        <th>País</th>
                                        <th>Vistas</th>
                                        <th>Vistas Validadas</th>
                                        <th>Fecha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (clipviews_pro_get_editor_reports() as $report): ?>
                                        <tr>
                                            <td><?php echo esc_html($report->title); ?></td>
                                            <td><?php echo esc_html($report->country); ?></td>
                                            <td><?php echo number_format($report->views); ?></td>
                                            <td><?php echo number_format($report->validated_views); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($report->created_at)); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Modal para crear/editar campaña -->
        <div class="cvp-modal" id="cvp-campaign-modal">
            <div class="cvp-modal-content">
                <div class="cvp-modal-header">
                    <h3 id="cvp-modal-title">Nueva Campaña</h3>
                    <button class="cvp-modal-close">&times;</button>
                </div>
                <div class="cvp-modal-body">
                    <form id="cvp-campaign-form">
                        <input type="hidden" id="cvp-campaign-id" name="campaign_id">
                        
                        <div class="cvp-form-group">
                            <label for="cvp-campaign-title">Título</label>
                            <input type="text" id="cvp-campaign-title" name="title" required>
                        </div>
                        
                        <div class="cvp-form-group">
                            <label>CPM por País (€)</label>
                            <div class="cvp-cpm-builder">

<div class="cvp-cpm-simple" style="margin-bottom:12px;">
    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
        <select id="cvp-country-select" style="min-width:180px; flex:1 1 240px;">
            <option value="">Seleccionar país…</option>
            <option value="ES">España (ES)</option>
            <option value="FR">Francia (FR)</option>
            <option value="DE">Alemania (DE)</option>
            <option value="IT">Italia (IT)</option>
            <option value="PT">Portugal (PT)</option>
            <option value="GB">Reino Unido (GB)</option>
            <option value="US">Estados Unidos (US)</option>
            <option value="CA">Canadá (CA)</option>
            <option value="MX">México (MX)</option>
            <option value="AR">Argentina (AR)</option>
            <option value="CL">Chile (CL)</option>
            <option value="CO">Colombia (CO)</option>
            <option value="BR">Brasil (BR)</option>
            <option value="PE">Perú (PE)</option>
        </select>
        <input type="number" id="cvp-country-cpm" placeholder="CPM €" step="0.01" min="0.01" style="width:120px;">
        <button type="button" class="cvp-btn cvp-btn-secondary" id="cvp-add-cpm">Agregar</button>
    </div>
    <div id="cvp-selected-cpms" style="margin-top:10px; display:flex; flex-wrap:wrap; gap:8px;"></div>
    <div id="cvp-hidden-cpms" style="display:none;"></div>
</div>

                                <div class="cvp-tabs">
                                    <button class="cvp-tab-btn active" data-tab="eu">Europa</button>
                                    <button class="cvp-tab-btn" data-tab="latam">Latam</button>
                                    <button class="cvp-tab-btn" data-tab="us">EE.UU.</button>
                                </div>
                                
                                <div class="cvp-tab-content active" id="eu-tab">
                                    <div class="cvp-cpm-search">
                                        <input type="text" placeholder="Buscar país..." id="cvp-cpm-search-eu">
                                    </div>
                                    <div class="cvp-cpm-list" id="cvp-cpm-list-eu">
                                        <!-- Se llenará con JavaScript -->
                                    </div>
                                </div>
                                
                                <div class="cvp-tab-content" id="latam-tab">
                                    <div class="cvp-cpm-search">
                                        <input type="text" placeholder="Buscar país..." id="cvp-cpm-search-latam">
                                    </div>
                                    <div class="cvp-cpm-list" id="cvp-cpm-list-latam">
                                        <!-- Se llenará con JavaScript -->
                                    </div>
                                </div>
                                
                                <div class="cvp-tab-content" id="us-tab">
                                    <div class="cvp-cpm-search">
                                        <input type="text" placeholder="Buscar país..." id="cvp-cpm-search-us">
                                    </div>
                                    <div class="cvp-cpm-list" id="cvp-cpm-list-us">
                                        <!-- Se llenará con JavaScript -->
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" id="cvp-cpm-json" name="cpm_json">
                        </div>
                        
                        <div class="cvp-form-group">
                            <label for="cvp-budget-total">Presupuesto Total (€)</label>
                            <input type="number" id="cvp-budget-total" name="budget_total" step="0.01" min="1" required>
                        </div>
                        
                        <div class="cvp-form-group">
                            <label for="cvp-brief">Brief</label>
                            <textarea id="cvp-brief" name="brief" rows="4"></textarea>
                        </div>
                        
                        <button type="submit" class="cvp-btn cvp-btn-primary cvp-btn-full">Guardar Campaña</button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Modal para reportar vistas -->
        <div class="cvp-modal" id="cvp-report-modal">
            <div class="cvp-modal-content">
                <div class="cvp-modal-header">
                    <h3>Reportar Vistas</h3>
                    <button class="cvp-modal-close">&times;</button>
                </div>
                <div class="cvp-modal-body">
                    <form id="cvp-report-form">
                        <input type="hidden" id="cvp-report-campaign-id" name="campaign_id">
                        
                        <div class="cvp-form-group">
                            <label for="cvp-report-country">País</label>
                            <select id="cvp-report-country" name="country" required>
                                <option value="">Seleccionar país...</option>
                                <!-- Se llenará con JavaScript -->
                            </select>
                        </div>
                        
                        <div class="cvp-form-group">
                            <label for="cvp-report-views">Vistas</label>
                            <input type="number" id="cvp-report-views" name="views" min="1" required>
                        </div>
                        
                        <div class="cvp-form-group">
                            <label for="cvp-report-note">Nota (opcional)</label>
                            <textarea id="cvp-report-note" name="note" rows="3"></textarea>
                        </div>
                        
                        <button type="submit" class="cvp-btn cvp-btn-primary cvp-btn-full">Reportar Vistas</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_control', 'clipviews_pro_control_shortcode');

// Shortcode para listado de campañas [cvp_campaign_list]
function clipviews_pro_campaign_list_shortcode() {
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <?php if (is_user_logged_in()): ?>
                        <a href="<?php echo esc_url( cvp_url_panel() ); ?>" class="cvp-btn cvp-btn-primary">Panel de control</a>
                    <?php else: ?>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registro / Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="cvp-container">
            <h1 class="cvp-page-title">Campañas Activas</h1>
            <?php
                $all_campaigns = clipviews_pro_get_active_campaigns();
                $count_total = is_array($all_campaigns)? count($all_campaigns) : 0;
                $sum_budget = 0; $sum_spent = 0; $avg_cpm = 0; $cpm_pool = array();
                if ($count_total){
                    foreach ($all_campaigns as $c){ $sum_budget += floatval($c->budget_total); $sum_spent += floatval($c->budget_spent);
                        $cpm_data = json_decode($c->cpm_json_by_country, true);
                        if (is_array($cpm_data)) { $cpm_pool = array_merge($cpm_pool, array_values($cpm_data)); }
                    }
                    if (!empty($cpm_pool)) { $avg_cpm = array_sum($cpm_pool)/count($cpm_pool); }
                }
            ?>
            <div class="cvp-kpi-row">
                <div class="cvp-card kpi"><div><div class="cvp-text-secondary">Campañas</div><div class="cvp-stat"><?php echo number_format($count_total); ?></div></div></div>
                <div class="cvp-card kpi"><div><div class="cvp-text-secondary">Presupuesto total</div><div class="cvp-stat">€<?php echo number_format($sum_budget,2); ?></div></div></div>
                <div class="cvp-card kpi"><div><div class="cvp-text-secondary">Gastado</div><div class="cvp-stat">€<?php echo number_format($sum_spent,2); ?></div></div></div>
                <div class="cvp-card kpi"><div><div class="cvp-text-secondary">CPM medio</div><div class="cvp-stat">€<?php echo number_format($avg_cpm,2); ?></div></div></div>
            </div>
            
            
            <div class="cvp-filters">
                <input type="text" id="cvp-filter-text" placeholder="Buscar…">
                <select id="cvp-filter-status">
                    <option value="">Estado: Todos</option>
                    <option value="active">Activa</option>
                    <option value="paused">Pausada</option>
                    <option value="exhausted">Agotada</option>
                </select>
                <select id="cvp-filter-country">
                    <option value="">País: Todos</option>
                    <option value="ES">España (ES)</option>
                    <option value="US">Estados Unidos (US)</option>
                    <option value="MX">México (MX)</option>
                    <option value="AR">Argentina (AR)</option>
                    <option value="FR">Francia (FR)</option>
                    <option value="DE">Alemania (DE)</option>
                </select>
                <select id="cvp-sort">
                    <option value="created_desc">Ordenar: Más recientes</option>
                    <option value="created_asc">Ordenar: Más antiguas</option>
                    <option value="cpm_desc">Ordenar: CPM más alto</option>
                    <option value="cpm_asc">Ordenar: CPM más bajo</option>
                </select>
            </div>
            
            <div class="cvp-campaigns-grid">
                <?php foreach (clipviews_pro_get_active_campaigns() as $campaign): ?>
                    <div class="cvp-campaign-card" data-title="<?php echo esc_attr($campaign->title); ?>" data-status="<?php echo esc_attr($campaign->status); ?>" data-min-cpm="<?php echo isset($campaign->min_cpm)?esc_attr($campaign->min_cpm):0; ?>" data-max-cpm="<?php echo isset($campaign->max_cpm)?esc_attr($campaign->max_cpm):0; ?>" data-created="<?php echo esc_attr(strtotime($campaign->created_at ?? '')); ?>" data-countries="<?php $cjson = json_decode($campaign->cpm_json_by_country, true); echo esc_attr(implode(',', array_keys($cjson ?: array()))); ?>">
                        <div class="cvp-campaign-header cvp-campaign-header--prominent">
                            <h3><?php echo esc_html($campaign->title); ?></h3>
                            <span class="cvp-badge cvp-badge--<?php echo $campaign->status; ?>">
                                <?php echo $campaign->status === 'active' ? 'Activa' : ($campaign->status === 'paused' ? 'Pausada' : 'Agotada'); ?>
                            </span>
                        </div>
                        
                        <div class="cvp-campaign-body">
                            <div class="cvp-cpm-range">
                                <span>CPM: €<?php echo number_format($campaign->min_cpm, 2); ?> - €<?php echo number_format($campaign->max_cpm, 2); ?></span>
                            </div>
                            
                            <div class="cvp-progress-bar">
                                <div class="cvp-progress-fill" style="width: <?php echo min(100, ($campaign->budget_spent / $campaign->budget_total) * 100); ?>%"></div>
                            </div>
                            <div class="cvp-progress-text">
                                €<?php echo number_format($campaign->budget_spent, 2); ?> / €<?php echo number_format($campaign->budget_total, 2); ?>
                            </div>
                            
                            <div class="cvp-campaign-brief">
                                <?php echo wp_kses_post(wpautop($campaign->brief)); ?>
                            </div>
                        </div>
                        
                        <div class="cvp-campaign-footer">
                            <a href="<?php echo add_query_arg('campaign_id', $campaign->id, cvp_url_campana()); ?>" class="cvp-btn cvp-btn-primary">Ver Detalles</a>
                            
                            <?php if (is_user_logged_in() && in_array('cvp_editor', (array) wp_get_current_user()->roles)): ?>
                                <?php if (!clipviews_pro_is_editor_in_campaign($campaign->id, get_current_user_id())): ?>
                                    <button class="cvp-btn cvp-btn-secondary cvp-join-campaign-btn" data-id="<?php echo $campaign->id; ?>">Unirme</button>
                                <?php else: ?>
                                    <span class="cvp-joined">Ya estás unido</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_campaign_list', 'clipviews_pro_campaign_list_shortcode');

// Shortcode para detalle de campaña [cvp_campaign_detail]
function clipviews_pro_campaign_detail_shortcode($atts) {
    $atts = shortcode_atts(array(
        'id' => get_query_var('campaign_id', 0),
    ), $atts, 'cvp_campaign_detail');
    
    $campaign_id = intval($atts['id']);
    
    if ($campaign_id <= 0) {
        return '<div class="cvp-root cvp-dark cvp-whop"><div class="cvp-container"><p>ID de campaña no válido.</p></div></div>';
    }
    
    $campaign = clipviews_pro_get_campaign($campaign_id);
    
    if (!$campaign) {
        return '<div class="cvp-root cvp-dark cvp-whop"><div class="cvp-container"><p>Campaña no encontrada.</p></div></div>';
    }
    
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <?php if (is_user_logged_in()): ?>
                        <a href="<?php echo esc_url( cvp_url_panel() ); ?>" class="cvp-btn cvp-btn-primary">Panel de control</a>
                    <?php else: ?>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registro / Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="cvp-container">
            <div class="cvp-breadcrumb">
                <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a> / <?php echo esc_html($campaign->title); ?>
            </div>
            
            <div class="cvp-campaign-detail">
                <div class="cvp-campaign-header cvp-campaign-header--prominent">
                    <h1><?php echo esc_html($campaign->title); ?></h1>
                    <span class="cvp-badge cvp-badge--<?php echo $campaign->status; ?>">
                        <?php echo $campaign->status === 'active' ? 'Activa' : ($campaign->status === 'paused' ? 'Pausada' : 'Agotada'); ?>
                    </span>
                </div>
                
                <div class="cvp-campaign-info cvp-detail-grid">
                    <div class="cvp-campaign-meta">
                        <div class="cvp-meta-item">
                            <span class="cvp-meta-label">Presupuesto Total:</span>
                            <span class="cvp-meta-value">€<?php echo number_format($campaign->budget_total, 2); ?></span>
                        </div>
                        <div class="cvp-meta-item">
                            <span class="cvp-meta-label">Presupuesto Gastado:</span>
                            <span class="cvp-meta-value">€<?php echo number_format($campaign->budget_spent, 2); ?></span>
                        </div>
                        <div class="cvp-meta-item">
                            <span class="cvp-meta-label">Rango CPM:</span>
                            <span class="cvp-meta-value">€<?php echo number_format($campaign->min_cpm, 2); ?> - €<?php echo number_format($campaign->max_cpm, 2); ?></span>
                        </div>
                        <div class="cvp-meta-item">
                            <span class="cvp-meta-label">Creador:</span>
                            <span class="cvp-meta-value"><?php echo esc_html($campaign->creator_name); ?></span>
                        </div>
                    </div>
                    <div class="cvp-stats-stack">
                        <div class="cvp-meta-block"><div class="cvp-text-secondary">Presupuesto</div><div>€<?php echo number_format($campaign->budget_total,2); ?></div></div>
                        <div class="cvp-meta-block"><div class="cvp-text-secondary">Gastado</div><div>€<?php echo number_format($campaign->budget_spent,2); ?></div></div>
                        <div class="cvp-meta-block"><div class="cvp-text-secondary">CPM min–max</div><div>€<?php echo number_format($campaign->min_cpm,2); ?> – €<?php echo number_format($campaign->max_cpm,2); ?></div></div>
                        <div class="cvp-meta-block"><div class="cvp-text-secondary">Creador</div><div><?php echo esc_html($campaign->creator_name); ?></div></div>
                    </div>
                    <div class="cvp-progress-container">
                        <div class="cvp-progress-bar">
                            <div class="cvp-progress-fill" style="width: <?php echo min(100, ($campaign->budget_spent / $campaign->budget_total) * 100); ?>%"></div>
                        </div>
                        <div class="cvp-progress-text">
                            <?php echo round(($campaign->budget_spent / $campaign->budget_total) * 100); ?>% gastado
                            (€<?php echo number_format($campaign->budget_spent, 2); ?> / €<?php echo number_format($campaign->budget_total, 2); ?>)
                        </div>
                    </div>
                </div>
                
                <div class="cvp-campaign-brief">
                    <h2>Brief de la Campaña</h2>
                    <?php echo wp_kses_post(wpautop($campaign->brief)); ?>
                </div>
                
                <div class="cvp-campaign-cpm">
                    <h2>CPM por País</h2>
                    <div class="cvp-cpm-grid">
                        <?php foreach ($campaign->cpm_by_country as $country => $cpm): ?>
                            <div class="cvp-cpm-item">
                                <span class="cvp-country-flag"><?php echo clipviews_pro_get_country_flag($country); ?></span>
                                <span class="cvp-country-name"><?php echo clipviews_pro_get_country_name($country); ?></span>
                                <span class="cvp-cpm-value">€<?php echo number_format($cpm, 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <?php if (is_user_logged_in() && in_array('cvp_editor', (array) wp_get_current_user()->roles)): ?>
                    <div class="cvp-campaign-actions">
                        <?php if (!clipviews_pro_is_editor_in_campaign($campaign->id, get_current_user_id())): ?>
                            <button class="cvp-btn cvp-btn-primary cvp-join-campaign-btn" data-id="<?php echo $campaign->id; ?>">Unirme a esta Campaña</button>
                        <?php else: ?>
                            <div class="cvp-campaign-joined">
                                <span>Ya estás unido a esta campaña</span>
                                <button class="cvp-btn cvp-btn-secondary cvp-report-views-btn" data-id="<?php echo $campaign->id; ?>">Reportar Vistas</button>
                                <button class="cvp-btn cvp-btn-danger cvp-leave-campaign-btn" data-id="<?php echo $campaign->id; ?>">Salir de la Campaña</button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <div class="cvp-campaign-reports">
                    <h2>Reportes Recientes</h2>
                    <div class="cvp-table-responsive">
                        <table class="cvp-table">
                            <thead>
                                <tr>
                                    <th>Editor</th>
                                    <th>País</th>
                                    <th>Vistas</th>
                                    <th>Vistas Validadas</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (clipviews_pro_get_campaign_reports($campaign->id) as $report): ?>
                                    <tr>
                                        <td><?php echo esc_html($report->editor_name); ?></td>
                                        <td><?php echo esc_html($report->country); ?></td>
                                        <td><?php echo number_format($report->views); ?></td>
                                        <td><?php echo number_format($report->validated_views); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($report->created_at)); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_campaign_detail', 'clipviews_pro_campaign_detail_shortcode');

// Shortcode para landing [cvp_landing]
function clipviews_pro_landing_shortcode() {
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <?php if (is_user_logged_in()): ?>
                        <a href="<?php echo esc_url( cvp_url_panel() ); ?>" class="cvp-btn cvp-btn-primary">Panel de control</a>
                    <?php else: ?>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registro / Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="cvp-hero">
            <div class="cvp-container">
                <div class="cvp-hero-content">
                    <h1>Monetiza tu contenido y colabora con creadores</h1>
                    <p>ClipViews Pro conecta a creadores de contenido con editores talentosos, ofreciendo una plataforma transparente donde cada visualización cuenta.</p>
                    <div class="cvp-hero-buttons">
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary cvp-btn-large">Comenzar Ahora</a>
                        <a href="<?php echo esc_url( cvp_url_como() ); ?>" class="cvp-btn cvp-btn-secondary cvp-btn-large">Cómo Funciona</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="cvp-container">
            <div class="cvp-steps">
                <h2>¿Cómo funciona ClipViews Pro?</h2>
                <div class="cvp-steps-grid">
                    <div class="cvp-step">
                        <div class="cvp-step-number">1</div>
                        <h3>Regístrate</h3>
                        <p>Crea tu cuenta como Creador o Editor según tu rol en el ecosistema de contenido.</p>
                    </div>
                    <div class="cvp-step">
                        <div class="cvp-step-number">2</div>
                        <h3>Crea o Únete</h3>
                        <p>Los creadores lanzan campañas con presupuesto y los editores se unen para colaborar.</p>
                    </div>
                    <div class="cvp-step">
                        <div class="cvp-step-number">3</div>
                        <h3>Monetiza</h3>
                        <p>Reporta visualizaciones reales y recibe pagos por cada 1,000 vistas según el CPM de cada país.</p>
                    </div>
                </div>
            </div>
            
            <div class="cvp-active-campaigns">
                <h2>Campañas Activas</h2>
                <div class="cvp-campaigns-grid">
                    <?php foreach (array_slice(clipviews_pro_get_active_campaigns(), 0, 4) as $campaign): ?>
                        <div class="cvp-campaign-card" data-title="<?php echo esc_attr($campaign->title); ?>" data-status="<?php echo esc_attr($campaign->status); ?>" data-min-cpm="<?php echo isset($campaign->min_cpm)?esc_attr($campaign->min_cpm):0; ?>" data-max-cpm="<?php echo isset($campaign->max_cpm)?esc_attr($campaign->max_cpm):0; ?>" data-created="<?php echo esc_attr(strtotime($campaign->created_at ?? '')); ?>" data-countries="<?php $cjson = json_decode($campaign->cpm_json_by_country, true); echo esc_attr(implode(',', array_keys($cjson ?: array()))); ?>">
                            <div class="cvp-campaign-header cvp-campaign-header--prominent">
                                <h3><?php echo esc_html($campaign->title); ?></h3>
                                <span class="cvp-badge cvp-badge--<?php echo $campaign->status; ?>">
                                    <?php echo $campaign->status === 'active' ? 'Activa' : ($campaign->status === 'paused' ? 'Pausada' : 'Agotada'); ?>
                                </span>
                            </div>
                            
                            <div class="cvp-campaign-body">
                                <div class="cvp-cpm-range">
                                    <span>CPM: €<?php echo number_format($campaign->min_cpm, 2); ?> - €<?php echo number_format($campaign->max_cpm, 2); ?></span>
                                </div>
                                
                                <div class="cvp-progress-bar">
                                    <div class="cvp-progress-fill" style="width: <?php echo min(100, ($campaign->budget_spent / $campaign->budget_total) * 100); ?>%"></div>
                                </div>
                                <div class="cvp-progress-text">
                                    €<?php echo number_format($campaign->budget_spent, 2); ?> / €<?php echo number_format($campaign->budget_total, 2); ?>
                                </div>
                                
                                <div class="cvp-campaign-brief">
                                    <?php echo wp_trim_words(wp_kses_post($campaign->brief), 20); ?>
                                </div>
                            </div>
                            
                            <div class="cvp-campaign-footer">
                                <a href="<?php echo add_query_arg('campaign_id', $campaign->id, cvp_url_campana()); ?>" class="cvp-btn cvp-btn-primary">Ver Detalles</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cvp-text-center">
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>" class="cvp-btn cvp-btn-secondary">Ver Todas las Campañas</a>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_landing', 'clipviews_pro_landing_shortcode');

// Shortcode para cómo funciona [cvp_how_it_works]
function clipviews_pro_how_it_works_shortcode() {
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <?php if (is_user_logged_in()): ?>
                        <a href="<?php echo esc_url( cvp_url_panel() ); ?>" class="cvp-btn cvp-btn-primary">Panel de control</a>
                    <?php else: ?>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registro / Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="cvp-container">
            <h1 class="cvp-page-title">Cómo Funciona ClipViews Pro</h1>
            
            <div class="cvp-accordion">
                <div class="cvp-accordion-item">
                    <button class="cvp-accordion-header">Para Creadores de Contenido</button>
                    <div class="cvp-accordion-content">
                        <div class="cvp-accordion-inner">
                            <p>Como creador, ClipViews Pro te permite:</p>
                            <ul>
                                <li>Crear campañas con presupuesto definido</li>
                                <li>Establecer CPM (Coste por Mil) diferenciado por país</li>
                                <li>Recibir reportes de visualizaciones validadas</li>
                                <li>Controlar el gasto y pausar campañas cuando lo necesites</li>
                                <li>Acceder a editores talentosos para amplificar tu contenido</li>
                            </ul>
                            <p>Todo con un sistema anti-bots que garantiza visualizaciones reales y transparencia en cada transacción.</p>
                            <div class="cvp-text-center">
                                <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registrarme como Creador</a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="cvp-accordion-item">
                    <button class="cvp-accordion-header">Para Editores de Contenido</button>
                    <div class="cvp-accordion-content">
                        <div class="cvp-accordion-inner">
                            <p>Como editor, ClipViews Pro te ofrece:</p>
                            <ul>
                                <li>Acceso a campañas de creadores con presupuesto garantizado</li>
                                <li>Reporte de visualizaciones con validación anti-fraude</li>
                                <li>Pagos transparentes según el CPM de cada país</li>
                                <li>Sistema de reputación basado en la calidad de tus reportes</li>
                                <li>Libertad para unirte o salir de campañas según tu conveniencia</li>
                            </ul>
                            <p>Monetiza tu trabajo editorial colaborando con los mejores creadores de contenido.</p>
                            <div class="cvp-text-center">
                                <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registrarme como Editor</a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="cvp-accordion-item">
                    <button class="cvp-accordion-header">Nuestro Sistema Anti-Bots</button>
                    <div class="cvp-accordion-content">
                        <div class="cvp-accordion-inner">
                            <p>En ClipViews Pro implementamos múltiples capas de seguridad:</p>
                            <ul>
                                <li>Límites de reportes por hora y por usuario</li>
                                <li>Detección de picos anómalos en las visualizaciones</li>
                                <li>Validación de coherencia geográfica y temporal</li>
                                <li>Integración con servicios externos como Cloudflare Bot Management</li>
                                <li>Sistema de puntuación de reputación para editores</li>
                            </ul>
                            <p>Garantizamos que cada visualización reportada sea real y beneficiosa para ambas partes.</p>
                        </div>
                    </div>
                </div>
                
                <div class="cvp-accordion-item">
                    <button class="cvp-accordion-header">Proceso de Pago</button>
                    <div class="cvp-accordion-content">
                        <div class="cvp-accordion-inner">
                            <p>Nuestro sistema de pagos funciona así:</p>
                            <ol>
                                <li>El creador establece un presupuesto total para la campaña</li>
                                <li>Define CPMs diferenciados por país</li>
                                <li>Los editores reportan visualizaciones con su país de origen</li>
                                <li>Nuestro sistema valida las visualizaciones</li>
                                <li>Se calcula el gasto: (vistas_validadas / 1000) * CPM_país</li>
                                <li>El presupuesto se descuenta automáticamente</li>
                                <li>Los editores acumulan ganancias para retirar</li>
                            </ol>
                            <p>Transparente, justo y automatizado. Sin intermediarios ni comisiones ocultas.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_how_it_works', 'clipviews_pro_how_it_works_shortcode');

// Shortcode para información de creadores [cvp_creators_info]
function clipviews_pro_creators_info_shortcode() {
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <?php if (is_user_logged_in()): ?>
                        <a href="<?php echo esc_url( cvp_url_panel() ); ?>" class="cvp-btn cvp-btn-primary">Panel de control</a>
                    <?php else: ?>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registro / Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="cvp-container">
            <h1 class="cvp-page-title">Para Creadores de Contenido</h1>
            
            <div class="cvp-info-section">
                <div class="cvp-info-content">
                    <h2>Amplifica tu alcance con editores talentosos</h2>
                    <p>ClipViews Pro conecta a creadores como tú con una red de editores especializados que pueden llevar tu contenido a nuevas audiencias. Nuestra plataforma garantiza que cada visualización sea real y que tu inversión se utilice de manera eficiente.</p>
                    
                    <div class="cvp-features">
                        <div class="cvp-feature">
                            <div class="cvp-feature-icon">📊</div>
                            <h3>Control Total</h3>
                            <p>Establece presupuestos, define CPMs por país y pausa campañas cuando lo necesites.</p>
                        </div>
                        <div class="cvp-feature">
                            <div class="cvp-feature-icon">🔒</div>
                            <h3>Seguridad Anti-Bots</h3>
                            <p>Nuestro sistema avanzado detecta y filtra visualizaciones fraudulentas automáticamente.</p>
                        </div>
                        <div class="cvp-feature">
                            <div class="cvp-feature-icon">💰</div>
                            <h3>Pagos Transparentes</h3>
                            <p>Solo pagas por visualizaciones reales validadas, sin costes ocultos ni sorpresas.</p>
                        </div>
                    </div>
                    
                    <div class="cvp-cta">
                        <h3>¿Listo para llevar tu contenido al siguiente nivel?</h3>
                        <p>Únete a cientos de creadores que ya están maximizando su alcance con ClipViews Pro.</p>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary cvp-btn-large">Registrarme como Creador</a>
                    </div>
                </div>
                
                <div class="cvp-info-image">
                    <img src="<?php echo CLIPVIEWS_PRO_URL; ?>assets/images/creadores.jpg" alt="Creadores de contenido" loading="lazy" decoding="async" fetchpriority="low">
                </div>
            </div>
            
            <div class="cvp-testimonials">
                <h2>Lo que dicen nuestros creadores</h2>
                <div class="cvp-testimonials-grid">
                    <div class="cvp-testimonial">
                        <div class="cvp-testimonial-content">
                            <p>"ClipViews Pro me permitió triplicar mis visualizaciones en menos de un mes. El sistema anti-bots es excelente y la transparencia en los pagos es total."</p>
                        </div>
                        <div class="cvp-testimonial-author">
                            <div class="cvp-author-avatar">👤</div>
                            <div class="cvp-author-info">
                                <div class="cvp-author-name">Ana Martínez</div>
                                <div class="cvp-author-role">Creadora de contenido sobre viajes</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="cvp-testimonial">
                        <div class="cvp-testimonial-content">
                            <p>"La posibilidad de establecer CPMs diferentes por país ha sido revolucionaria para mis campañas. Ahora puedo optimizar mi presupuesto según el valor de cada mercado."</p>
                        </div>
                        <div class="cvp-testimonial-author">
                            <div class="cvp-author-avatar">👤</div>
                            <div class="cvp-author-info">
                                <div class="cvp-author-name">Carlos Rodríguez</div>
                                <div class="cvp-author-role">Productor de videos educativos</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_creators_info', 'clipviews_pro_creators_info_shortcode');

// Shortcode para información de editores [cvp_editors_info]
function clipviews_pro_editors_info_shortcode() {
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <?php if (is_user_logged_in()): ?>
                        <a href="<?php echo esc_url( cvp_url_panel() ); ?>" class="cvp-btn cvp-btn-primary">Panel de control</a>
                    <?php else: ?>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registro / Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="cvp-container">
            <h1 class="cvp-page-title">Para Editores de Contenido</h1>
            
            <div class="cvp-info-section">
                <div class="cvp-info-content">
                    <h2>Monetiza tu talento editorial</h2>
                    <p>En ClipViews Pro, tu trabajo como editor tiene valor real. Conectamos tus habilidades con creadores que necesitan amplificar su contenido y están dispuestos a pagar por visualizaciones auténticas. Sin intermediarios, con pagos transparentes y un sistema que reconoce tu calidad.</p>
                    
                    <div class="cvp-features">
                        <div class="cvp-feature">
                            <div class="cvp-feature-icon">💵</div>
                            <h3>Ganancias Garantizadas</h3>
                            <p>Cada visualización validada genera ingresos según el CPM establecido para tu país.</p>
                        </div>
                        <div class="cvp-feature">
                            <div class="cvp-feature-icon">⭐</div>
                            <h3>Sistema de Reputación</h3>
                            <p>Califica las campañas y construye tu reputación para acceder a mejores oportunidades.</p>
                        </div>
                        <div class="cvp-feature">
                            <div class="cvp-feature-icon">🔓</div>
                            <h3>Libertad y Flexibilidad</h3>
                            <p>Únete a las campañas que quieras, reporta cuando puedas y retira tus ganancias sin complicaciones.</p>
                        </div>
                    </div>
                    
                    <div class="cvp-cta">
                        <h3>¿Listo para empezar a ganar con tu talento?</h3>
                        <p>Únete a nuestra comunidad de editores y descubre una nueva forma de monetizar tu trabajo.</p>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary cvp-btn-large">Registrarme como Editor</a>
                    </div>
                </div>
                
                <div class="cvp-info-image">
                    <img src="<?php echo CLIPVIEWS_PRO_URL; ?>assets/images/editores.jpg" alt="Editores de contenido" loading="lazy" decoding="async" fetchpriority="low">
                </div>
            </div>
            
            <div class="cvp-testimonials">
                <h2>Lo que dicen nuestros editores</h2>
                <div class="cvp-testimonials-grid">
                    <div class="cvp-testimonial">
                        <div class="cvp-testimonial-content">
                            <p>"ClipViews Pro ha cambiado mi forma de trabajar. Ahora puedo enfocarme en crear contenido de calidad sabiendo que seré recompensado justamente por cada visualización real."</p>
                        </div>
                        <div class="cvp-testimonial-author">
                            <div class="cvp-author-avatar">👤</div>
                            <div class="cvp-author-info">
                                <div class="cvp-author-name">Laura Gómez</div>
                                <div class="cvp-author-role">Editora de videos de reseñas</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="cvp-testimonial">
                        <div class="cvp-testimonial-content">
                            <p>"Me encanta la transparencia del sistema. Puedo ver exactamente cuánto he ganado por cada campaña y el proceso de reporte es súper sencillo."</p>
                        </div>
                        <div class="cvp-testimonial-author">
                            <div class="cvp-author-avatar">👤</div>
                            <div class="cvp-author-info">
                                <div class="cvp-author-name">Miguel Ángel Torres</div>
                                <div class="cvp-author-role">Editor de contenido educativo</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_editors_info', 'clipviews_pro_editors_info_shortcode');

// Shortcode para ranking [cvp_ranking]
function clipviews_pro_ranking_shortcode() {
    ob_start();
    ?>
    <div class="cvp-root cvp-dark cvp-whop">
        <div class="cvp-header">
            <div class="cvp-container">
                <div class="cvp-brand">🚀 ClipViews Pro</div>
                <nav class="cvp-nav">
                    <a href="<?php echo esc_url( cvp_url_inicio() ); ?>">Inicio</a>
                    <a href="<?php echo esc_url( cvp_url_como() ); ?>">Cómo funciona</a>
                    <a href="<?php echo esc_url( cvp_url_creadores() ); ?>">Creadores</a>
                    <a href="<?php echo esc_url( cvp_url_editores() ); ?>">Editores</a>
                    <a href="<?php echo esc_url( cvp_url_campanas() ); ?>">Campañas</a>
                    <a href="<?php echo esc_url( cvp_url_ranking() ); ?>">Ranking</a>
                </nav>
                <div class="cvp-auth-buttons">
                    <?php if (is_user_logged_in()): ?>
                        <a href="<?php echo esc_url( cvp_url_panel() ); ?>" class="cvp-btn cvp-btn-primary">Panel de control</a>
                    <?php else: ?>
                        <a href="<?php echo esc_url( cvp_url_registro() ); ?>" class="cvp-btn cvp-btn-primary">Registro / Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="cvp-container">
            <h1 class="cvp-page-title">Ranking de ClipViews Pro</h1>
            
            <div class="cvp-ranking-tabs">
                <button class="cvp-tab-btn active" data-tab="creators">Top Creadores</button>
                <button class="cvp-tab-btn" data-tab="editors">Top Editores</button>
            </div>
            
            <div class="cvp-tab-content active" id="creators-tab">
                <div class="cvp-ranking-section">
                    <h2>Creadores con Mayor Inversión</h2>
                    <div class="cvp-ranking-list">
                        <?php foreach (clipviews_pro_get_top_creators() as $index => $creator): ?>
                            <div class="cvp-ranking-item">
                                <div class="cvp-ranking-position"><?php echo $index + 1; ?></div>
                                <div class="cvp-ranking-avatar">👤</div>
                                <div class="cvp-ranking-info">
                                    <div class="cvp-ranking-name"><?php echo esc_html($creator->display_name); ?></div>
                                    <div class="cvp-ranking-meta">
                                        <span>Inversión: €<?php echo number_format($creator->total_investment, 2); ?></span>
                                        <span>Campañas: <?php echo $creator->campaigns_count; ?></span>
                                    </div>
                                </div>
                                <div class="cvp-ranking-value">€<?php echo number_format($creator->total_investment, 2); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="cvp-tab-content" id="editors-tab">
                <div class="cvp-ranking-section">
                    <h2>Editores con Más Visualizaciones</h2>
                    <div class="cvp-ranking-list">
                        <?php foreach (clipviews_pro_get_top_editors() as $index => $editor): ?>
                            <div class="cvp-ranking-item">
                                <div class="cvp-ranking-position"><?php echo $index + 1; ?></div>
                                <div class="cvp-ranking-avatar">👤</div>
                                <div class="cvp-ranking-info">
                                    <div class="cvp-ranking-name"><?php echo esc_html($editor->display_name); ?></div>
                                    <div class="cvp-ranking-meta">
                                        <span>Vistas: <?php echo number_format($editor->total_views); ?></span>
                                        <span>Ganancias: €<?php echo number_format($editor->estimated_earnings, 2); ?></span>
                                    </div>
                                </div>
                                <div class="cvp-ranking-value"><?php echo number_format($editor->total_views); ?> vistas</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('cvp_ranking', 'clipviews_pro_ranking_shortcode');
