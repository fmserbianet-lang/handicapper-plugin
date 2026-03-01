/**
 * Handicapper Admin - Glavni JavaScript
 */
jQuery(document).ready(function($) {
    
    console.log('Handicapper admin loaded');
    
    // Zajedničke funkcije
    window.handicapper_show_loader = function(selector, message) {
        message = message || 'Loading...';
        $(selector).html('<p><span class="spinner is-active" style="float:none;"></span> ' + message + '</p>');
    };
    
    window.handicapper_show_error = function(selector, message) {
        $(selector).html('<p class="error" style="color: #d63638;">❌ ' + message + '</p>');
    };
    
    window.handicapper_show_success = function(selector, message) {
        $(selector).html('<p class="success" style="color: #008a20;">✅ ' + message + '</p>');
    };
    
    /**
     * Sinhronizacija localStorage sa bazom
     */
    window.handicapper_sync_followed = function() {
        const followed = [];
        
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key && key.startsWith('handicapper_followed_')) {
                const value = localStorage.getItem(key);
                if (value === 'true') {
                    const fullId = key.replace('handicapper_followed_', '');
                    
                    let type = '';
                    let id = fullId;
                    
                    if (fullId.startsWith('league_')) {
                        type = 'league';
                        id = fullId.replace('league_', '');
                    } else if (fullId.startsWith('bookmaker_')) {
                        type = 'bookmaker';
                        id = fullId.replace('bookmaker_', '');
                    } else if (fullId.startsWith('market_')) {
                        type = 'market';
                        id = fullId.replace('market_', '');
                    } else if (fullId.startsWith('submarket_')) {
                        type = 'submarket';
                        id = fullId.replace('submarket_', '');
                    } else {
                        continue;
                    }
                    
                    followed.push({
                        type: type,
                        id: id,
                        name: id,
                        data: {}
                    });
                }
            }
        }
        
        if (followed.length === 0) return;
        
        console.log('Syncing ' + followed.length + ' items to database');
        
        $.ajax({
            url: handicapper_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'handicapper_save_followed',
                followed: JSON.stringify(followed),
                nonce: handicapper_ajax.nonce
            },
            success: function(response) {
                console.log('Sync response:', response);
            }
        });
    };
    
    /**
     * Učitaj iz baze u localStorage
     */
    window.handicapper_load_from_db = function() {
        console.log('Loading from database...');
        
        $.ajax({
            url: handicapper_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'handicapper_load_followed',
                nonce: handicapper_ajax.nonce
            },
            success: function(response) {
                console.log('Load from DB response:', response);
                
                if (response.success && response.data) {
                    // Očisti postojeće
                    const keysToRemove = [];
                    for (let i = 0; i < localStorage.length; i++) {
                        const key = localStorage.key(i);
                        if (key && key.startsWith('handicapper_followed_')) {
                            keysToRemove.push(key);
                        }
                    }
                    keysToRemove.forEach(key => localStorage.removeItem(key));
                    
                    // Dodaj iz baze
                    let count = 0;
                    Object.keys(response.data).forEach(type => {
                        response.data[type].forEach(item => {
                            localStorage.setItem('handicapper_followed_' + type + '_' + item.id, 'true');
                            count++;
                        });
                    });
                    
                    console.log('Loaded ' + count + ' items from DB');
                }
            }
        });
    };
    
    // Automatski učitaj iz baze pri svakom učitavanju stranice
    if (typeof handicapper_load_from_db === 'function') {
        handicapper_load_from_db();
    }
});

(function($){

    let saveQueue = {};
    let saveTimer = null;
    let isSaving = false;

    function flushQueue() {

        if (isSaving) return;
        if (Object.keys(saveQueue).length === 0) return;

        isSaving = true;

        const payload = {...saveQueue};
        saveQueue = {};

        $.post(ajaxurl, {
            action: 'handicapper_bulk_save',
            items: payload
        })
        .always(function(){
            isSaving = false;
        });
    }

    function scheduleSave() {

        if (saveTimer) {
            clearTimeout(saveTimer);
        }

        saveTimer = setTimeout(function(){
            flushQueue();
        }, 600); // batching window
    }

    $(document).on('change', '.handicapper-checkbox', function(){

        const itemId = $(this).data('id');
        const checked = $(this).is(':checked');

        // odmah upisujemo u queue
        saveQueue[itemId] = checked;

        scheduleSave();
    });

    // sigurnosni fallback ako admin zatvara stranicu
    window.addEventListener('beforeunload', function(){
        flushQueue();
    });

})(jQuery);