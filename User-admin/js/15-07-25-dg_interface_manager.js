/**
 * ✅ DG Interface Manager - Version responsive complète avec optimisations avancées
 * Gestion complète de l'interface Directeur Général avec KPIs et validation effective
 * Support complet mobile, tablette, desktop avec optimisations performance
 */
class DGInterfaceManager {
    constructor() {
        this.currentFilter = 'a_valider';
        this.dataTable = null;
        this.currentUserInfo = null;
        this.modalOpenScrollPosition = 0;
        this.autoRefreshInterval = 30000; // 30 secondes par défaut

        this.currentModalAppel = null; // Pour tracker l'appel en cours dans le modal
        
        // Détection responsive avancée
        this.detectDeviceCapabilities();
        
        // Gestion des changements de taille d'écran
        this.setupResponsiveListeners();
        
        this.init();
    }

    // === DÉTECTION ET GESTION RESPONSIVE AVANCÉE ===
    
    detectDeviceCapabilities() {
        // Détection précise des tailles d'écran
        const width = window.innerWidth;
        this.screenSize = {
            xs: width < 480,
            sm: width >= 480 && width < 768,
            md: width >= 768 && width < 1024,
            lg: width >= 1024 && width < 1200,
            xl: width >= 1200 && width < 1600,
            xxl: width >= 1600
        };
        
        // Détection des capacités
        this.isMobile = this.screenSize.xs || this.screenSize.sm;
        this.isTablet = this.screenSize.md;
        this.isDesktop = this.screenSize.lg || this.screenSize.xl || this.screenSize.xxl;
        this.hasTouch = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
        this.isPortrait = window.innerHeight > window.innerWidth;
        
        // Détection de la connexion
        if ('connection' in navigator) {
            this.connectionSpeed = navigator.connection.effectiveType;
            this.isSlowConnection = ['slow-2g', '2g'].includes(this.connectionSpeed);
        }
        
        console.log('📱 Capacités détectées:', {
            screenSize: this.screenSize,
            mobile: this.isMobile,
            tablet: this.isTablet,
            desktop: this.isDesktop,
            touch: this.hasTouch,
            portrait: this.isPortrait,
            connection: this.connectionSpeed
        });
    }
    
    setupResponsiveListeners() {
        let resizeTimeout;
        
        // Gestion du redimensionnement
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(() => {
                this.detectDeviceCapabilities();
                this.handleResponsiveChanges();
            }, 250);
        });
        
        // Gestion du changement d'orientation
        window.addEventListener('orientationchange', () => {
            setTimeout(() => {
                this.detectDeviceCapabilities();
                this.handleResponsiveChanges();
                this.recalculateLayout();
            }, 100);
        });
    }
    
    handleResponsiveChanges() {
        this.updateUIForDevice();
        
        // Recalculer le tableau si présent
        if (this.dataTable) {
            this.dataTable.columns.adjust();
            this.dataTable.responsive.recalc();
        }
        
        // Ajuster les modales ouvertes
        this.adjustModalForDevice();
        
        // Mettre à jour l'affichage mobile/desktop
        this.toggleMobileDesktopDisplay();
        
        console.log('🔄 Interface adaptée pour:', this.getDeviceType());
    }
    
    updateUIForDevice() {
        const statsContainer = document.getElementById('stats-container');
        const body = document.body;
        
        // Supprimer les anciennes classes
        body.classList.remove('mobile-optimized', 'tablet-optimized', 'desktop-optimized');
        
        // Configuration selon le type d'appareil
        if (this.isMobile) {
            if (statsContainer) {
                statsContainer.className = 'stats-container grid grid-cols-1 gap-3 m-2';
            }
            body.classList.add('mobile-optimized');
            this.optimizeForMobile();
        } else if (this.isTablet) {
            if (statsContainer) {
                statsContainer.className = 'stats-container grid grid-cols-2 gap-4 m-4';
            }
            body.classList.add('tablet-optimized');
            this.optimizeForTablet();
        } else {
            if (statsContainer) {
                statsContainer.className = 'stats-container grid grid-cols-4 gap-6 m-6';
            }
            body.classList.add('desktop-optimized');
            this.optimizeForDesktop();
        }
        
        // Optimisations tactiles
        if (this.hasTouch) {
            this.enhanceTouchExperience();
        }
    }
    
    optimizeForMobile() {
        // Header collapsible
        this.setupIntelligentHeader();
        
        // Optimiser les zones tactiles
        document.querySelectorAll('.btn, .filter-btn, .stats-card').forEach(element => {
            element.style.minHeight = '44px';
            element.style.minWidth = '44px';
        });
        
        // Navigation verticale
        const navContent = document.querySelector('.nav-content');
        if (navContent) {
            navContent.style.flexDirection = 'column';
            navContent.style.gap = '0.5rem';
        }
        
        // Réduire les animations sur très petits écrans
        if (this.screenSize.xs) {
            document.documentElement.style.setProperty('--transition', 'all 0.1s ease');
        }
    }
    
    optimizeForTablet() {
        // Configuration optimale pour tablettes
        const navContent = document.querySelector('.nav-content');
        if (navContent) {
            navContent.style.flexDirection = 'row';
            navContent.style.flexWrap = 'wrap';
            navContent.style.justifyContent = 'center';
        }
    }
    
    optimizeForDesktop() {
        // Configuration optimale pour desktop
        const navContent = document.querySelector('.nav-content');
        if (navContent) {
            navContent.style.flexDirection = 'row';
            navContent.style.flexWrap = 'wrap';
            navContent.style.justifyContent = 'flex-start';
        }
        
        // Rétablir les transitions normales
        document.documentElement.style.setProperty('--transition', 'all 0.2s ease');
    }
    
    setupIntelligentHeader() {
        if (!this.isMobile) return;
        
        const header = document.querySelector('.header-container');
        if (!header) return;
        
        let lastScrollY = window.scrollY;
        let ticking = false;
        
        const updateHeader = () => {
            const scrollY = window.scrollY;
            
            if (scrollY > lastScrollY && scrollY > 100) {
                // Scroll vers le bas - masquer le header
                header.style.transform = 'translateY(-100%)';
            } else {
                // Scroll vers le haut - afficher le header
                header.style.transform = 'translateY(0)';
            }
            
            lastScrollY = scrollY;
            ticking = false;
        };
        
        // Ajouter l'écouteur de scroll
        if (!header.dataset.scrollListenerAdded) {
            window.addEventListener('scroll', () => {
                if (!ticking) {
                    requestAnimationFrame(updateHeader);
                    ticking = true;
                }
            }, { passive: true });
            header.dataset.scrollListenerAdded = 'true';
        }
    }
    
    enhanceTouchExperience() {
        // Améliorer les interactions tactiles
        document.addEventListener('touchstart', (e) => {
            const target = e.target.closest('.btn, .filter-btn, .stats-card');
            if (target && !target.classList.contains('no-touch-feedback')) {
                target.style.transform = 'scale(0.98)';
                target.style.transition = 'transform 0.1s ease';
            }
        }, { passive: true });
        
        document.addEventListener('touchend', (e) => {
            const target = e.target.closest('.btn, .filter-btn, .stats-card');
            if (target) {
                setTimeout(() => {
                    target.style.transform = '';
                    target.style.transition = 'all 0.2s ease';
                }, 100);
            }
        }, { passive: true });
        
        // Désactiver le zoom sur double tap
        let lastTouchEnd = 0;
        document.addEventListener('touchend', (e) => {
            const now = Date.now();
            if (now - lastTouchEnd <= 300) {
                e.preventDefault();
            }
            lastTouchEnd = now;
        });
    }
    
    toggleMobileDesktopDisplay() {
        const mobileElements = document.querySelectorAll('.responsive-show-mobile');
        const desktopElements = document.querySelectorAll('.responsive-hide-mobile');
        
        mobileElements.forEach(element => {
            element.style.display = this.isMobile ? 'block' : 'none';
        });
        
        desktopElements.forEach(element => {
            element.style.display = this.isMobile ? 'none' : 'block';
        });
    }
    
    recalculateLayout() {
        // Forcer le recalcul du layout après changement d'orientation
        if (this.dataTable) {
            setTimeout(() => {
                this.dataTable.columns.adjust();
                this.dataTable.responsive.recalc();
            }, 100);
        }
        
        // Recalculer les cartes stats
        this.updateStatsLayout();
    }
    
    updateStatsLayout() {
        const statsCards = document.querySelectorAll('.stats-card, .stats-card-mobile');
        statsCards.forEach(card => {
            // Forcer le recalcul des dimensions
            card.style.height = 'auto';
            card.offsetHeight; // Trigger reflow
        });
    }
    
    getDeviceType() {
        if (this.screenSize.xs) return 'xs-mobile';
        if (this.screenSize.sm) return 'sm-mobile';
        if (this.screenSize.md) return 'tablet';
        if (this.screenSize.lg) return 'desktop';
        if (this.screenSize.xl) return 'large-desktop';
        if (this.screenSize.xxl) return 'xl-desktop';
        return 'unknown';
    }

    // === INITIALISATION AVEC OPTIMISATIONS RESPONSIVE ===

    async init() {
        console.log('🚀 Initialisation DG Interface Manager responsive...');
        
        try {
            // Optimisations pour connexions lentes
            if (this.isSlowConnection) {
                this.enableLowBandwidthMode();
            }
            
            await this.loadUserInfo();
            await this.loadRealStats();
            this.initializeDataStructures();
            this.setupEventListeners();
            this.setupResponsiveUI();
            this.setupPerformanceOptimizations();
            
            console.log('✅ DG Interface Manager initialisé avec succès');
            console.log(`📱 Mode: ${this.getDeviceType()}, Touch: ${this.hasTouch}, Connexion: ${this.connectionSpeed}`);
        } catch (error) {
            console.error('❌ Erreur initialisation DG Manager:', error);
            this.showNotification('Erreur lors de l\'initialisation', 'error');
        }
    }
    
    enableLowBandwidthMode() {
        console.warn('🐌 Mode connexion lente activé');
        
        // Réduire la fréquence de rafraîchissement
        this.autoRefreshInterval = Math.max(this.autoRefreshInterval * 2, 60000);
        
        // Désactiver certaines animations
        document.body.classList.add('low-bandwidth');
        document.documentElement.style.setProperty('--transition', 'none');
        
        // Réduire la taille des pages DataTable
        this.defaultPageLength = 5;
    }
    
    setupResponsiveUI() {
        this.updateUIForDevice();
        this.toggleMobileDesktopDisplay();
        
        if (this.hasTouch) {
            this.enhanceTouchExperience();
        }
    }
    
    setupPerformanceOptimizations() {
        // Lazy loading des images si présentes
        if ('IntersectionObserver' in window) {
            this.setupLazyLoading();
        }
        
        // Monitoring des performances
        if ('PerformanceObserver' in window) {
            this.setupPerformanceMonitoring();
        }
        
        // Optimisations mémoire
        this.setupMemoryOptimizations();
    }
    
    setupLazyLoading() {
        const images = document.querySelectorAll('img[data-src]');
        if (images.length === 0) return;
        
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    }
    
    setupPerformanceMonitoring() {
        const observer = new PerformanceObserver((list) => {
            for (const entry of list.getEntries()) {
                if (entry.entryType === 'largest-contentful-paint' && entry.startTime > 4000) {
                    console.warn('⚠️ LCP lent détecté:', entry.startTime, 'ms');
                }
                if (entry.entryType === 'navigation') {
                    console.log('📊 Performance navigation:', {
                        loadTime: entry.loadEventEnd - entry.loadEventStart,
                        domContentLoaded: entry.domContentLoadedEventEnd - entry.domContentLoadedEventStart
                    });
                }
            }
        });
        
        observer.observe({ entryTypes: ['largest-contentful-paint', 'navigation'] });
    }
    
    setupMemoryOptimizations() {
        // Nettoyer les écouteurs d'événements inutiles
        window.addEventListener('beforeunload', () => {
            this.cleanup();
        });
        
        // Surveillance de la mémoire
        if ('memory' in performance) {
            setInterval(() => {
                const memory = performance.memory;
                if (memory.usedJSHeapSize > memory.jsHeapSizeLimit * 0.8) {
                    console.warn('⚠️ Utilisation mémoire élevée:', memory.usedJSHeapSize / 1024 / 1024, 'MB');
                    this.performMemoryCleanup();
                }
            }, 60000); // Vérifier toutes les minutes
        }
    }
    
    performMemoryCleanup() {
        // Forcer le garbage collection si possible
        if (window.gc) {
            window.gc();
        }
        
        // Nettoyer le cache DataTable
        if (this.dataTable) {
            this.dataTable.clear();
            this.dataTable.draw();
        }
    }
    
    cleanup() {
        // Nettoyer les ressources avant déchargement
        if (this.dataTable) {
            this.dataTable.destroy();
            this.dataTable = null;
        }
        
        // Arrêter les intervalles
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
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
        const textSize = {
            title: this.isMobile ? 'text-xl' : 'text-2xl',
            icon: this.isMobile ? 'text-xl' : 'text-2xl'
        };
        
        return `
            <div class="${cardClass} cursor-pointer hover:shadow-lg transition-all duration-300" onclick="dgManager.filterData('a_valider')">
                <div class="flex justify-between items-start">
                    <div class="flex-1 min-w-0">
                        <h3 class="${textSize.title} font-bold text-orange-600 mb-1">${stats.a_valider.count}</h3>
                        <p class="text-sm text-gray-600 font-medium">À valider DG</p>
                        <p class="text-xs text-orange-600 mt-1 truncate">${this.formatAmount(stats.a_valider.montant)} FCFA</p>
                        ${this.renderExamples(stats.a_valider.exemples, 'orange')}
                    </div>
                    <div class="ml-3 flex-shrink-0">
                        <span class="material-icons ${textSize.icon} text-orange-600">pending_actions</span>
                        ${!this.isMobile ? '<div class="text-xs text-orange-500 mt-1">Urgent</div>' : ''}
                    </div>
                </div>
            </div>

            <div class="${cardClass} cursor-pointer hover:shadow-lg transition-all duration-300" onclick="dgManager.filterData('valides_dg')">
                <div class="flex justify-between items-start">
                    <div class="flex-1 min-w-0">
                        <h3 class="${textSize.title} font-bold text-green-600 mb-1">${stats.valides_dg.count}</h3>
                        <p class="text-sm text-gray-600 font-medium">Validés DG</p>
                        <p class="text-xs text-green-600 mt-1 truncate">${this.formatAmount(stats.valides_dg.montant)} FCFA</p>
                        ${this.renderExamples(stats.valides_dg.exemples, 'green')}
                    </div>
                    <div class="ml-3 flex-shrink-0">
                        <span class="material-icons ${textSize.icon} text-green-600">verified</span>
                        ${!this.isMobile ? '<div class="text-xs text-green-500 mt-1">Ce mois</div>' : ''}
                    </div>
                </div>
            </div>

            <div class="${cardClass} cursor-pointer hover:shadow-lg transition-all duration-300" onclick="dgManager.filterData('partiellement_valides')">
                <div class="flex justify-between items-start">
                    <div class="flex-1 min-w-0">
                        <h3 class="${textSize.title} font-bold text-blue-600 mb-1">${stats.partiellement_valides.count}</h3>
                        <p class="text-sm text-gray-600 font-medium">En cours</p>
                        <p class="text-xs text-blue-600 mt-1 truncate">${this.formatAmount(stats.partiellement_valides.montant)} FCFA</p>
                        ${this.renderExamples(stats.partiellement_valides.exemples, 'blue')}
                    </div>
                    <div class="ml-3 flex-shrink-0">
                        <span class="material-icons ${textSize.icon} text-blue-600">autorenew</span>
                        ${!this.isMobile ? '<div class="text-xs text-blue-500 mt-1">Partiel</div>' : ''}
                    </div>
                </div>
            </div>

            <div class="${cardClass} cursor-pointer hover:shadow-lg transition-all duration-300" onclick="dgManager.filterData('rejetes_dg')">
                <div class="flex justify-between items-start">
                    <div class="flex-1 min-w-0">
                        <h3 class="${textSize.title} font-bold text-red-600 mb-1">${stats.rejetes_dg.count}</h3>
                        <p class="text-sm text-gray-600 font-medium">Rejetés DG</p>
                        <p class="text-xs text-red-600 mt-1 truncate">${this.formatAmount(stats.rejetes_dg.montant)} FCFA</p>
                        ${this.renderExamples(stats.rejetes_dg.exemples, 'red')}
                    </div>
                    <div class="ml-3 flex-shrink-0">
                        <span class="material-icons ${textSize.icon} text-red-600">cancel</span>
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

    // === DATATABLE RESPONSIVE COMPLÈTE ===
    
    initializeDataStructures() {
        if (this.isMobile) {
            this.initializeMobileList();
        } else {
            this.initializeDesktopTable();
        }
    }
    
    initializeMobileList() {
        console.log('📱 Initialisation de la liste mobile');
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
            this.displayMobileError();
        }
    }
    
    displayMobileList(appels) {
        const listContainer = document.getElementById('mobile-appels-list');
        if (!listContainer) return;
        
        if (!appels || appels.length === 0) {
            listContainer.innerHTML = this.getEmptyMobileState();
            return;
        }
        
        const listHtml = appels.map(appel => this.renderMobileCard(appel)).join('');
        listContainer.innerHTML = listHtml;
    }
    
    renderMobileCard(appel) {
        return `
            <div class="mobile-appel-card">
                <div class="mobile-appel-header" onclick="dgManager.viewAppel('${appel.code_appel}')">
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
                        <span>${this.truncateText(appel.entite, 15)} • ${this.truncateText(appel.departement, 15)}</span>
                    </div>
                    
                    ${appel.nb_modifications > 0 ? `
                        <div class="mt-1 text-xs text-orange-600">
                            <span class="material-icons text-xs">edit</span>
                            ${appel.nb_modifications} modification(s)
                        </div>
                    ` : ''}
                </div>
                
                ${this.renderMobileActions(appel)}
            </div>
        `;
    }
    
    renderMobileActions(appel) {
        let actions = [];
        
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
    
    getEmptyMobileState() {
        return `
            <div class="text-center text-gray-500 py-8">
                <span class="material-icons text-4xl mb-2">inbox</span>
                <p>Aucun appel de fonds</p>
                <p class="text-xs mt-1">Changez de filtre pour voir d'autres éléments</p>
            </div>
        `;
    }
    
    displayMobileError() {
        const listContainer = document.getElementById('mobile-appels-list');
        if (listContainer) {
            listContainer.innerHTML = `
                <div class="text-center text-red-500 py-8">
                    <span class="material-icons text-4xl mb-2">error_outline</span>
                    <p>Erreur de chargement</p>
                    <button onclick="dgManager.refreshData()" class="btn btn-primary mt-2">
                        <span class="material-icons text-xs">refresh</span>
                        Réessayer
                    </button>
                </div>
            `;
        }
    }
    
    // initializeDesktopTable() {
    //     console.log('💻 Initialisation du tableau desktop');
        
    //     if ($.fn.DataTable.isDataTable('#appels-table')) {
    //         $('#appels-table').DataTable().destroy();
    //     }

    //     const config = this.getDataTableConfig();
    //     this.dataTable = $('#appels-table').DataTable(config);
        
    //     // Ajouter l'indicateur de scroll si nécessaire
    //     setTimeout(() => {
    //         this.addScrollIndicatorToTable();
    //     }, 500);
    // }


    initializeDesktopTable() {
    console.log('💻 Initialisation du tableau desktop');
    
    // Détruire l'ancien tableau s'il existe
    if ($.fn.DataTable.isDataTable('#appels-table')) {
        $('#appels-table').DataTable().destroy();
    }

    try {
        const config = this.getDataTableConfig();
        
        // ✅ Gestion d'erreur au niveau DataTable
        $.fn.dataTable.ext.errMode = function (settings, helpPage, message) {
            console.error('❌ Erreur DataTable:', message);
            
            // Ne pas afficher l'alerte par défaut de DataTables
            // On gère nous-mêmes les erreurs dans ajax.error
            return;
        };
        
        this.dataTable = $('#appels-table').DataTable(config);
        
        console.log('✅ Tableau DataTables initialisé avec succès');
        
    } catch (error) {
        console.error('❌ Erreur initialisation DataTable:', error);
        
        // Afficher un message d'erreur dans le tableau
        const tableBody = document.querySelector('#appels-table tbody');
        if (tableBody) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-red-500 py-8">
                        <div class="space-y-2">
                            <span class="material-icons text-4xl">error_outline</span>
                            <p>Erreur lors du chargement du tableau</p>
                            <button onclick="dgManager.refreshData()" class="btn btn-primary mt-2">
                                <span class="material-icons text-xs">refresh</span>
                                Réessayer
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }
    }
    
    // Ajouter l'indicateur de scroll après un délai
    setTimeout(() => {
        this.addScrollIndicatorToTable();
    }, 500);
}













    
    
    // getDataTableConfig() {
    //     const baseConfig = {
    //         ajax: {
    //             url: 'api_get_appels_dg.php',
    //             data: (d) => {
    //                 d.filter = this.currentFilter;
    //                 return d;
    //             },
    //             dataSrc: 'data'
    //         },
    //         columns: this.getColumnsConfig(),
    //         order: [[0, 'desc']],
    //         pageLength: this.getOptimalPageLength(),
    //         responsive: this.getResponsiveConfig(),
    //         dom: this.getOptimalDom(),
    //         language: {
    //             url: 'https://cdn.datatables.net/plug-ins/1.11.5/i18n/French.json'
    //         },
    //         scrollX: true,
    //         autoWidth: false,
    //         drawCallback: () => {
    //             this.setupRowEventListeners();
    //             this.addScrollIndicatorToTable();
    //         }
    //     };
        
    //     // Optimisations pour connexion lente
    //     if (this.isSlowConnection) {
    //         baseConfig.pageLength = 5;
    //         baseConfig.deferRender = true;
    //     }
        
    //     return baseConfig;
    // }

    getDataTableConfig() {
    const baseConfig = {
        ajax: {
            url: 'api_get_appels_dg.php',
            data: (d) => {
                d.filter = this.currentFilter;
                return d;
            },
            dataSrc: 'data',
            // ✅ Gestion d'erreur ajoutée
            error: (xhr, error, thrown) => {
                console.error('❌ Erreur AJAX DataTables:', {
                    status: xhr.status,
                    error: error,
                    thrown: thrown
                });
                
                // Éviter les alertes pour les erreurs de réseau
                if (xhr.status === 0 || error === 'timeout') {
                    console.warn('⚠️ Problème réseau, pas d\'alerte');
                    return;
                }
                
                // Alerte seulement pour les vraies erreurs serveur
                if (xhr.status >= 500 && typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur de données',
                        text: 'Impossible de charger les données. Réessayez.',
                        confirmButtonText: 'Réessayer'
                    }).then(() => {
                        this.refreshData();
                    });
                }
            }
        },
        columns: this.getColumnsConfig(),
        order: [[0, 'desc']],
        pageLength: this.getOptimalPageLength(),
        responsive: this.getResponsiveConfig(),
        dom: this.getOptimalDom(),
        
        // ✅ FRANÇAIS LOCAL au lieu de l'URL CORS
        language: {
            "sEmptyTable": "Aucune donnée disponible dans le tableau",
            "sInfo": "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
            "sInfoEmpty": "Affichage de 0 à 0 sur 0 entrée",
            "sInfoFiltered": "(filtré à partir de _MAX_ entrées au total)",
            "sInfoPostFix": "",
            "sInfoThousands": " ",
            "sLengthMenu": "Afficher _MENU_ entrées",
            "sLoadingRecords": "Chargement...",
            "sProcessing": "Traitement...",
            "sSearch": "Rechercher :",
            "sSearchPlaceholder": "Rechercher dans le tableau",
            "sZeroRecords": "Aucun enregistrement correspondant trouvé",
            "oPaginate": {
                "sFirst": "Premier",
                "sLast": "Dernier",
                "sNext": "Suivant",
                "sPrevious": "Précédent"
            },
            "oAria": {
                "sSortAscending": " : activer pour trier la colonne par ordre croissant",
                "sSortDescending": " : activer pour trier la colonne par ordre décroissant"
            },
            "select": {
                "rows": {
                    "_": "%d lignes sélectionnées",
                    "0": "Aucune ligne sélectionnée",
                    "1": "1 ligne sélectionnée"
                }
            }
        },
        
        scrollX: true,
        autoWidth: false,
        drawCallback: () => {
            this.setupRowEventListeners();
            this.addScrollIndicatorToTable();
        }
    };
    
    // Optimisations pour connexion lente
    if (this.isSlowConnection) {
        baseConfig.pageLength = 5;
        baseConfig.deferRender = true;
    }
    
    return baseConfig;
}











    
    getOptimalPageLength() {
        if (this.isSlowConnection) return 5;
        if (this.isMobile) return 5;
        if (this.isTablet) return 10;
        return 15;
    }
    
    getResponsiveConfig() {
        if (this.isTablet) {
            return {
                details: {
                    type: 'inline',
                    target: 'tr',
                    renderer: this.mobileDetailRenderer.bind(this)
                }
            };
        }
        
        return {
            details: {
                type: 'column',
                target: 'tr'
            }
        };
    }
    
    getOptimalDom() {
        if (this.isTablet) return 'ftp';
        return 'frtip';
    }
    
    mobileDetailRenderer(api, rowIdx, columns) {
        const data = columns.map((col, i) => {
            return col.hidden ?
                `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                    <td class="font-medium">${col.title}:</td>
                    <td>${col.data}</td>
                </tr>` : '';
        }).join('');
        
        return data ? $('<table class="table table-striped"/>').append(data) : false;
    }
    
    addScrollIndicatorToTable() {
        const wrapper = document.querySelector('.table-wrapper');
        if (!wrapper) return;
        
        const table = wrapper.querySelector('table');
        if (!table) return;
        
        // Supprimer l'ancien indicateur
        const oldIndicator = wrapper.querySelector('.scroll-indicator');
        if (oldIndicator) {
            oldIndicator.remove();
        }
        
        // Vérifier si le scroll est nécessaire
        if (table.scrollWidth <= wrapper.clientWidth) {
            return;
        }
        
        // Ajouter le nouvel indicateur
        const indicator = document.createElement('div');
        indicator.className = 'scroll-indicator';
        indicator.innerHTML = '← Faites défiler pour voir plus →';
        wrapper.appendChild(indicator);
        
        // Masquer l'indicateur quand on scroll
        let hideTimeout;
        wrapper.addEventListener('scroll', () => {
            indicator.style.opacity = '0';
            clearTimeout(hideTimeout);
            hideTimeout = setTimeout(() => {
                if (wrapper.scrollLeft === 0) {
                    indicator.style.opacity = '1';
                }
            }, 1000);
        }, { passive: true });
    }
    
    getColumnsConfig() {
        const baseColumns = [
            { 
                data: 'code_appel', 
                title: 'Code AF', 
                className: 'code-column font-mono text-xs',
                width: this.isMobile ? '80px' : '120px'
            },
            { 
                data: null, 
                title: 'Détails',
                render: (data) => this.renderDetailsColumn(data),
                className: 'details-column min-w-0'
            },
            { 
                data: null, 
                title: 'Montants',
                render: (data) => this.renderAmountColumn(data),
                className: 'amount-column text-right'
            }
        ];
        
        if (!this.isMobile) {
            baseColumns.push(
                { 
                    data: null, 
                    title: 'Statut Finance',
                    render: (data) => this.renderStatutFinanceColumn(data),
                    className: 'status-column text-center',
                    responsivePriority: 2
                },
                { 
                    data: null, 
                    title: 'Statut DG',
                    render: (data) => this.renderStatutDGColumn(data),
                    className: 'status-column text-center',
                    responsivePriority: 2
                },
                { 
                    data: null, 
                    title: 'Progression',
                    render: (data) => this.renderProgressionColumn(data),
                    className: 'status-column text-center',
                    responsivePriority: 3
                }
            );
        }
        
        baseColumns.push({
            data: null,
            title: 'Actions',
            render: (data) => this.renderActionsColumn(data),
            orderable: false,
            className: 'actions-column text-center',
            width: '120px',
            responsivePriority: 1
        });
        
        return baseColumns;
    }
    
    renderDetailsColumn(data) {
        const truncateLength = this.isTablet ? 30 : (this.isMobile ? 20 : 40);
        const shouldShowMobileStatuses = this.isMobile || this.isTablet;
        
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
                ${shouldShowMobileStatuses ? `
                    <div class="flex gap-1 text-xs mt-1 flex-wrap">
                        <span class="status-badge status-${data.statut_finance} text-xs">F: ${this.getStatusLabelShort(data.statut_finance)}</span>
                        <span class="status-badge status-${data.statut_admin} text-xs">DG: ${this.getStatusLabelShort(data.statut_admin)}</span>
                    </div>
                ` : ''}
            </div>
        `;
    }
    
    renderAmountColumn(data) {
        const textSize = this.isTablet ? 'text-xs' : 'text-sm';
        
        return `
            <div class="text-right space-y-1">
                <div class="font-bold ${textSize}">${this.formatAmountShort(data.montant_total)} FCFA</div>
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

    renderActionsColumn(data) {
        const btnSize = this.isTablet ? 'text-xs px-2 py-1' : 'text-xs px-3 py-1';
        const layout = this.isTablet ? 'flex-col' : 'flex-wrap';
        
        let buttons = `
            <div class="flex ${layout} gap-1 justify-center items-center">
                <button class="btn btn-primary ${btnSize}" onclick="dgManager.viewAppel('${data.code_appel}')">
                    <span class="material-icons text-xs">visibility</span>
                    ${this.isTablet ? '' : 'Voir'}
                </button>
        `;

        if (data.nb_elements_valides_finance > 0 && data.statut_admin === 'en_attente') {
            buttons += `
                <button class="btn btn-success ${btnSize}" onclick="dgManager.quickValidate('${data.code_appel}')">
                    <span class="material-icons text-xs">check</span>
                    ${this.isTablet ? '' : 'Valid'}
                </button>
            `;
        }

        buttons += '</div>';
        return buttons;
    }

    // === GESTION DES FILTRES ===
    
    filterData(filter) {
        this.currentFilter = filter;
        this.updateFilterUI(filter);
        
        if (this.isMobile) {
            this.loadMobileData();
        } else if (this.dataTable) {
            this.dataTable.ajax.reload();
        }
        
        console.log(`🔍 Filtre appliqué: ${filter} (${this.getDeviceType()})`);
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
    
    // showAppelModal(response) {
    //     const { appel, elements, context } = response;
    //     // Sauvegarder le code appel pour refresh modal
    //     this.currentModalAppel = appel.code_appel;
        
    //     this.modalOpenScrollPosition = window.pageYOffset;
        
    //     const elementsHtml = elements.map(element => {
    //         const canValidate = context.can_validate_dg && 
    //                           element.statut_finance === 'valide' && 
    //                           element.statut !== 'valide_effectif' && 
    //                           element.statut !== 'rejet_effectif';
            
    //         // const canEdit = context.can_edit && element.statut_finance === 'en_attente';
    //         const canEdit = context.can_edit && element.statut_finance === 'valide';
            
    //         return `
    //             <div class="border rounded-lg p-3 bg-gray-50 space-y-2 ${this.isMobile ? 'text-sm' : ''}">
    //                 <div class="flex ${this.isMobile ? 'flex-col' : 'justify-between items-start'}">
    //                     <div class="flex-1 ${this.isMobile ? 'mb-2' : ''}">
    //                         <h5 class="font-medium ${this.isMobile ? 'text-sm' : 'text-base'}">${element.designation}</h5>
    //                         <div class="text-sm text-gray-600 mt-1">
    //                             ${element.quantite} ${element.unite} × ${this.formatAmount(element.prix_unitaire)} = 
    //                             <span class="font-medium">${this.formatAmount(element.montant_total)} FCFA</span>
    //                         </div>
                           
    //                         ${element.commentaire ? `
    //                             <div class="text-xs text-gray-500 mt-2 p-2 bg-gray-100 rounded">
    //                                 💬 ${element.commentaire}
    //                                 ${element.validateur_finance_nom || element.validateur_admin_nom ? `
    //                                     <span class="block text-xs text-gray-400 mt-1 italic">
    //                                         - ${element.validateur_finance_nom || element.validateur_admin_nom}
    //                                     </span>
    //                                 ` : ''}
    //                             </div>
    //                         ` : ''}

    //                         ${element.commentaire_admin && (element.statut === 'valide_effectif' || element.statut === 'rejet_effectif') ? `
    //                         <div class="text-xs text-blue-500 mt-2 p-2 bg-blue-50 rounded border-l-2 border-blue-200">
    //                             📋 <strong>DG:</strong> ${element.commentaire_admin}
    //                         </div>
    //                     ` : ''}
    //                         ${element.nb_modifications > 0 ? `
    //                             <div class="text-xs text-orange-600 mt-1">
    //                                 <span class="material-icons text-xs">edit</span>
    //                                 Modifié ${element.nb_modifications} fois
    //                             </div>
    //                         ` : ''}
    //                     </div>
                        
    //                     <div class="flex ${this.isMobile ? 'justify-between w-full' : 'flex-col items-end'} gap-2">
    //                         <div class="flex gap-1">
    //                             <span class="status-badge status-${element.statut_finance} text-xs">
    //                                 F: ${this.getStatusLabelShort(element.statut_finance)}
    //                             </span>
    //                             <span class="status-badge status-${element.statut} text-xs">
    //                                 DG: ${this.getStatusLabelShort(element.statut)}
    //                             </span>
    //                         </div>
                            
    //                         <div class="flex gap-1 flex-wrap">
    //                             ${canEdit ? `
    //                                 <button class="btn btn-warning text-xs" onclick="dgManager.editElement(${element.id})">
    //                                     <span class="material-icons text-xs">edit</span>
    //                                     ${this.isMobile ? '' : 'Modif'}
    //                                 </button>
    //                             ` : ''}
                                
    //                             ${canValidate ? `
    //                                 <button class="btn btn-success text-xs" onclick="dgManager.validateElement(${element.id})">
    //                                     <span class="material-icons text-xs">check</span>
    //                                     ${this.isMobile ? '' : 'Valid'}
    //                                 </button>
    //                                 <button class="btn btn-danger text-xs" onclick="dgManager.rejectElement(${element.id})">
    //                                     <span class="material-icons text-xs">close</span>
    //                                     ${this.isMobile ? '' : 'Reject'}
    //                                 </button>
    //                             ` : ''}
    //                         </div>
    //                     </div>
    //                 </div>
    //             </div>
    //         `;
    //     }).join('');

    //     const modalSize = this.getModalSize();
    //     const gridCols = this.isMobile ? '' : 'md:grid-cols-2';
        
    //     const modalContent = `
    //         <div class="space-y-4">
    //             <div class="border-b pb-4">
    //                 <h3 class="${this.isMobile ? 'text-lg' : 'text-xl'} font-semibold text-gray-800">AF: ${appel.code_appel}</h3>
    //                 <div class="grid grid-cols-1 ${gridCols} gap-3 mt-3 text-sm">
    //                     <div><strong>Entité:</strong> ${appel.entite}</div>
    //                     <div><strong>Département:</strong> ${appel.departement}</div>
    //                     <div><strong>Montant total:</strong> ${this.formatAmount(appel.montant_total)} FCFA</div>
    //                     <div><strong>Statut global:</strong> 
    //                         <span class="status-badge status-${appel.statut}">${this.getStatusLabel(appel.statut)}</span>
    //                     </div>
    //                 </div>
    //                 <div class="mt-3">
    //                     <strong>Désignation:</strong> ${appel.designation}
    //                 </div>
    //                 ${appel.justification ? `
    //                     <div class="mt-2">
    //                         <strong>Justification:</strong> ${appel.justification}
    //                     </div>
    //                 ` : ''}
    //             </div>

    //             <div class="space-y-3">
    //                 <h4 class="font-semibold text-gray-800">Éléments (${elements.length})</h4>
    //                 <div class="max-h-96 overflow-y-auto space-y-3">
    //                     ${elementsHtml}
    //                 </div>
    //             </div>
                
    //             ${context.can_validate_dg ? `
    //                 <div class="border-t pt-4">
    //                     <div class="flex ${this.isMobile ? 'flex-col' : 'flex-row'} gap-2">
    //                         <button class="btn btn-success" onclick="dgManager.validateAllEffective('${appel.code_appel}')">
    //                             <span class="material-icons">check_circle</span>
    //                             Valider tout (DG)
    //                         </button>
    //                         <button class="btn btn-danger" onclick="dgManager.rejectAllEffective('${appel.code_appel}')">
    //                             <span class="material-icons">cancel</span>
    //                             Rejeter tout (DG)
    //                         </button>
    //                     </div>
    //                 </div>
    //             ` : ''}
    //         </div>
    //     `;

    //     this.showModal('Détails de l\'appel de fonds', modalContent, modalSize);
    // }

    // Mise à jour de la génération du modal de détail
    showAppelModal(response) {
        const { appel, elements, context } = response;
        // Sauvegarder le code appel pour refresh modal
        this.currentModalAppel = appel.code_appel;
        
        this.modalOpenScrollPosition = window.pageYOffset;
        
        const elementsHtml = elements.map(element => {
            const canValidate = context.can_validate_dg && 
                            element.statut_finance === 'valide' && 
                            element.statut !== 'valide_effectif' && 
                            element.statut !== 'rejet_effectif';
            
            // Nouvelle logique : vérifier si l'élément peut être modifié
            const canEdit = context.can_edit && this.canElementBeModified(element);
            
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
                                    <button 
                                        onclick="dgManager.showElementModificationHistory(${element.id})" 
                                        class="bg-transparent border-none cursor-pointer text-orange-600 hover:text-orange-800 hover:underline p-0 ml-1"
                                        title="Voir l'historique des modifications"
                                    >
                                        Modifié ${element.nb_modifications} fois
                                    </button>
                                </div>
                            ` : ''}
                        </div>
                        
                        <div class="flex ${this.isMobile ? 'justify-between w-full' : 'flex-col items-end'} gap-2">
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
                                
                                ${!canEdit && !canValidate ? `
                                    <div class="text-xs text-gray-500 italic">
                                        ${this.getElementStatusExplanation(element.statut)}
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        const modalSize = this.getModalSize();
        const gridCols = this.isMobile ? '' : 'md:grid-cols-2';
        
        const modalContent = `
            <div class="space-y-4">
                <div class="border-b pb-4">
                    <h3 class="${this.isMobile ? 'text-lg' : 'text-xl'} font-semibold text-gray-800">AF: ${appel.code_appel}</h3>
                    <div class="grid grid-cols-1 ${gridCols} gap-3 mt-3 text-sm">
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

    // Méthode utilitaire pour expliquer pourquoi un élément ne peut pas être modifié
    getElementStatusExplanation(statut) {
        const explanations = {
            'valide_effectif': 'Validé définitivement',
            'rejet_effectif': 'Rejeté définitivement',
            'en_attente': 'En attente de validation',
            'rejete': 'Rejeté par Finance'
        };
        return explanations[statut] || 'Statut: ' + statut;
    }











    // Méthode pour afficher l'historique des modifications d'un élément
    async showElementModificationHistory(elementId) {
        try {
            console.log('📊 Chargement historique modifications pour élément:', elementId);
            
            // Afficher un loader
            Swal.fire({
                title: 'Chargement de l\'historique...',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Appel API pour récupérer l'historique
            const response = await this.apiCall('api_modify_elements.php', 'POST', {
                action: 'get_modification_history',
                element_id: elementId
            });
            
            if (!response.success) {
                throw new Error(response.message || 'Erreur lors de la récupération de l\'historique');
            }
            
            const { element_info, historique_modifications } = response;
            console.log('📈 Historique récupéré:', response);
            
            // Fermer le loader et afficher l'historique
            this.displayModificationHistoryModal(element_info, historique_modifications);
            
        } catch (error) {
            console.error('❌ Erreur historique modifications:', error);
            Swal.close();
            Swal.fire('Erreur', 'Impossible de charger l\'historique: ' + error.message, 'error');
        }
    }

    displayModificationHistoryModal(elementInfo, historique) {
        const modalWidth = this.isMobile ? '95%' : '700px';
        
        const historyHtml = this.generateModificationHistoryHTML(elementInfo, historique);
        
        Swal.fire({
            title: 'Historique des modifications',
            html: historyHtml,
            width: modalWidth,
            showConfirmButton: true,
            confirmButtonText: 'Fermer',
            customClass: {
                popup: this.isMobile ? 'swal2-mobile' : '',
                content: 'text-left'
            }
        });
    }

    generateModificationHistoryHTML(elementInfo, historique) {
        const headerInfo = `
            <div class="border-b pb-4 mb-4">
                <h4 class="font-semibold text-gray-800 mb-2">📋 ${elementInfo.designation}</h4>
                <div class="text-sm text-gray-600">
                    <div><strong>Nombre total de modifications:</strong> ${elementInfo.nb_modifications || 0}</div>
                    ${elementInfo.date_derniere_modification ? `
                        <div><strong>Dernière modification:</strong> ${this.formatDate(elementInfo.date_derniere_modification)}</div>
                    ` : ''}
                    ${elementInfo.dernier_modificateur ? `
                        <div><strong>Dernier modificateur:</strong> ${elementInfo.dernier_modificateur}</div>
                    ` : ''}
                </div>
            </div>
        `;
        
        if (!historique || historique.length === 0) {
            return `
                ${headerInfo}
                <div class="text-center text-gray-500 py-8">
                    <span class="material-icons text-4xl mb-2">history</span>
                    <p>Aucun historique de modification disponible</p>
                </div>
            `;
        }
        
        const historyItems = historique.map((modif, index) => {
            const isLatest = index === 0;
            const cardClass = isLatest ? 'border-l-4 border-l-blue-500 bg-blue-50' : 'border-l-4 border-l-gray-300';
            
            return `
                <div class="p-4 border rounded-lg ${cardClass} space-y-2">
                    <div class="flex ${this.isMobile ? 'flex-col' : 'justify-between items-start'}">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="material-icons text-sm ${isLatest ? 'text-blue-600' : 'text-gray-500'}">
                                    ${this.getModificationIcon(modif.type_modification)}
                                </span>
                                <span class="font-medium ${isLatest ? 'text-blue-700' : 'text-gray-700'}">
                                    Modification ${this.getModificationTypeLabel(modif.type_modification)}
                                </span>
                                ${isLatest ? '<span class="text-xs bg-blue-200 text-blue-800 px-2 py-1 rounded">Récente</span>' : ''}
                            </div>
                            
                            <div class="grid ${this.isMobile ? 'grid-cols-1' : 'grid-cols-2'} gap-3 text-sm">
                                <div>
                                    <div class="font-medium text-gray-600">Avant:</div>
                                    <div>Qté: ${modif.quantite_avant} × ${this.formatAmount(modif.prix_unitaire_avant)} FCFA</div>
                                    <div class="font-medium">Total: ${this.formatAmount(modif.montant_total_avant)} FCFA</div>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-600">Après:</div>
                                    <div>Qté: ${modif.quantite_apres} × ${this.formatAmount(modif.prix_unitaire_apres)} FCFA</div>
                                    <div class="font-medium text-green-600">Total: ${this.formatAmount(modif.montant_total_apres)} FCFA</div>
                                </div>
                            </div>
                            
                            <div class="mt-3 space-y-1">
                                <div class="text-sm">
                                    <strong>Motif:</strong> ${modif.motif_modification}
                                </div>
                                ${modif.commentaire_modification ? `
                                    <div class="text-sm">
                                        <strong>Commentaire:</strong> ${modif.commentaire_modification}
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                        
                        <div class="flex ${this.isMobile ? 'justify-between mt-3' : 'flex-col items-end'} text-xs text-gray-500">
                            <div>Par: <strong>${modif.modificateur_nom || 'Inconnu'}</strong></div>
                            <div>${modif.date_modification_formatted}</div>
                            <div class="capitalize">${this.getUserTypeLabel(modif.type_modificateur)}</div>
                        </div>
                    </div>
                    
                    ${this.calculateModificationImpact(modif)}
                </div>
            `;
        }).join('');
        
        return `
            ${headerInfo}
            <div class="max-h-96 overflow-y-auto space-y-3">
                ${historyItems}
            </div>
            
            <div class="mt-4 p-3 bg-gray-50 rounded text-xs text-gray-600">
                💡 Les modifications les plus récentes apparaissent en premier
            </div>
        `;
    }

    getModificationIcon(type) {
        const icons = {
            'quantite': 'straighten',
            'prix': 'attach_money',
            'quantite_prix': 'edit'
        };
        return icons[type] || 'edit';
    }

    getModificationTypeLabel(type) {
        const labels = {
            'quantite': 'de quantité',
            'prix': 'de prix',
            'quantite_prix': 'complète'
        };
        return labels[type] || type;
    }

    getUserTypeLabel(userType) {
        const labels = {
            'finance': 'Service Finance',
            'admin': 'Direction Générale',
            'user': 'Utilisateur'
        };
        return labels[userType] || userType;
    }

    calculateModificationImpact(modif) {
        const impactMontant = modif.montant_total_apres - modif.montant_total_avant;
        
        if (Math.abs(impactMontant) < 0.01) {
            return '<div class="text-xs text-gray-500 mt-2">💡 Aucun impact sur le montant total</div>';
        }
        
        const impactColor = impactMontant > 0 ? 'text-red-600' : 'text-green-600';
        const impactIcon = impactMontant > 0 ? '📈' : '📉';
        const impactText = impactMontant > 0 ? 'Augmentation' : 'Diminution';
        
        return `
            <div class="mt-2 p-2 bg-gray-100 rounded text-xs">
                <span class="${impactColor}">
                    ${impactIcon} ${impactText} de ${this.formatAmount(Math.abs(impactMontant))} FCFA
                </span>
            </div>
        `;
    }

// Méthode alternative pour afficher l'historique depuis la liste (si nécessaire)
async showModificationHistory(codeAppel) {
    // Cette méthode pourrait être utilisée pour afficher l'historique au niveau de l'appel complet
    console.log('📊 Historique demandé pour l\'appel:', codeAppel);
    
    Swal.fire({
        title: 'Historique des modifications',
        text: 'Fonctionnalité à venir : Historique complet de l\'appel ' + codeAppel,
        icon: 'info',
        confirmButtonText: 'Compris'
    });
}














    
    getModalSize() {
        if (this.screenSize.xs) return 'max-w-full m-1';
        if (this.screenSize.sm) return 'max-w-full m-2';
        if (this.screenSize.md) return 'max-w-5xl m-4';
        if (this.screenSize.lg) return 'max-w-6xl';
        return 'max-w-6xl';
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
            width: this.getSwalWidth(),
            customClass: {
                popup: this.isMobile ? 'swal2-mobile' : ''
            }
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
            width: this.getSwalWidth(),
            customClass: {
                popup: this.isMobile ? 'swal2-mobile' : ''
            }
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
            width: this.getSwalWidth(),
            customClass: {
                popup: this.isMobile ? 'swal2-mobile' : ''
            }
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
            width: this.getSwalWidth(),
            customClass: {
                popup: this.isMobile ? 'swal2-mobile' : ''
            }
        });

        if (result.isConfirmed) {
            await this.processValidation('reject_effective_all', [], '', result.value, codeAppel);
        }
    }
    
    getSwalWidth() {
        if (this.isMobile) return '95%';
        if (this.isTablet) return '80%';
        return '500px';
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
            width: this.getSwalWidth(),
            customClass: {
                popup: this.isMobile ? 'swal2-mobile' : ''
            }
        });

        if (result.isConfirmed) {
            await this.processValidation('validate_effective_all', [], result.value || '', '', codeAppel);
        }
    }

    async editAppel(codeAppel) {
        await this.viewAppel(codeAppel);
    }

// on peut conserver cette version
// async editElement(elementId) {
//     console.log('🚀 editElement appelé pour ID:', elementId);
    
//     try {
//         // 1. D'abord récupérer les vraies données de l'élément
//         Swal.fire({
//             title: 'Chargement...',
//             text: 'Récupération des données de l\'élément',
//             allowOutsideClick: false,
//             showConfirmButton: false,
//             willOpen: () => {
//                 Swal.showLoading();
//             }
//         });
        
//         // 2. Appel API pour récupérer les détails
//         const response = await this.apiCall(`api_get_element_details.php?id=${elementId}`);
        
//         if (!response.success) {
//             throw new Error(response.message || 'Erreur lors de la récupération des données');
//         }
        
//         const element = response.element;
//         console.log('📋 Données élément récupérées:', element);
        
//         // 3. Fermer le loader et afficher le formulaire avec les vraies données
//         Swal.close();
        
//         const result = await Swal.fire({
//             title: 'Modifier l\'élément',
//             html: `
//                 <div style="text-align: left; padding: 20px; max-width: 500px;">
//                     <!-- Informations de l'élément -->
//                     <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
//                         <h4 style="margin: 0 0 10px 0; color: #495057;">📋 ${element.designation}</h4>
//                         <p style="margin: 5px 0; color: #6c757d; font-size: 14px;">
//                             <strong>Montant actuel:</strong> ${this.formatAmount(element.montant_total)} FCFA
//                         </p>
//                         <p style="margin: 5px 0; color: #6c757d; font-size: 14px;">
//                             <strong>Unité:</strong> ${element.unite || 'unité'}
//                         </p>
//                         ${element.nb_modifications > 0 ? `
//                             <p style="margin: 5px 0; color: #fd7e14; font-size: 14px;">
//                                 <strong>Déjà modifié:</strong> ${element.nb_modifications} fois
//                             </p>
//                         ` : ''}
//                     </div>
                    
//                     <!-- Formulaire de modification -->
//                     <div style="margin: 15px 0;">
//                         <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #495057;">
//                             Quantité <span style="color: red;">*</span>
//                         </label>
//                         <input 
//                             type="number" 
//                             id="edit-quantite" 
//                             value="${element.quantite}" 
//                             step="0.01"
//                             min="0"
//                             style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 6px; font-size: 16px;"
//                             placeholder="Entrez la quantité"
//                         >
//                     </div>
                    
//                     <div style="margin: 15px 0;">
//                         <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #495057;">
//                             Prix unitaire (FCFA) <span style="color: red;">*</span>
//                         </label>
//                         <input 
//                             type="number" 
//                             id="edit-prix" 
//                             value="${element.prix_unitaire}" 
//                             step="0.01"
//                             min="0"
//                             style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 6px; font-size: 16px;"
//                             placeholder="Entrez le prix unitaire"
//                         >
//                     </div>
                    
//                     <div style="margin: 15px 0;">
//                         <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #495057;">
//                             Motif de modification <span style="color: red;">*</span>
//                         </label>
//                         <select 
//                             id="edit-motif" 
//                             style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 6px; font-size: 16px;"
//                         >
//                             <option value="">Sélectionner un motif</option>
//                             <option value="Correction prix marché">Correction prix marché</option>
//                             <option value="Ajustement quantité">Ajustement quantité</option>
//                             <option value="Erreur de saisie">Erreur de saisie</option>
//                             <option value="Révision budgétaire">Révision budgétaire</option>
//                             <option value="Validation technique">Validation technique</option>
//                             <option value="Demande de modification">Demande de modification</option>
//                         </select>
//                     </div>
                    
//                     <div style="margin: 15px 0;">
//                         <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #495057;">
//                             Commentaire (optionnel)
//                         </label>
//                         <textarea 
//                             id="edit-commentaire" 
//                             rows="3"
//                             style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 6px; font-size: 16px; resize: vertical;"
//                             placeholder="Détails sur la modification..."
//                         ></textarea>
//                     </div>
                    
//                     <!-- Calcul automatique du nouveau montant -->
//                     <div id="nouveau-montant-container" style="background: #e7f3ff; padding: 15px; border-radius: 8px; margin-top: 20px;">
//                         <div style="color: #0066cc; font-weight: 600;">
//                             💰 Nouveau montant: <span id="montant-calcule">${this.formatAmount(element.montant_total)}</span> FCFA
//                         </div>
//                         <div id="difference-montant" style="color: #6c757d; font-size: 14px; margin-top: 5px;">
//                             <!-- Différence sera calculée ici -->
//                         </div>
//                     </div>
//                 </div>
//             `,
//             showCancelButton: true,
//             confirmButtonText: 'Enregistrer les modifications',
//             cancelButtonText: 'Annuler',
//             width: '600px',
//             didOpen: () => {
//                 // 4. Configurer le calcul automatique du montant
//                 this.setupRealTimeCalculation(element.montant_total);
//             },
//             preConfirm: () => {
//                 const quantite = parseFloat(document.getElementById('edit-quantite').value);
//                 const prix = parseFloat(document.getElementById('edit-prix').value);
//                 const motif = document.getElementById('edit-motif').value.trim();
//                 const commentaire = document.getElementById('edit-commentaire').value.trim();
                
//                 // Validation
//                 if (!motif) {
//                     Swal.showValidationMessage('Le motif de modification est obligatoire');
//                     return false;
//                 }
                
//                 if (isNaN(quantite) || quantite <= 0) {
//                     Swal.showValidationMessage('La quantité doit être un nombre positif');
//                     return false;
//                 }
                
//                 if (isNaN(prix) || prix <= 0) {
//                     Swal.showValidationMessage('Le prix unitaire doit être un nombre positif');
//                     return false;
//                 }
                
//                 return {
//                     nouvelleQuantite: quantite,
//                     nouveauPrix: prix,
//                     motif: motif,
//                     commentaire: commentaire
//                 };
//             }
//         });
        
//         // 5. Si confirmé, traiter la modification
//         if (result.isConfirmed) {
//             console.log('✅ Données de modification validées:', result.value);
//             await this.processModificationSimple(elementId, result.value);
//         }
        
//     } catch (error) {
//         console.error('❌ Erreur dans editElement:', error);
//         Swal.close();
//         Swal.fire('Erreur', 'Problème: ' + error.message, 'error');
//     }
// }


// si on enlève cette version, on supprimera aussi toutes les autres méthodes suivantes jusqu'à setupRealTimeCalculation
async editElement(elementId) {
    console.log('🚀 editElement appelé pour ID:', elementId);
    
    try {
        // 1. Récupérer les vraies données de l'élément
        Swal.fire({
            title: 'Chargement...',
            text: 'Récupération des données de l\'élément',
            allowOutsideClick: false,
            showConfirmButton: false,
            willOpen: () => {
                Swal.showLoading();
            }
        });
        
        const response = await this.apiCall(`api_get_element_details.php?id=${elementId}`);
        
        if (!response.success) {
            throw new Error(response.message || 'Erreur lors de la récupération des données');
        }
        
        const element = response.element;
        console.log('📋 Données élément récupérées:', element);
        
        Swal.close();
        
        // 2. Configuration responsive
        const modalConfig = this.getEditModalConfig();
        
        const result = await Swal.fire({
            title: 'Modifier l\'élément',
            html: this.generateResponsiveEditForm(element),
            showCancelButton: true,
            confirmButtonText: modalConfig.confirmText,
            cancelButtonText: 'Annuler',
            width: modalConfig.width,
            padding: modalConfig.padding,
            customClass: {
                popup: modalConfig.popupClass,
                content: 'text-left',
                actions: modalConfig.actionsClass
            },
            didOpen: () => {
                this.setupRealTimeCalculation(element.montant_total);
            },
            preConfirm: () => {
                return this.validateEditForm();
            }
        });
        
        if (result.isConfirmed) {
            console.log('✅ Données de modification validées:', result.value);
            await this.processModificationSimple(elementId, result.value);
        }
        
    } catch (error) {
        console.error('❌ Erreur dans editElement:', error);
        Swal.close();
        Swal.fire('Erreur', 'Problème: ' + error.message, 'error');
    }
}

getEditModalConfig() {
    if (this.isMobile) {
        return {
            width: '95%',
            padding: '1rem',
            confirmText: 'Enregistrer',
            popupClass: 'swal2-mobile',
            actionsClass: 'swal2-actions-mobile'
        };
    } else if (this.isTablet) {
        return {
            width: '500px',
            padding: '1.5rem',
            confirmText: 'Enregistrer les modifications',
            popupClass: '',
            actionsClass: ''
        };
    } else {
        return {
            width: '600px',
            padding: '2rem',
            confirmText: 'Enregistrer les modifications',
            popupClass: '',
            actionsClass: ''
        };
    }
}

generateResponsiveEditForm(element) {
    const isMobile = this.isMobile;
    const spacing = isMobile ? '10px' : '15px';
    const fontSize = isMobile ? '14px' : '16px';
    const inputPadding = isMobile ? '10px' : '12px';
    const titleSize = isMobile ? '16px' : '18px';
    
    return `
        <div style="text-align: left; padding: ${isMobile ? '10px' : '20px'}; max-width: 100%;">
            <!-- Informations de l'élément - Version mobile condensée -->
            <div style="background: #f8f9fa; padding: ${isMobile ? '12px' : '15px'}; border-radius: 8px; margin-bottom: ${spacing};">
                <h4 style="margin: 0 0 8px 0; color: #495057; font-size: ${titleSize};">
                    📋 ${this.truncateText(element.designation, isMobile ? 30 : 50)}
                </h4>
                <div style="display: ${isMobile ? 'block' : 'flex'}; gap: ${isMobile ? '5px' : '15px'}; font-size: ${isMobile ? '12px' : '14px'}; color: #6c757d;">
                    <div><strong>Montant:</strong> ${this.formatAmountShort(element.montant_total)} FCFA</div>
                    <div><strong>Unité:</strong> ${element.unite || 'unité'}</div>
                    ${element.nb_modifications > 0 ? `
                        <div style="color: #fd7e14;"><strong>Modifié:</strong> ${element.nb_modifications}x</div>
                    ` : ''}
                </div>
            </div>
            
            <!-- Formulaire - Layout responsive -->
            <div style="display: ${isMobile ? 'block' : 'grid'}; grid-template-columns: ${isMobile ? '1fr' : '1fr 1fr'}; gap: ${spacing};">
                <!-- Quantité -->
                <div style="margin-bottom: ${spacing};">
                    <label style="display: block; margin-bottom: 6px; font-weight: 600; color: #495057; font-size: ${isMobile ? '13px' : '14px'};">
                        Quantité <span style="color: red;">*</span>
                    </label>
                    <input 
                        type="number" 
                        id="edit-quantite" 
                        value="${element.quantite}" 
                        step="0.01"
                        min="0"
                        style="width: 100%; padding: ${inputPadding}; border: 2px solid #e9ecef; border-radius: 6px; font-size: ${fontSize}; box-sizing: border-box;"
                        placeholder="Quantité"
                    >
                </div>
                
                <!-- Prix -->
                <div style="margin-bottom: ${spacing};">
                    <label style="display: block; margin-bottom: 6px; font-weight: 600; color: #495057; font-size: ${isMobile ? '13px' : '14px'};">
                        Prix unitaire (FCFA) <span style="color: red;">*</span>
                    </label>
                    <input 
                        type="number" 
                        id="edit-prix" 
                        value="${element.prix_unitaire}" 
                        step="0.01"
                        min="0"
                        style="width: 100%; padding: ${inputPadding}; border: 2px solid #e9ecef; border-radius: 6px; font-size: ${fontSize}; box-sizing: border-box;"
                        placeholder="Prix"
                    >
                </div>
            </div>
            
            <!-- Motif - Largeur complète -->
            <div style="margin-bottom: ${spacing};">
                <label style="display: block; margin-bottom: 6px; font-weight: 600; color: #495057; font-size: ${isMobile ? '13px' : '14px'};">
                    Motif <span style="color: red;">*</span>
                </label>
                <select 
                    id="edit-motif" 
                    style="width: 100%; padding: ${inputPadding}; border: 2px solid #e9ecef; border-radius: 6px; font-size: ${fontSize}; box-sizing: border-box;"
                >
                    <option value="">Sélectionner...</option>
                    <option value="Correction prix marché">Correction prix marché</option>
                    <option value="Ajustement quantité">Ajustement quantité</option>
                    <option value="Erreur de saisie">Erreur de saisie</option>
                    <option value="Révision budgétaire">Révision budgétaire</option>
                    <option value="Validation technique">Validation technique</option>
                    <option value="Demande de modification">Demande de modification</option>
                </select>
            </div>
            
            <!-- Commentaire - Adapté mobile -->
            ${!isMobile ? `
                <div style="margin-bottom: ${spacing};">
                    <label style="display: block; margin-bottom: 6px; font-weight: 600; color: #495057; font-size: 14px;">
                        Commentaire (optionnel)
                    </label>
                    <textarea 
                        id="edit-commentaire" 
                        rows="2"
                        style="width: 100%; padding: ${inputPadding}; border: 2px solid #e9ecef; border-radius: 6px; font-size: ${fontSize}; resize: vertical; box-sizing: border-box;"
                        placeholder="Détails..."
                    ></textarea>
                </div>
            ` : `
                <details style="margin-bottom: ${spacing};">
                    <summary style="cursor: pointer; color: #495057; font-weight: 600; font-size: 13px; margin-bottom: 6px;">
                        💬 Ajouter un commentaire (optionnel)
                    </summary>
                    <textarea 
                        id="edit-commentaire" 
                        rows="2"
                        style="width: 100%; padding: ${inputPadding}; border: 2px solid #e9ecef; border-radius: 6px; font-size: ${fontSize}; margin-top: 8px; box-sizing: border-box;"
                        placeholder="Détails sur la modification..."
                    ></textarea>
                </details>
            `}
            
            <!-- Calcul du montant - Adapté mobile -->
            <div id="nouveau-montant-container" style="background: #e7f3ff; padding: ${isMobile ? '12px' : '15px'}; border-radius: 8px; margin-top: ${spacing};">
                <div style="color: #0066cc; font-weight: 600; font-size: ${isMobile ? '14px' : '16px'};">
                    💰 Nouveau: <span id="montant-calcule">${this.formatAmountShort(element.montant_total)}</span> FCFA
                </div>
                <div id="difference-montant" style="color: #6c757d; font-size: ${isMobile ? '12px' : '14px'}; margin-top: 4px;">
                    <!-- Différence sera calculée ici -->
                </div>
            </div>
        </div>
    `;
}

validateEditForm() {
    const quantite = parseFloat(document.getElementById('edit-quantite').value);
    const prix = parseFloat(document.getElementById('edit-prix').value);
    const motif = document.getElementById('edit-motif').value.trim();
    const commentaire = document.getElementById('edit-commentaire')?.value.trim() || '';
    
    // Validation
    if (!motif) {
        Swal.showValidationMessage('Le motif est requis');
        return false;
    }
    
    if (isNaN(quantite) || quantite <= 0) {
        Swal.showValidationMessage('Quantité invalide');
        return false;
    }
    
    if (isNaN(prix) || prix <= 0) {
        Swal.showValidationMessage('Prix invalide');
        return false;
    }
    
    return {
        nouvelleQuantite: quantite,
        nouveauPrix: prix,
        motif: motif,
        commentaire: commentaire
    };
}

setupRealTimeCalculation(montantOriginal) {
    const quantiteInput = document.getElementById('edit-quantite');
    const prixInput = document.getElementById('edit-prix');
    const montantSpan = document.getElementById('montant-calcule');
    const differenceDiv = document.getElementById('difference-montant');
    
    const updateCalculation = () => {
        const quantite = parseFloat(quantiteInput.value) || 0;
        const prix = parseFloat(prixInput.value) || 0;
        const nouveauMontant = quantite * prix;
        const difference = nouveauMontant - montantOriginal;
        
        // Mettre à jour le montant (format court sur mobile)
        if (montantSpan) {
            montantSpan.textContent = this.isMobile ? 
                this.formatAmountShort(nouveauMontant) : 
                this.formatAmount(nouveauMontant);
        }
        
        // Afficher la différence
        if (differenceDiv) {
            if (Math.abs(difference) > 0.01) {
                const diffText = difference > 0 ? '+' : '';
                const diffColor = difference > 0 ? '#28a745' : '#dc3545';
                const diffFormatted = this.isMobile ? 
                    this.formatAmountShort(Math.abs(difference)) : 
                    this.formatAmount(Math.abs(difference));
                    
                differenceDiv.innerHTML = `
                    <span style="color: ${diffColor};">
                        ${diffText}${diffFormatted} FCFA ${difference > 0 ? '📈' : '📉'}
                    </span>
                `;
            } else {
                differenceDiv.innerHTML = `<span style="color: #6c757d;">${this.isMobile ? '=' : 'Pas de changement'}</span>`;
            }
        }
    };
    
    // Écouter les changements
    quantiteInput?.addEventListener('input', updateCalculation);
    prixInput?.addEventListener('input', updateCalculation);
    
    // Focus et sélection intelligente
    setTimeout(() => {
        quantiteInput?.focus();
        if (!this.isMobile) {
            quantiteInput?.select();
        }
    }, 100);
}









// Méthode pour vérifier si un élément peut être modifié
canElementBeModified(element) {
    // Un élément ne peut être modifié que s'il est :
    // - En attente ou validé par Finance (mais pas encore validé effectivement par DG)
    // - Pas rejeté définitivement
    const statutsModifiables = ['en_attente', 'valide'];
    const statutsNonModifiables = ['valide_effectif', 'rejet_effectif'];
    
    // Vérifier le statut principal (statut DG)
    if (statutsNonModifiables.includes(element.statut)) {
        return false;
    }
    
    // Pour être modifiable, il faut que le statut finance soit modifiable
    if (!statutsModifiables.includes(element.statut_finance)) {
        return false;
    }
    
    return true;
}

// Mise à jour de renderMobileCard pour masquer le bouton Modifier
renderMobileCard(appel) {
    return `
        <div class="mobile-appel-card">
            <div class="mobile-appel-header" onclick="dgManager.viewAppel('${appel.code_appel}')">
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
                    <span>${this.truncateText(appel.entite, 15)} • ${this.truncateText(appel.departement, 15)}</span>
                </div>
                
                ${appel.nb_modifications > 0 ? `
                    <div class="mt-1 text-xs text-orange-600">
                        <span class="material-icons text-xs">edit</span>
                        ${appel.nb_modifications} modification(s)
                    </div>
                ` : ''}
            </div>
            
            ${this.renderMobileActions(appel)}
        </div>
    `;
}

// Mise à jour de renderActionsColumn pour la table desktop
renderActionsColumn(data) {
    const btnSize = this.isTablet ? 'text-xs px-2 py-1' : 'text-xs px-3 py-1';
    const layout = this.isTablet ? 'flex-col' : 'flex-wrap';
    
    let buttons = `
        <div class="flex ${layout} gap-1 justify-center items-center">
            <button class="btn btn-primary ${btnSize}" onclick="dgManager.viewAppel('${data.code_appel}')">
                <span class="material-icons text-xs">visibility</span>
                ${this.isTablet ? '' : 'Voir'}
            </button>
    `;

    // Bouton de validation rapide (si éligible)
    if (data.nb_elements_valides_finance > 0 && data.statut_admin === 'en_attente') {
        buttons += `
            <button class="btn btn-success ${btnSize}" onclick="dgManager.quickValidate('${data.code_appel}')">
                <span class="material-icons text-xs">check</span>
                ${this.isTablet ? '' : 'Valid'}
            </button>
        `;
    }

    buttons += '</div>';
    return buttons;
}

// Mise à jour de renderDetailsColumn pour inclure l'historique cliquable
renderDetailsColumn(data) {
    const truncateLength = this.isTablet ? 30 : (this.isMobile ? 20 : 40);
    const shouldShowMobileStatuses = this.isMobile || this.isTablet;
    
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
                    `<span class="text-orange-600 ml-2 cursor-pointer hover:underline" onclick="dgManager.showModificationHistory('${data.code_appel}')" title="Voir l'historique des modifications">
                        ${data.nb_modifications} modif.
                    </span>` : ''
                }
            </div>
            ${shouldShowMobileStatuses ? `
                <div class="flex gap-1 text-xs mt-1 flex-wrap">
                    <span class="status-badge status-${data.statut_finance} text-xs">F: ${this.getStatusLabelShort(data.statut_finance)}</span>
                    <span class="status-badge status-${data.statut_admin} text-xs">DG: ${this.getStatusLabelShort(data.statut_admin)}</span>
                </div>
            ` : ''}
        </div>
    `;
}


































// Méthode pour le calcul en temps réel
setupRealTimeCalculation(montantOriginal) {
    const quantiteInput = document.getElementById('edit-quantite');
    const prixInput = document.getElementById('edit-prix');
    const montantSpan = document.getElementById('montant-calcule');
    const differenceDiv = document.getElementById('difference-montant');
    
    const updateCalculation = () => {
        const quantite = parseFloat(quantiteInput.value) || 0;
        const prix = parseFloat(prixInput.value) || 0;
        const nouveauMontant = quantite * prix;
        const difference = nouveauMontant - montantOriginal;
        
        // Mettre à jour le montant
        if (montantSpan) {
            montantSpan.textContent = this.formatAmount(nouveauMontant);
        }
        
        // Afficher la différence
        if (differenceDiv) {
            if (difference !== 0) {
                const diffText = difference > 0 ? '+' : '';
                const diffColor = difference > 0 ? '#28a745' : '#dc3545';
                differenceDiv.innerHTML = `
                    <span style="color: ${diffColor};">
                        ${diffText}${this.formatAmount(Math.abs(difference))} FCFA de différence
                    </span>
                `;
            } else {
                differenceDiv.innerHTML = '<span style="color: #6c757d;">Aucune modification du montant</span>';
            }
        }
    };
    
    // Écouter les changements
    quantiteInput?.addEventListener('input', updateCalculation);
    prixInput?.addEventListener('input', updateCalculation);
    
    // Focus sur le premier champ
    quantiteInput?.focus();
    quantiteInput?.select();
}

async processModificationSimple(elementId, data) {
    console.log('🔄 Traitement modification pour:', elementId, data);
    
    try {
        // Afficher loader
        Swal.fire({
            title: 'Modification en cours...',
            allowOutsideClick: false,
            showConfirmButton: false,
            willOpen: () => {
                Swal.showLoading();
            }
        });
        
        // Appel API
        const response = await this.apiCall('api_modify_elements.php', 'POST', {
            action: 'modify_element',
            element_id: elementId,
            quantite: data.nouvelleQuantite,
            prix_unitaire: data.nouveauPrix,
            motif: data.motif,
            commentaire: data.commentaire
        });
        
        if (response.success) {
            // Fermer le loader
            Swal.close();
            
            // Message de succès
            await Swal.fire({
                icon: 'success',
                title: 'Modification réussie !',
                text: response.message,
                timer: 2000,
                showConfirmButton: false
            });
            
            console.log('✅ Modification réussie, tentative refresh modal...');
            
            // Essayer de refresh le modal actuel
            if (this.currentModalAppel) {
                console.log('🔄 Refresh du modal pour:', this.currentModalAppel);
                await this.viewAppel(this.currentModalAppel);
            }
            
        } else {
            throw new Error(response.message);
        }
        
    } catch (error) {
        console.error('❌ Erreur modification:', error);
        Swal.fire('Erreur', 'Erreur: ' + error.message, 'error');
    }
}

generateEditFormHTML(element) {
    return `
        <div class="space-y-4 text-left max-w-md mx-auto">
            <div>
                <label class="block text-sm font-medium mb-2 text-gray-700">Désignation</label>
                <div class="p-2 bg-gray-100 rounded text-sm text-gray-600">
                    ${element.designation}
                </div>
            </div>
            
            <div>
                <label for="edit-quantite" class="block text-sm font-medium mb-2 text-gray-700">
                    Quantité <span class="text-red-500">*</span>
                </label>
                <input 
                    type="number" 
                    id="edit-quantite" 
                    class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                    value="${element.quantite}" 
                    step="0.01" 
                    min="0"
                    placeholder="Entrez la quantité"
                >
                <small class="text-gray-500">Unité: ${element.unite || 'unité'}</small>
            </div>
            
            <div>
                <label for="edit-prix" class="block text-sm font-medium mb-2 text-gray-700">
                    Prix unitaire (FCFA) <span class="text-red-500">*</span>
                </label>
                <input 
                    type="number" 
                    id="edit-prix" 
                    class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                    value="${element.prix_unitaire}" 
                    step="0.01" 
                    min="0"
                    placeholder="Entrez le prix unitaire"
                >
            </div>
            
            <div>
                <label for="edit-motif" class="block text-sm font-medium mb-2 text-gray-700">
                    Motif de modification <span class="text-red-500">*</span>
                </label>
                <select id="edit-motif" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                    <option value="">Sélectionner un motif</option>
                    <option value="Correction prix marché">Correction prix marché</option>
                    <option value="Ajustement quantité">Ajustement quantité</option>
                    <option value="Erreur de saisie">Erreur de saisie</option>
                    <option value="Révision budgétaire">Révision budgétaire</option>
                    <option value="Validation technique">Validation technique</option>
                    <option value="Demande de modification">Demande de modification</option>
                </select>
            </div>
            
            <div>
                <label for="edit-commentaire" class="block text-sm font-medium mb-2 text-gray-700">
                    Commentaire de modification
                </label>
                <textarea 
                    id="edit-commentaire" 
                    rows="3" 
                    class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                    placeholder="Détails sur la modification (optionnel)..."
                ></textarea>
            </div>
            
            <div class="bg-blue-50 p-3 rounded-md">
                <div class="text-sm text-blue-700">
                    <strong>Montant actuel:</strong> ${this.formatAmount(element.montant_total)} FCFA
                </div>
                <div id="nouveau-montant" class="text-sm text-blue-600 mt-1">
                    <strong>Nouveau montant:</strong> <span id="montant-calcule">${this.formatAmount(element.montant_total)}</span> FCFA
                </div>
            </div>
        </div>
    `;
}

validateAndGetFormData() {
    const nouvelleQuantite = parseFloat(document.getElementById('edit-quantite').value);
    const nouveauPrix = parseFloat(document.getElementById('edit-prix').value);
    const motif = document.getElementById('edit-motif').value.trim();
    const commentaire = document.getElementById('edit-commentaire').value.trim();
    
    // Validation
    if (!motif) {
        Swal.showValidationMessage('Le motif de modification est obligatoire');
        return false;
    }
    
    if (isNaN(nouvelleQuantite) || nouvelleQuantite <= 0) {
        Swal.showValidationMessage('La quantité doit être un nombre positif');
        return false;
    }
    
    if (isNaN(nouveauPrix) || nouveauPrix <= 0) {
        Swal.showValidationMessage('Le prix unitaire doit être un nombre positif');
        return false;
    }
    
    return {
        nouvelleQuantite: nouvelleQuantite,
        nouveauPrix: nouveauPrix,
        motif: motif,
        commentaire: commentaire
    };
}

setupEditFormBehavior() {
    // Calcul automatique du nouveau montant
    const quantiteInput = document.getElementById('edit-quantite');
    const prixInput = document.getElementById('edit-prix');
    const montantSpan = document.getElementById('montant-calcule');
    
    const updateMontant = () => {
        const quantite = parseFloat(quantiteInput.value) || 0;
        const prix = parseFloat(prixInput.value) || 0;
        const nouveauMontant = quantite * prix;
        
        if (montantSpan) {
            montantSpan.textContent = this.formatAmount(nouveauMontant);
            
            // Changer la couleur selon si c'est différent
            const montantContainer = document.getElementById('nouveau-montant');
            if (nouveauMontant !== (quantite * prix)) {
                montantContainer.classList.add('text-orange-600');
                montantContainer.classList.remove('text-blue-600');
            } else {
                montantContainer.classList.add('text-blue-600');
                montantContainer.classList.remove('text-orange-600');
            }
        }
    };
    
    // Écouter les changements
    quantiteInput?.addEventListener('input', updateMontant);
    prixInput?.addEventListener('input', updateMontant);
    
    // Focus sur le premier champ
    quantiteInput?.focus();
}

// Amélioration du refresh modal pour être plus robuste
async refreshCurrentModal() {
    // Vérifier qu'un modal est ouvert et qu'on a un appel en cours
    if (!this.isModalOpen() || !this.currentModalAppel) {
        console.log('❌ Pas de modal ouvert ou pas d\'appel en cours');
        return;
    }
    
    try {
        console.log(`🔄 Actualisation du modal pour l'appel: ${this.currentModalAppel}`);
        
        // Sauvegarder la position de scroll du modal
        const modalContent = document.querySelector('#modal-container .overflow-y-auto');
        const scrollPosition = modalContent ? modalContent.scrollTop : 0;
        
        // Afficher un mini-loader dans le modal
        this.showModalRefreshIndicator();
        
        // Recharger les données de l'appel avec timeout
        const response = await Promise.race([
            this.apiCall(`api_get_appel_details.php?code=${this.currentModalAppel}`),
            new Promise((_, reject) => 
                setTimeout(() => reject(new Error('Timeout')), 10000)
            )
        ]);
        
        if (response.success) {
            // Mettre à jour le contenu du modal
            this.updateModalContent(response);
            
            // Restaurer la position de scroll
            setTimeout(() => {
                const newModalContent = document.querySelector('#modal-container .overflow-y-auto');
                if (newModalContent) {
                    newModalContent.scrollTop = scrollPosition;
                }
            }, 150);
        } else {
            throw new Error(response.message);
        }
    } catch (error) {
        console.error('❌ Erreur refresh modal:', error);
        if (error.message !== 'Timeout') {
            this.showNotification('Erreur lors de l\'actualisation du modal', 'warning');
        }
    } finally {
        this.hideModalRefreshIndicator();
    }
}



hideModalRefreshIndicator() {
    const indicator = document.getElementById('modal-refresh-indicator');
    if (indicator) {
        indicator.remove();
    }
}

showModalRefreshIndicator() {
    const modalHeader = document.querySelector('#modal-container .border-b');
    if (modalHeader && !document.getElementById('modal-refresh-indicator')) {
        const indicator = document.createElement('div');
        indicator.id = 'modal-refresh-indicator';
        indicator.className = 'inline-flex items-center ml-3 text-blue-600 text-sm';
        indicator.innerHTML = `
            <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-blue-600 mr-2"></div>
            Actualisation...
        `;
        modalHeader.appendChild(indicator);
    }
}


// Amélioration de l'API call pour une meilleure gestion des erreurs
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
    
    try {
        const response = await fetch(url, config);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const result = await response.json();
        
        // Log pour debugging
        if (method === 'POST') {
            console.log(`📡 API ${method} ${url}:`, {
                request: data,
                response: result
            });
        }
        
        return result;
        
    } catch (error) {
        console.error(`❌ Erreur API ${method} ${url}:`, error);
        throw error;
    }
}


// async processModification(elementId, modificationData) {
//     try {
//         this.showLoader('Modification en cours...');
        
//         const response = await this.apiCall('api_modify_elements.php', 'POST', {
//             action: 'modify_element',
//             element_id: elementId,
//             quantite: modificationData.nouvelleQuantite,
//             prix_unitaire: modificationData.nouveauPrix,
//             motif: modificationData.motif,
//             commentaire: modificationData.commentaire
//         });

//         if (response.success) {
//             // 1. Fermer le SweetAlert de confirmation
//             Swal.close();
            
//             // 2. Afficher notification de succès
//             this.showNotification(response.message, 'success');
            
//             // 3. Rafraîchir le modal après un court délai
//             setTimeout(() => {
//                 this.refreshCurrentModal();
//             }, 200);
            
//             // 4. Rafraîchir les données globales après un délai un peu plus long
//             setTimeout(() => {
//                 this.refreshData();
//             }, 700);
//         } else {
//             throw new Error(response.message);
//         }
//     } catch (error) {
//         console.error('❌ Erreur processus modification:', error);
//         this.showNotification('Erreur lors de la modification', 'error');
//     } finally {
//         this.hideLoader();
//     }
// }

async refreshCurrentModalRobust() {
    try {
        // 1. Vérifications préalables renforcées
        if (!this.isModalOpen()) {
            console.warn('❌ Aucun modal ouvert pour refresh');
            return false;
        }
        
        if (!this.currentModalAppel) {
            console.warn('❌ Aucun appel en cours pour refresh');
            return false;
        }
        
        // 2. Vérifier que le modal de détail est bien présent
        const modalContainer = document.getElementById('modal-container');
        const modalContent = modalContainer?.querySelector('.p-4');
        
        if (!modalContent) {
            console.warn('❌ Structure modal introuvable pour refresh');
            return false;
        }
        
        console.log(`🔄 Refresh robuste du modal pour: ${this.currentModalAppel}`);
        
        // 3. Sauvegarder l'état actuel du modal
        const scrollPosition = this.saveModalScrollPosition();
        const modalTitle = this.getModalTitle();
        
        // 4. Afficher indicateur de refresh discret
        this.showModalRefreshIndicator();
        
        // 5. Recharger les données avec timeout et retry
        const response = await this.fetchModalDataWithRetry(this.currentModalAppel);
        
        if (response && response.success) {
            // 6. Mettre à jour le contenu sans fermer le modal
            this.updateModalContentSafely(response);
            
            // 7. Restaurer l'état du modal
            this.restoreModalScrollPosition(scrollPosition);
            
            // 8. Masquer l'indicateur de refresh
            this.hideModalRefreshIndicator();
            
            console.log('✅ Modal rafraîchi avec succès');
            return true;
            
        } else {
            throw new Error(response?.message || 'Erreur inconnue lors du refresh');
        }
        
    } catch (error) {
        console.error('❌ Erreur refresh modal robuste:', error);
        this.hideModalRefreshIndicator();
        
        // En cas d'erreur, on garde le modal ouvert et on informe l'utilisateur
        this.showNotification('Impossible de rafraîchir automatiquement. Données peut-être obsolètes.', 'warning');
        return false;
    }
}

// Méthodes utilitaires pour le refresh robuste
saveModalScrollPosition() {
    const modalContent = document.querySelector('#modal-container .overflow-y-auto');
    return modalContent ? modalContent.scrollTop : 0;
}

restoreModalScrollPosition(position) {
    setTimeout(() => {
        const modalContent = document.querySelector('#modal-container .overflow-y-auto');
        if (modalContent) {
            modalContent.scrollTop = position;
        }
    }, 150);
}

getModalTitle() {
    const titleElement = document.querySelector('#modal-container h2');
    return titleElement ? titleElement.textContent : '';
}

async fetchModalDataWithRetry(codeAppel, maxRetries = 2) {
    for (let attempt = 1; attempt <= maxRetries; attempt++) {
        try {
            console.log(`📡 Tentative ${attempt}/${maxRetries} de fetch pour ${codeAppel}`);
            
            const response = await Promise.race([
                this.apiCall(`api_get_appel_details.php?code=${codeAppel}`),
                new Promise((_, reject) => 
                    setTimeout(() => reject(new Error('Timeout')), 8000)
                )
            ]);
            
            if (response.success) {
                return response;
            } else if (attempt === maxRetries) {
                throw new Error(response.message);
            }
            
        } catch (error) {
            console.warn(`⚠️ Tentative ${attempt} échouée:`, error.message);
            
            if (attempt === maxRetries) {
                throw error;
            }
            
            // Délai avant retry
            await new Promise(resolve => setTimeout(resolve, 1000));
        }
    }
}

// updateModalContentSafely(response) {
//     try {
//         const { appel, elements, context } = response;
//         const modalContent = document.querySelector('#modal-container .p-4');
        
//         if (!modalContent) {
//             throw new Error('Conteneur modal introuvable');
//         }
        
//         // Générer le nouveau contenu (réutiliser la logique existante)
//         const newContent = this.generateModalContent(appel, elements, context);
        
//         // Remplacer le contenu en douceur
//         modalContent.innerHTML = newContent;
        
//         console.log('✅ Contenu modal mis à jour');
        
//     } catch (error) {
//         console.error('❌ Erreur mise à jour contenu modal:', error);
//         throw error;
//     }
// }
updateModalContentSafely(response) {
    try {
        const { appel, elements, context } = response;
        const modalContent = document.querySelector('#modal-container .p-4');
        
        if (!modalContent) {
            throw new Error('Conteneur modal introuvable');
        }
        
        // Générer le nouveau contenu avec la logique mise à jour
        const newContent = this.generateUpdatedModalContent(appel, elements, context);
        
        // Remplacer le contenu en douceur
        modalContent.innerHTML = newContent;
        
        console.log('✅ Contenu modal mis à jour avec nouvelles fonctionnalités');
        
    } catch (error) {
        console.error('❌ Erreur mise à jour contenu modal:', error);
        throw error;
    }
}

generateUpdatedModalContent(appel, elements, context) {
    // Générer le HTML des éléments avec la nouvelle logique
    const elementsHtml = elements.map(element => {
        const canValidate = context.can_validate_dg && 
                          element.statut_finance === 'valide' && 
                          element.statut !== 'valide_effectif' && 
                          element.statut !== 'rejet_effectif';
        
        // Utiliser la nouvelle logique pour déterminer si l'élément peut être modifié
        const canEdit = context.can_edit && this.canElementBeModified(element);
        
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
                                <button 
                                    onclick="dgManager.showElementModificationHistory(${element.id})" 
                                    class="bg-transparent border-none cursor-pointer text-orange-600 hover:text-orange-800 hover:underline p-0 ml-1 text-xs"
                                    title="Cliquer pour voir l'historique détaillé des modifications"
                                >
                                    Modifié ${element.nb_modifications} fois
                                </button>
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="flex ${this.isMobile ? 'justify-between w-full' : 'flex-col items-end'} gap-2">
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
                            
                            ${!canEdit && !canValidate ? `
                                <div class="text-xs text-gray-500 italic">
                                    ${this.getElementStatusExplanation(element.statut)}
                                </div>
                            ` : ''}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');

    const gridCols = this.isMobile ? '' : 'md:grid-cols-2';
    
    return `
        <div class="space-y-4">
            <div class="border-b pb-4">
                <h3 class="${this.isMobile ? 'text-lg' : 'text-xl'} font-semibold text-gray-800">AF: ${appel.code_appel}</h3>
                <div class="grid grid-cols-1 ${gridCols} gap-3 mt-3 text-sm">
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
}












    generateModalContent(appel, elements, context) {
        // Réutiliser la logique exacte de showAppelModal pour générer le contenu
        const elementsHtml = elements.map(element => {
            const canValidate = context.can_validate_dg && 
                            element.statut_finance === 'valide' && 
                            element.statut !== 'valide_effectif' && 
                            element.statut !== 'rejet_effectif';
            
            const canEdit = context.can_edit && element.statut_finance === 'valide';
            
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
                        
                        <div class="flex ${this.isMobile ? 'justify-between w-full' : 'flex-col items-end'} gap-2">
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

        const gridCols = this.isMobile ? '' : 'md:grid-cols-2';
        
        return `
            <div class="space-y-4">
                <div class="border-b pb-4">
                    <h3 class="${this.isMobile ? 'text-lg' : 'text-xl'} font-semibold text-gray-800">AF: ${appel.code_appel}</h3>
                    <div class="grid grid-cols-1 ${gridCols} gap-3 mt-3 text-sm">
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
    }


    async processModification(elementId, modificationData) {
        try {
            this.showLoader('Modification en cours...');
            
            const response = await this.apiCall('api_modify_elements.php', 'POST', {
                action: 'modify_element',
                element_id: elementId,
                quantite: modificationData.nouvelleQuantite,
                prix_unitaire: modificationData.nouveauPrix,
                motif: modificationData.motif,
                commentaire: modificationData.commentaire
            });

            if (response.success) {
                // 1. D'abord cacher le loader
                this.hideLoader();
                
                // 2. Fermer le SweetAlert d'édition en douceur
                await Swal.close();
                
                // 3. Petit délai pour s'assurer que le SweetAlert est fermé
                await new Promise(resolve => setTimeout(resolve, 100));
                
                // 4. Afficher le message de succès (toast qui n'interfère pas avec le modal)
                this.showNotification(response.message, 'success');
                
                // 5. Rafraîchir le modal de détail (méthode renforcée)
                const refreshSuccess = await this.refreshCurrentModalRobust();
                
                if (!refreshSuccess) {
                    console.warn('⚠️ Refresh modal échoué, mais modification réussie');
                    this.showNotification('Modification réussie, veuillez actualiser manuellement', 'warning');
                }
                
                // 6. Rafraîchir les données globales en arrière-plan (sans attendre)
                setTimeout(() => {
                    this.refreshData();
                }, 1000);
                
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            console.error('❌ Erreur processus modification:', error);
            this.showNotification('Erreur lors de la modification', 'error');
        } finally {
            this.hideLoader();
        }
    }





    updateModalContent(response) {
        const { appel, elements, context } = response;
        
        // Récupérer le conteneur de contenu du modal
        const modalContent = document.querySelector('#modal-container .p-4');
        if (!modalContent) return;
        
        // Régénérer le HTML des éléments (même logique que showAppelModal)
        const elementsHtml = elements.map(element => {
            const canValidate = context.can_validate_dg && 
                            element.statut_finance === 'valide' && 
                            element.statut !== 'valide_effectif' && 
                            element.statut !== 'rejet_effectif';
            
            const canEdit = context.can_edit && element.statut_finance === 'valide';
            
            return `
                <div class="border rounded-lg p-3 bg-gray-50 space-y-2 ${this.isMobile ? 'text-sm' : ''}" data-element-id="${element.id}">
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
                        
                        <div class="flex ${this.isMobile ? 'justify-between w-full' : 'flex-col items-end'} gap-2">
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

        // Mettre à jour tout le contenu du modal
        const gridCols = this.isMobile ? '' : 'md:grid-cols-2';
        
        const newContent = `
            <div class="space-y-4">
                <div class="border-b pb-4">
                    <h3 class="${this.isMobile ? 'text-lg' : 'text-xl'} font-semibold text-gray-800">AF: ${appel.code_appel}</h3>
                    <div class="grid grid-cols-1 ${gridCols} gap-3 mt-3 text-sm">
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
        
        // Remplacer le contenu
        modalContent.innerHTML = newContent;
    }




    updateModalContent(response) {
        const { appel, elements, context } = response;
        const modalContent = document.querySelector('#modal-container .p-4');
        if (!modalContent) return;
        
        // Générer le nouveau contenu (identique à showAppelModal)
        const elementsHtml = elements.map(element => {
            // ... (votre code existant pour générer les éléments)
        }).join('');

        const gridCols = this.isMobile ? '' : 'md:grid-cols-2';
        const newContent = `
            <div class="space-y-4">
                <!-- ... (votre code existant pour la structure du modal) -->
            </div>
        `;
        
        modalContent.innerHTML = newContent;
    }

    // === UTILITAIRES ===
    
    refreshData() {
        console.log(`🔄 Actualisation des données (${this.getDeviceType()})`);
        
        if (this.isMobile) {
            this.loadMobileData();
        } else if (this.dataTable) {
            this.dataTable.ajax.reload();
        }
        
        this.loadRealStats();
    }
    
    setupEventListeners() {
        // Filtres
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const filter = btn.getAttribute('data-filter');
                this.filterData(filter);
            });
        });
        
        // Bouton refresh
        const refreshBtn = document.getElementById('refresh-data');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.refreshData());
        }
        
        // Auto-refresh intelligent
        this.setupAutoRefresh();
    }
    
    setupAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
        }
        
        // Auto-refresh seulement si la page est visible
        this.refreshInterval = setInterval(() => {
            if (!document.hidden && !this.isModalOpen()) {
                this.refreshData();
            }
        }, this.autoRefreshInterval);
        
        // Arrêter l'auto-refresh si la page n'est plus visible
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                clearInterval(this.refreshInterval);
            } else {
                this.setupAutoRefresh();
            }
        });
    }
    
    isModalOpen() {
        const modal = document.getElementById('modal-container');
        return modal && !modal.classList.contains('hidden');
    }
    
    setupStatsCardEvents() {
        // Les événements onclick sont déjà dans le HTML généré
    }
    
    setupRowEventListeners() {
        // Les événements onclick sont déjà dans le HTML généré
    }

    // === API ET UTILITAIRES ===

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
        const options = { 
            day: '2-digit', 
            month: '2-digit', 
            year: this.isMobile ? '2-digit' : 'numeric'
        };
        
        if (!this.isMobile) {
            options.hour = '2-digit';
            options.minute = '2-digit';
        }
        
        return date.toLocaleDateString('fr-FR', options);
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

    // === GESTION DES MODALES RESPONSIVE ===

    showModal(title, content, size = 'max-w-4xl') {
        document.body.style.overflow = 'hidden';
        
        const modal = document.getElementById('modal-container');
        if (modal) {
            modal.innerHTML = `
                <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4" onclick="dgManager.handleModalBackdropClick(event)">
                    <div class="bg-white rounded-lg ${size} w-full max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
                        <div class="flex justify-between items-center p-4 border-b bg-gray-50">
                            <h2 class="${this.isMobile ? 'text-lg' : 'text-xl'} font-semibold">${title}</h2>
                            <button onclick="dgManager.closeModal()" class="text-gray-500 hover:text-gray-700 p-1 rounded-full hover:bg-gray-200 transition-colors">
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
            
            // Ajustements post-affichage
            setTimeout(() => {
                this.adjustModalContent();
            }, 50);
        }
    }
    
    adjustModalContent() {
        const modal = document.querySelector('#modal-container .bg-white');
        if (!modal) return;
        
        // Ajuster selon l'appareil
        if (this.isMobile) {
            modal.style.maxHeight = '95vh';
            modal.style.margin = '0.5rem';
        }
        
        // Réorganiser les boutons sur mobile
        const buttonContainers = modal.querySelectorAll('.flex');
        buttonContainers.forEach(container => {
            if (this.isMobile && container.children.length > 2) {
                container.classList.add('flex-col');
                container.classList.remove('flex-row');
            }
        });
    }
    
    adjustModalForDevice() {
        const modal = document.querySelector('#modal-container .bg-white');
        if (modal) {
            if (this.isMobile) {
                modal.classList.remove('max-w-6xl', 'max-w-4xl');
                modal.classList.add('max-w-full');
                modal.style.margin = '0.5rem';
            } else {
                modal.classList.remove('max-w-full');
                modal.style.margin = '';
            }
        }
    }
    
    handleModalBackdropClick(event) {
        if (event.target === event.currentTarget) {
            this.closeModal();
        }
    }

    closeModal() {
        const modal = document.getElementById('modal-container');
        if (modal) {
            modal.classList.add('hidden');
            modal.innerHTML = '';
            this.currentModalAppel = null; // Reset de l'appel en cours

        }
        
        document.body.style.overflow = '';
        
        if (this.modalOpenScrollPosition) {
            window.scrollTo(0, this.modalOpenScrollPosition);
        }
    }

    showNotification(message, type = 'info') {
        const toast = Swal.mixin({
            toast: true,
            position: this.isMobile ? 'top' : 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            width: this.isMobile ? '95%' : 'auto',
            customClass: {
                popup: this.isMobile ? 'swal2-mobile-toast' : ''
            }
        });
        
        toast.fire({
            icon: type,
            title: message
        });
    }

    showLoader(text = 'Chargement...') {
        Swal.fire({
            title: text,
            allowOutsideClick: false,
            showConfirmButton: false,
            width: this.getSwalWidth(),
            customClass: {
                popup: this.isMobile ? 'swal2-mobile' : ''
            },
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
    
    



















    // Modification dans dg_interface_manager.js pour gérer les éléments rejetés

// ✅ Fonction pour construire le tableau des éléments rejetés
 buildElementsRejetesTable(elements) {
    const tableWrapper = document.querySelector('.table-wrapper');
    
    // Créer le nouveau tableau pour les éléments rejetés
    const newTableHTML = `
        <table id="elements-rejetes-table" class="display responsive nowrap w-full">
            <thead>
                <tr>
                    <th class="code-column">Code AF</th>
                    <th class="details-column">Élément</th>
                    <th class="details-column">Quantité & Unité</th>
                    <th class="amount-column">Prix Unitaire</th>
                    <th class="amount-column">Prix Total</th>
                    <th class="status-column">Date Rejet</th>
                    <th class="details-column">Motif</th>
                    <th class="details-column">Validateur</th>
                </tr>
            </thead>
            <tbody>
                ${elements.map(element => `
                    <tr>
                        <td class="code-column">
                            <span class="font-mono text-xs bg-blue-100 px-2 py-1 rounded">
                                ${element.code_appel}
                            </span>
                            <div class="text-xs text-gray-500 mt-1">
                                ${element.entite} - ${element.departement}
                            </div>
                        </td>
                        <td class="details-column">
                            <div class="font-medium text-sm">
                                ${element.element_designation}
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                AF: ${element.appel_designation}
                            </div>
                        </td>
                        <td class="details-column">
                            <div class="text-sm font-medium">
                                ${formatNumber(element.quantite)} ${element.unite || ''}
                            </div>
                        </td>
                        <td class="amount-column">
                            <div class="text-sm font-medium">
                                ${formatCurrency(element.prix_unitaire)}
                            </div>
                        </td>
                        <td class="amount-column">
                            <div class="text-sm font-bold text-red-600">
                                ${formatCurrency(element.montant_total)}
                            </div>
                        </td>
                        <td class="status-column">
                            <div class="text-xs">
                                ${element.date_rejet_formatted || '-'}
                            </div>
                            <div class="text-xs text-gray-500">
                                ${element.validateur_nom || 'DG'}
                            </div>
                        </td>
                        <td class="details-column">
                            <div class="text-xs bg-red-50 p-2 rounded">
                                ${element.motif_rejet || 'Pas de motif spécifié'}
                            </div>
                        </td>
                        <td class="details-column">
                            <div class="text-xs">
                                Demandeur: ${element.demandeur_nom || '-'}
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                Créé: ${element.appel_date_creation_formatted}
                            </div>
                        </td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
    `;
    
    tableWrapper.innerHTML = newTableHTML;
    
    // Initialiser DataTable pour les éléments rejetés
    if ($.fn.DataTable.isDataTable('#elements-rejetes-table')) {
        $('#elements-rejetes-table').DataTable().destroy();
    }
    
    const elementsTable = $('#elements-rejetes-table').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[5, 'desc']], // Trier par date de rejet desc
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json'
        },
        columnDefs: [
            {
                targets: [3, 4], // Colonnes prix
                className: 'text-right'
            },
            {
                targets: [5], // Colonne date
                className: 'text-center'
            }
        ],
        initComplete: function() {
            console.log('✅ Tableau éléments rejetés initialisé avec', elements.length, 'éléments');
        }
    });
    
    return elementsTable;
}

// ✅ Fonction pour construire la liste mobile des éléments rejetés
 buildMobileElementsRejetesList(elements) {
    const mobileList = document.getElementById('mobile-appels-list');
    
    if (!elements || elements.length === 0) {
        mobileList.innerHTML = `
            <div class="text-center text-gray-500 py-8">
                <span class="material-icons text-4xl mb-2">highlight_off</span>
                <p>Aucun élément rejeté trouvé</p>
            </div>
        `;
        return;
    }
    
    const mobileHTML = elements.map(element => `
        <div class="mobile-appel-card">
            <div class="mobile-appel-header">
                <div class="flex justify-between items-start mb-2">
                    <div class="flex-1">
                        <div class="font-mono text-xs bg-blue-100 px-2 py-1 rounded inline-block mb-1">
                            ${element.code_appel}
                        </div>
                        <h3 class="font-medium text-sm">
                            ${element.element_designation}
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">
                            ${element.entite} - ${element.departement}
                        </p>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-bold text-red-600">
                            ${formatCurrency(element.montant_total)}
                        </div>
                        <div class="text-xs text-gray-500">
                            ${element.date_rejet_formatted || '-'}
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mobile-appel-content">
                <div class="grid grid-cols-2 gap-4 mb-3">
                    <div>
                        <div class="text-xs text-gray-500">Quantité</div>
                        <div class="text-sm font-medium">
                            ${formatNumber(element.quantite)} ${element.unite || ''}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Prix unitaire</div>
                        <div class="text-sm font-medium">
                            ${formatCurrency(element.prix_unitaire)}
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="text-xs text-gray-500 mb-1">Appel de fonds</div>
                    <div class="text-xs bg-gray-50 p-2 rounded">
                        ${element.appel_designation}
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="text-xs text-gray-500 mb-1">Motif du rejet</div>
                    <div class="text-xs bg-red-50 p-2 rounded">
                        ${element.motif_rejet || 'Pas de motif spécifié'}
                    </div>
                </div>
                
                <div class="flex justify-between items-center text-xs text-gray-500">
                    <span>Demandeur: ${element.demandeur_nom || '-'}</span>
                    <span>Validateur: ${element.validateur_nom || 'DG'}</span>
                </div>
            </div>
        </div>
    `).join('');
    
    mobileList.innerHTML = mobileHTML;
}

// ✅ Modification de la fonction loadAppelsData pour gérer les deux types de données
 loadAppelsData(filter = 'a_valider') {
    console.log('🔄 Chargement des données pour filtre:', filter);
    
    showLoadingState();
    
    fetch(`api/api_get_appels_dg.php?filter=${encodeURIComponent(filter)}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('📊 Données reçues:', data);
            
            if (!data.success) {
                throw new Error(data.message || 'Erreur lors du chargement des données');
            }
            
            // ✅ Vérifier le type de données reçues
            if (data.data_type === 'elements_rejetes') {
                // Afficher les éléments rejetés
                buildElementsRejetesTable(data.data);
                buildMobileElementsRejetesList(data.data);
                updateStatsForElementsRejetes(data.data);
            } else {
                // Afficher les appels de fonds normaux
                buildAppelsTable(data.data);
                buildMobileAppelsList(data.data);
                updateStats(data.data, filter);
            }
            
            // Mettre à jour l'interface
            updateFilterButtons(filter);
            hideLoadingState();
            
            // Stocker les données courantes
            window.currentData = data.data;
            window.currentFilter = filter;
            
        })
        .catch(error => {
            console.error('❌ Erreur lors du chargement:', error);
            hideLoadingState();
            
            Swal.fire({
                icon: 'error',
                title: 'Erreur de chargement',
                text: error.message,
                showConfirmButton: true,
                confirmButtonText: 'Réessayer',
                showCancelButton: true,
                cancelButtonText: 'Ignorer'
            }).then((result) => {
                if (result.isConfirmed) {
                    loadAppelsData(filter);
                }
            });
        });
}

// ✅ Nouvelle fonction pour mettre à jour les stats des éléments rejetés
 updateStatsForElementsRejetes(elements) {
    const statsContainer = document.getElementById('stats-container');
    
    // Calculer les statistiques
    const totalElements = elements.length;
    const totalMontant = elements.reduce((sum, el) => sum + el.montant_total, 0);
    
    // Grouper par appel de fonds
    const appellsUniques = [...new Set(elements.map(el => el.code_appel))];
    const totalAppels = appellsUniques.length;
    
    // Calculer la moyenne par élément
    const moyenneParElement = totalElements > 0 ? totalMontant / totalElements : 0;
    
    const statsHTML = `
        <div class="stats-card bg-red-50 border-red-200">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-red-800 font-medium text-sm">Éléments Rejetés</h3>
                <span class="material-icons text-red-600">cancel</span>
            </div>
            <div class="text-2xl font-bold text-red-700 mb-1">${totalElements}</div>
            <div class="text-xs text-red-600">éléments au total</div>
        </div>
        
        <div class="stats-card bg-orange-50 border-orange-200">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-orange-800 font-medium text-sm">Montant Total</h3>
                <span class="material-icons text-orange-600">attach_money</span>
            </div>
            <div class="text-2xl font-bold text-orange-700 mb-1">${formatCurrency(totalMontant)}</div>
            <div class="text-xs text-orange-600">perdus par rejets</div>
        </div>
        
        <div class="stats-card bg-blue-50 border-blue-200 responsive-hide-mobile">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-blue-800 font-medium text-sm">Appels Concernés</h3>
                <span class="material-icons text-blue-600">description</span>
            </div>
            <div class="text-2xl font-bold text-blue-700 mb-1">${totalAppels}</div>
            <div class="text-xs text-blue-600">appels de fonds</div>
        </div>
        
        <div class="stats-card bg-purple-50 border-purple-200 responsive-hide-mobile">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-purple-800 font-medium text-sm">Moyenne/Élément</h3>
                <span class="material-icons text-purple-600">analytics</span>
            </div>
            <div class="text-2xl font-bold text-purple-700 mb-1">${formatCurrency(moyenneParElement)}</div>
            <div class="text-xs text-purple-600">par élément rejeté</div>
        </div>
    `;
    
    statsContainer.innerHTML = statsHTML;
}

// ✅ Fonctions utilitaires de formatage
 formatCurrency(amount) {
    if (amount == null || isNaN(amount)) return '0 FCFA';
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount) + ' FCFA';
}

 formatNumber(number) {
    if (number == null || isNaN(number)) return '0';
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2
    }).format(number);
}













// ✅ Exemple d'intégration dans le gestionnaire principal

}

// === STYLES CSS ADDITIONNELS POUR SWEETALERT MOBILE ===
const mobileStyles = `
<style id="swal2-mobile-styles">
.swal2-mobile {
    font-size: 14px !important;
}

.swal2-mobile .swal2-title {
    font-size: 18px !important;
    margin-bottom: 1rem !important;
}

.swal2-mobile .swal2-content {
    font-size: 14px !important;
}

.swal2-mobile .swal2-input,
.swal2-mobile .swal2-textarea {
    font-size: 14px !important;
    padding: 0.75rem !important;
}

.swal2-mobile .swal2-actions {
    flex-direction: column !important;
    gap: 0.5rem !important;
}

.swal2-mobile .swal2-confirm,
.swal2-mobile .swal2-cancel {
    width: 100% !important;
    margin: 0 !important;
}

.swal2-mobile-toast {
    font-size: 13px !important;
}

@media (max-width: 479px) {
    .swal2-popup {
        width: 95% !important;
        margin: 0.5rem !important;
    }
    
    .swal2-modal {
        max-height: 90vh !important;
    }
}
</style>
`;

// Injection des styles si pas déjà présents
if (!document.getElementById('swal2-mobile-styles')) {
    document.head.insertAdjacentHTML('beforeend', mobileStyles);
}

// === INITIALISATION GLOBALE ===
let dgManager;
document.addEventListener('DOMContentLoaded', () => {
    dgManager = new DGInterfaceManager();
    
    // Exposer globalement pour le debugging
    window.dgManager = dgManager;
    
    console.log('✨ DG Interface Manager responsive initialisé globalement');
});

// Gestion des erreurs non capturées
// window.addEventListener('error', (e) => {
//     console.error('❌ Erreur non capturée:', e.error);
// });

// window.addEventListener('unhandledrejection', (e) => {
//     console.error('❌ Promesse rejetée:', e.reason);
//     e.preventDefault();
// });

window.addEventListener('error', (e) => {
    // Sécurisation contre les valeurs null/undefined
    const errorInfo = e.error || e.message || e.filename || 'Erreur JavaScript inconnue';
    const errorDetails = {
        message: e.message || 'Message non défini',
        filename: e.filename || 'Fichier non défini',
        lineno: e.lineno || 'Ligne non définie',
        colno: e.colno || 'Colonne non définie',
        stack: e.error?.stack || 'Stack non disponible'
    };
    
    console.error('❌ Erreur JavaScript capturée:', errorInfo);
    console.debug('📋 Détails erreur:', errorDetails);
    
    // Éviter l'affichage SweetAlert pour les erreurs mineures
    if (shouldShowErrorAlert(errorDetails)) {
        showErrorAlert(errorDetails);
    }
});

// Gestion des promesses rejetées sécurisée
window.addEventListener('unhandledrejection', (e) => {
    const reason = e.reason || 'Raison inconnue';
    console.error('❌ Promesse rejetée:', reason);
    console.debug('📋 Détails promesse:', {
        reason: reason,
        promise: e.promise || 'Promise non définie'
    });
    
    // Empêcher l'affichage par défaut du navigateur
    e.preventDefault();
    
    // Afficher une alerte seulement pour les erreurs critiques
    if (isCriticalPromiseError(reason)) {
        showPromiseErrorAlert(reason);
    }
});









/**
 * Détermine si une erreur mérite d'afficher une alerte utilisateur
 */
function shouldShowErrorAlert(errorDetails) {
    // Liste des erreurs à ignorer (non critiques)
    const ignorableErrors = [
        'script error',
        'non-error promise rejection',
        'network error',
        'cors',
        'content security policy',
        'loading chunk',
        'dynamically imported module'
    ];
    
    const message = (errorDetails.message || '').toLowerCase();
    const filename = (errorDetails.filename || '').toLowerCase();
    
    // Ignorer les erreurs externes (CDN, etc.)
    if (filename.includes('cdn.') || filename.includes('googleapis.com')) {
        return false;
    }
    
    // Ignorer les erreurs connues non critiques
    return !ignorableErrors.some(ignorable => message.includes(ignorable));
}

/**
 * Détermine si une promesse rejetée est critique
 */
function isCriticalPromiseError(reason) {
    if (!reason) return false;
    
    const reasonStr = String(reason).toLowerCase();
    
    // Erreurs critiques qui méritent une alerte
    const criticalErrors = [
        'api',
        'database',
        'authentication',
        'authorization',
        'server error',
        'internal error'
    ];
    
    return criticalErrors.some(critical => reasonStr.includes(critical));
}

/**
 * Affiche une alerte d'erreur utilisateur de manière sécurisée
 */
function showErrorAlert(errorDetails) {
    // Vérifier que SweetAlert est disponible
    if (typeof Swal === 'undefined') {
        console.warn('⚠️ SweetAlert non disponible pour afficher l\'erreur');
        return;
    }
    
    // Éviter les alertes en cascade
    if (window.errorAlertShown) {
        console.log('🚫 Alerte d\'erreur déjà affichée, éviter les doublons');
        return;
    }
    
    window.errorAlertShown = true;
    
    Swal.fire({
        icon: 'error',
        title: 'Erreur système',
        text: 'Une erreur s\'est produite. Veuillez actualiser la page si le problème persiste.',
        showConfirmButton: true,
        confirmButtonText: 'Actualiser',
        showCancelButton: true,
        cancelButtonText: 'Continuer',
        allowOutsideClick: false,
        width: window.innerWidth <= 768 ? '90%' : 'auto'
    }).then((result) => {
        window.errorAlertShown = false; // Reset du flag
        
        if (result.isConfirmed) {
            window.location.reload();
        }
    });
}

/**
 * Affiche une alerte pour les erreurs de promesse critiques
 */
function showPromiseErrorAlert(reason) {
    if (typeof Swal === 'undefined' || window.promiseErrorAlertShown) {
        return;
    }
    
    window.promiseErrorAlertShown = true;
    
    Swal.fire({
        icon: 'warning',
        title: 'Erreur de connexion',
        text: 'Un problème de connexion est survenu. Vérifiez votre réseau.',
        confirmButtonText: 'Réessayer',
        showCancelButton: true,
        cancelButtonText: 'Ignorer',
        width: window.innerWidth <= 768 ? '90%' : 'auto'
    }).then((result) => {
        window.promiseErrorAlertShown = false;
        
        if (result.isConfirmed && window.dgManager) {
            window.dgManager.refreshData();
        }
    });
}

// ===== AMÉLIORATION DE LA GESTION D'ERREURS DATATABLES =====

/**
 * Gestionnaire d'erreurs DataTables sécurisé
 * À ajouter dans la configuration DataTables
 */
function handleDataTableError(xhr, error, thrown) {
    console.error('❌ Erreur DataTables:', {
        xhr: xhr,
        error: error || 'Erreur inconnue',
        thrown: thrown || 'Exception inconnue'
    });
    
    // Éviter les alertes pour les erreurs de réseau connues
    const errorMessage = String(error || '').toLowerCase();
    
    if (errorMessage.includes('cors') || 
        errorMessage.includes('network') || 
        errorMessage.includes('timeout')) {
        
        console.warn('⚠️ Erreur réseau DataTables (non critique):', error);
        return; // Ne pas afficher d'alerte
    }
    
    // Pour les vraies erreurs d'API
    if (xhr?.status && xhr.status !== 200) {
        console.error('🚨 Erreur API DataTables:', {
            status: xhr.status,
            statusText: xhr.statusText,
            responseText: xhr.responseText
        });
        
        // Afficher une alerte seulement pour les erreurs serveur réelles
        if (xhr.status >= 500) {
            Swal.fire({
                icon: 'error',
                title: 'Erreur serveur',
                text: 'Le serveur rencontre des difficultés. Veuillez réessayer.',
                confirmButtonText: 'Réessayer'
            }).then(() => {
                if (window.dgManager) {
                    window.dgManager.refreshData();
                }
            });
        }
    }
}

// ===== MODE DEBUG POUR DÉVELOPPEMENT =====

/**
 * Active/désactive le mode debug pour les erreurs
 */
window.toggleErrorDebug = function(enabled = true) {
    window.errorDebugMode = enabled;
    console.log(enabled ? '🔧 Mode debug erreurs ACTIVÉ' : '🔧 Mode debug erreurs DÉSACTIVÉ');
};

// Activer le debug automatiquement en développement
if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
    window.toggleErrorDebug(true);
}

console.log('✅ Gestionnaire d\'erreurs sécurisé chargé');












































// Export pour utilisation externe
if (typeof module !== 'undefined' && module.exports) {
    module.exports = DGInterfaceManager;
}