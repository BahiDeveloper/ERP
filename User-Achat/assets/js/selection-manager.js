/**
 * Gestionnaire de sélections amélioré pour DataTables
 * Permet de maintenir les sélections entre les pages, les recherches et les filtres
 * 
 * @author DYM MANUFACTURE
 * @version 2.0.0
 * @date 2025-01-13
 */
class SelectionManager {
    constructor() {
        // Stockage des sélections par ID de matériau
        this.selections = new Map();
        
        // Référence au DataTable
        this.dataTable = null;
        
        // Sélecteur pour les checkboxes individuelles
        this.checkboxSelector = '.material-checkbox';
        
        // Sélecteur pour le checkbox "tout sélectionner"
        this.selectAllSelector = null;
        
        // Callback pour mise à jour de l'interface
        this.onSelectionChange = null;
        
        // État du processus de sélection
        this.isSelectingAll = false;
    }

    /**
     * Initialise le gestionnaire de sélections
     * @param {Object} options - Options de configuration
     */
    initialize(options = {}) {
        this.dataTable = options.dataTable;
        this.checkboxSelector = options.checkboxSelector || this.checkboxSelector;
        this.selectAllSelector = options.selectAllSelector;
        this.onSelectionChange = options.onSelectionChange;
        
        this.setupEventListeners();
        console.log('SelectionManager initialisé avec', this.selections.size, 'sélections');
    }

    /**
     * Configure les écouteurs d'événements
     */
    setupEventListeners() {
        if (!this.dataTable) return;

        const self = this;

        // Écouter les événements de redraw du DataTable
        this.dataTable.on('draw.dt', function() {
            console.log('DataTable redessinée - restauration des sélections');
            self.restoreSelections();
            self.updateSelectAllState();
        });

        // Écouter les changements sur le checkbox "tout sélectionner"
        if (this.selectAllSelector) {
            jQuery(document).off('change', this.selectAllSelector);
            jQuery(document).on('change', this.selectAllSelector, function(e) {
                e.stopPropagation();
                console.log('Changement de "Tout sélectionner":', this.checked);
                self.handleSelectAll(this.checked);
            });
        }

        // Écouter les changements sur les checkboxes individuelles
        jQuery(document).off('change', this.checkboxSelector);
        jQuery(document).on('change', this.checkboxSelector, function(e) {
            e.stopPropagation();
            console.log('Changement de checkbox individuelle');
            self.handleIndividualSelection(e.target);
        });
    }

    /**
     * Gère la sélection/désélection de tous les éléments visibles et filtrés
     * @param {boolean} checked - État du checkbox "tout sélectionner"
     */
    handleSelectAll(checked) {
        console.log("=== HandleSelectAll déclenché ===");
        console.log("État demandé:", checked);
        console.log("Sélections actuelles:", this.selections.size);
        
        const self = this;
        let processedCount = 0;
        
        // Empêcher les doubles traitements
        if (this.isSelectingAll) {
            console.log("Sélection déjà en cours, abandon");
            return;
        }
        
        this.isSelectingAll = true;
        
        try {
            // Utiliser rows avec le sélecteur 'all' pour inclure toutes les lignes
            // et 'search' pour respecter les filtres actuels
            const allNodes = this.dataTable.rows({ search: 'applied', page: 'all' }).nodes();
            
            console.log("Nombre total de lignes filtrées:", allNodes.length);
            
            // Traiter toutes les lignes filtrées
            jQuery(allNodes).each(function() {
                const checkbox = jQuery(this).find(self.checkboxSelector)[0];
                
                if (checkbox && !checkbox.disabled) {
                    const materialId = checkbox.dataset.id;
                    
                    if (materialId) {
                        processedCount++;
                        
                        // Mettre à jour l'état de la checkbox
                        checkbox.checked = checked;
                        
                        if (checked) {
                            // Ajouter à la sélection si non présent
                            if (!self.selections.has(materialId)) {
                                self.selections.set(materialId, self.extractMaterialData(checkbox));
                            }
                        } else {
                            // Retirer de la sélection
                            self.selections.delete(materialId);
                        }
                    }
                }
            });
            
            console.log(`Traité ${processedCount} checkboxes`);
            console.log("Nouvelles sélections:", this.selections.size);
            
            // Rafraîchir l'affichage de la page actuelle
            this.restoreSelections();
            
            // Déclencher le callback de changement
            this.triggerSelectionChange();
            
        } finally {
            this.isSelectingAll = false;
        }
    }

    /**
     * Gère la sélection d'un élément individuel
     * @param {HTMLElement} checkbox - Checkbox cliqué
     */
    handleIndividualSelection(checkbox) {
        const materialId = checkbox.dataset.id;
        
        console.log("Sélection individuelle:", materialId, "Checked:", checkbox.checked);
        
        if (checkbox.checked) {
            this.selections.set(materialId, this.extractMaterialData(checkbox));
        } else {
            this.selections.delete(materialId);
        }

        this.updateSelectAllState();
        this.triggerSelectionChange();
    }

    /**
     * Extrait les données d'un matériau depuis un checkbox
     * @param {HTMLElement} checkbox - Checkbox contenant les données
     * @returns {Object} Données du matériau
     */
    extractMaterialData(checkbox) {
        return {
            id: checkbox.dataset.id,
            expression: checkbox.dataset.expression,
            designation: checkbox.dataset.designation,
            quantity: checkbox.dataset.quantity,
            unit: checkbox.dataset.unit,
            sourceTable: checkbox.dataset.sourceTable || 'expression_dym'
        };
    }

    /**
     * Restaure les sélections après un redraw du DataTable
     */
    restoreSelections() {
        const self = this;
        
        // Parcourir toutes les lignes de la page actuelle
        this.dataTable.rows({ page: 'current' }).every(function() {
            const row = this.node();
            const checkbox = jQuery(row).find(self.checkboxSelector)[0];
            
            if (checkbox) {
                const materialId = checkbox.dataset.id;
                checkbox.checked = self.selections.has(materialId);
            }
        });
        
        console.log("Sélections restaurées. Total:", this.selections.size);
    }

    /**
     * Met à jour l'état du checkbox "tout sélectionner"
     */
    updateSelectAllState() {
        if (!this.selectAllSelector) return;

        let totalVisible = 0;
        let selectedVisible = 0;
        const self = this;

        // Compter toutes les lignes filtrées (pas seulement la page actuelle)
        const filteredNodes = this.dataTable.rows({ search: 'applied', page: 'all' }).nodes();
        
        jQuery(filteredNodes).each(function() {
            const checkbox = jQuery(this).find(self.checkboxSelector)[0];
            
            if (checkbox && !checkbox.disabled) {
                totalVisible++;
                if (self.selections.has(checkbox.dataset.id)) {
                    selectedVisible++;
                }
            }
        });

        const selectAllCheckbox = jQuery(this.selectAllSelector)[0];
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = totalVisible > 0 && selectedVisible === totalVisible;
            selectAllCheckbox.indeterminate = selectedVisible > 0 && selectedVisible < totalVisible;
            
            // Ajouter un indicateur visuel du nombre d'éléments sélectionnés
            let indicatorId = 'select-all-indicator';
            let indicator = document.getElementById(indicatorId);
            
            if (!indicator) {
                indicator = document.createElement('span');
                indicator.id = indicatorId;
                indicator.className = 'ml-2 text-sm text-gray-600';
                selectAllCheckbox.parentNode.appendChild(indicator);
            }
            
            if (selectedVisible > 0) {
                indicator.textContent = `(${selectedVisible}/${totalVisible})`;
            } else {
                indicator.textContent = `(${totalVisible})`;
            }
        }
        
        console.log(`État "Tout sélectionner" - Visible: ${totalVisible}, Sélectionné: ${selectedVisible}`);
    }

    /**
     * Déclenche le callback de changement de sélection
     */
    triggerSelectionChange() {
        if (this.onSelectionChange) {
            const materials = this.getSelectedMaterials();
            console.log("Déclenchement du callback avec", materials.length, "matériaux");
            this.onSelectionChange(materials);
        }
    }

    /**
     * Récupère tous les matériaux sélectionnés
     * @returns {Array} Liste des matériaux sélectionnés
     */
    getSelectedMaterials() {
        return Array.from(this.selections.values());
    }

    /**
     * Récupère le nombre de matériaux sélectionnés
     * @returns {number} Nombre de sélections
     */
    getSelectionCount() {
        return this.selections.size;
    }

    /**
     * Vide toutes les sélections
     */
    clearSelections() {
        console.log("Effacement de toutes les sélections");
        this.selections.clear();
        this.restoreSelections();
        this.updateSelectAllState();
        this.triggerSelectionChange();
    }

    /**
     * Vérifie si un matériau est sélectionné
     * @param {string} materialId - ID du matériau
     * @returns {boolean} True si sélectionné
     */
    isSelected(materialId) {
        return this.selections.has(materialId);
    }

    /**
     * Débogue l'état actuel des sélections
     */
    debugSelections() {
        console.log("=== État des sélections ===");
        console.log("Nombre de sélections:", this.selections.size);
        console.log("IDs sélectionnés:", Array.from(this.selections.keys()));
        console.log("DataTable initialisé:", !!this.dataTable);
        if (this.dataTable) {
            console.log("Lignes totales:", this.dataTable.rows().count());
            console.log("Lignes filtrées:", this.dataTable.rows({ search: 'applied' }).count());
            console.log("Lignes page actuelle:", this.dataTable.rows({ page: 'current' }).count());
        }
        console.log("========================");
    }
}

// Instance globale du gestionnaire de sélections
window.selectionManager = new SelectionManager();