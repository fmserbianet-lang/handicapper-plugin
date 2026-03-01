/**
 * Bookmakers Tab JavaScript
 */
jQuery(document).ready(function($) {
    
    let allBookmakers = [];
    
    // Prvo proverimo da li postoji API ključ
    $.ajax({
        url: handicapper_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'handicapper_check_api_key',
            nonce: handicapper_ajax.nonce
        },
        success: function(response) {
            if (response.success && response.data.has_key) {
                // UČITAJ IZBORE IZ BAZE
                if (typeof handicapper_load_from_db === 'function') {
                    handicapper_load_from_db();
                }
                loadBookmakers();
            } else {
                $('#bookmakers-list').html(`
                    <div class="notice notice-warning">
                        <p>⚠️ API key is not set. Please go to Status tab and enter your API key first.</p>
                    </div>
                `);
            }
        }
    });
    
    // Učitavanje svih bookmakers
    function loadBookmakers() {
        $('#bookmakers-list').html('<div class="loading-bookmakers"><span class="spinner is-active"></span> Loading bookmakers...</div>');
        
        $.ajax({
            url: handicapper_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'handicapper_get_all_bookmakers',
                nonce: handicapper_ajax.nonce
            },
            success: function(response) {
                console.log('Bookmakers API Response:', response);
                
                if (response.success) {
                    allBookmakers = response.data;
                    displayBookmakers(allBookmakers);
                } else {
                    $('#bookmakers-list').html(`
                        <div class="notice notice-error">
                            <p>❌ Error: ${response.data}</p>
                            <button onclick="location.reload()" class="button">Try Again</button>
                        </div>
                    `);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                $('#bookmakers-list').html(`
                    <div class="notice notice-error">
                        <p>❌ Error loading bookmakers: ${error}</p>
                        <button onclick="location.reload()" class="button">Try Again</button>
                    </div>
                `);
            }
        });
    }
    
    // Prikaz bookmakers
    function displayBookmakers(bookmakers) {
        if (!bookmakers || bookmakers.length === 0) {
            $('#bookmakers-list').html('<p>No bookmakers found.</p>');
            return;
        }
        
        // Sortiranje po imenu
        const sorted = bookmakers.sort((a, b) => a.name.localeCompare(b.name));
        
        let html = '<div class="bookmakers-grid">';
        
        sorted.forEach(bookmaker => {
            // Provera localStorage za praćene kladionice
            const isFollowed = localStorage.getItem('handicapper_followed_bookmaker_' + bookmaker.id) === 'true';
            
            html += `
                <div class="bookmaker-card" data-bookmaker-id="${bookmaker.id}">
                    <div class="bookmaker-logo">
                        ${bookmaker.logo ? `<img src="${bookmaker.logo}" alt="${bookmaker.name}" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'40\' height=\'40\'><rect width=\'40\' height=\'40\' fill=\'%23ddd\'/></svg>'">` : '🎲'}
                    </div>
                    <div class="bookmaker-info">
                        <div class="bookmaker-name">${bookmaker.name}</div>
                    </div>
                    <div class="bookmaker-checkbox">
                        <label>
                            <input type="checkbox" class="follow-bookmaker" data-id="${bookmaker.id}" ${isFollowed ? 'checked' : ''}>
                            Follow
                        </label>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        
        $('#bookmakers-list').html(html);
        
        // Checkbox functionality SA SINHRONIZACIJOM
        $('.follow-bookmaker').on('change', function() {
            const bookmakerId = $(this).data('id');
            const isChecked = $(this).is(':checked');
            
            // Sačuvaj u localStorage
            localStorage.setItem('handicapper_followed_bookmaker_' + bookmakerId, isChecked);
            
            // SINHRONIZUJ SA BAZOM
            if (typeof handicapper_sync_followed === 'function') {
                handicapper_sync_followed();
                console.log('Synced to database');
            }
            
            if (isChecked) {
                $(this).closest('.bookmaker-card').addClass('followed');
            } else {
                $(this).closest('.bookmaker-card').removeClass('followed');
            }
        });
        
        // Dodaj followed klasu za već praćene
        $('.follow-bookmaker:checked').each(function() {
            $(this).closest('.bookmaker-card').addClass('followed');
        });
    }
    
    // Pretraga
    $('#bookmaker-search').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        
        $('.bookmaker-card').each(function() {
            const bookmakerName = $(this).find('.bookmaker-name').text().toLowerCase();
            if (bookmakerName.includes(searchTerm)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
});