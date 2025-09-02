// Variables globales pour l'interface DG
let currentAppelCode = null;
let selectedElements = [];

$(document).ready(function() {
    // Initialiser DataTable
    $('#appels-table').DataTable({
        responsive: true,
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json'
        },
        order: [[1, 'desc']], // Trier par date décroissante
        pageLength: 25,
        columnDefs: [
            { 
                targets: [0, -1], // Première et dernière colonne (Code et Actions)
                orderable: false 
            }
        ]
    });

    // Gestion des modales
    $('.close, .modal').on('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });

    // Empêcher la fermeture du modal en cliquant sur le contenu
    $('.modal-content').on('click', function(e) {
        e.stopPropagation();
    });
});

// Fonction pour voir les détails d'un appel
function viewAppel(codeAppel) {
    currentAppelCode = codeAppel;
    loadAppelDetails(codeAppel, 'all');
}

// Fonction pour voir les éléments validés par le service finance
function viewValidatedElements(codeAppel) {
    currentAppelCode = codeAppel;
    loadAppelDetails(codeAppel, 'valide');
}

// Fonction pour voir les éléments rejetés effectivement
function viewEffectivelyRejected(codeAppel) {
    currentAppelCode = codeAppel;
    loadAppelDetails(codeAppel, 'rejet_effectif');
}

// Charger les détails d'un appel
function loadAppelDetails(codeAppel, filter = 'all') {
    $('#modal-body').html(`
        <div class="flex justify-center items-center py-8">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
            <span class="ml-2">Chargement...</span>
        </div>
    `);

    $.ajax({
        url: 'api_appels_fonds.php',
        method: 'GET',
        data: { code: codeAppel, filter: filter },
        success: function(response) {
            if (response.success) {
                displayAppelDetails(response, filter);
                $('#appel-modal').show();
            } else {
                Swal.fire('Erreur', response.message, 'error');
            }
        },
        error: function() {
            Swal.fire('Erreur', 'Erreur de communication avec le serveur', 'error');
        }
    });
}

// Afficher les détails de l'appel
function displayAppelDetails(data, filter) {
    const appel = data.appel;
    const elements = data.elements;
    const totaux = data.totaux;
    
    let modalTitle = `Appel de Fonds ${appel.code_appel}`;
    
    // Déterminer le titre selon le filtre
    switch (filter) {
        case 'valide':
            modalTitle += ' - Éléments validés par Finance';
            break;
        case 'valide_effectif':
            modalTitle += ' - Éléments validés effectivement';
            break;
        case 'rejet_effectif':
            modalTitle += ' - Éléments rejetés effectivement';
            break;
        default:
            modalTitle += ' - Vue d\'ensemble';
    }
    
    $('.modal-header h3').text(modalTitle);

    let html = `
        <!-- Informations générales -->
        <div class="bg-gray-50 p-4 rounded-lg mb-6">
            <h4 class="font-semibold text-gray-800 mb-3">📋 Informations générales</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><strong>Demandeur:</strong> ${appel.demandeur_nom}</div>
                <div><strong>Email:</strong> ${appel.demandeur_email}</div>
                <div><strong>Entité:</strong> ${appel.entite || 'Non spécifié'}</div>
                <div><strong>Département:</strong> ${appel.departement || 'Non spécifié'}</div>
                <div><strong>Date création:</strong> ${appel.date_creation_formatted}</div>
                <div><strong>Statut:</strong> <span class="status-badge status-${appel.statut}">${getStatusLabel(appel.statut)}</span></div>
            </div>
            <div class="mt-3">
                <strong>Désignation:</strong> ${appel.designation}
            </div>
            ${appel.justification ? `<div class="mt-2"><strong>Justification:</strong> ${appel.justification}</div>` : ''}
        </div>

        <!-- Résumé financier -->
        <div class="bg-blue-50 p-4 rounded-lg mb-6">
            <h4 class="font-semibold text-gray-800 mb-3">💰 Résumé financier</h4>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                <div class="text-center">
                    <div class="text-2xl font-bold text-gray-800">${formatAmount(totaux.montant_total)} FCFA</div>
                    <div class="text-gray-600">Montant total</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-600">${formatAmount(totaux.montant_valide_effectif)} FCFA</div>
                    <div class="text-gray-600">Validé effectivement</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-red-600">${formatAmount(totaux.montant_rejete_effectif)} FCFA</div>
                    <div class="text-gray-600">Rejeté effectivement</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-600">${formatAmount(totaux.montant_valide)} FCFA</div>
                    <div class="text-gray-600">En attente DG</div>
                </div>
            </div>
            
            <!-- Barre de progression -->
            <div class="mt-4">
                <div class="flex justify-between text-sm text-gray-600 mb-1">
                    <span>Progression effective: ${Math.round(totaux.progression_effective)}%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-3">
                    <div class="bg-gradient-to-r from-green-400 to-green-600 h-3 rounded-full transition-all duration-300" 
                         style="width: ${totaux.progression_effective}%"></div>
                </div>
            </div>
        </div>
    `;

    // Filtres pour les éléments
    if (filter === 'all') {
        html += `
            <div class="mb-4">
                <div class="flex space-x-2 border-b">
                    <button onclick="filterElements('all')" class="px-4 py-2 border-b-2 border-blue-500 text-blue-600 font-medium">
                        Tous (${elements.length})
                    </button>
                    <button onclick="filterElements('valide')" class="px-4 py-2 text-gray-600 hover:text-blue-600">
                        À traiter (${elements.filter(e => e.statut === 'valide').length})
                    </button>
                    <button onclick="filterElements('valide_effectif')" class="px-4 py-2 text-gray-600 hover:text-green-600">
                        Validés (${elements.filter(e => e.statut === 'valide_effectif').length})
                    </button>
                    <button onclick="filterElements('rejet_effectif')" class="px-4 py-2 text-gray-600 hover:text-red-600">
                        Rejetés (${elements.filter(e => e.statut === 'rejet_effectif').length})
                    </button>
                </div>
            </div>
        `;
    }

    // Liste des éléments
    html += '<div class="space-y-3" id="elements-container">';
    
    if (elements.length === 0) {
        html += '<div class="text-center py-8 text-gray-500">Aucun élément trouvé pour ce filtre.</div>';
    } else {
        elements.forEach(function(element, index) {
            const isValidatedByFinance = element.statut === 'valide';
            const isValidatedEffectively = element.statut === 'valide_effectif';
            const isRejectedEffectively = element.statut === 'rejet_effectif';
            
            let cardClass = 'element-card';
            if (isValidatedEffectively) cardClass += ' validated-effective';
            else if (isRejectedEffectively) cardClass += ' rejected-effective';
            
            html += `
                <div class="${cardClass}" data-element-id="${element.id}" data-status="${element.statut}">
                    <div class="element-header">
                        <div class="flex items-center space-x-3">
                            ${isValidatedByFinance ? `<input type="checkbox" class="element-checkbox" value="${element.id}">` : ''}
                            <div>
                                <h5 class="font-medium">${element.designation}</h5>
                                <div class="text-sm text-gray-600">
                                    ${element.quantite} ${element.unite || ''} × ${formatAmount(element.prix_unitaire)} FCFA
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-medium text-lg">${formatAmount(element.montant_total)} FCFA</div>
                            <span class="status-badge status-${element.statut}">${element.statut_libelle}</span>
                        </div>
                    </div>
                    
                    ${element.commentaire ? `<div class="mt-2 text-sm text-gray-600 bg-gray-100 p-2 rounded"><strong>Commentaire:</strong> ${element.commentaire}</div>` : ''}
                    
                    ${element.commentaire_validation_effective ? `<div class="mt-2 text-sm text-gray-600 bg-yellow-100 p-2 rounded"><strong>Commentaire DG:</strong> ${element.commentaire_validation_effective}</div>` : ''}
                    
                    ${element.date_validation_formatted ? `<div class="mt-2 text-xs text-gray-500">Validé par ${element.validateur_nom} le ${element.date_validation_formatted}</div>` : ''}
                    
                    ${element.date_validation_effective_formatted ? `<div class="mt-1 text-xs text-gray-500">Traité par DG le ${element.date_validation_effective_formatted}</div>` : ''}
                </div>
            `;
        });
    }
    
    html += '</div>';

    $('#modal-body').html(html);

    // Gérer les boutons du footer selon le filtre et les éléments
    updateModalFooter(filter, elements, appel);

    // Gérer la sélection des éléments
    $('.element-checkbox').on('change', updateSelectedElements);
}

// Mettre à jour les boutons du footer du modal
function updateModalFooter(filter, elements, appel) {
    let footerHtml = '<button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">Fermer</button>';
    
    const validatedElements = elements.filter(e => e.statut === 'valide');
    
    if (filter === 'valide' && validatedElements.length > 0) {
        footerHtml = `
            <div class="flex justify-between items-center w-full">
                <div class="flex space-x-2">
                    <button type="button" onclick="selectAllElements()" class="px-4 py-2 bg-blue-100 text-blue-800 rounded-lg hover:bg-blue-200">
                        Tout sélectionner
                    </button>
                    <button type="button" onclick="unselectAllElements()" class="px-4 py-2 bg-gray-100 text-gray-800 rounded-lg hover:bg-gray-200">
                        Tout désélectionner
                    </button>
                </div>
                <div class="flex space-x-2">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300">
                        Fermer
                    </button>
                    <button type="button" onclick="showRejectEffectiveModal()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700" disabled id="reject-btn">
                        Rejeter effectivement
                    </button>
                    <button type="button" onclick="validateEffectiveElements()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700" disabled id="validate-btn">
                        Valider effectivement
                    </button>
                    <button type="button" onclick="validateEffectiveAll('${appel.id}')" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Valider tout
                    </button>
                </div>
            </div>
        `;
    }
    
    $('#modal-footer').html(footerHtml);
}

// Gestion de la sélection des éléments
function updateSelectedElements() {
    selectedElements = [];
    $('.element-checkbox:checked').each(function() {
        selectedElements.push($(this).val());
    });
    
    // Activer/désactiver les boutons selon la sélection
    const hasSelection = selectedElements.length > 0;
    $('#validate-btn, #reject-btn').prop('disabled', !hasSelection);
    
    // Mettre à jour le texte des boutons avec le nombre d'éléments sélectionnés
    if (hasSelection) {
        $('#validate-btn').text(`Valider effectivement (${selectedElements.length})`);
        $('#reject-btn').text(`Rejeter effectivement (${selectedElements.length})`);
    } else {
        $('#validate-btn').text('Valider effectivement');
        $('#reject-btn').text('Rejeter effectivement');
    }
}

function selectAllElements() {
    $('.element-checkbox').prop('checked', true);
    updateSelectedElements();
}

function unselectAllElements() {
    $('.element-checkbox').prop('checked', false);
    updateSelectedElements();
}

// Filtrer les éléments dans le modal
function filterElements(status) {
    // Mettre à jour l'onglet actif
    $('.modal-body button').removeClass('border-b-2 border-blue-500 text-blue-600 font-medium').addClass('text-gray-600');
    $(`button[onclick="filterElements('${status}')"]`).removeClass('text-gray-600').addClass('border-b-2 border-blue-500 text-blue-600 font-medium');
    
    // Afficher/masquer les éléments
    if (status === 'all') {
        $('.element-card').show();
    } else {
        $('.element-card').hide();
        $(`.element-card[data-status="${status}"]`).show();
    }
}

// Validation effective des éléments sélectionnés
function validateEffectiveElements() {
    if (selectedElements.length === 0) {
        Swal.fire('Attention', 'Veuillez sélectionner au moins un élément', 'warning');
        return;
    }
    
    Swal.fire({
        title: 'Validation effective',
        text: `Voulez-vous valider effectivement ${selectedElements.length} élément(s) ?`,
        icon: 'question',
        input: 'textarea',
        inputPlaceholder: 'Commentaire (optionnel)',
        showCancelButton: true,
        confirmButtonText: 'Valider effectivement',
        cancelButtonText: 'Annuler',
        confirmButtonColor: '#059669'
    }).then((result) => {
        if (result.isConfirmed) {
            processValidation('validate_effective_elements', selectedElements, result.value);
        }
    });
}

// Validation effective de tous les éléments validés
function validateEffectiveAll(appelId) {
    Swal.fire({
        title: 'Validation effective complète',
        text: 'Voulez-vous valider effectivement TOUS les éléments validés par le service finance ?',
        icon: 'question',
        input: 'textarea',
        inputPlaceholder: 'Commentaire (optionnel)',
        showCancelButton: true,
        confirmButtonText: 'Valider tout',
        cancelButtonText: 'Annuler',
        confirmButtonColor: '#059669'
    }).then((result) => {
        if (result.isConfirmed) {
            processValidation('validate_effective_all', [], result.value, appelId);
        }
    });
}

// Afficher le modal de rejet effectif
function showRejectEffectiveModal() {
    if (selectedElements.length === 0) {
        Swal.fire('Attention', 'Veuillez sélectionner au moins un élément', 'warning');
        return;
    }
    
    Swal.fire({
        title: 'Rejet effectif',
        html: `
            <div class="text-left">
                <p class="mb-4">Vous allez rejeter effectivement ${selectedElements.length} élément(s).</p>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Motif du rejet *</label>
                    <select id="reject-reason" class="w-full p-2 border rounded-lg" required>
                        <option value="">Sélectionnez un motif</option>
                        <option value="Budget insuffisant">Budget insuffisant</option>
                        <option value="Non conforme aux priorités">Non conforme aux priorités</option>
                        <option value="Justification insuffisante">Justification insuffisante</option>
                        <option value="Montant excessif">Montant excessif</option>
                        <option value="Autre">Autre</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Commentaire complémentaire</label>
                    <textarea id="reject-comment" rows="3" class="w-full p-2 border rounded-lg" placeholder="Commentaire optionnel..."></textarea>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Rejeter effectivement',
        cancelButtonText: 'Annuler',
        confirmButtonColor: '#dc2626',
        preConfirm: () => {
            const motif = document.getElementById('reject-reason').value;
            const commentaire = document.getElementById('reject-comment').value;
            
            if (!motif) {
                Swal.showValidationMessage('Veuillez sélectionner un motif de rejet');
                return false;
            }
            
            return { motif, commentaire };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            processValidation('reject_effective_elements', selectedElements, result.value.commentaire, null, result.value.motif);
        }
    });
}

// Traiter la validation/rejet
function processValidation(action, elementIds, commentaire = '', appelId = null, motifRejet = '') {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('element_ids', JSON.stringify(elementIds));
    formData.append('commentaire', commentaire);
    if (appelId) formData.append('appel_id', appelId);
    if (motifRejet) formData.append('motif_rejet', motifRejet);
    
    // Afficher un loader
    Swal.fire({
        title: 'Traitement en cours...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: 'api_validate_effective.php',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    title: 'Succès !',
                    text: response.message,
                    icon: 'success',
                    confirmButtonColor: '#059669'
                }).then(() => {
                    // Recharger les détails et la page
                    loadAppelDetails(currentAppelCode, 'valide');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                });
            } else {
                Swal.fire('Erreur', response.message, 'error');
            }
        },
        error: function(xhr) {
            console.error('Erreur AJAX:', xhr);
            let errorMessage = 'Erreur de communication avec le serveur';
            
            try {
                const response = JSON.parse(xhr.responseText);
                errorMessage = response.message || errorMessage;
            } catch (e) {
                // Garder le message par défaut
            }
            
            Swal.fire('Erreur', errorMessage, 'error');
        }
    });
}

// Fermer le modal
function closeModal() {
    $('#appel-modal').hide();
    selectedElements = [];
    currentAppelCode = null;
}

// Fonctions utilitaires
function formatAmount(amount) {
    return new Intl.NumberFormat('fr-FR').format(parseFloat(amount) || 0);
}

function getStatusLabel(status) {
    const labels = {
        'en_attente': 'En attente',
        'valide': 'Validé (Finance)',
        'valide_effectif': 'Validé effectivement',
        'partiellement_valide': 'Partiellement validé',
        'rejete': 'Rejeté',
        'rejet_effectif': 'Rejeté effectivement'
    };
    return labels[status] || status;
}

// Export des données
function exportData(format) {
    const currentFilter = window.currentFilter || 'elements_valides';
    window.open(`export_appels.php?format=${format}&filter=${currentFilter}`, '_blank');
}