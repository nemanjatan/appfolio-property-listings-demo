/**
 * AppFolio Property Listings JavaScript
 * Handles AJAX loading, filtering, and property display
 */

(function($) {
    'use strict';
    
    let allProperties = [];
    let filteredProperties = [];
    
    // Initialize when document is ready
    $(document).ready(function() {
        loadProperties();
        initializeFilters();
    });
    
    /**
     * Load properties via AJAX
     */
    function loadProperties() {
        $.ajax({
            url: appfolio_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'get_properties',
                nonce: appfolio_ajax.nonce
            },
            beforeSend: function() {
                $('#properties-loading').show();
                $('#properties-grid').empty();
                $('#no-properties').hide();
            },
            success: function(response) {
                if (response.success && response.data) {
                    allProperties = response.data;
                    filteredProperties = [...allProperties];
                    displayProperties(filteredProperties);
                } else {
                    showNoProperties();
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading properties:', error);
                showNoProperties();
            },
            complete: function() {
                $('#properties-loading').hide();
            }
        });
    }
    
    /**
     * Display properties in the grid
     */
    function displayProperties(properties) {
        const $grid = $('#properties-grid');
        $grid.empty();
        
        if (properties.length === 0) {
            showNoProperties();
            return;
        }
        
        properties.forEach(function(property) {
            const $card = createPropertyCard(property);
            $grid.append($card);
        });
    }
    
    /**
     * Create a property card element
     */
    function createPropertyCard(property) {
        const imageUrl = property.featured_image || (property.images && property.images[0]) || '';
        const price = property.price ? formatPrice(property.price) : 'Price on Request';
        const address = property.address || 'Address not available';
        const title = property.title || 'Property Listing';
        const description = property.content || property.description || '';
        
        const bedrooms = property.bedrooms || '';
        const bathrooms = property.bathrooms || '';
        const squareFeet = property.square_feet || '';
        
        const $card = $(`
            <div class="property-card" data-property-id="${property.id}">
                <div class="property-image">
                    ${imageUrl ? 
                        `<img src="${imageUrl}" alt="${title}" loading="lazy">` : 
                        `<div class="property-image-placeholder">
                            <div class="icon">🏠</div>
                            <div>No Image Available</div>
                        </div>`
                    }
                </div>
                <div class="property-content">
                    <div class="property-price">${price}</div>
                    <div class="property-address">${address}</div>
                    <div class="property-title">${title}</div>
                    
                    ${bedrooms || bathrooms || squareFeet ? `
                        <div class="property-details">
                            ${bedrooms ? `<div class="property-detail">
                                <span class="icon">🛏️</span>
                                <span>${bedrooms} bed${bedrooms > 1 ? 's' : ''}</span>
                            </div>` : ''}
                            ${bathrooms ? `<div class="property-detail">
                                <span class="icon">🚿</span>
                                <span>${bathrooms} bath${bathrooms > 1 ? 's' : ''}</span>
                            </div>` : ''}
                            ${squareFeet ? `<div class="property-detail">
                                <span class="icon">📐</span>
                                <span>${formatSquareFeet(squareFeet)} sq ft</span>
                            </div>` : ''}
                        </div>
                    ` : ''}
                    
                    ${description ? `<div class="property-description">${description}</div>` : ''}
                    
                    <div class="property-actions">
                        ${property.original_url ? 
                            `<a href="${property.original_url}" target="_blank" class="btn btn-primary">View Details</a>` : 
                            `<button class="btn btn-primary" disabled>View Details</button>`
                        }
                        <button class="btn btn-secondary" onclick="contactProperty(${property.id})">Contact</button>
                    </div>
                </div>
            </div>
        `);
        
        return $card;
    }
    
    /**
     * Initialize filter functionality
     */
    function initializeFilters() {
        // Price filter
        $('#price-filter').on('change', function() {
            applyFilters();
        });
        
        // Bedrooms filter
        $('#bedrooms-filter').on('change', function() {
            applyFilters();
        });
        
        // Search filter
        $('#search-filter').on('input', debounce(function() {
            applyFilters();
        }, 300));
    }
    
    /**
     * Apply all active filters
     */
    function applyFilters() {
        const priceFilter = $('#price-filter').val();
        const bedroomsFilter = $('#bedrooms-filter').val();
        const searchFilter = $('#search-filter').val().toLowerCase();
        
        filteredProperties = allProperties.filter(function(property) {
            // Price filter
            if (priceFilter) {
                const price = parseInt(property.price) || 0;
                if (priceFilter === '0-1000' && price >= 1000) return false;
                if (priceFilter === '1000-1500' && (price < 1000 || price >= 1500)) return false;
                if (priceFilter === '1500-2000' && (price < 1500 || price >= 2000)) return false;
                if (priceFilter === '2000+' && price < 2000) return false;
            }
            
            // Bedrooms filter
            if (bedroomsFilter) {
                const bedrooms = parseInt(property.bedrooms) || 0;
                if (bedrooms < parseInt(bedroomsFilter)) return false;
            }
            
            // Search filter
            if (searchFilter) {
                const searchText = (property.title + ' ' + property.address + ' ' + property.content).toLowerCase();
                if (!searchText.includes(searchFilter)) return false;
            }
            
            return true;
        });
        
        displayProperties(filteredProperties);
    }
    
    /**
     * Show no properties message
     */
    function showNoProperties() {
        $('#properties-grid').empty();
        $('#no-properties').show();
    }
    
    /**
     * Format price for display
     */
    function formatPrice(price) {
        const numPrice = parseInt(price);
        if (isNaN(numPrice)) return 'Price on Request';
        
        return '$' + numPrice.toLocaleString() + '/month';
    }
    
    /**
     * Format square feet for display
     */
    function formatSquareFeet(sqft) {
        const numSqft = parseInt(sqft);
        if (isNaN(numSqft)) return sqft;
        
        return numSqft.toLocaleString();
    }
    
    /**
     * Debounce function to limit function calls
     */
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = function() {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    /**
     * Contact property function (placeholder)
     */
    window.contactProperty = function(propertyId) {
        const property = allProperties.find(p => p.id == propertyId);
        if (property) {
            alert(`Contact information for ${property.title}\n\nAddress: ${property.address}\nPrice: ${formatPrice(property.price)}\n\nPlease contact us for more information about this property.`);
        }
    };
    
    /**
     * Refresh properties (for manual refresh)
     */
    window.refreshProperties = function() {
        loadProperties();
    };
    
})(jQuery);
