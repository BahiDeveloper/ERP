// dg_mobile_manager.js - Gestionnaire moderne et responsive corrigé
// Utilise UNIQUEMENT les vraies données de la base de données

class DGMobileManager {
    constructor() {
        this.currentFilter = 'a_valider';
        this.currentData = [];
        this.currentAppelData = null;
        this.isLoading = false;
        this.isMobile = window.innerWidth < 768;
        this.refreshInterval = null;
        
        // Configuration API avec gestion d'erreurs robuste
        this.apiConfig = {
            timeout: 30000,
            retries: 3,
            baseUrl: '',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        
        this.init();
    }

    async init() {
        console.log('🚀 DG Mobile Manager - Initialisation avec données réelles');
        
        try {
            this.setupEventListeners();
            this.setupMobileGestures();
            await this.loadInitialData();
            this.startPeriodicRefresh();
            this.updateClock();
            
            this.showNotification('Interface mobile initialisée', 'success');
        } catch (error) {
            console.error('❌ Erreur initialisation:', error);
            this.showNotification('Erreur d\'initialisation', 'error');
        }
    }

    // === CONFIGURATION ET LISTENERS ===

    setupEventListeners() {
        // Navigation tabs
        document.querySelectorAll('.nav-tab').forEach(tab => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                this.handleTabClick(tab);
            });
        });

        // Modal
        const modal = document.getElementById('appel-modal');
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) this.closeModal();
            });
        }

        // Bouton fermer modal
        const closeBtn = modal?.querySelector('.close, [onclick="closeModal()"]');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.closeModal());
        }

        // FAB refresh
        const fab = document.getElementById('refresh-fab');
        if (fab) {
            fab.addEventListener('click', () => this.refreshData());
        }
    }

    setupMobileGestures() {
        // Pull to refresh
        let startY = 0;
        let isRefreshing = false;
        
        document.addEventListener('touchstart', (e) => {
            startY = e.touches[0].pageY;
        }, { passive: true });
        
        document.addEventListener('touchmove', (e) => {
            if (window.scrollY === 0 && 
                e.touches[0].pageY > startY + 100 && 
                !isRefreshing && 
                !this.isLoading) {
                
                isRefreshing = true;
                this.refreshData();
                setTimeout(() => isRefreshing = false, 3000);
            }
        }, { passive: true });

        // Modal swipe down to close
        const modal = document.getElementById('appel-modal');
        if (modal) {
            let modalStartY = 0;
            
            modal.addEventListener('touchstart', (e) => {
                modalStartY = e.touches[0].pageY;
            }, { passive: true });
            
            modal.addEventListener('touchmove', (e) => {
                if (e.touches[0].pageY > modalStartY + 150) {
                    this.closeModal();
                }
            }, { passive: true });
        }
    }

    // === CHARGEMENT DES DONNÉES ===

    async loadInitialData() {
        await Promise.all([
            this.loadStats(),
            this.loadAppels()
        ]);
    }

    async loadStats() {
        try {
            const data = await this.apiCall('api_get_stats_dg.php');
            if (data.success) {
                this.displayStats(data.stats);
                this.updateCounts(data.stats);
                console.log('📊 Stats DG chargées:', data.stats);
            }
        } catch (error) {
            console.error('❌ Erreur stats:', error);
            this.showNotification('Erreur chargement statistiques', 'error');
        }
    }

    async loadAppels() {
        if (this.isLoading) return;
        
        this.isLoading = true;
        this.showLoading();
        
        try {
            const url = `api_get_appels_dg.php?filter=${this.currentFilter}&t=${Date.now()}`;
            const data = await this.apiCall(url);
            
            if (data.success) {
                this.currentData = data.appels || [];
                this.displayAppels(this.currentData);
                
                if (data.stats) {
                    this.updateCounts(data.stats);
                }
                
                console.log(`📋 ${this.currentData.length} appels chargés (${this.currentFilter})`);
            } else {
                throw new Error(data.message || 'Erreur inconnue');
            }
        } catch (error) {
            console.error('❌ Erreur chargement appels:', error);
            this.showNotification('Erreur de chargement', 'error');
            this.showEmptyState();
        } finally {
            this.hideLoading();
            this.isLoading = false;
        }
    }

    // === AFFICHAGE DES DONNÉES ===

    displayStats(stats) {
        const container = document.getElementById('stats-container');
        if (!container) return;

        container.innerHTML = `
            <div class="stats-card" onclick="dgManager.filterBy('a_valider')">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-xl font-bold text-orange-600 mb-1">${stats.a_valider?.count || 0}</h3>
                        <p class="text-xs text-gray-600">À valider</p>
                        <p class="text-xs text-orange-600 truncate">${this.formatAmount(stats.a_valider?.montant || 0)} F</p>
                    </div>
                    <span class="material-icons text-lg text-orange-600">pending_actions</span>
                </div>
            </div>

            <div class="stats-card" onclick="dgManager.filterBy('valides_dg')">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-xl font-bold text-green-600 mb-1">${stats.valides_dg?.count || 0}</h3>
                        <p class="text-xs text-gray-600">Validés DG</p>
                        <p class="text-xs text-green-600 truncate">${this.formatAmount(stats.valides_dg?.montant || 0)} F</p>
                    </div>
                    <span class="material-icons text-lg text-green-600">verified</span>
                </div>
            </div>

            <div class="stats-card" onclick="dgManager.filterBy('rejetes_dg')">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-xl font-bold text-red-600 mb-1">${stats.rejetes_dg?.count || 0}</h3>
                        <p class="text-xs text-gray-600">Rejetés</p>
                        <p class="text-xs text-red-600 truncate">${this.formatAmount(stats.rejetes_dg?.montant || 0)} F</p>
                    </div>
                    <span class="material-icons text-lg text-red-600">cancel</span>
                </div>
            </div>

            <div class="stats-card">
                <div class="flex justify-between items-start">
                    <div class="w-full">
                        <h3 class="text-lg font-bold text-blue-600 mb-1">${stats.progression || 0}%</h3>
                        <p class="text-xs text-gray-600 mb-2">Progression</p>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${stats.progression || 0}%"></div>
                        </div>
                    </div>
                    <span class="material-icons text-lg text-blue-600">trending_up</span>
                </div>
            </div>
        `;
    }

    updateCounts(stats) {
        const elements = {
            'count-pending': stats.a_valider?.count || 0,
            'count-validated': stats.valides_dg?.count || 0,
            'count-rejected': stats.rejetes_dg?.count || 0,
            'count-total': stats.total || 0
        };

        Object.entries(elements).forEach(([id, value]) => {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        });
    }

    displayAppels(appels) {
        const container = document.getElementById('appels-container');
        if (!container) return;
        
        if (!appels || appels.length === 0) {
            this.showEmptyState();
            return;
        }

        container.innerHTML = appels.map(appel => this.createAppelCard(appel)).join('');
    }

    createAppelCard(appel) {
        const progression = appel.progression || 0;
        const validesFinance = appel.nb_elements_valides_finance || 0;
        const modifications = appel.nb_modifications || 0;

        return `
            <div class="table-row" onclick="dgManager.viewAppel('${appel.code_appel}')">
                <div class="table-row-header">
                    <div>
                        <div class="font-mono text-sm font-bold text-blue-600">${appel.code_appel}</div>
                        <div class="text-xs text-gray-500">${this.formatDate(appel.date_creation)}</div>
                    </div>
                    <div class="text-right">
                        <div class="font-bold text-sm">${this.formatAmount(appel.montant_total)} F</div>
                        <span class="status-badge status-${appel.statut_admin || appel.statut}">
                            ${this.getStatusLabel(appel.statut_admin || appel.statut)}
                        </span>
                    </div>
                </div>
                
                <div class="table-row-content">
                    <div>
                        <div class="text-xs text-gray-500 mb-1">Demandeur</div>
                        <div class="font-medium text-sm text-truncate">${appel.demandeur_nom || 'User '+appel.user_id}</div>
                        <div class="text-xs text-gray-600 text-truncate">${appel.entite || ''}</div>
                    </div>
                    
                    <div>
                        <div class="text-xs text-gray-500 mb-1">Éléments</div>
                        <div class="text-sm">${appel.nb_elements || 0} élément(s)</div>
                        <div class="text-xs text-green-600">${validesFinance} validés F.</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="text-xs text-gray-500 mb-1">Progression</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: ${progression}%"></div>
                    </div>
                    <div class="text-xs text-gray-600 mt-1">${Math.round(progression)}% traité</div>
                </div>
                
                <div class="table-row-actions">
                    <button class="btn btn-primary btn-sm" onclick="event.stopPropagation(); dgManager.viewAppel('${appel.code_appel}')">
                        <span class="material-icons text-sm">visibility</span>
                        Voir
                    </button>
                    
                    ${validesFinance > 0 ? `
                        <button class="btn btn-success btn-sm" onclick="event.stopPropagation(); dgManager.quickValidate('${appel.code_appel}')">
                            <span class="material-icons text-sm">check</span>
                            Valider
                        </button>
                    ` : ''}
                    
                    ${modifications > 0 ? `
                        <div class="text-xs text-orange-600 self-center">${modifications} modif.</div>
                    ` : ''}
                </div>
            </div>
        `;
    }

    // === ACTIONS PRINCIPALES ===

    async viewAppel(codeAppel) {
        this.showLoading('Chargement détails...');
        
        try {
            const url = `api_get_appel_details.php?code=${encodeURIComponent(codeAppel)}&t=${Date.now()}`;
            const data = await this.apiCall(url);
            
            if (data.success) {
                this.currentAppelData = data;
                this.displayAppelDetails(data);
                this.showModal();
                console.log(`👁️ Détails appel ${codeAppel} chargés`);
            } else {
                throw new Error(data.message || 'Erreur inconnue');
            }
        } catch (error) {
            console.error('❌ Erreur détails appel:', error);
            this.showNotification('Erreur lors du chargement des détails', 'error');
        } finally {
            this.hideLoading();
        }
    }

    displayAppelDetails(data) {
        const { appel, elements, totaux, justificatifs, historique, context } = data;
        const modalBody = document.getElementById('modal-body');
        
        if (!modalBody) return;

        modalBody.innerHTML = `
            <div class="space-y-4">
                <!-- Info Appel -->
                <div class="card p-4">
                    <h4 class="font-bold mb-3 flex items-center">
                        <span class="material-icons mr-2 text-blue-600">info</span>
                        Informations (ID: ${appel.id})
                    </h4>
                    <div class="space-y-2 text-sm">
                        <div><strong>Demandeur:</strong> ${appel.demandeur_nom || 'Non défini'}</div>
                        <div><strong>Email:</strong> ${appel.demandeur_email || 'Non défini'}</div>
                        <div><strong>Entité:</strong> ${appel.entite || 'Non défini'}</div>
                        <div><strong>Département:</strong> ${appel.departement || 'Non défini'}</div>
                        <div><strong>Date:</strong> ${this.formatDate(appel.date_creation)}</div>
                        <div><strong>Montant total:</strong> ${this.formatAmount(appel.montant_total)} FCFA</div>
                    </div>
                    <div class="mt-3 p-3 bg-blue-50 rounded-lg text-sm">
                        <strong>Désignation:</strong> ${appel.designation}
                        ${appel.justification ? `<br><br><strong>Justification:</strong> ${appel.justification}` : ''}
                    </div>
                </div>

                <!-- Résumé Financier -->
                <div class="card p-4 bg-gradient-to-br from-blue-50 to-indigo-50">
                    <h4 class="font-bold mb-3 flex items-center">
                        <span class="material-icons mr-2 text-green-600">monetization_on</span>
                        Résumé Financier
                    </h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="text-center p-2 bg-white rounded-lg">
                            <div class="text-lg font-bold text-blue-600">${this.formatAmount(totaux.montant_valide_finance || 0)}</div>
                            <div class="text-xs text-gray-600">Validé Finance</div>
                        </div>
                        <div class="text-center p-2 bg-white rounded-lg">
                            <div class="text-lg font-bold text-green-600">${this.formatAmount(totaux.montant_valide_dg || 0)}</div>
                            <div class="text-xs text-gray-600">Validé DG</div>
                        </div>
                    </div>
                </div>

                <!-- Éléments -->
                <div class="card p-4">
                    <div class="flex justify-between items-center mb-3">
                        <h4 class="font-bold flex items-center">
                            <span class="material-icons mr-2 text-purple-600">inventory</span>
                            Éléments (${elements.length})
                        </h4>
                        ${this.getElementsActions(elements, context)}
                    </div>
                    
                    <div class="space-y-3">
                        ${elements.map(element => this.createElementCard(element, context)).join('')}
                    </div>
                </div>

                ${this.createJustificatifsSection(justificatifs)}
                ${this.createHistoriqueSection(historique)}
            </div>
        `;
        
        this.updateModalFooter(appel, elements, context);
    }

    getElementsActions(elements, context) {
        const validElements = elements.filter(e => e.statut === 'valide');
        
        if (!context?.can_validate_effective || validElements.length === 0) {
            return '';
        }

        return `
            <button class="btn btn-success btn-sm" onclick="dgManager.validateAllElements('${context.appel_id || ''}')">
                Valider tout (${validElements.length})
            </button>
        `;
    }

    createElementCard(element, context) {
        const canValidate = context?.can_validate_effective && element.statut === 'valide';
        const modifications = element.nb_modifications || element.nb_modifications_total || 0;

        return `
            <div class="element-card">
                <div class="flex justify-between items-start mb-2">
                    <div class="flex-1">
                        <h5 class="font-medium text-gray-900 text-sm">${element.designation}</h5>
                        <div class="text-xs text-gray-600 mt-1">
                            ${element.quantite} ${element.unite || ''} × ${this.formatAmount(element.prix_unitaire)} = ${this.formatAmount(element.montant_total)} F
                        </div>
                        ${modifications > 0 ? `
                            <div class="text-xs text-orange-600 mt-1">Modifié ${modifications} fois</div>
                        ` : ''}
                    </div>
                    <span class="status-badge status-${element.statut}">${this.getStatusLabel(element.statut)}</span>
                </div>
                
                ${element.commentaire ? `
                    <div class="mt-2 p-2 bg-blue-50 rounded text-xs">
                        <strong>Commentaire Finance:</strong> ${element.commentaire}
                    </div>
                ` : ''}
                
                ${canValidate ? `
                    <div class="flex gap-2 mt-3">
                        <button class="btn btn-success btn-sm flex-1" onclick="dgManager.validateElement(${element.id})">
                            <span class="material-icons text-sm">check</span>
                            Valider
                        </button>
                        <button class="btn btn-danger btn-sm flex-1" onclick="dgManager.rejectElement(${element.id})">
                            <span class="material-icons text-sm">close</span>
                            Rejeter
                        </button>
                    </div>
                ` : ''}
            </div>
        `;
    }

    createJustificatifsSection(justificatifs) {
        if (!justificatifs || justificatifs.length === 0) return '';
        
        return `
            <div class="card p-4">
                <h4 class="font-bold mb-3 flex items-center">
                    <span class="material-icons mr-2 text-blue-600">attach_file</span>
                    Justificatifs (${justificatifs.length})
                </h4>
                <div class="space-y-2">
                    ${justificatifs.map(file => `
                        <div class="flex items-center p-2 bg-gray-50 rounded-lg">
                            <span class="material-icons text-gray-500 mr-2 text-sm">description</span>
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-xs truncate">${file.nom_fichier}</div>
                                <div class="text-xs text-gray-500">
                                    ${Math.round(file.taille_fichier / 1024)} KB
                                </div>
                            </div>
                            <a href="${file.chemin_fichier}" target="_blank" class="text-blue-600 ml-2">
                                <span class="material-icons text-sm">download</span>
                            </a>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
    }

    createHistoriqueSection(historique) {
        if (!historique || historique.length === 0) return '';
        
        return `
            <div class="card p-4">
                <h4 class="font-bold mb-3 flex items-center">
                    <span class="material-icons mr-2 text-gray-600">history</span>
                    Historique (${historique.length})
                </h4>
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    ${historique.slice(0, 10).map(item => `
                        <div class="p-2 bg-gray-50 rounded-lg">
                            <div class="font-medium text-xs">${item.description}</div>
                            <div class="text-xs text-gray-500">
                                ${item.user_nom || 'Utilisateur inconnu'} - ${item.created_at_formatted || this.formatDate(item.created_at)}
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
    }

    // === ACTIONS DE VALIDATION ===

    async validateElement(elementId) {
        const result = await Swal.fire({
            title: 'Valider cet élément ?',
            text: 'L\'élément sera validé effectivement par la Direction Générale',
            input: 'textarea',
            inputPlaceholder: 'Commentaire (optionnel)',
            showCancelButton: true,
            confirmButtonText: 'Valider effectivement',
            confirmButtonColor: '#10b981',
            width: '90%'
        });

        if (result.isConfirmed) {
            await this.processValidation('validate_effective_elements', [elementId], result.value);
        }
    }

    async rejectElement(elementId) {
        const result = await Swal.fire({
            title: 'Rejeter cet élément ?',
            text: 'L\'élément sera rejeté effectivement par la Direction Générale',
            input: 'textarea',
            inputPlaceholder: 'Motif du rejet (obligatoire)',
            inputValidator: (value) => {
                if (!value || value.trim().length < 5) {
                    return 'Le motif doit contenir au moins 5 caractères';
                }
            },
            showCancelButton: true,
            confirmButtonText: 'Rejeter effectivement',
            confirmButtonColor: '#ef4444',
            width: '90%'
        });

        if (result.value) {
            await this.processValidation('reject_effective_elements', [elementId], '', result.value);
        }
    }

    async validateAllElements(appelId) {
        if (!appelId || !this.currentAppelData) return;
        
        const validElements = this.currentAppelData.elements.filter(e => e.statut === 'valide');
        
        if (validElements.length === 0) {
            this.showNotification('Aucun élément à valider', 'warning');
            return;
        }

        const result = await Swal.fire({
            title: 'Valider tout l\'appel ?',
            text: `${validElements.length} élément(s) seront validés effectivement.`,
            input: 'textarea',
            inputPlaceholder: 'Commentaire (optionnel)',
            showCancelButton: true,
            confirmButtonText: `Valider tout (${validElements.length})`,
            confirmButtonColor: '#10b981',
            width: '90%'
        });

        if (result.isConfirmed) {
            await this.processValidation('validate_effective_all', [], result.value, '', appelId);
        }
    }

    async processValidation(action, elementIds, commentaire = '', motifRejet = '', appelId = null) {
        this.showLoading('Validation en cours...');
        
        try {
            const data = await this.apiCall('api_validate_effective.php', 'POST', {
                action: action,
                element_ids: JSON.stringify(elementIds),
                commentaire: commentaire,
                motif_rejet: motifRejet,
                appel_id: appelId
            });

            if (data.success) {
                this.showNotification(data.message || 'Validation réussie', 'success');
                this.closeModal();
                await this.refreshData();
            } else {
                throw new Error(data.message || 'Erreur de validation');
            }
        } catch (error) {
            console.error('❌ Erreur validation:', error);
            this.showNotification('Erreur lors de la validation', 'error');
        } finally {
            this.hideLoading();
        }
    }

    // === GESTION DE L'INTERFACE ===

    updateModalFooter(appel, elements, context) {
        const validElements = elements.filter(e => e.statut === 'valide');
        const footer = document.getElementById('modal-footer');
        
        if (!footer) return;
        
        if (context?.can_validate_effective && validElements.length > 0) {
            footer.innerHTML = `
                <div class="flex gap-3">
                    <button onclick="dgManager.closeModal()" class="btn bg-gray-500 text-white flex-1">
                        Fermer
                    </button>
                    <button onclick="dgManager.validateAllElements('${appel.id}')" class="btn btn-success flex-1">
                        Valider tout (${validElements.length})
                    </button>
                </div>
            `;
        } else {
            footer.innerHTML = `
                <button onclick="dgManager.closeModal()" class="btn bg-gray-500 text-white w-full">
                    Fermer
                </button>
            `;
        }
    }

    // === UTILITAIRES ===

    async apiCall(url, method = 'GET', data = null) {
        const config = {
            method: method,
            headers: this.apiConfig.headers,
            timeout: this.apiConfig.timeout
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
        
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Réponse non-JSON reçue du serveur');
        }
        
        return await response.json();
    }

    formatAmount(amount) {
        const num = parseFloat(amount) || 0;
        return new Intl.NumberFormat('fr-FR').format(num);
    }

    formatDate(dateString) {
        if (!dateString) return '';
        try {
            const date = new Date(dateString);
            return date.toLocaleDateString('fr-FR', { 
                day: '2-digit', 
                month: '2-digit', 
                year: this.isMobile ? '2-digit' : 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        } catch (error) {
            return dateString;
        }
    }

    getStatusLabel(status) {
        const labels = {
            'en_attente': 'Attente',
            'valide': 'Validé',
            'valide_effectif': 'Validé DG',
            'partiellement_valide': 'Partiel',
            'rejete': 'Rejeté',
            'rejet_effectif': 'Rejeté DG'
        };
        return labels[status] || status;
    }

    // === NOTIFICATIONS ET UI ===

    showNotification(message, type = 'info') {
        const colors = {
            success: '#10b981',
            error: '#ef4444',
            warning: '#f59e0b',
            info: '#3b82f6'
        };

        Swal.fire({
            title: message,
            icon: type,
            timer: 3000,
            showConfirmButton: false,
            position: 'top-end',
            toast: true,
            background: colors[type],
            color: 'white',
            customClass: {
                popup: 'text-sm'
            }
        });
    }

    showLoading(message = 'Chargement...') {
        const container = document.getElementById('loading-container');
        const appelsContainer = document.getElementById('appels-container');
        
        if (container && appelsContainer) {
            container.classList.remove('hidden');
            appelsContainer.classList.add('hidden');
        }

        // Afficher aussi un toast pour les actions longues
        if (message !== 'Chargement...') {
            Swal.fire({
                title: message,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
        }
    }

    hideLoading() {
        const container = document.getElementById('loading-container');
        const appelsContainer = document.getElementById('appels-container');
        
        if (container && appelsContainer) {
            container.classList.add('hidden');
            appelsContainer.classList.remove('hidden');
        }

        Swal.close();
    }

    showEmptyState() {
        const emptyState = document.getElementById('empty-state');
        const appelsContainer = document.getElementById('appels-container');
        
        if (emptyState && appelsContainer) {
            emptyState.classList.remove('hidden');
            appelsContainer.classList.add('hidden');
        }
    }

    showModal() {
        const modal = document.getElementById('appel-modal');
        if (modal) {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
    }

    closeModal() {
        const modal = document.getElementById('appel-modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        this.currentAppelData = null;
    }

    // === ACTIONS PUBLIQUES ===

    handleTabClick(tab) {
        const filter = tab.dataset.filter;
        this.filterBy(filter);
    }

    filterBy(filter) {
        document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
        const targetTab = document.querySelector(`[data-filter="${filter}"]`);
        if (targetTab) targetTab.classList.add('active');
        
        this.currentFilter = filter;
        this.loadAppels();
    }

    async refreshData() {
        const fab = document.getElementById('refresh-fab');
        if (fab) {
            fab.style.transform = 'rotate(360deg)';
            setTimeout(() => fab.style.transform = 'rotate(0deg)', 500);
        }
        
        await this.loadInitialData();
        this.showNotification('Données actualisées', 'success');
    }

    quickValidate(codeAppel) {
        this.viewAppel(codeAppel);
    }

    exportData(format) {
        const url = `export_appels.php?format=${format}&source=dg&filter=${this.currentFilter}`;
        window.open(url, '_blank');
        this.showNotification(`Export ${format.toUpperCase()} lancé`, 'info');
    }

    startPeriodicRefresh() {
        // Actualisation automatique toutes les 3 minutes
        this.refreshInterval = setInterval(() => {
            if (!this.isLoading && !this.currentAppelData) {
                this.loadStats();
                this.loadAppels();
            }
        }, 180000);
    }

    updateClock() {
        const updateTime = () => {
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                const now = new Date();
                timeElement.textContent = now.toLocaleTimeString('fr-FR', {
                    hour: '2-digit', 
                    minute: '2-digit'
                });
            }
        };
        
        updateTime();
        setInterval(updateTime, 60000);
    }

    destroy() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
        }
    }
}

// === INITIALISATION GLOBALE ===

let dgManager;

document.addEventListener('DOMContentLoaded', function() {
    try {
        dgManager = new DGMobileManager();
        
        // Exposer globalement pour les événements onclick
        window.dgManager = dgManager;
        
        console.log('✅ DG Mobile Manager initialisé avec succès');
    } catch (error) {
        console.error('❌ Erreur initialisation DG Manager:', error);
    }
});

// Gestion des événements globaux
window.addEventListener('beforeunload', () => {
    if (dgManager) dgManager.destroy();
});

window.addEventListener('online', () => {
    if (dgManager) dgManager.showNotification('Connexion rétablie', 'success');
});

window.addEventListener('offline', () => {
    if (dgManager) dgManager.showNotification('Mode hors ligne', 'warning');
});

console.log('📱 DG Mobile Manager chargé - Optimisé pour mobile');