/**
 * ✅ DG Interface Manager - Version corrigée avec responsivité optimale
 * Gestion complète de l'interface Directeur Général avec KPIs et validation effective
 */
class DGInterfaceManager {
    constructor() {
        this.currentFilter = 'a_valider';
        this.dataTable = null;
        this.currentUserInfo = null;
        this.isMobile = window.innerWidth <= 768;
        this.isTablet = window.innerWidth <= 1024;
        this.modalOpenScrollPosition = 0;
        
        // Détection responsive en temps réel
        window.addEventListener('resize', () => {
            this.isMobile = window.innerWidth <= 768;
            this.isTablet = window.innerWidth <= 1024;
            this.handleResponsiveChanges();
        });
        
        this.init();
    }

    async init() {
        console.log('🚀 Initialisation DG Interface Manager...');
        
        try {
            await this.loadUserInfo();
            await this.loadRealStats();
            this.initializeDataTable();
            this.setupEventListeners();
            this.setupResponsiveUI();
            
            console.log('✅ DG Interface Manager initialisé avec succès');
        } catch (error) {
            console.error('❌ Erreur initialisation DG Manager:', error);
            this.showNotification('Erreur lors de l\'initialisation', 'error');
        }
    }

    // === GESTION RESPONSIVE AMÉLIORÉE ===
    
    setupResponsiveUI() {
        this.updateUIForDevice();
        this.setupTouchGestures();
        
        if (this.isMobile) {
            this.initMobileMenu();
            this.optimizeForMobile();
        }
    }
    
    handleResponsiveChanges() {
        this.updateUIForDevice();
        
        if (this.dataTable) {
            this.dataTable.columns.adjust().responsive.recalc();
        }
        
        // Réajuster les modales ouvertes
        this.adjustModalForDevice();
    }
    
    updateUIForDevice() {
        const statsContainer = document.getElementById('stats-container');
        
        if (this.isMobile) {
            // Mode mobile
            if (statsContainer) {
                statsContainer.className = 'grid grid-cols-1 gap-3 mb-6 px-2';
            }
            document.body.classList.add('mobile-optimized');
        } else if (this.isTablet) {
            // Mode tablette
            if (statsContainer) {
                statsContainer.className = 'grid grid-cols-2 gap-4 mb-6 px-4';
            }
            document.body.classList.remove('mobile-optimized');
        } else {
            // Mode desktop
            if (statsContainer) {
                statsContainer.className = 'grid grid-cols-4 gap-6 mb-6 px-6';
            }
            document.body.classList.remove('mobile-optimized');
        }
    }
    
    optimizeForMobile() {
        // Réduire la hauteur du header pour plus d'espace
        const header = document.querySelector('.header-container');
        if (header) {
            header.style.minHeight = '60px';
        }
        
        // Optimiser la navigation
        const navContent = document.querySelector('.nav-content');
        if (navContent) {
            navContent.style.flexDirection = 'column';
            navContent.style.gap = '0.5rem';
        }
    }
    
    setupTouchGestures() {
        if ('ontouchstart' in window) {
            // Améliorer l'expérience tactile
            document.addEventListener('touchstart', function() {}, { passive: true });
            
            // Optimiser les cartes stats pour le tactile
            document.addEventListener('touchstart', (e) => {
                if (e.target.closest('.stats-card')) {
                    e.target.closest('.stats-card').style.transform = 'scale(0.98)';
                }
            });
            
            document.addEventListener('touchend', (e) => {
                if (e.target.closest('.stats-card')) {
                    setTimeout(() => {
                        e.target.closest('.stats-card').style.transform = '';
                    }, 150);
                }
            });
        }
    }

    // === GESTION DES DONNÉES ===
    
    async loadUserInfo() {
        try {
            this.currentUserInfo = {
                id: window.currentUserId || 1,
                type: 'admin',
                name: window.currentUserName || 'Directeur Général'
            };
        } catch (error) {
            console.error('❌ Erreur chargement info utilisateur:', error);
        }
    }

    async loadRealStats() {
        try {
            this.showLoader('Chargement des statistiques...');
            
            const response = await this.apiCall('api_get_stats_dg.php');
            if (response.success) {
                this.displayRealStats(response.stats);
                console.log('📈 Statistiques réelles chargées:', response.stats);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            console.error('❌ Erreur chargement stats:', error);
            this.showNotification('Erreur lors du chargement des statistiques', 'error');
            this.displayFallbackStats();
        } finally {
            this.hideLoader();
        }
    }

    displayRealStats(stats) {
        const statsContainer = document.getElementById('stats-container');
        if (!statsContainer) return;

        const cardsHtml = this.generateStatsCards(stats);
        statsContainer.innerHTML = cardsHtml;
        
        this.setupStatsCardEvents();
    }
    
    generateStatsCards(stats) {
        const cardClass = this.isMobile ? 'stats-card-mobile' : 'stats-card';
        
        return `
            <div class="${cardClass} cursor-pointer hover:shadow-lg transition-all duration-300" onclick="dgManager.filterData('a_valider')">
                <div class="flex justify-between items-start">
                    <div class="flex-1 min-w-0">
                        <h3 class="${this.isMobile ? 'text-xl' : 'text-2xl'} font-bold text-orange-600 mb-1">${stats.a_valider.count}</h3>
                        <p class="text-sm text-gray-600 font-medium">À valider DG</p>
                        <p class="text-xs text-orange-600 mt-1 truncate">${this.formatAmount(stats.a_valider.montant)} FCFA</p>
                        ${this.renderExamples(stats.a_valider.exemples, 'orange')}
                    </div>
                    <div class="ml-3 flex-shrink-0">
                        <span class="material-icons ${this.isMobile ? 'text-xl' : 'text-2xl'} text-orange-600">pending_actions</span>
                        ${!this.isMobile ? '<div class="text-xs text-orange-500 mt-1">Urgent</div>' : ''}
                    </div>
                </div>
            </div>

            <div class="${cardClass} cursor-pointer hover:shadow-lg transition-all duration-300" onclick="dgManager.filterData('valides_dg')">
                <div class="flex justify-between items-start">
                    <div class="flex-1 min-w-0">
                        <h3 class="${this.isMobile ? 'text-xl' : 'text-2xl'} font-bold text-green-600 mb-1">${stats.valides_dg.count}</h3>
                        <p class="text-sm text-gray-600 font-medium">Validés DG</p>
                        <p class="text-xs text-green-600 mt-1 truncate">${this.formatAmount(stats.valides_dg.montant)} FCFA</p>
                        ${this.renderExamples(stats.valides_dg.exemples, 'green')}
                    </div>
                    <div class="ml-3 flex-shrink-0">
                        <span class="material-icons ${this.isMobile ? 'text-xl' : 'text-2xl'} text-green-600">verified</span>
                        ${!this.isMobile ? '<div class="text-xs text-green-500 mt-1">Ce mois</div>' : ''}
                    </div>
                </div>
            </div>

            <div class="${cardClass} cursor-pointer hover:shadow-lg transition-all duration-300" onclick="dgManager.filterData('partiellement_valides')">
                <div class="flex justify-between items-start">
                    <div class="flex-1 min-w-0">
                        <h3 class="${this.isMobile ? 'text-xl' : 'text-2xl'} font-bold text-blue-600 mb-1">${stats.partiellement_valides.count}</h3>
                        <p class="text-sm text-gray-600 font-medium">En cours</p>
                        <p class="text-xs text-blue-600 mt-1 truncate">${this.formatAmount(stats.partiellement_valides.montant)} FCFA</p>
                        ${this.renderExamples(stats.partiellement_valides.exemples, 'blue')}
                    </div>
                    <div class="ml-3 flex-shrink-0">
                        <span class="material-icons ${this.isMobile ? 'text-xl' : 'text-2xl'} text-blue-600">autorenew</span>
                        ${!this.isMobile ? '<div class="text-xs text-blue-500 mt-1">Partiel</div>' : ''}
                    </div>
                </div>
            </div>

            <div class="${cardClass} cursor-pointer hover:shadow-lg transition-all duration-300" onclick="dgManager.filterData('rejetes_dg')">
                <div class="flex justify-between items-start">
                    <div class="flex-1 min-w-0">
                        <h3 class="${this.isMobile ? 'text-xl' : 'text-2xl'} font-bold text-red-600 mb-1">${stats.rejetes_dg.count}</h3>
                        <p class="text-sm text-gray-600 font-medium">Rejetés DG</p>
                        <p class="text-xs text-red-600 mt-1 truncate">${this.formatAmount(stats.rejetes_dg.montant)} FCFA</p>
                        ${this.renderExamples(stats.rejetes_dg.exemples, 'red')}
                    </div>
                    <div class="ml-3 flex-shrink-0">
                        <span class="material-icons ${this.isMobile ? 'text-xl' : 'text-2xl'} text-red-600">cancel</span>
                        ${!this.isMobile ? '<div class="text-xs text-red-500 mt-1">Ce mois</div>' : ''}
                    </div>
                </div>
            </div>
        `;
    }
    
    renderExamples(exemples, color) {
        if (!exemples || exemples.length === 0) return '';
        
        const maxExamples = this.isMobile ? 1 : 2;
        return exemples.slice(0, maxExamples).map(ex => 
            `<p class="text-xs text-${color}-500 truncate mt-1">${ex.code || ex.designation}</p>`
        ).join('');
    }

    // === DATATABLE SIMPLIFIÉE ===
    
    initializeDataTable() {
        if (this.isMobile) {
            // Sur mobile, utiliser un affichage en liste au lieu de DataTable
            this.initializeMobileList();
        } else {
            this.initializeDesktopTable();
        }
    }
    
    initializeMobileList() {
        // Créer un conteneur de liste pour mobile
        const tableContainer = document.querySelector('#appels-table').parentElement;
        tableContainer.innerHTML = `
            <div id="mobile-appels-list" class="space-y-3">
                <div class="text-center text-gray-500 py-8">
                    <div class="animate-spin inline-block w-6 h-6 border-2 border-blue-500 border-t-transparent rounded-full"></div>
                    <p class="mt-2">Chargement...</p>
                </div>
            </div>
        `;
        
        this.loadMobileData();
    }
    
    async loadMobileData() {
        try {
            const response = await this.apiCall(`api_get_appels_dg.php?filter=${this.currentFilter}`);
            if (response.success) {
                this.displayMobileList(response.data);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            console.error('❌ Erreur chargement données mobile:', error);
            document.getElementById('mobile-appels-list').innerHTML = `
                <div class="text-center text-red-500 py-8">
                    <p>Erreur de chargement</p>
                    <button onclick="dgManager.refreshData()" class="btn btn-primary mt-2">
                        Réessayer
                    </button>
                </div>
            `;
        }
    }
    
    displayMobileList(appels) {
        const listContainer = document.getElementById('mobile-appels-list');
        if (!appels || appels.length === 0) {
            listContainer.innerHTML = `
                <div class="text-center text-gray-500 py-8">
                    <span class="material-icons text-4xl mb-2">inbox</span>
                    <p>Aucun appel de fonds</p>
                </div>
            `;
            return;
        }
        
        const listHtml = appels.map(appel => `
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-4 cursor-pointer" onclick="dgManager.viewAppel('${appel.code_appel}')">
                    <div class="flex justify-between items-start mb-2">
                        <div class="flex-1 min-w-0">
                            <h3 class="font-medium text-sm text-gray-900 truncate">${appel.designation}</h3>
                            <p class="text-xs text-blue-600 font-mono mt-1">${appel.code_appel}</p>
                        </div>
                        <div class="flex-shrink-0 ml-3">
                            <span class="material-icons text-gray-400">chevron_right</span>
                        </div>
                    </div>
                    
                    <div class="flex justify-between items-center text-xs text-gray-600">
                        <div>
                            <span class="font-medium">${this.formatAmountShort(appel.montant_total)} FCFA</span>
                            <span class="ml-2">${appel.nb_elements_total} élém.</span>
                        </div>
                        <div class="flex gap-1">
                            <span class="status-badge status-${appel.statut_finance} text-xs">
                                F: ${this.getStatusLabelShort(appel.statut_finance)}
                            </span>
                            <span class="status-badge status-${appel.statut_admin} text-xs">
                                DG: ${this.getStatusLabelShort(appel.statut_admin)}
                            </span>
                        </div>
                    </div>
                    
                    <div class="mt-2 flex justify-between items-center text-xs text-gray-500">
                        <span>${appel.demandeur_nom || 'N/A'}</span>
                        <span>${appel.entite} • ${appel.departement}</span>
                    </div>
                    
                    ${appel.nb_modifications > 0 ? `
                        <div class="mt-1 text-xs text-orange-600">
                            <span class="material-icons text-xs">edit</span>
                            ${appel.nb_modifications} modification(s)
                        </div>
                    ` : ''}
                </div>
                
                <!-- Actions rapides en bas -->
                ${this.renderMobileActions(appel)}
            </div>
        `).join('');
        
        listContainer.innerHTML = listHtml;
    }
    
    renderMobileActions(appel) {
        let actions = [];
        
        // Validation rapide si possible
        if (appel.nb_elements_valides_finance > 0 && appel.statut_admin === 'en_attente') {
            actions.push(`
                <button class="flex-1 bg-green-50 text-green-700 py-2 px-3 text-xs font-medium border-t border-green-100" 
                        onclick="event.stopPropagation(); dgManager.quickValidate('${appel.code_appel}')">
                    <span class="material-icons text-xs mr-1">check</span>
                    Validation rapide
                </button>
            `);
        }
        
        if (actions.length > 0) {
            return `<div class="flex">${actions.join('')}</div>`;
        }
        
        return '';
    }
    
    initializeDesktopTable() {
        if ($.fn.DataTable.isDataTable('#appels-table')) {
            $('#appels-table').DataTable().destroy();
        }

        this.dataTable = $('#appels-table').DataTable({
            ajax: {
                url: 'api_get_appels_dg.php',
                data: (d) => {
                    d.filter = this.currentFilter;
                    return d;
                },
                dataSrc: 'data'
            },
            columns: this.getColumnsConfig(),
            order: [[0, 'desc']], // Tri par code AF
            pageLength: 10,
            responsive: {
                details: {
                    type: 'inline',
                    header: function (row) {
                        var data = row.data();
                        return 'AF: ' + data.code_appel;
                    }
                }
            },
            dom: 'frtip',
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.11.5/i18n/French.json'
            },
            drawCallback: () => {
                this.setupRowEventListeners();
            }
        });
    }
    
    getColumnsConfig() {
        const baseColumns = [
            { 
                data: 'code_appel', 
                title: 'Code AF', 
                className: 'font-mono text-xs',
                width: this.isMobile ? '80px' : '120px'
            },
            { 
                data: null, 
                title: 'Détails',
                render: (data) => this.renderDetailsColumn(data),
                className: 'min-w-0'
            },
            { 
                data: null, 
                title: 'Montants',
                render: (data) => this.renderAmountColumn(data),
                className: 'text-right'
            }
        ];
        
        if (!this.isMobile) {
            baseColumns.push(
                { 
                    data: null, 
                    title: 'Statut Finance',
                    render: (data) => this.renderStatutFinanceColumn(data),
                    className: 'text-center'
                },
                { 
                    data: null, 
                    title: 'Statut DG',
                    render: (data) => this.renderStatutDGColumn(data),
                    className: 'text-center'
                },
                { 
                    data: null, 
                    title: 'Progression',
                    render: (data) => this.renderProgressionColumn(data),
                    className: 'text-center'
                }
            );
        }
        
        baseColumns.push({
            data: null,
            title: 'Actions',
            render: (data) => this.renderActionsColumn(data),
            orderable: false,
            className: 'text-center',
            width: '150px' // ✅ Largeur réduite car moins de boutons
        });
        
        return baseColumns;
    }
    
    renderDetailsColumn(data) {
        const truncateLength = this.isMobile ? 20 : 40;
        return `
            <div class="space-y-1">
                <div class="font-medium text-sm">${this.truncateText(data.designation, truncateLength)}</div>
                <div class="flex flex-wrap gap-1 text-xs text-gray-600">
                    <span class="bg-gray-100 px-2 py-1 rounded">${this.truncateText(data.entite, 10)}</span>
                    <span class="bg-blue-100 px-2 py-1 rounded text-blue-700">${this.truncateText(data.departement, 10)}</span>
                </div>
                <div class="text-xs text-gray-500">
                    Demandeur: ${this.truncateText(data.demandeur_nom || 'N/A', 15)}
                    ${data.nb_modifications > 0 ? 
                        `<span class="text-orange-600 ml-2">${data.nb_modifications} modif.</span>` : ''
                    }
                </div>
                ${this.isMobile ? `
                    <div class="flex gap-1 text-xs mt-1 flex-wrap">
                        <span class="status-badge status-${data.statut_finance} text-xs">F: ${this.getStatusLabelShort(data.statut_finance)}</span>
                        <span class="status-badge status-${data.statut_admin} text-xs">DG: ${this.getStatusLabelShort(data.statut_admin)}</span>
                    </div>
                ` : ''}
            </div>
        `;
    }
    
    renderAmountColumn(data) {
        return `
            <div class="text-right space-y-1">
                <div class="font-bold ${this.isMobile ? 'text-xs' : 'text-sm'}">${this.formatAmountShort(data.montant_total)} FCFA</div>
                <div class="text-xs text-green-600">F: ${this.formatAmountShort(data.montant_valide_finance || 0)}</div>
                <div class="text-xs text-blue-600">DG: ${this.formatAmountShort(data.montant_valide_dg || 0)}</div>
                <div class="text-xs text-gray-500">${data.nb_elements_total} élém.</div>
            </div>
        `;
    }
    
    renderStatutFinanceColumn(data) {
        return `
            <div class="text-center">
                <span class="status-badge status-${data.statut_finance}">
                    <span class="material-icons text-xs">${this.getStatusIcon(data.statut_finance)}</span>
                    ${this.getStatusLabel(data.statut_finance)}
                </span>
                ${data.date_validation ? 
                    `<div class="text-xs text-gray-500 mt-1">${this.formatDate(data.date_validation)}</div>` : ''
                }
            </div>
        `;
    }

    renderStatutDGColumn(data) {
        return `
            <div class="text-center">
                <span class="status-badge status-${data.statut_admin}">
                    <span class="material-icons text-xs">${this.getStatusIcon(data.statut_admin)}</span>
                    ${this.getStatusLabel(data.statut_admin)}
                </span>
                ${data.date_validation_admin ? 
                    `<div class="text-xs text-gray-500 mt-1">${this.formatDate(data.date_validation_admin)}</div>` : ''
                }
            </div>
        `;
    }

    renderProgressionColumn(data) {
        const progression = data.progression || 0;
        return `
            <div class="text-center">
                <div class="text-xs text-gray-600 mb-1">${Math.round(progression)}%</div>
                <div class="progress-bar w-16 mx-auto">
                    <div class="progress-fill bg-blue-500" style="width: ${progression}%"></div>
                </div>
                <div class="text-xs text-gray-500 mt-1">${this.getProgressionStatus(progression)}</div>
            </div>
        `;
    }

    // ✅ BOUTONS SIMPLIFIÉS - Suppression du bouton Modifier du tableau
    renderActionsColumn(data) {
        const btnSize = this.isMobile ? 'text-xs px-2 py-1' : 'text-xs px-3 py-1';
        
        let buttons = `
            <div class="flex ${this.isMobile ? 'flex-col' : 'flex-wrap'} gap-1 ${this.isMobile ? 'items-center' : 'justify-center'}">
                <button class="btn btn-primary ${btnSize}" onclick="dgManager.viewAppel('${data.code_appel}')">
                    <span class="material-icons text-xs">visibility</span>
                    ${this.isMobile ? '' : 'Voir'}
                </button>
        `;

        // ✅ Bouton validation rapide seulement si éligible
        if (data.nb_elements_valides_finance > 0 && data.statut_admin === 'en_attente') {
            buttons += `
                <button class="btn btn-success ${btnSize}" onclick="dgManager.quickValidate('${data.code_appel}')">
                    <span class="material-icons text-xs">check</span>
                    ${this.isMobile ? '' : 'Valid'}
                </button>
            `;
        }

        // ✅ SUPPRESSION du bouton modifier du tableau - sera dans la modal uniquement

        buttons += '</div>';
        return buttons;
    }

    // === GESTION DES FILTRES ===
    
    filterData(filter) {
        this.currentFilter = filter;
        this.updateFilterUI(filter);
        
        if (this.dataTable) {
            this.dataTable.ajax.reload();
        }
        
        console.log(`🔍 Filtre appliqué: ${filter}`);
    }
    
    updateFilterUI(filter) {
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        const activeBtn = document.querySelector(`[data-filter="${filter}"]`);
        if (activeBtn) {
            activeBtn.classList.add('active');
        }
    }

    // === ACTIONS SUR LES APPELS ===
    
    async viewAppel(codeAppel) {
        try {
            this.showLoader('Chargement des détails...');
            
            const response = await this.apiCall(`api_get_appel_details.php?code=${codeAppel}`);
            if (response.success) {
                this.showAppelModal(response);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            console.error('❌ Erreur affichage appel:', error);
            this.showNotification('Erreur lors du chargement des détails', 'error');
        } finally {
            this.hideLoader();
        }
    }
    
    showAppelModal(response) {
        const { appel, elements, context } = response;
        
        // Sauvegarder la position de scroll avant d'ouvrir la modal
        this.modalOpenScrollPosition = window.pageYOffset;
        
        const elementsHtml = elements.map(element => {
            const canValidate = context.can_validate_dg && 
                              element.statut_finance === 'valide' && 
                              element.statut !== 'valide_effectif' && 
                              element.statut !== 'rejet_effectif';
            
            // ✅ MODIFICATION : Bouton modifier seulement si PAS encore validé par Finance
            const canEdit = context.can_edit && element.statut_finance === 'en_attente';
            
            return `
                <div class="border rounded-lg p-3 bg-gray-50 space-y-2 ${this.isMobile ? 'text-sm' : ''}">
                    <div class="flex ${this.isMobile ? 'flex-col' : 'justify-between items-start'}">
                        <div class="flex-1 ${this.isMobile ? 'mb-2' : ''}">
                            <h5 class="font-medium ${this.isMobile ? 'text-sm' : 'text-base'}">${element.designation}</h5>
                            <div class="text-sm text-gray-600 mt-1">
                                ${element.quantite} ${element.unite} × ${this.formatAmount(element.prix_unitaire)} = 
                                <span class="font-medium">${this.formatAmount(element.montant_total)} FCFA</span>
                            </div>
                            ${element.commentaire ? `
                                <div class="text-xs text-gray-500 mt-2 p-2 bg-gray-100 rounded">
                                    💬 ${element.commentaire}
                                    ${element.validateur_finance_nom || element.validateur_admin_nom ? `
                                        <span class="block text-xs text-gray-400 mt-1 italic">
                                            - ${element.validateur_finance_nom || element.validateur_admin_nom}
                                        </span>
                                    ` : ''}
                                </div>
                            ` : ''}

                            ${element.commentaire_admin && (element.statut === 'valide_effectif' || element.statut === 'rejet_effectif') ? `
                            <div class="text-xs text-blue-500 mt-2 p-2 bg-blue-50 rounded border-l-2 border-blue-200">
                                📋 <strong>DG:</strong> ${element.commentaire_admin}
                            </div>
                        ` : ''}
                            ${element.nb_modifications > 0 ? `
                                <div class="text-xs text-orange-600 mt-1">
                                    <span class="material-icons text-xs">edit</span>
                                    Modifié ${element.nb_modifications} fois
                                </div>
                            ` : ''}
                        </div>
                        
                        <div class="flex ${this.isMobile ? 'justify-between' : 'flex-col items-end'} gap-2">
                            <div class="flex gap-1">
                                <span class="status-badge status-${element.statut_finance} text-xs">
                                    F: ${this.getStatusLabelShort(element.statut_finance)}
                                </span>
                                <span class="status-badge status-${element.statut} text-xs">
                                    DG: ${this.getStatusLabelShort(element.statut)}
                                </span>
                            </div>
                            
                            <div class="flex gap-1 flex-wrap">
                                ${canEdit ? `
                                    <button class="btn btn-warning text-xs" onclick="dgManager.editElement(${element.id})">
                                        <span class="material-icons text-xs">edit</span>
                                        ${this.isMobile ? '' : 'Modif'}
                                    </button>
                                ` : ''}
                                
                                ${canValidate ? `
                                    <button class="btn btn-success text-xs" onclick="dgManager.validateElement(${element.id})">
                                        <span class="material-icons text-xs">check</span>
                                        ${this.isMobile ? '' : 'Valid'}
                                    </button>
                                    <button class="btn btn-danger text-xs" onclick="dgManager.rejectElement(${element.id})">
                                        <span class="material-icons text-xs">close</span>
                                        ${this.isMobile ? '' : 'Reject'}
                                    </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        const modalSize = this.isMobile ? 'max-w-full m-2' : 'max-w-6xl';
        const modalContent = `
            <div class="space-y-4">
                <div class="border-b pb-4">
                    <h3 class="${this.isMobile ? 'text-lg' : 'text-xl'} font-semibold text-gray-800">AF: ${appel.code_appel}</h3>
                    <div class="grid grid-cols-1 ${this.isMobile ? '' : 'md:grid-cols-2'} gap-3 mt-3 text-sm">
                        <div><strong>Entité:</strong> ${appel.entite}</div>
                        <div><strong>Département:</strong> ${appel.departement}</div>
                        <div><strong>Montant total:</strong> ${this.formatAmount(appel.montant_total)} FCFA</div>
                        <div><strong>Statut global:</strong> 
                            <span class="status-badge status-${appel.statut}">${this.getStatusLabel(appel.statut)}</span>
                        </div>
                    </div>
                    <div class="mt-3">
                        <strong>Désignation:</strong> ${appel.designation}
                    </div>
                    ${appel.justification ? `
                        <div class="mt-2">
                            <strong>Justification:</strong> ${appel.justification}
                        </div>
                    ` : ''}
                </div>

                <div class="space-y-3">
                    <h4 class="font-semibold text-gray-800">Éléments (${elements.length})</h4>
                    <div class="max-h-96 overflow-y-auto space-y-3">
                        ${elementsHtml}
                    </div>
                </div>
                
                ${context.can_validate_dg ? `
                    <div class="border-t pt-4">
                        <div class="flex ${this.isMobile ? 'flex-col' : 'flex-row'} gap-2">
                            <button class="btn btn-success" onclick="dgManager.validateAllEffective('${appel.code_appel}')">
                                <span class="material-icons">check_circle</span>
                                Valider tout (DG)
                            </button>
                            <button class="btn btn-danger" onclick="dgManager.rejectAllEffective('${appel.code_appel}')">
                                <span class="material-icons">cancel</span>
                                Rejeter tout (DG)
                            </button>
                        </div>
                    </div>
                ` : ''}
            </div>
        `;

        this.showModal('Détails de l\'appel de fonds', modalContent, modalSize);
    }

    // === VALIDATION EFFECTIVE AVEC FERMETURE AUTO ===
    
    async validateElement(elementId) {
        const result = await Swal.fire({
            title: 'Validation effective DG',
            text: 'Valider définitivement cet élément ?',
            input: 'textarea',
            inputPlaceholder: 'Commentaire de validation (optionnel)',
            showCancelButton: true,
            confirmButtonText: 'Valider effectivement',
            confirmButtonColor: '#16a34a',
            width: this.isMobile ? '90%' : '500px'
        });

        if (result.isConfirmed) {
            await this.processValidation('validate_effective_elements', [elementId], result.value || '');
        }
    }
    
    async rejectElement(elementId) {
        const result = await Swal.fire({
            title: 'Rejet effectif DG',
            text: 'Rejeter définitivement cet élément ?',
            input: 'textarea',
            inputPlaceholder: 'Motif du rejet (obligatoire)',
            inputValidator: (value) => {
                if (!value) return 'Le motif est obligatoire';
            },
            showCancelButton: true,
            confirmButtonText: 'Rejeter effectivement',
            confirmButtonColor: '#dc2626',
            width: this.isMobile ? '90%' : '500px'
        });

        if (result.isConfirmed) {
            await this.processValidation('reject_effective_elements', [elementId], '', result.value);
        }
    }
    
    async validateAllEffective(codeAppel) {
        const result = await Swal.fire({
            title: 'Validation effective complète',
            text: 'Valider effectivement tous les éléments validés par Finance ?',
            input: 'textarea',
            inputPlaceholder: 'Commentaire global (optionnel)',
            showCancelButton: true,
            confirmButtonText: 'Valider tout',
            confirmButtonColor: '#16a34a',
            width: this.isMobile ? '90%' : '500px'
        });

        if (result.isConfirmed) {
            await this.processValidation('validate_effective_all', [], result.value || '', '', codeAppel);
        }
    }
    
    async rejectAllEffective(codeAppel) {
        const result = await Swal.fire({
            title: 'Rejet effectif complet',
            text: 'Rejeter effectivement tous les éléments ?',
            input: 'textarea',
            inputPlaceholder: 'Motif global du rejet (obligatoire)',
            inputValidator: (value) => {
                if (!value) return 'Le motif est obligatoire';
            },
            showCancelButton: true,
            confirmButtonText: 'Rejeter tout',
            confirmButtonColor: '#dc2626',
            width: this.isMobile ? '90%' : '500px'
        });

        if (result.isConfirmed) {
            await this.processValidation('reject_effective_all', [], '', result.value, codeAppel);
        }
    }

    async processValidation(action, elementIds, commentaire = '', motifRejet = '', codeAppel = null) {
        try {
            this.showLoader('Validation en cours...');
            
            const response = await this.apiCall('api_validate_effective.php', 'POST', {
                action: action,
                element_ids: JSON.stringify(elementIds),
                commentaire: commentaire,
                motif_rejet: motifRejet,
                code_appel: codeAppel
            });
            
            if (response.success) {
                this.showNotification(response.message, 'success');
                // ✅ FERMETURE AUTOMATIQUE DE LA MODAL
                this.closeModal();
                this.refreshData();
            } else {
                throw new Error(response.message);
            }
            
        } catch (error) {
            console.error('❌ Erreur validation:', error);
            this.showNotification('Erreur lors de la validation', 'error');
        } finally {
            this.hideLoader();
        }
    }

    // === ACTIONS RAPIDES ===
    
    async quickValidate(codeAppel) {
        const result = await Swal.fire({
            title: 'Validation rapide DG',
            text: `Valider tous les éléments validés par Finance pour ${codeAppel} ?`,
            input: 'textarea',
            inputPlaceholder: 'Commentaire (optionnel)',
            showCancelButton: true,
            confirmButtonText: 'Valider rapidement',
            confirmButtonColor: '#16a34a',
            width: this.isMobile ? '90%' : '500px'
        });

        if (result.isConfirmed) {
            await this.processValidation('validate_effective_all', [], result.value || '', '', codeAppel);
        }
    }

    // ✅ FONCTION EDITAPPEL SIMPLIFIÉE - ouvre juste la modal
    async editAppel(codeAppel) {
        // Simplement ouvrir la modal de détails où les boutons de modification sont disponibles
        await this.viewAppel(codeAppel);
    }

    // ✅ FONCTION EDITELEMENT SIMPLIFIÉE
    async editElement(elementId) {
        // Pour l'instant, montrer un message simple - peut être étendu plus tard
        const result = await Swal.fire({
            title: 'Modification d\'élément',
            text: 'Cette fonctionnalité sera bientôt disponible. Vous pouvez contacter l\'administrateur pour des modifications urgentes.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Compris',
            cancelButtonText: 'Fermer'
        });
        
        // TODO: Implémenter la modification d'élément si nécessaire
        console.log(`Modification demandée pour l'élément ${elementId}`);
    }

    // === UTILITAIRES ===
    
    refreshData() {
        if (this.dataTable) {
            this.dataTable.ajax.reload();
        }
        this.loadRealStats();
    }
    
    setupEventListeners() {
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const filter = btn.getAttribute('data-filter');
                this.filterData(filter);
            });
        });
        
        const refreshBtn = document.getElementById('refresh-data');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.refreshData());
        }
        
        // Gestion du menu mobile
        this.initMobileMenu();
    }
    
    initMobileMenu() {
        const menuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        
        if (menuButton && mobileMenu) {
            menuButton.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
            
            // Fermer le menu au clic en dehors
            document.addEventListener('click', (e) => {
                if (!menuButton.contains(e.target) && !mobileMenu.contains(e.target)) {
                    mobileMenu.classList.add('hidden');
                }
            });
        }
    }
    
    setupStatsCardEvents() {
        // Les événements onclick sont déjà dans le HTML généré
    }
    
    setupRowEventListeners() {
        // Les événements onclick sont déjà dans le HTML généré
    }

    async apiCall(url, method = 'GET', data = null) {
        const config = {
            method: method,
            headers: {
                'Accept': 'application/json'
            }
        };
        
        if (method === 'POST' && data) {
            const formData = new FormData();
            Object.keys(data).forEach(key => {
                formData.append(key, data[key]);
            });
            config.body = formData;
        }
        
        const response = await fetch(url, config);
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        return await response.json();
    }

    // === UTILITAIRES DE FORMATAGE ===

    formatAmount(amount) {
        return new Intl.NumberFormat('fr-FR').format(amount || 0);
    }
    
    formatAmountShort(amount) {
        if (!amount) return '0';
        if (amount >= 1000000) {
            return (amount / 1000000).toFixed(1) + 'M';
        } else if (amount >= 1000) {
            return (amount / 1000).toFixed(0) + 'k';
        }
        return this.formatAmount(amount);
    }

    formatDate(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toLocaleDateString('fr-FR', { 
            day: '2-digit', 
            month: '2-digit', 
            year: this.isMobile ? '2-digit' : 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    truncateText(text, maxLength) {
        if (!text) return '';
        return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
    }

    getStatusLabel(status) {
        const labels = {
            'en_attente': 'En attente',
            'valide': 'Validé',
            'valide_effectif': 'Validé DG',
            'partiellement_valide': 'Partiel',
            'rejete': 'Rejeté',
            'rejet_effectif': 'Rejeté DG'
        };
        return labels[status] || status;
    }
    
    getStatusLabelShort(status) {
        const labels = {
            'en_attente': 'Attente',
            'valide': 'OK',
            'valide_effectif': 'OK DG',
            'partiellement_valide': 'Partiel',
            'rejete': 'KO',
            'rejet_effectif': 'KO DG'
        };
        return labels[status] || status;
    }

    getStatusIcon(status) {
        const icons = {
            'en_attente': 'pending_actions',
            'valide': 'check_circle',
            'valide_effectif': 'verified',
            'partiellement_valide': 'warning',
            'rejete': 'cancel',
            'rejet_effectif': 'cancel'
        };
        return icons[status] || 'help';
    }

    getProgressionStatus(progression) {
        if (progression === 0) return 'À traiter';
        if (progression === 100) return 'Terminé';
        return 'En cours';
    }

    // === GESTION DES MODALES AMÉLIORÉE ===

    showModal(title, content, size = 'max-w-4xl') {
        // Bloquer le scroll de la page
        document.body.style.overflow = 'hidden';
        
        const modal = document.getElementById('modal-container');
        if (modal) {
            modal.innerHTML = `
                <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4" onclick="dgManager.handleModalBackdropClick(event)">
                    <div class="bg-white rounded-lg ${size} w-full max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
                        <div class="flex justify-between items-center p-4 border-b">
                            <h2 class="${this.isMobile ? 'text-lg' : 'text-xl'} font-semibold">${title}</h2>
                            <button onclick="dgManager.closeModal()" class="text-gray-500 hover:text-gray-700 p-1">
                                <span class="material-icons">close</span>
                            </button>
                        </div>
                        <div class="p-4">
                            ${content}
                        </div>
                    </div>
                </div>
            `;
            modal.classList.remove('hidden');
        }
    }
    
    // ✅ GESTION DU CLIC EN DEHORS DE LA MODAL
    handleModalBackdropClick(event) {
        // Fermer la modal si on clique sur le backdrop (pas sur le contenu)
        if (event.target === event.currentTarget) {
            this.closeModal();
        }
    }

    closeModal() {
        const modal = document.getElementById('modal-container');
        if (modal) {
            modal.classList.add('hidden');
            modal.innerHTML = '';
        }
        
        // Rétablir le scroll de la page
        document.body.style.overflow = '';
        
        // Restaurer la position de scroll
        if (this.modalOpenScrollPosition) {
            window.scrollTo(0, this.modalOpenScrollPosition);
        }
    }
    
    adjustModalForDevice() {
        const modal = document.querySelector('#modal-container .bg-white');
        if (modal) {
            if (this.isMobile) {
                modal.classList.remove('max-w-6xl', 'max-w-4xl');
                modal.classList.add('max-w-full', 'm-2');
            } else {
                modal.classList.remove('max-w-full', 'm-2');
            }
        }
    }

    showNotification(message, type = 'info') {
        Swal.fire({
            icon: type,
            title: message,
            showConfirmButton: false,
            timer: 3000,
            toast: true,
            position: this.isMobile ? 'top' : 'top-end',
            width: this.isMobile ? '90%' : 'auto'
        });
    }

    showLoader(text = 'Chargement...') {
        Swal.fire({
            title: text,
            allowOutsideClick: false,
            showConfirmButton: false,
            width: this.isMobile ? '90%' : 'auto',
            willOpen: () => {
                Swal.showLoading();
            }
        });
    }

    hideLoader() {
        Swal.close();
    }

    displayFallbackStats() {
        const statsContainer = document.getElementById('stats-container');
        if (statsContainer) {
            statsContainer.innerHTML = `
                <div class="col-span-full text-center text-gray-500 p-8">
                    <span class="material-icons text-4xl mb-2">error_outline</span>
                    <p class="mb-4">Erreur lors du chargement des statistiques</p>
                    <button onclick="dgManager.loadRealStats()" class="btn btn-primary">
                        <span class="material-icons">refresh</span>
                        Réessayer
                    </button>
                </div>
            `;
        }
    }
}

// Initialisation globale
let dgManager;
document.addEventListener('DOMContentLoaded', () => {
    dgManager = new DGInterfaceManager();
});

// Export pour utilisation externe
window.dgManager = dgManager;