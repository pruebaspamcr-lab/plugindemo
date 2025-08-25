// includes/cvp.js

document.addEventListener('DOMContentLoaded', function() {
    // Inicializar pestañas
    initTabs();
    
    // Inicializar modales
    initModals();
    
    // Inicializar formularios
    initForms();
    
    // Inicializar acordeones
    initAccordions();
    
    // Inicializar CPM Builder
    initCpmBuilder();
    
    // Inicializar acciones de campañas
    initCampaignActions();
});

// Función para inicializar pestañas
function initTabs() {
    const tabButtons = document.querySelectorAll('.cvp-tab-btn');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const tabContainer = this.closest('.cvp-tabs, .cvp-ranking-tabs');
            if (!tabContainer) return;
            const tabId = this.getAttribute('data-tab');
            
            // Desactivar todas las pestañas
            tabContainer.querySelectorAll('.cvp-tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Activar la pestaña actual
            this.classList.add('active');
            
            // Mostrar el contenido correspondiente
            const scope = tabContainer.parentNode;
            const tabContents = scope.querySelectorAll('.cvp-tab-content');
            tabContents.forEach(content => {
                content.classList.remove('active');
                if (content.id === `${tabId}-tab`) {
                    content.classList.add('active');
                }
            });
        });
    });
}

// Función para inicializar modales
function initModals() {
    const modalTriggers = {
        'cvp-create-campaign-btn': 'cvp-campaign-modal',
        'cvp-edit-campaign-btn': 'cvp-campaign-modal',
        'cvp-report-views-btn': 'cvp-report-modal'
    };
    
    Object.keys(modalTriggers).forEach(triggerClass => {
        const triggers = document.querySelectorAll(`.${triggerClass}, #${triggerClass}`);
        const modalId = modalTriggers[triggerClass];
        const modal = document.getElementById(modalId);
        
        if (!modal) return;
        
        triggers.forEach(trigger => {
            trigger.addEventListener('click', function() {
                // Reset campos
                if (triggerClass === 'cvp-create-campaign-btn') {
                    document.getElementById('cvp-modal-title').textContent = 'Nueva Campaña';
                    document.getElementById('cvp-campaign-id').value = '';
                    document.getElementById('cvp-campaign-title').value = '';
                    document.getElementById('cvp-budget-total').value = '';
                    document.getElementById('cvp-brief').value = '';
                    // limpiar inputs CPM
                    document.querySelectorAll('.cvp-cpm-value-input').forEach(i => (i.value = ''));
                    updateCpmJson();
                } else if (triggerClass === 'cvp-edit-campaign-btn') {
                    const campaignId = this.getAttribute('data-id');
                    loadCampaignData(campaignId);
                } else if (triggerClass === 'cvp-report-views-btn') {
                    const campaignId = this.getAttribute('data-id');
                    document.getElementById('cvp-report-campaign-id').value = campaignId;
                    loadCountryOptions();
                }
                
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        });
        
        // Cerrar modal
        const closeBtn = modal.querySelector('.cvp-modal-close');
        closeBtn.addEventListener('click', function() {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        });
        
        // Cerrar al hacer clic fuera del contenido
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
}

// Función para inicializar formularios
function initForms() {
    // Formulario de registro
    const registerForm = document.getElementById('cvp-register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {
                action_type: 'register',
                username: formData.get('username'),
                email: formData.get('email'),
                password: formData.get('password'),
                role: formData.get('role'),
                nonce: clipviewsPro.nonce
            };
            
            ajaxRequest(data, function(response) {
                if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
                    window.location.href = response.data.redirect;
                } else {
                    cvpToast((response && response.data) || 'Operación fallida', 'error');
                }
            });
        });
    }
    
    // Formulario de login
    const loginForm = document.getElementById('cvp-login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {
                action_type: 'login',
                username: formData.get('username'),
                password: formData.get('password'),
                nonce: clipviewsPro.nonce
            };
            
            ajaxRequest(data, function(response) {
                if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
                    window.location.href = response.data.redirect;
                } else {
                    cvpToast((response && response.data) || 'Operación fallida', 'error');
                }
            });
        });
    }
    
    // Formulario de campaña
    const campaignForm = document.getElementById('cvp-campaign-form');
    if (campaignForm) {
        campaignForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const campaignId = document.getElementById('cvp-campaign-id').value;
            const actionType = campaignId ? 'update_campaign' : 'create_campaign';
            
            const formData = new FormData(this);
            const data = {
                action_type: actionType,
                campaign_id: campaignId,
                title: formData.get('title'),
                cpm_json: document.getElementById('cvp-cpm-json').value,
                budget_total: formData.get('budget_total'),
                brief: formData.get('brief'),
                nonce: clipviewsPro.nonce
            };
            
            if (!data.cpm_json || data.cpm_json === '{}' ) { alert('Debes agregar al menos un país con CPM.'); return; }
            ajaxRequest(data, function(response) {
                if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
                    location.reload();
                } else {
                    cvpToast((response && response.data) || 'Operación fallida', 'error');
                }
            });
        });
    }
    
    // Formulario de reporte de vistas
    const reportForm = document.getElementById('cvp-report-form');
    if (reportForm) {
        reportForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {
                action_type: 'report_views',
                campaign_id: formData.get('campaign_id'),
                country: formData.get('country'),
                views: formData.get('views'),
                note: formData.get('note'),
                nonce: clipviewsPro.nonce
            };
            
            ajaxRequest(data, function(response) {
                if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
                    cvpToast(`Vistas reportadas: ${response.data.validated_views}`, 'success');
                    document.getElementById('cvp-report-modal').classList.remove('active');
                    document.body.style.overflow = '';
                    location.reload();
                } else {
                    cvpToast((response && response.data) || 'Operación fallida', 'error');
                }
            });
        });
    }
}

// Función para inicializar acordeones
function initAccordions() {
    const accordionHeaders = document.querySelectorAll('.cvp-accordion-header');
    
    accordionHeaders.forEach(header => {
        header.addEventListener('click', function() {
            const content = this.nextElementSibling;
            const isActive = content.classList.contains('active');
            
            // Cerrar todos los acordeones
            document.querySelectorAll('.cvp-accordion-content').forEach(item => {
                item.classList.remove('active');
            });
            
            // Abrir el actual si no estaba activo
            if (!isActive) {
                content.classList.add('active');
            }
        });
    });
}

// Función para inicializar CPM Builder
function initCpmBuilder() {
    // Datos de países por región
    const countriesData = {
        eu: [
            { code: 'ES', name: 'España' },
            { code: 'FR', name: 'Francia' },
            { code: 'DE', name: 'Alemania' },
            { code: 'IT', name: 'Italia' },
            { code: 'PT', name: 'Portugal' },
            { code: 'NL', name: 'Países Bajos' },
            { code: 'BE', name: 'Bélgica' },
            { code: 'AT', name: 'Austria' },
            { code: 'CH', name: 'Suiza' },
            { code: 'SE', name: 'Suecia' },
            { code: 'NO', name: 'Noruega' },
            { code: 'DK', name: 'Dinamarca' },
            { code: 'FI', name: 'Finlandia' },
            { code: 'IE', name: 'Irlanda' },
            { code: 'GB', name: 'Reino Unido' },
            { code: 'PL', name: 'Polonia' },
            { code: 'CZ', name: 'República Checa' },
            { code: 'HU', name: 'Hungría' },
            { code: 'GR', name: 'Grecia' },
            { code: 'RO', name: 'Rumanía' }
        ],
        latam: [
            { code: 'MX', name: 'México' },
            { code: 'AR', name: 'Argentina' },
            { code: 'BR', name: 'Brasil' },
            { code: 'CL', name: 'Chile' },
            { code: 'CO', name: 'Colombia' },
            { code: 'PE', name: 'Perú' },
            { code: 'VE', name: 'Venezuela' },
            { code: 'EC', name: 'Ecuador' },
            { code: 'BO', name: 'Bolivia' },
            { code: 'PY', name: 'Paraguay' },
            { code: 'UY', name: 'Uruguay' },
            { code: 'GY', name: 'Guyana' },
            { code: 'SR', name: 'Surinam' },
            { code: 'GF', name: 'Guayana Francesa' },
            { code: 'CU', name: 'Cuba' },
            { code: 'DO', name: 'República Dominicana' },
            { code: 'HT', name: 'Haití' },
            { code: 'JM', name: 'Jamaica' },
            { code: 'TT', name: 'Trinidad y Tobago' },
            { code: 'PA', name: 'Panamá' },
            { code: 'CR', name: 'Costa Rica' },
            { code: 'NI', name: 'Nicaragua' },
            { code: 'HN', name: 'Honduras' },
            { code: 'SV', name: 'El Salvador' },
            { code: 'GT', name: 'Guatemala' },
            { code: 'BZ', name: 'Belice' }
        ],
        us: [
            { code: 'US', name: 'Estados Unidos' },
            { code: 'CA', name: 'Canadá' }
        ]
    };
    

    // --- Nuevo UI simple: selector + input + agregar ---
    const quickWrap = document.createElement('div');
    quickWrap.id = 'cvpQuickCpmAdd';
    quickWrap.innerHTML = `
        <div class="cvp-form-group">
            <label>Agregar CPM por país</label>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <select id="cvp-cpm-country-select" style="flex:1; min-width:220px;"></select>
                <input type="number" id="cvp-cpm-value-input" placeholder="CPM €" step="0.01" min="0" style="width:140px;">
                <button type="button" id="cvp-cpm-add-btn" class="cvp-btn cvp-btn-secondary">Agregar</button>
            </div>
        </div>
        <div class="cvp-form-group">
            <label>Seleccionados</label>
            <div id="cvp-cpm-selected" class="cvp-cpm-list"></div>
        </div>
    `;
    const builder = document.querySelector('.cvp-cpm-builder');
    if (builder) builder.appendChild(quickWrap);

    // Construir lista plana de países para el select
    const allCountries = [...countriesData.eu, ...countriesData.latam, ...countriesData.us];
    const selectEl = document.getElementById('cvp-cpm-country-select');
    if (selectEl) {
        selectEl.innerHTML = '<option value="">Seleccionar país...</option>' + allCountries.map(c => `<option value="${c.code}">${c.name} (${c.code})</option>`).join('');
    }

    window.cvpSelectedMap = window.cvpSelectedMap || {}; const selectedMap = window.cvpSelectedMap; // { 'ES': 3.5, ... }
    window.cvpRenderSelected = function renderSelected() {
        const wrap = document.getElementById('cvp-cpm-selected');
        if (!wrap) return;
        wrap.innerHTML = '';
        Object.keys(selectedMap).forEach(code => {
            const div = document.createElement('div');
            div.className = 'cvp-cpm-item';
            div.innerHTML = `<div>${getCountryFlag(code)} <strong>${code}</strong></div>
                             <div style="display:flex; gap:8px; align-items:center;">
                                <span>€${Number(selectedMap[code]).toFixed(2)}</span>
                                <button type="button" data-code="${code}" class="cvp-btn cvp-btn-sm cvp-btn-danger">Quitar</button>
                             </div>`;
            wrap.appendChild(div);
        });
        // actualizar hidden JSON
        document.getElementById('cvp-cpm-json').value = JSON.stringify(selectedMap);
        // bind remove
        wrap.querySelectorAll('button[data-code]').forEach(btn => {
            btn.onclick = () => { delete selectedMap[btn.getAttribute('data-code')]; window.cvpRenderSelected(); };
        });
    }

    const addBtn = document.getElementById('cvp-cpm-add-btn');
    if (addBtn) {
        addBtn.addEventListener('click', () => {
            const code = (selectEl && selectEl.value) || '';
            const val = parseFloat(document.getElementById('cvp-cpm-value-input').value);
            if (!code) { alert('Selecciona un país'); return; }
            if (!val || val <= 0) { alert('Introduce un CPM válido (> 0)'); return; }
            selectedMap[code] = val;
            window.cvpRenderSelected();
        });
    }
        

    // Inicializar listas de países
    Object.keys(countriesData).forEach(region => {
        const listElement = document.getElementById(`cvp-cpm-list-${region}`);
        const searchElement = document.getElementById(`cvp-cpm-search-${region}`);
        
        if (!listElement) return;
        
        // Renderizar países (omitido en UI simple)
        // renderCountryList(listElement, countriesData[region]);
        
        // Configurar búsqueda
        if (searchElement) {
            searchElement.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const filteredCountries = countriesData[region].filter(country => 
                    country.name.toLowerCase().includes(searchTerm) || 
                    country.code.toLowerCase().includes(searchTerm)
                );
                renderCountryList(listElement, filteredCountries);
            });
        }
    });
    
    // Actualizar JSON cuando cambian los valores (delegación de eventos por si se re-renderiza)
    document.addEventListener('input', function(e) {
        if (e.target && e.target.classList.contains('cvp-cpm-value-input')) {
            updateCpmJson();
        }
    });
}

// Función para renderizar lista de países
function renderCountryList(container, countries) {
    container.innerHTML = '';
    
    countries.forEach(country => {
        const item = document.createElement('div');
        item.className = 'cvp-cpm-item';
        item.innerHTML = `
            <div>
                <span class="cvp-country-flag">${getCountryFlag(country.code)}</span>
                <span class="cvp-country-name">${country.name} (${country.code})</span>
            </div>
            <input type="number" class="cvp-cpm-value-input" data-country="${country.code}" 
                   placeholder="0.00" step="0.01" min="0">
        `;
        container.appendChild(item);
    });
}

// Función para obtener emoji de bandera (simplificado)
function getCountryFlag(countryCode) {
    return countryCode;
}

// Función para actualizar JSON de CPMs
function updateCpmJson() {
    const cpmData = {};
    
    document.querySelectorAll('.cvp-cpm-value-input').forEach(input => {
        const country = input.getAttribute('data-country');
        const value = parseFloat(input.value) || 0;
        
        if (value > 0) {
            cpmData[country] = value;
        }
    });
    
    const jsonField = document.getElementById('cvp-cpm-json');
    if (jsonField) {
        jsonField.value = JSON.stringify(cpmData);
    }
}

// Función para inicializar acciones de campañas
function initCampaignActions() {
    // Eliminar campaña
    const deleteButtons = document.querySelectorAll('.cvp-delete-campaign-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            if (confirm('¿Estás seguro de que quieres eliminar esta campaña? Esta acción no se puede deshacer.')) {
                const campaignId = this.getAttribute('data-id');
                
                const data = {
                    action_type: 'delete_campaign',
                    campaign_id: campaignId,
                    nonce: clipviewsPro.nonce
                };
                
                ajaxRequest(data, function(response) {
                    if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
                        location.reload();
                    } else {
                        cvpToast((response && response.data) || 'Operación fallida', 'error');
                    }
                });
            }
        });
    });
    
    // Duplicar campaña
    const duplicateButtons = document.querySelectorAll('.cvp-duplicate-campaign-btn');
    duplicateButtons.forEach(button => {
        button.addEventListener('click', function() {
            const campaignId = this.getAttribute('data-id');
            
            const data = {
                action_type: 'duplicate_campaign',
                campaign_id: campaignId,
                nonce: clipviewsPro.nonce
            };
            
            ajaxRequest(data, function(response) {
                if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
                    location.reload();
                } else {
                    cvpToast((response && response.data) || 'Operación fallida', 'error');
                }
            });
        });
    });
    
    // Unirse a campaña
    const joinButtons = document.querySelectorAll('.cvp-join-campaign-btn');
    joinButtons.forEach(button => {
        button.addEventListener('click', function() {
            const campaignId = this.getAttribute('data-id');
            
            const data = {
                action_type: 'join_campaign',
                campaign_id: campaignId,
                nonce: clipviewsPro.nonce
            };
            
            ajaxRequest(data, function(response) {
                if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
                    location.reload();
                } else {
                    cvpToast((response && response.data) || 'Operación fallida', 'error');
                }
            });
        });
    });
    
    // Salir de campaña
    const leaveButtons = document.querySelectorAll('.cvp-leave-campaign-btn');
    leaveButtons.forEach(button => {
        button.addEventListener('click', function() {
            if (confirm('¿Estás seguro de que quieres salir de esta campaña?')) {
                const campaignId = this.getAttribute('data-id');
                
                const data = {
                    action_type: 'leave_campaign',
                    campaign_id: campaignId,
                    nonce: clipviewsPro.nonce
                };
                
                ajaxRequest(data, function(response) {
                    if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
                        location.reload();
                    } else {
                        cvpToast((response && response.data) || 'Operación fallida', 'error');
                    }
                });
            }
        });
    });
}

// Función para cargar datos de campaña
function loadCampaignData(campaignId) {
    const data = {
        action: 'cvp_get_campaign_data',
        campaign_id: campaignId,
        nonce: clipviewsPro.nonce
    };
    
    fetch(clipviewsPro.ajaxUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(data)
    })
    .then(response => response.json())
    .then(response => {
        if (response.success) {
                    if (response.data && response.data.redirect) { window.location.href = response.data.redirect; return; }
                    if (typeof clipviewsPro !== 'undefined' && clipviewsPro.panelUrl) { window.location.href = clipviewsPro.panelUrl; return; }
            const campaign = response.data;
            
            document.getElementById('cvp-modal-title').textContent = 'Editar Campaña';
            document.getElementById('cvp-campaign-id').value = campaign.id;
            document.getElementById('cvp-campaign-title').value = campaign.title;
            document.getElementById('cvp-budget-total').value = campaign.budget_total;
            document.getElementById('cvp-brief').value = campaign.brief || '';
            
            // Cargar CPMs
            try {
                const cpmData = JSON.parse(campaign.cpm_json_by_country || '{}');
                document.getElementById('cvp-cpm-json').value = campaign.cpm_json_by_country || '{}';
                
                // Actualizar inputs de CPM
                Object.keys(cpmData).forEach(country => {
                    const input = document.querySelector(`.cvp-cpm-value-input[data-country="${country}"]`);
                    if (input) input.value = cpmData[country];
                });
            } catch (e) {
                console.error('JSON inválido en cpm_json_by_country');
            }
        } else {
            cvpToast('Error al cargar la campaña', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        cvpToast('Error al cargar la campaña', 'error');
    });
}

// Función para cargar opciones de países (demo)
function loadCountryOptions() {
    const select = document.getElementById('cvp-report-country');
    if (!select) return;
    
    // Limpiar opciones
    select.innerHTML = '<option value="">Seleccionar país...</option>';
    
    const countries = ['ES', 'MX', 'AR', 'US', 'FR', 'DE', 'IT', 'BR', 'CL', 'CO'];
    countries.forEach(country => {
        const option = document.createElement('option');
        option.value = country;
        option.textContent = country;
        select.appendChild(option);
    });
}

// Función para realizar peticiones AJAX (WordPress admin-ajax)
function ajaxRequest(data, callback) {
    // Asegurar que incluimos 'action' => 'clipviews_pro_ajax_handler'
    if (!data.action) {
        data.action = 'clipviews_pro_ajax_handler';
    }
    
    fetch(clipviewsPro.ajaxUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(data)
    })
    .then(response => response.json())
    .then(response => {
        callback(response);
    })
    .catch(error => {
        console.error('Error:', error);
        callback({ success: false, data: 'Error de conexión' });
    });
}


// -- cvp-simple-cpm --
document.addEventListener('DOMContentLoaded', function(){
    const sel = document.getElementById('cvp-country-select');
    const cpm = document.getElementById('cvp-country-cpm');
    const add = document.getElementById('cvp-add-cpm');
    const selectedWrap = document.getElementById('cvp-selected-cpms');
    const hiddenWrap = document.getElementById('cvp-hidden-cpms');
    const jsonField = document.getElementById('cvp-cpm-json');

    function renderChips(){
        if (!selectedWrap) return;
        selectedWrap.innerHTML = '';
        const inputs = document.querySelectorAll('.cvp-cpm-value-input');
        inputs.forEach(input => {
            const code = input.getAttribute('data-country');
            const val = parseFloat(input.value)||0;
            if (val>0){
                const chip = document.createElement('div');
                chip.className = 'cvp-chip';
                chip.style.cssText = 'background:var(--cvp-bg-secondary);border:1px solid var(--cvp-border-color);border-radius:20px;padding:6px 10px;display:flex;gap:6px;align-items:center;';
                chip.innerHTML = `<strong>${code}</strong> €${val.toFixed(2)} <button type="button" data-remove="${code}" class="cvp-btn cvp-btn-sm cvp-btn-danger" style="padding:2px 8px;">×</button>`;
                selectedWrap.appendChild(chip);
            }
        });
    }

    function ensureHiddenInput(code){
        let input = hiddenWrap ? hiddenWrap.querySelector(`input.cvp-cpm-value-input[data-country="${code}"]`) : null;
        if (!input){
            input = document.createElement('input');
            input.type = 'number';
            input.className = 'cvp-cpm-value-input';
            input.setAttribute('data-country', code);
            input.step = '0.01';
            input.min = '0';
            hiddenWrap && hiddenWrap.appendChild(input);
        }
        return input;
    }

    function rebuildJson(){
        const data = {};
        document.querySelectorAll('.cvp-cpm-value-input').forEach(input => {
            const code = input.getAttribute('data-country');
            const val = parseFloat(input.value)||0;
            if (code && val>0) data[code] = val;
        });
        if (jsonField) jsonField.value = JSON.stringify(data);
    }

    if (add && sel && cpm){
        add.addEventListener('click', function(){
            const code = (sel.value||'').toUpperCase();
            const val = parseFloat(cpm.value);
            if (!code){ alert('Selecciona un país'); return; }
            if (!val || val<=0){ alert('Introduce un CPM válido'); return; }
            const input = ensureHiddenInput(code);
            input.value = val.toFixed(2);
            rebuildJson();
            renderChips();
            if (typeof updateCpmJson === 'function') updateCpmJson(); // compat
            cpm.value='';
            sel.value='';
        });
        // remove chip
        selectedWrap && selectedWrap.addEventListener('click', function(e){
            const btn = e.target.closest('button[data-remove]');
            if (!btn) return;
            const code = btn.getAttribute('data-remove');
            const input = hiddenWrap ? hiddenWrap.querySelector(`input.cvp-cpm-value-input[data-country="${code}"]`) : null;
            if (input){ input.remove(); rebuildJson(); renderChips(); if (typeof updateCpmJson==='function') updateCpmJson();}
        });
        // prefill from existing inputs (edit mode)
        renderChips();
        rebuildJson();
    }
});
/* cvp-simple-cpm */


// -- cvp-filters --
document.addEventListener('DOMContentLoaded', function(){
    const grid = document.querySelector('.cvp-campaigns-grid');
    if (!grid) return;
    const text = document.getElementById('cvp-filter-text');
    const status = document.getElementById('cvp-filter-status');
    const country = document.getElementById('cvp-filter-country');
    const sort = document.getElementById('cvp-sort');

    function matches(card){
        const t = (text && text.value || '').toLowerCase();
        const st = (status && status.value)||'';
        const co = (country && country.value)||'';
        const title = (card.getAttribute('data-title')||'').toLowerCase();
        const cstatus = card.getAttribute('data-status')||'';
        const countries = (card.getAttribute('data-countries')||'').split(',').filter(Boolean);
        if (t && !title.includes(t)) return false;
        if (st && cstatus !== st) return false;
        if (co && countries.indexOf(co) === -1) return false;
        return true;
    }

    function apply(){
        const cards = Array.from(grid.querySelectorAll('.cvp-campaign-card'));
        // filter
        cards.forEach(c => c.style.display = matches(c) ? '' : 'none');
        // sort
        const mode = (sort && sort.value)||'created_desc';
        const visible = cards.filter(c => c.style.display !== 'none');
        visible.sort((a,b)=>{
            const aCreated = parseInt(a.getAttribute('data-created')||'0',10);
            const bCreated = parseInt(b.getAttribute('data-created')||'0',10);
            const aMax = parseFloat(a.getAttribute('data-max-cpm')||'0')||0;
            const bMax = parseFloat(b.getAttribute('data-max-cpm')||'0')||0;
            switch(mode){
                case 'created_asc': return aCreated - bCreated;
                case 'cpm_desc': return bMax - aMax;
                case 'cpm_asc': return aMax - bMax;
                case 'created_desc':
                default: return bCreated - aCreated;
            }
        });
        // re-append in sorted order
        visible.forEach(c => grid.appendChild(c));
    }

    ;[text,status,country,sort].forEach(el=> el && el.addEventListener('input', apply));
    ;[status,country,sort].forEach(el=> el && el.addEventListener('change', apply));
    apply();
});
/* cvp-filters */


// Toasts
function cvpEnsureToastRoot(){
    let root = document.querySelector('.cvp-toasts');
    if (!root){
        root = document.createElement('div');
        root.className = 'cvp-toasts';
        document.body.appendChild(root);
    }
    return root;
}
function cvpToast(msg, type){
    const root = cvpEnsureToastRoot();
    const el = document.createElement('div');
    el.className = 'cvp-toast ' + (type||'');
    el.textContent = msg;
    root.appendChild(el);
    setTimeout(()=>{ el.style.opacity='0'; el.style.transform='translateY(6px)'; }, 2800);
    setTimeout(()=>{ el.remove(); }, 3500);
}


// Persist & restore filters via query params
document.addEventListener('DOMContentLoaded', function(){
    const text = document.getElementById('cvp-filter-text');
    const status = document.getElementById('cvp-filter-status');
    const country = document.getElementById('cvp-filter-country');
    const sort = document.getElementById('cvp-sort');

    function getParams(){
        const url = new URL(window.location.href);
        return url;
    }
    function setParam(url, key, val){
        if (val === null || val === undefined || val === '') url.searchParams.delete(key);
        else url.searchParams.set(key, val);
    }
    function push(){
        const url = getParams();
        setParam(url, 'q', (text && text.value)||'');
        setParam(url, 'status', (status && status.value)||'');
        setParam(url, 'country', (country && country.value)||'');
        setParam(url, 'sort', (sort && sort.value)||'');
        window.history.replaceState({}, '', url.toString());
    }
    function applyFromQuery(){
        const url = getParams();
        const q = url.searchParams.get('q')||'';
        const st = url.searchParams.get('status')||'';
        const co = url.searchParams.get('country')||'';
        const so = url.searchParams.get('sort')||'';
        if (text) text.value = q;
        if (status) status.value = st;
        if (country) country.value = co;
        if (sort) sort.value = so;
        // trigger existing apply
        const evt = new Event('input', {bubbles:true});
        text && text.dispatchEvent(evt);
        status && status.dispatchEvent(new Event('change', {bubbles:true}));
        country && country.dispatchEvent(new Event('change', {bubbles:true}));
        sort && sort.dispatchEvent(new Event('change', {bubbles:true}));
    }
    [text,status,country,sort].forEach(el=> el && el.addEventListener('change', push));
    [text].forEach(el=> el && el.addEventListener('input', push));

    applyFromQuery();
});
