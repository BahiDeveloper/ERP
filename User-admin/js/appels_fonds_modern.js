// JavaScript pour l'interface DG - Utilise UNIQUEMENT les vraies données de la BD
// Aucune donnée fictive - Tout vient de l'API

// Variables globales
let currentAppelCode = null;
let selectedElements = [];
let realDataCache = new Map();

// Configuration
const CONFIG = {
    animations: {
        duration: 300,
        easing: 'cubic-bezier(0.4, 0, 0.2, 1)'
    },
    api: {
        timeout: 10000,
        retries: 3
    }
};

// Gestionnaire de notifications moderne
class NotificationManager {
    constructor() {
        this.notifications = [];
        this.container = this.createContainer();
    }

    createContainer() {
        const container = document.createElement('div');
        container.id = 'notification-container';
        container.style.cssText = `
            position: fixed;
            top: 2rem;
            right: 2rem;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            max-width: 400px;
        `;
        document.body.appendChild(container);
        return container;
    }

    show(message, type = 'info', options = {}) {
        const notification = this.createNotification(message, type, options);
        this.container.appendChild(notification);
        this.notifications.push(notification);

        // Auto-dismiss
        setTimeout(() => {
            this.dismiss(notification);
        }, options.duration || 5000);

        return notification;
    }

    createNotification(message, type, options) {
        const notification = document.createElement('div');
        notification.className = 'notification-popup';
        
        const icons = { success: 'check_circle', error: 'error', warning: 'warning', info: 'info' };
        const colors = { success: '#10b981', error: '#ef4444', warning: '#f59e0b', info: '#3b82f6' };

        notification.innerHTML = `
            <div class="flex items-center space-x-3">
                <div class="p-2 rounded-full" style="background-color: ${colors[type]}20;">
                    <span class="material-icons text-sm" style="color: ${colors[type]}">${icons[type]}</span>
                </div>
                <div class="flex-1">
                    <p class="font-medium text-gray-900">${message}</p>
                    ${options.subtitle ? `<p class="text-sm text-gray-600">${options.subtitle}</p>` : ''}
                </div>
                <button onclick="notificationManager.dismiss(this.parentElement.parentElement)" 
                        class="text-gray-400 hover:text-gray-600">
                    <span class="material-icons text-sm">close</span>
                </button>
            </div>
        `;

        notification.style.borderLeftColor = colors[type];
        return notification;
    }

    dismiss(notification) {
        if (!notification.parentElement) return;
        
        notification.style.transition = 'all 300ms ease';
        notification.style.transform = 'translateX(100%)';
        notification.style.opacity = '0';
        
        setTimeout(() => {
            if (notification.parentElement) {
                notification.parentElement.removeChild(notification);
            }
            this.notifications = this.notifications.filter(n => n !== notification);
        }, 300);
    }
}

// Instance globale
const notificationManager = new NotificationManager();

// Initialisation avec données réelles
$(document).ready(function() {
    initializeRealInterface();
    setupRealTimeUpdates();
});

function initializeRealInterface() {
    // DataTable avec tri chronologique correct pour les vraies données
    const table = $('#appels-table').DataTable({
        responsive: true,
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json'
        },
        order: [[0, 'desc']], // Tri par date décroissante (plus récent en premier)
        pageLength: 25,
        columnDefs: [
            { orderable: false, targets: [-1] } // Actions non triables
        ],
        dom: 'rtip',
        drawCallback: function() {
            // Animation des lignes avec vraies données
            animateTableRows();
        }
    });

    // Recherche en temps réel
    let searchTimeout;
    $('.search-input').on('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value;
        
        searchTimeout = setTimeout(() => {
            table.search(query).draw();
        }, 300);
    });

    // Gestion des modales
    setupModalHandlers();
    
    // Vérifier les données réelles au chargement
    verifyRealData();
}

function verifyRealData() {
    // Vérifier que nous avons bien des données réelles
    const hasRealData = $('tbody tr').length > 0;
    const hasStats = $('.stats-card').length > 0;
    
    if (!hasRealData) {
        notificationManager.show(
            'Aucune donnée trouvée dans la base de données',
            'warning',
            { subtitle: 'Vérifiez la connexion à la base de données' }
        );
    }
    
    console.log('Interface initialisée avec données réelles:', {
        appels: $('tbody tr').length,
        stats: hasStats,
        timestamp: new Date().toISOString()
    });
}

function animateTableRows() {
    $('tbody tr').each(function(index) {
        if (!$(this).hasClass('animated')) {
            $(this).addClass('animated');
            setTimeout(() => {
                $(this).css({
                    opacity: '0',
                    transform: 'translateY(20px)'
                }).animate({
                    opacity: 1
                }, 200);
                $(this).css('transform', 'translateY(0)');
            }, index * 50);
        }
    });
}

// === FONCTIONS PRINCIPALES AVEC VRAIES DONNÉES ===

function viewAppel(codeAppel) {
    currentAppelCode = codeAppel;
    loadRealAppelDetails(codeAppel, 'all');
}

function viewValidatedElements(codeAppel) {
    currentAppelCode = codeAppel;
    loadRealAppelDetails(codeAppel, 'valide');
}

function editAppel(codeAppel) {
    currentAppelCode = codeAppel;
    loadRealAppelDetails(codeAppel, 'valide', true);
}

function viewEffectivelyRejected(codeAppel) {
    currentAppelCode = codeAppel;
    loadRealAppelDetails(codeAppel, 'rejet_effectif');
}

async function loadRealAppelDetails(codeAppel, filter = 'all', editMode = false) {
    try {
        // Vérifier le cache d'abord
        const cacheKey = `real_appel_${codeAppel}_${filter}`;
        let data = realDataCache.get(cacheKey);
        
        if (!data) {
            // Afficher le loader
            showRealLoader('Chargement des données réelles...');
            
            // Charger depuis l'API RÉELLE
            const response = await fetch(`api_appels_fonds.php?code=${encodeURIComponent(codeAppel)}&filter=${filter}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                timeout: CONFIG.api.timeout
            });
            
            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }
            
            data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Erreur lors du chargement des données');
            }
            
            // Vérifier que nous avons bien des données réelles
            if (!data.appel || !data.appel.id) {
                throw new Error('Données incomplètes reçues de la base de données');
            }
            
            // Mettre en cache les données réelles
            realDataCache.set(cacheKey, data);
            
            console.log('Données réelles chargées:', {
                appel: data.appel.code_appel,
                elements: data.elements.length,
                source: data.data_source,
                timestamp: data.timestamp
            });
        }
        
        // Vérifier la source des données
        if (data.data_source !== 'database_real') {
            console.warn('Attention: Les données ne proviennent pas de la base de données réelle');
        }
        
        // Afficher les détails RÉELS
        await displayRealAppelDetails(data, filter, editMode);
        
        // Afficher la modale
        showModal();
        
    } catch (error) {
        console.error('Erreur chargement appel réel:', error);
        notificationManager.show(
            'Erreur lors du chargement des données',
            'error',
            { subtitle: error.message }
        );
        hideRealLoader();
    }
}

async function displayRealAppelDetails(data, filter, editMode = false) {
    const { appel, elements, totaux, context, justificatifs, historique } = data;
    
    // Vérifier que nous avons des données réelles
    if (!appel || !appel.id) {
        throw new Error('Données d\'appel invalides');
    }
    
    console.log('Affichage des données réelles:', {
        appel_id: appel.id,
        code: appel.code_appel,
        elements_count: elements.length,
        montant_total: appel.montant_total,
        statut: appel.statut
    });
    
    // Mettre à jour le titre avec les vraies données
    $('.modal-header h3').text(`Appel de Fonds ${appel.code_appel}`);
    $('.modal-header p').text(
        editMode ? 'Mode édition - Modifications tracées' : 
        `${elements.length} élément(s) - ${filter === 'all' ? 'Vue complète' : filter}`
    );

    // Générer le contenu avec les VRAIES données
    const html = generateRealModalContent(appel, elements, totaux, context, justificatifs, historique, editMode);
    $('#modal-body').html(html);

    // Générer les boutons avec les VRAIES autorisations
    const footerHtml = generateRealModalFooter(appel, elements, context, editMode);
    $('#modal-footer').html(footerHtml);

    // Initialiser les interactions
    initializeRealModalInteractions(editMode);
    
    hideRealLoader();
}

function generateRealModalContent(appel, elements, totaux, context, justificatifs, historique, editMode) {
    // Utiliser UNIQUEMENT les vraies données de la BD
    const montantTotal = parseFloat(appel.montant_total) || 0;
    const montantValide = parseFloat(totaux.montant_valide) || 0;
    const montantValideEffectif = parseFloat(totaux.montant_valide_effectif) || 0;
    const montantRejeteEffectif = parseFloat(totaux.montant_rejete_effectif) || 0;
    const progressionReelle = totaux.progression || 0;
    
    return `
        <div class="space-y-6">
            <!-- Informations générales RÉELLES -->
            <div class="modern-card p-6">
                <h4 class="text-xl font-bold mb-4 flex items-center">
                    <span class="material-icons mr-2 text-blue-600">info</span>
                    Informations générales
                    ${totaux.nb_elements_modifies > 0 ? `
                        <span class="ml-2 px-2 py-1 bg-orange-100 text-orange-800 text-xs rounded-full">
                            ${totaux.nb_elements_modifies} modifié(s)
                        </span>
                    ` : ''}
                </h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-3">
                        ${generateRealInfoRow('Demandeur', appel.demandeur_nom)}
                        ${generateRealInfoRow('Email', appel.demandeur_email)}
                        ${generateRealInfoRow('Entité', appel.entite || 'Non spécifié')}
                        ${generateRealInfoRow('Département', appel.departement || 'Non spécifié', 'text-blue-600 font-semibold')}
                    </div>
                    <div class="space-y-3">
                        ${generateRealInfoRow('Date création', appel.date_creation_formatted)}
                        ${generateRealInfoRow('Statut', generateRealStatusBadge(appel.statut))}
                        ${generateRealInfoRow('Validé par Finance', appel.validateur_finance_nom || 'En attente')}
                        ${generateRealInfoRow('Mode paiement', appel.mode_paiement || 'Non spécifié')}
                    </div>
                </div>
                
                <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                    <h5 class="font-semibold text-gray-800 mb-2">Désignation:</h5>
                    <p class="text-gray-700">${appel.designation}</p>
                    ${appel.justification ? `
                        <h5 class="font-semibold text-gray-800 mb-2 mt-4">Justification:</h5>
                        <p class="text-gray-700">${appel.justification}</p>
                    ` : ''}
                </div>
            </div>

            <!-- Résumé financier RÉEL -->
            <div class="modern-card p-6 bg-gradient-to-br from-blue-50 to-indigo-50">
                <h4 class="text-xl font-bold mb-6 flex items-center">
                    <span class="material-icons mr-2 text-green-600">monetization_on</span>
                    Résumé financier (données réelles)
                </h4>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    ${generateRealFinancialCard('Total', montantTotal, 'gray-900')}
                    ${generateRealFinancialCard('Validé Finance', montantValide, 'blue-600')}
                    ${generateRealFinancialCard('Validé DG', montantValideEffectif, 'green-600')}
                    ${generateRealFinancialCard('Rejeté DG', montantRejeteEffectif, 'red-600')}
                </div>
                
                <div class="mt-6">
                    <div class="flex justify-between text-sm text-gray-600 mb-2">
                        <span>Progression réelle</span>
                        <span>${progressionReelle}%</span>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar" style="width: ${progressionReelle}%"></div>
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        Basé sur les données de la base de données
                    </div>
                </div>
            </div>

            <!-- Éléments RÉELS -->
            <div class="modern-card p-6">
                <div class="flex justify-between items-center mb-6">
                    <h4 class="text-xl font-bold flex items-center">
                        <span class="material-icons mr-2 text-purple-600">inventory</span>
                        Éléments détaillés (${elements.length} dans la BD)
                    </h4>
                    
                    ${context.can_validate_effective && !editMode ? `
                        <div class="flex space-x-2">
                            <button class="action-btn btn-validate" id="validate-selected-btn" disabled 
                                    onclick="validateEffectiveElements()">
                                <span class="material-icons" style="font-size: 14px;">check</span>
                                Valider sélectionnés
                            </button>
                            <button class="action-btn btn-reject" id="reject-selected-btn" disabled
                                    onclick="showRejectEffectiveModal()">
                                <span class="material-icons" style="font-size: 14px;">close</span>
                                Rejeter sélectionnés
                            </button>
                        </div>
                    ` : ''}
                </div>
                
                <div class="space-y-4" id="elements-container">
                    ${elements.length > 0 ? 
                        elements.map(element => generateRealElementCard(element, context, editMode)).join('') :
                        `<div class="text-center py-8 text-gray-500">
                            <span class="material-icons text-6xl mb-4 opacity-50">inventory</span>
                            <p class="text-lg font-medium">Aucun élément trouvé dans la base de données</p>
                            <p class="text-sm">Filtre appliqué: ${context.filter_applied}</p>
                        </div>`
                    }
                </div>
            </div>

            <!-- Justificatifs RÉELS -->
            ${justificatifs.length > 0 ? `
                <div class="modern-card p-6">
                    <h4 class="text-xl font-bold mb-4 flex items-center">
                        <span class="material-icons mr-2 text-blue-600">attach_file</span>
                        Justificatifs (${justificatifs.length})
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        ${justificatifs.map(file => `
                            <div class="flex items-center p-3 bg-gray-50 rounded-lg border">
                                <span class="material-icons text-gray-500 mr-3">insert_drive_file</span>
                                <div class="flex-1">
                                    <div class="font-medium text-gray-900">${file.nom_fichier}</div>
                                    <div class="text-sm text-gray-500">
                                        ${file.taille_kb} KB - ${file.uploaded_at_formatted}
                                    </div>
                                </div>
                                <a href="${file.chemin_fichier}" target="_blank" 
                                   class="text-blue-600 hover:text-blue-800">
                                    <span class="material-icons">download</span>
                                </a>
                            </div>
                        `).join('')}
                    </div>
                </div>
            ` : ''}

            <!-- Historique RÉEL -->
            ${historique.length > 0 ? `
                <div class="modern-card p-6">
                    <h4 class="text-xl font-bold mb-4 flex items-center">
                        <span class="material-icons mr-2 text-gray-600">history</span>
                        Historique des actions (${historique.length})
                    </h4>
                    <div class="space-y-3 max-h-64 overflow-y-auto">
                        ${historique.map(hist => `
                            <div class="flex items-start p-3 bg-gray-50 rounded-lg">
                                <div class="flex-1">
                                    <div class="font-medium text-gray-900">${hist.description}</div>
                                    <div class="text-sm text-gray-500">
                                        ${hist.user_nom} - ${hist.created_at_formatted}
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            ` : ''}
        </div>
    `;
}

function generateRealElementCard(element, context, editMode) {
    // Utiliser UNIQUEMENT les vraies données de l'élément
    const elementId = element.id;
    const designation = element.designation;
    const quantite = parseFloat(element.quantite) || 0;
    const prixUnitaire = parseFloat(element.prix_unitaire) || 0;
    const montantTotal = parseFloat(element.montant_total) || 0;
    const statut = element.statut;
    const nbModifications = parseInt(element.nb_modifications) || 0;
    
    const canEdit = context.can_edit && (statut === 'valide' || editMode);
    const isSelectable = context.can_validate_effective && statut === 'valide' && !editMode;
    
    let cardClass = 'element-card';
    if (statut === 'valide_effectif') cardClass += ' validated-effective';
    if (statut === 'rejet_effectif') cardClass += ' rejected-effective';
    
    return `
        <div class="${cardClass}" data-element-id="${elementId}" data-status="${statut}">
            <div class="element-header flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    ${isSelectable ? `<input type="checkbox" class="element-checkbox w-5 h-5 text-blue-600" value="${elementId}">` : ''}
                    <div class="flex-1">
                        <h5 class="font-bold text-gray-900">${designation}</h5>
                        <div class="text-sm text-gray-500 mt-1">
                            ${quantite} ${element.unite || ''} × ${formatRealAmount(prixUnitaire)} = ${formatRealAmount(montantTotal)}
                        </div>
                        ${nbModifications > 0 ? `
                            <div class="text-xs text-orange-600 mt-1">
                                <span class="material-icons text-xs">edit</span>
                                Modifié ${nbModifications} fois
                                ${element.date_modification_formatted ? `(${element.date_modification_formatted})` : ''}
                            </div>
                        ` : ''}
                    </div>
                </div>
                
                <div class="flex items-center space-x-3">
                    <span class="status-badge status-${statut}">${element.statut_libelle}</span>
                    
                    ${canEdit ? `
                        <button class="action-btn btn-edit btn-sm" onclick="editRealElement(${elementId})" 
                                title="Modifier cet élément">
                            <span class="material-icons" style="font-size: 12px;">edit</span>
                        </button>
                    ` : ''}
                    
                    ${nbModifications > 0 ? `
                        <button class="action-btn btn-info btn-sm" onclick="showRealModificationHistory(${elementId})"
                                title="Voir l'historique des modifications">
                            <span class="material-icons" style="font-size: 12px;">history</span>
                        </button>
                    ` : ''}
                </div>
            </div>
            
            ${generateRealElementComments(element)}
        </div>
    `;
}

function generateRealElementComments(element) {
    let html = '';
    
    if (element.commentaire) {
        html += `
            <div class="mt-3 p-3 bg-blue-50 rounded-lg">
                <span class="font-medium">Commentaire Finance:</span> 
                <span class="text-gray-700">${element.commentaire}</span>
            </div>
        `;
    }
    
    if (element.commentaire_validation_effective) {
        html += `
            <div class="mt-3 p-3 bg-green-50 rounded-lg">
                <span class="font-medium">Commentaire DG:</span> 
                <span class="text-gray-700">${element.commentaire_validation_effective}</span>
            </div>
        `;
    }
    
    return html;
}

function generateRealModalFooter(appel, elements, context, editMode) {
    const validatedElements = elements.filter(e => e.statut === 'valide');
    
    if (editMode) {
        return `
            <div class="flex justify-between items-center w-full">
                <button type="button" onclick="closeModal()" class="action-btn" 
                        style="background: linear-gradient(135deg, #6b7280, #4b5563); color: white;">
                    Fermer
                </button>
                <div class="text-sm text-gray-600">
                    Mode édition - Données réelles de l'appel ${appel.code_appel}
                </div>
            </div>
        `;
    }
    
    if (context.can_validate_effective && validatedElements.length > 0) {
        return `
            <div class="flex justify-between items-center w-full">
                <div class="flex space-x-2">
                    <button type="button" onclick="selectAllRealElements()" class="action-btn btn-info">
                        Tout sélectionner (${validatedElements.length})
                    </button>
                    <button type="button" onclick="unselectAllRealElements()" class="action-btn btn-view">
                        Tout désélectionner
                    </button>
                </div>
                <div class="flex space-x-3">
                    <button type="button" onclick="closeModal()" class="action-btn" 
                            style="background: linear-gradient(135deg, #6b7280, #4b5563); color: white;">
                        Fermer
                    </button>
                    <button type="button" onclick="showRejectEffectiveModal()" class="action-btn btn-reject">
                        Rejeter sélectionnés
                    </button>
                    <button type="button" onclick="validateEffectiveElements()" class="action-btn btn-validate">
                        Valider sélectionnés
                    </button>
                    <button type="button" onclick="validateEffectiveAll('${appel.id}')" class="action-btn" 
                            style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: white;">
                        Valider tout
                    </button>
                </div>
            </div>
        `;
    }
    
    return `
        <button type="button" onclick="closeModal()" class="action-btn" 
                style="background: linear-gradient(135deg, #6b7280, #4b5563); color: white;">
            Fermer
        </button>
    `;
}

function initializeRealModalInteractions(editMode) {
    // Gestion des checkboxes avec vraies données
    $('.element-checkbox').on('change', updateRealSelectedElements);
    
    // Animation des cartes avec vraies données
    $('.element-card').each(function(index) {
        setTimeout(() => {
            $(this).css('opacity', '0').animate({opacity: 1}, 200);
        }, index * 50);
    });
}

// === FONCTIONS UTILITAIRES RÉELLES ===

function formatRealAmount(amount) {
    const numAmount = parseFloat(amount) || 0;
    return new Intl.NumberFormat('fr-FR').format(numAmount);
}

function generateRealInfoRow(label, value, valueClass = '') {
    const safeValue = value || 'Non spécifié';
    return `
        <div class="flex justify-between items-center py-1">
            <span class="font-medium text-gray-600">${label}:</span>
            <span class="${valueClass}">${safeValue}</span>
        </div>
    `;
}

function generateRealStatusBadge(status) {
    const labels = {
        'en_attente': 'En attente',
        'valide': 'Validé Finance',
        'valide_effectif': 'Terminé',
        'partiellement_valide': 'Partiel',
        'rejete': 'Rejeté',
        'rejet_effectif': 'Rejeté DG'
    };
    
    const safeStatus = status || 'en_attente';
    const safeLabel = labels[safeStatus] || safeStatus;
    
    return `<span class="status-badge status-${safeStatus}">${safeLabel}</span>`;
}

function generateRealFinancialCard(title, amount, color) {
    const safeAmount = parseFloat(amount) || 0;
    return `
        <div class="text-center p-4 bg-white rounded-xl shadow-sm">
            <div class="text-3xl font-bold text-${color} mb-2">${formatRealAmount(safeAmount)}</div>
            <div class="text-sm text-gray-600">${title}</div>
        </div>
    `;
}

function updateRealSelectedElements() {
    selectedElements = $('.element-checkbox:checked').map(function() {
        return $(this).val();
    }).get();
    
    const hasSelection = selectedElements.length > 0;
    $('#validate-selected-btn, #reject-selected-btn').prop('disabled', !hasSelection);
    
    if (hasSelection) {
        $('#validate-selected-btn').text(`Valider (${selectedElements.length})`);
        $('#reject-selected-btn').text(`Rejeter (${selectedElements.length})`);
    } else {
        $('#validate-selected-btn').text('Valider sélectionnés');
        $('#reject-selected-btn').text('Rejeter sélectionnés');
    }
}

function selectAllRealElements() {
    $('.element-checkbox').prop('checked', true);
    updateRealSelectedElements();
}

function unselectAllRealElements() {
    $('.element-checkbox').prop('checked', false);
    updateRealSelectedElements();
}

// === FONCTIONS D'ÉDITION AVEC VRAIES DONNÉES ===

async function editRealElement(elementId) {
    try {
        // Récupérer les détails RÉELS de l'élément
        const element = await getRealElementDetails(elementId);
        
        const result = await Swal.fire({
            title: 'Modifier l\'élément',
            html: generateRealEditElementForm(element),
            showCancelButton: true,
            confirmButtonText: 'Enregistrer',
            cancelButtonText: 'Annuler',
            confirmButtonColor: '#f59e0b',
            customClass: {
                popup: 'modern-card'
            },
            preConfirm: () => {
                return validateRealEditForm();
            }
        });
        
        if (result.isConfirmed) {
            await processRealElementEdit(elementId, result.value);
        }
        
    } catch (error) {
        notificationManager.show(
            'Erreur lors de l\'édition',
            'error',
            { subtitle: error.message }
        );
    }
}

async function getRealElementDetails(elementId) {
    // Récupérer depuis la BD ou le cache
    const currentData = realDataCache.get(`real_appel_${currentAppelCode}_valide`);
    if (currentData && currentData.elements) {
        const element = currentData.elements.find(e => e.id == elementId);
        if (element) {
            return element;
        }
    }
    
    // Si pas dans le cache, faire un appel API
    const response = await fetch(`api_get_element.php?id=${elementId}`);
    const data = await response.json();
    
    if (!data.success) {
        throw new Error(data.message);
    }
    
    return data.element;
}

function generateRealEditElementForm(element) {
    const quantiteActuelle = parseFloat(element.quantite) || 0;
    const prixActuel = parseFloat(element.prix_unitaire) || 0;
    const montantActuel = parseFloat(element.montant_total) || 0;
    
    return `
        <div class="text-left space-y-4">
            <div class="p-4 bg-blue-50 rounded-lg border border-blue-200 mb-4">
                <p class="text-sm text-blue-800 flex items-center">
                    <span class="material-icons text-sm mr-2">info</span>
                    Modification de l'élément réel ID: ${element.id}
                </p>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Quantité</label>
                    <input type="number" id="edit-quantity" 
                           class="w-full p-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 transition-colors" 
                           value="${quantiteActuelle}" step="0.01" min="0" required>
                    <p class="text-xs text-gray-500 mt-1">Unité: ${element.unite || 'non spécifiée'}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Prix unitaire (FCFA)</label>
                    <input type="number" id="edit-price" 
                           class="w-full p-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 transition-colors" 
                           value="${prixActuel}" step="0.01" min="0" required>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Montant total calculé</label>
                <div id="calculated-total" class="p-3 bg-gray-100 rounded-lg font-bold text-lg text-gray-900">
                    ${formatRealAmount(montantActuel)} FCFA
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Motif de la modification *</label>
                <textarea id="edit-reason" rows="3" required
                          class="w-full p-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 transition-colors" 
                          placeholder="Expliquez pourquoi vous modifiez ces valeurs..."></textarea>
            </div>
            
            ${element.nb_modifications > 0 ? `
                <div class="p-3 bg-orange-50 rounded-lg border border-orange-200">
                    <p class="text-sm text-orange-800">
                        <span class="material-icons text-sm mr-1">history</span>
                        Cet élément a déjà été modifié ${element.nb_modifications} fois.
                    </p>
                </div>
            ` : ''}
        </div>
    `;
}

function validateRealEditForm() {
    const quantity = parseFloat(document.getElementById('edit-quantity').value);
    const price = parseFloat(document.getElementById('edit-price').value);
    const reason = document.getElementById('edit-reason').value.trim();
    
    if (!quantity || quantity <= 0) {
        Swal.showValidationMessage('La quantité doit être supérieure à 0');
        return false;
    }
    
    if (!price || price <= 0) {
        Swal.showValidationMessage('Le prix unitaire doit être supérieur à 0');
        return false;
    }
    
    if (!reason || reason.length < 10) {
        Swal.showValidationMessage('Le motif doit contenir au moins 10 caractères');
        return false;
    }
    
    return { quantity, price, reason, total: quantity * price };
}

async function processRealElementEdit(elementId, data) {
    try {
        showRealLoader('Enregistrement dans la base de données...');
        
        const formData = new FormData();
        formData.append('action', 'edit_element');
        formData.append('element_id', elementId);
        formData.append('nouvelle_quantite', data.quantity);
        formData.append('nouveau_prix', data.price);
        formData.append('motif_modification', data.reason);
        
        const response = await fetch('api_edit_elements.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Invalider le cache pour forcer le rechargement des vraies données
            realDataCache.clear();
            
            notificationManager.show(
                'Modification enregistrée dans la base de données',
                'success',
                { subtitle: 'Nouvelles données chargées automatiquement' }
            );
            
            // Recharger les vraies données
            setTimeout(() => {
                loadRealAppelDetails(currentAppelCode, 'valide');
            }, 1000);
            
        } else {
            throw new Error(result.message);
        }
        
    } catch (error) {
        notificationManager.show(
            'Erreur lors de la modification',
            'error',
            { subtitle: error.message }
        );
    } finally {
        hideRealLoader();
    }
}

async function showRealModificationHistory(elementId) {
    try {
        const response = await fetch('api_edit_elements.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=get_modifications_history&element_id=${elementId}`
        });
        
        const data = await response.json();
        
        if (data.success) {
            displayRealModificationHistory(data.modifications);
        } else {
            throw new Error(data.message);
        }
        
    } catch (error) {
        notificationManager.show(
            'Erreur lors du chargement de l\'historique',
            'error',
            { subtitle: error.message }
        );
    }
}

function displayRealModificationHistory(modifications) {
    const html = `
        <div class="space-y-4">
            <p class="text-gray-600">Historique complet des modifications (base de données) :</p>
            
            ${modifications.length === 0 ? `
                <div class="text-center py-8 text-gray-500">
                    <span class="material-icons text-4xl mb-2 opacity-50">history</span>
                    <p>Aucune modification enregistrée dans la base de données</p>
                </div>
            ` : modifications.map(modif => `
                <div class="border-l-4 border-blue-500 pl-4 py-2">
                    <div class="flex justify-between items-start mb-2">
                        <div class="font-semibold text-gray-900">
                            ${modif.modificateur_nom || 'Utilisateur inconnu'} (${modif.type_modificateur})
                        </div>
                        <div class="text-sm text-gray-500">
                            ${modif.date_modification_formatted}
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-3 gap-4 text-sm">
                        <div>
                            <span class="font-medium">Quantité:</span><br>
                            <span class="text-red-600">${modif.ancienne_quantite}</span> → 
                            <span class="text-green-600">${modif.nouveau_quantite}</span>
                        </div>
                        <div>
                            <span class="font-medium">Prix unitaire:</span><br>
                            <span class="text-red-600">${formatRealAmount(modif.ancien_prix)}</span> → 
                            <span class="text-green-600">${formatRealAmount(modif.nouveau_prix)}</span>
                        </div>
                        <div>
                            <span class="font-medium">Montant total:</span><br>
                            <span class="text-red-600">${formatRealAmount(modif.ancien_montant)}</span> → 
                            <span class="text-green-600">${formatRealAmount(modif.nouveau_montant)}</span>
                        </div>
                    </div>
                    
                    <div class="mt-2 p-2 bg-gray-100 rounded text-sm">
                        <span class="font-medium">Motif:</span> ${modif.motif_modification}
                    </div>
                </div>
            `).join('')}
        </div>
    `;
    
    Swal.fire({
        title: 'Historique des modifications',
        html: html,
        width: 800,
        confirmButtonText: 'Fermer',
        customClass: {
            popup: 'modern-card'
        }
    });
}

// === FONCTIONS DE VALIDATION AVEC VRAIES DONNÉES ===

async function validateEffectiveElements() {
    if (selectedElements.length === 0) {
        notificationManager.show('Veuillez sélectionner au moins un élément', 'warning');
        return;
    }
    
    const result = await Swal.fire({
        title: 'Validation effective',
        text: `Valider effectivement ${selectedElements.length} élément(s) dans la base de données ?`,
        icon: 'question',
        input: 'textarea',
        inputPlaceholder: 'Commentaire (optionnel)',
        showCancelButton: true,
        confirmButtonText: 'Valider effectivement',
        cancelButtonText: 'Annuler',
        confirmButtonColor: '#059669',
        customClass: {
            popup: 'modern-card'
        }
    });
    
    if (result.isConfirmed) {
        await processRealValidation('validate_effective_elements', selectedElements, result.value);
    }
}

async function validateEffectiveAll(appelId) {
    const result = await Swal.fire({
        title: 'Validation effective complète',
        text: 'Valider effectivement TOUS les éléments validés par Finance dans la base de données ?',
        icon: 'question',
        input: 'textarea',
        inputPlaceholder: 'Commentaire (optionnel)',
        showCancelButton: true,
        confirmButtonText: 'Valider tout',
        cancelButtonText: 'Annuler',
        confirmButtonColor: '#059669',
        customClass: {
            popup: 'modern-card'
        }
    });
    
    if (result.isConfirmed) {
        await processRealValidation('validate_effective_all', [], result.value, appelId);
    }
}

async function processRealValidation(action, elementIds, commentaire = '', appelId = null, motifRejet = '') {
    try {
        showRealLoader('Mise à jour de la base de données...');
        
        const formData = new FormData();
        formData.append('action', action);
        formData.append('element_ids', JSON.stringify(elementIds));
        formData.append('commentaire', commentaire);
        if (appelId) formData.append('appel_id', appelId);
        if (motifRejet) formData.append('motif_rejet', motifRejet);
        
        const response = await fetch('api_validate_effective.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Invalider le cache pour les nouvelles données
            realDataCache.clear();
            
            notificationManager.show(
                'Validation enregistrée dans la base de données',
                'success',
                { subtitle: result.message }
            );
            
            // Fermer le modal et recharger
            closeModal();
            setTimeout(() => {
                location.reload(); // Recharger pour avoir les nouvelles données de la BD
            }, 1000);
            
        } else {
            throw new Error(result.message);
        }
        
    } catch (error) {
        notificationManager.show(
            'Erreur lors de la validation',
            'error',
            { subtitle: error.message }
        );
    } finally {
        hideRealLoader();
    }
}

// === FONCTIONS UTILITAIRES ===

function showRealLoader(message = 'Chargement des données réelles...') {
    $('#modal-body').html(`
        <div class="flex justify-center items-center py-12">
            <div class="text-center">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                <p class="text-gray-600 font-medium">${message}</p>
                <p class="text-xs text-gray-500 mt-2">Données provenant de la base de données</p>
            </div>
        </div>
    `);
}

function hideRealLoader() {
    // Le loader sera remplacé par le contenu réel
}

function showModal() {
    $('#appel-modal').removeClass('hidden');
}

function closeModal() {
    $('#appel-modal').addClass('hidden');
    selectedElements = [];
    currentAppelCode = null;
}

function setupModalHandlers() {
    $('.close, .modal').on('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });

    $('.modal-content').on('click', function(e) {
        e.stopPropagation();
    });
}

function setupRealTimeUpdates() {
    // Vérification périodique des mises à jour dans la BD
    setInterval(() => {
        checkRealTimeUpdates();
    }, 30000); // Toutes les 30 secondes
}

async function checkRealTimeUpdates() {
    try {
        const response = await fetch('api_urgent_check.php?action=get_real_time_updates');
        const data = await response.json();
        
        if (data.success && data.updates) {
            if (data.updates.nouvelles_notifications > 0) {
                console.log('Nouvelles notifications détectées:', data.updates.nouvelles_notifications);
            }
        }
    } catch (error) {
        console.log('Erreur vérification temps réel:', error);
    }
}

function exportData(format) {
    const currentFilter = window.currentFilter || 'elements_valides';
    
    notificationManager.show(
        `Export ${format.toUpperCase()} des données réelles en cours...`,
        'info'
    );
    
    setTimeout(() => {
        window.open(`export_appels.php?format=${format}&filter=${currentFilter}&source=database`, '_blank');
    }, 1000);
}

// Export pour utilisation globale
window.RealDataInterface = {
    viewAppel,
    editAppel,
    exportData,
    notificationManager,
    realDataCache
};

console.log('Interface avec données réelles initialisée');