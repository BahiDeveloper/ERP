// Désenregistrer tous les gestionnaires d'événements précédents
$(document).off('click', '.edit-supplier, .delete-supplier, .edit-category, .delete-category');
$(document).ready(function () {
    // Nettoyer d'abord le DOM avant d'initialiser DataTables
    $('#suppliers-table').find('tbody').html(function () {
        // Éliminer les doublons basés sur l'attribut data-fournisseur-id
        const uniqueRows = {};
        $(this).find('tr').each(function () {
            const id = $(this).data('fournisseur-id');
            if (id) {
                if (!uniqueRows[id]) {
                    uniqueRows[id] = $(this)[0].outerHTML;
                }
            }
        });

        // Reconstruire le contenu avec seulement des lignes uniques
        return Object.values(uniqueRows).join('');
    });

    // Détruire l'instance existante si elle existe
    if ($.fn.DataTable.isDataTable('#suppliers-table')) {
        $('#suppliers-table').DataTable().destroy();
    }

    // Initialiser DataTables avec les options minimales nécessaires
    const suppliersTable = $('#suppliers-table').DataTable({
        responsive: true,
        language: {
            url: "https://cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json"
        },
        order: [
            [0, 'asc']
        ],
        pageLength: 15,
        retrieve: true, // Utiliser l'instance existante si elle existe
        destroy: true, // Détruire l'instance existante avant d'en créer une nouvelle
        stateSave: false // Ne pas sauvegarder l'état pour éviter les problèmes de cache
    });

    // Même chose pour la table des statistiques
    $('#stats-table').find('tbody').html(function () {
        const uniqueRows = {};
        $(this).find('tr').each(function () {
            const id = $(this).find('td:first').text();
            if (!uniqueRows[id]) {
                uniqueRows[id] = $(this)[0].outerHTML;
            }
        });
        return Object.values(uniqueRows).join('');
    });

    if ($.fn.DataTable.isDataTable('#stats-table')) {
        $('#stats-table').DataTable().destroy();
    }

    const statsTable = $('#stats-table').DataTable({
        responsive: true,
        language: {
            url: "https://cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json"
        },
        order: [
            [2, 'desc']
        ],
        pageLength: 15,
        retrieve: true,
        destroy: true,
        stateSave: false
    });

    const ordersTable = $('#recent-orders-table').DataTable({
        responsive: true,
        language: {
            url: "https://cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json"
        },
        order: [
            [6, 'desc']
        ],
        pageLength: 10,
        retrieve: true,
        destroy: true,
        stateSave: false
    });

    const creditTable = $('#credit-suppliers-table').DataTable({
        responsive: true,
        language: {
            url: "https://cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json"
        },
        order: [
            [0, 'asc']
        ],
        pageLength: 10,
        retrieve: true,
        destroy: true,
        stateSave: false
    });

    // Recalculer la responsivité lors du redimensionnement de la fenêtre
    $(window).on('resize', function () {
        if ($('#section-orders').is(':visible')) {
            ordersTable.columns.adjust().responsive.recalc();
        }
        if ($('#section-credit').is(':visible')) {
            creditTable.columns.adjust().responsive.recalc();
        }
    });

    // Recherche en temps réel
    $('#supplier-search').on('keyup', function () {
        suppliersTable.search(this.value).draw();
    });

    // Filtre par catégorie
    $('#category-filter').on('change', function () {
        const category = $(this).val();

        if (category === '') {
            // Si aucune catégorie n'est sélectionnée, afficher tous les fournisseurs
            suppliersTable.search('').draw();
        } else {
            // Sinon, filtrer par la catégorie sélectionnée
            suppliersTable.search(category).draw();
        }
    });

    // Navigation par onglets
    $('#tab-list').on('click', function (e) {
        e.preventDefault();
        toggleActiveTab($(this), $('#section-list'));
    });

    $('#tab-stats').on('click', function (e) {
        e.preventDefault();
        toggleActiveTab($(this), $('#section-stats'));
    });

    $('#tab-orders').on('click', function (e) {
        e.preventDefault();
        toggleActiveTab($(this), $('#section-orders'));
    });

    $('#tab-credit').on('click', function (e) {
        e.preventDefault();
        toggleActiveTab($(this), $('#section-credit'));
    });

    function toggleActiveTab(tab, section) {
        // Désactiver tous les onglets et sections
        $('#tab-list, #tab-stats, #tab-orders, #tab-credit')
            .removeClass('text-blue-600 border-b-2 border-blue-500')
            .addClass('text-gray-500');
        $('#section-list, #section-stats, #section-orders, #section-credit').addClass('hidden');

        // Activer l'onglet et la section cliqués
        tab.removeClass('text-gray-500').addClass('text-blue-600 border-b-2 border-blue-500');
        section.removeClass('hidden');

        // Réajuster DataTables lorsque les sections deviennent visibles
        if (section.is('#section-stats')) {
            statsTable.columns.adjust().responsive.recalc();
        }
        if (section.is('#section-orders')) {
            ordersTable.columns.adjust().responsive.recalc();
        }
        if (section.is('#section-credit')) {
            creditTable.columns.adjust().responsive.recalc();
        }
    }

    // Gestion des modales
    // Ouvrir la modale d'ajout de fournisseur
    $('#add-supplier-btn').on('click', function () {
        $('#add-supplier-modal').css('display', 'block');
    });

    // Ouvrir la modale de modification (délégation pour conserver le
    // comportement après le rafraîchissement de DataTables)
    $(document).on('click', '.edit-supplier', function () {
        const id = $(this).data('id');
        loadSupplierData(id);
    });

    // Ouvrir la modale de suppression (utilise également la délégation)
    $(document).on('click', '.delete-supplier', function () {
        const id = $(this).data('id');
        $('#delete-id').val(id);
        $('#delete-supplier-modal').css('display', 'block');
    });

    // Fermer les modales
    $('.close, .cancel-modal').on('click', function () {
        $('.modal').css('display', 'none');
    });

    // Fermer les modales en cliquant en dehors
    $(window).on('click', function (event) {
        if ($(event.target).hasClass('modal')) {
            $('.modal').css('display', 'none');
        }
    });

    // Charger les données du fournisseur pour l'édition
    function loadSupplierData(id) {
        $.ajax({
            url: 'api/get_supplier.php',
            type: 'GET',
            data: {
                id: id
            },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    const supplier = response.supplier;
                    $('#edit-id').val(supplier.id);
                    $('#edit-nom').val(supplier.nom);
                    $('#edit-email').val(supplier.email);
                    $('#edit-telephone').val(supplier.telephone);
                    $('#edit-adresse').val(supplier.adresse);
                    $('#edit-notes').val(supplier.notes);
                    $('#edit-delai_paiement').val(supplier.delai_paiement);

                    // Récupérer les catégories du fournisseur
                    $.ajax({
                        url: 'api/get_fournisseur_categories.php',
                        type: 'GET',
                        data: {
                            fournisseur_id: supplier.id
                        },
                        dataType: 'json',
                        success: function (categoriesResponse) {
                            if (categoriesResponse.success) {
                                // Désélectionner toutes les options
                                $('#edit-categories option').prop('selected', false);

                                // Sélectionner les catégories du fournisseur
                                const categories = categoriesResponse.categories;
                                categories.forEach(function (categorie) {
                                    $('#edit-categories option[value="' + categorie + '"]').prop('selected', true);
                                });
                            }
                        }
                    });

                    $('#edit-supplier-modal').css('display', 'block');
                } else {
                    showNotification("Erreur lors du chargement des données", "error");
                }
            },
            error: function () {
                showNotification("Erreur de communication avec le serveur", "error");
            }
        });
    }

    // Formater un montant en FCFA
    function formatMoney(amount) {
        return new Intl.NumberFormat('fr-FR').format(amount);
    }

    // Formater une date
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('fr-FR');
    }

    // Afficher une notification
    function showNotification(message, type) {
        Swal.fire({
            text: message,
            icon: type === 'error' ? 'error' : 'success',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
        });
    }

    // Si un message de succès est affiché, le cacher après 5 secondes
    setTimeout(function () {
        $('#flash-message').fadeOut('slow');
    }, 5000);

    // Ouvrir directement la modale d'édition si un paramètre "edit" est présent dans l'URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('edit')) {
        const id = urlParams.get('edit');
        if (id) {
            loadSupplierData(id);
        }
    }
});

// Désactiver complètement DataTables lors des opérations d'ajout/modification
$('#add-supplier-form, #edit-supplier-form, #add-category-form, #edit-category-form').on('submit', function () {
    // Supprimer toute trace de DataTables avant la soumission
    if ($.fn.DataTable.isDataTable('#suppliers-table')) {
        $('#suppliers-table').DataTable().destroy();
        $('#suppliers-table').removeClass('dataTable').find('tbody tr').removeClass();
    }
    if ($.fn.DataTable.isDataTable('#categories-table')) {
        $('#categories-table').DataTable().destroy();
        $('#categories-table').removeClass('dataTable').find('tbody tr').removeClass();
    }
    if ($.fn.DataTable.isDataTable('#recent-orders-table')) {
        $('#recent-orders-table').DataTable().destroy();
        $('#recent-orders-table').removeClass('dataTable').find('tbody tr').removeClass();
    }
    if ($.fn.DataTable.isDataTable('#credit-suppliers-table')) {
        $('#credit-suppliers-table').DataTable().destroy();
        $('#credit-suppliers-table').removeClass('dataTable').find('tbody tr').removeClass();
    }
    return true;
});

// Gestion de l'export du rapport global des fournisseurs
$('#export-all-suppliers-report').on('click', function () {
    // Le nombre total de fournisseurs est injecté depuis la page PHP
    const totalSuppliers = window.totalSuppliers || 0;

    // Afficher une confirmation avec options
    Swal.fire({
        title: 'Exporter le rapport global des fournisseurs',
        html: `
            <p>Générer un rapport PDF complet de tous les fournisseurs ?</p>
            <div style="margin-top: 15px; padding: 10px; background-color: #f8f9fa; border-radius: 5px;">
                <strong>Contenu du rapport :</strong><br>
                • ${totalSuppliers} fournisseurs<br>
                • Statistiques générales<br>
                • Analyse comparative<br>
                • Top fournisseurs par performance<br>
                • Répartition par catégories<br>
                • Recommandations stratégiques
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Oui, générer le rapport',
        cancelButtonText: 'Annuler',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            // Construire l'URL du rapport avec paramètres
            const reportUrl = '../User-Achat/statistics/generate_report.php?' +
                'type=all_suppliers&' +
                'period=all&' +
                'include_stats=1&' +
                'include_performance=1&' +
                'include_categories=1&' +
                'include_recommendations=1';

            // Ouvrir le PDF dans un nouvel onglet
            window.open(reportUrl, '_blank');
        }
    });
});

// ============SECTION CREDIT FOURNISSEUR=========================
// Script pour initialiser le graphique de répartition des paiements
document.addEventListener('DOMContentLoaded', function () {
    const creditChartCanvas = document.getElementById('creditPaymentChart');
    if (creditChartCanvas) {
        const ctx = creditChartCanvas.getContext('2d');

        // Données injectées depuis la page PHP
        const payedCount = window.payedCount || 0;
        const partialCount = window.partialCount || 0;
        const unpaidCount = window.unpaidCount || 0;

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Payés', 'Partiels', 'Impayés'],
                datasets: [{
                    data: [payedCount, partialCount, unpaidCount],
                    backgroundColor: [
                        '#10B981', // Vert doux
                        '#F59E0B', // Orange doux  
                        '#EF4444' // Rouge doux
                    ],
                    borderWidth: 4,
                    borderColor: '#ffffff',
                    hoverOffset: 12
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false // Légende externe déjà présente
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: 'white',
                        bodyColor: 'white',
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 1,
                        cornerRadius: 8,
                        displayColors: true,
                        callbacks: {
                            label: function (context) {
                                const total = payedCount + partialCount + unpaidCount;
                                const percentage = total > 0 ? Math.round((context.parsed / total) * 100) : 0;
                                return `${context.label}: ${context.parsed} bons (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '65%',
                animation: {
                    animateRotate: true,
                    duration: 1200,
                    easing: 'easeInOutCubic'
                }
            }
        });
    }

    // Animation des barres de progression au chargement
    setTimeout(() => {
        document.querySelectorAll('.progress-bar').forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => {
                bar.style.width = width;
            }, 100);
        });
    }, 500);
});
