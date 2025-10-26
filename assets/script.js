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
        // Get initial filter values from shortcode attributes
        const $container = $('#appfolio-properties-container');
        const data = {
            action: 'get_properties',
            nonce: appfolio_ajax.nonce
        };
        
        // Add filters from shortcode attributes
        if ($container.data('min-price')) {
            data.min_price = $container.data('min-price');
        }
        if ($container.data('max-price')) {
            data.max_price = $container.data('max-price');
        }
        if ($container.data('bedrooms')) {
            data.bedrooms = $container.data('bedrooms');
        }
        if ($container.data('bathrooms')) {
            data.bathrooms = $container.data('bathrooms');
        }
        if ($container.data('search')) {
            data.search = $container.data('search');
        }
        if ($container.data('limit')) {
            data.limit = $container.data('limit');
        }
        
        $.ajax({
            url: appfolio_ajax.ajax_url,
            type: 'POST',
            data: data,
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
                    console.error('API Error:', response.data);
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
        // Handle both single image URL (from API) and array of images
        let imageUrl = '';
        if (property.featured_image) {
            imageUrl = property.featured_image;
        } else if (property.images && Array.isArray(property.images) && property.images.length > 0) {
            imageUrl = property.images[0];
        } else if (typeof property.images === 'string' && property.images) {
            imageUrl = property.images;
        }
        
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
                        `<img src="${imageUrl}" alt="${escapeHtml(title)}" loading="lazy">` : 
                        `<div class="property-image-placeholder">
                            <div class="icon">🏠</div>
                            <div>No Image Available</div>
                        </div>`
                    }
                </div>
                <div class="property-content">
                    <div class="property-price">${price}</div>
                    <div class="property-address">${escapeHtml(address)}</div>
                    <div class="property-title">${escapeHtml(title)}</div>
                    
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
                    
                    ${description ? `<div class="property-description">${escapeHtml(description)}</div>` : ''}
                    
                    <div class="property-actions">
                        ${property.original_url ? 
                            `<a href="${escapeHtml(property.original_url)}" target="_blank" class="btn btn-primary">View Details</a>` : 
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
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text ? text.replace(/[&<>"']/g, function(m) { return map[m]; }) : '';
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
     * Apply all active filters (client-side filtering for better UX)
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
                const searchText = (property.title + ' ' + property.address + ' ' + (property.content || '') + ' ' + (property.description || '')).toLowerCase();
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
