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
    
    initializeDesktopTable() {
        console.log('💻 Initialisation du tableau desktop');
        
        if ($.fn.DataTable.isDataTable('#appels-table')) {
            $('#appels-table').DataTable().destroy();
        }

        const config = this.getDataTableConfig();
        this.dataTable = $('#appels-table').DataTable(config);
        
        // Ajouter l'indicateur de scroll si nécessaire
        setTimeout(() => {
            this.addScrollIndicatorToTable();
        }, 500);
    }
    
    getDataTableConfig() {
        const baseConfig = {
            ajax: {
                url: 'api_get_appels_dg.php',
                data: (d) => {
                    d.filter = this.currentFilter;
                    return d;
                },
                dataSrc: 'data'
            },
            columns: this.getColumnsConfig(),
            order: [[0, 'desc']],
            pageLength: this.getOptimalPageLength(),
            responsive: this.getResponsiveConfig(),
            dom: this.getOptimalDom(),
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.11.5/i18n/French.json'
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
    
    showAppelModal(response) {
        const { appel, elements, context } = response;
        
        this.modalOpenScrollPosition = window.pageYOffset;
        
        const elementsHtml = elements.map(element => {
            const canValidate = context.can_validate_dg && 
                              element.statut_finance === 'valide' && 
                              element.statut !== 'valide_effectif' && 
                              element.statut !== 'rejet_effectif';
            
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

    async editElement(elementId) {
        const result = await Swal.fire({
            title: 'Modification d\'élément',
            text: 'Cette fonctionnalité sera bientôt disponible. Vous pouvez contacter l\'administrateur pour des modifications urgentes.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Compris',
            cancelButtonText: 'Fermer',
            width: this.getSwalWidth(),
            customClass: {
                popup: this.isMobile ? 'swal2-mobile' : ''
            }
        });
        
        console.log(`Modification demandée pour l'élément ${elementId}`);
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
window.addEventListener('error', (e) => {
    console.error('❌ Erreur non capturée:', e.error);
});

window.addEventListener('unhandledrejection', (e) => {
    console.error('❌ Promesse rejetée:', e.reason);
    e.preventDefault();
});

// Export pour utilisation externe
if (typeof module !== 'undefined' && module.exports) {
    module.exports = DGInterfaceManager;
}