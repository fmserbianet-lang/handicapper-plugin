/**
 * Debug Tab JavaScript
 */
jQuery(document).ready(function($) {
    
    console.log('Debug tab ready');
    
    // Učitavanje samo kada se klikne
    $('#refresh-debug').on('click', function() {
        loadDebugData();
    });
    
    function loadDebugData() {
        // Prikaži loadere
        $('#followed-leagues-list').html('<p><span class="spinner is-active"></span> Loading leagues...</p>');
        $('#followed-bookmakers-list').html('<p><span class="spinner is-active"></span> Loading bookmakers...</p>');
        $('#followed-markets-list').html('<p><span class="spinner is-active"></span> Loading markets...</p>');
        $('#followed-submarkets-list').html('<p><span class="spinner is-active"></span> Loading sub-markets...</p>');
        
        // Učitaj sve podatke
        loadLeagues();
        loadBookmakers();
        loadMarkets();
        loadSubMarkets();
    }
    
    // ==========================================
    // LEAGUES - SA IMENIMA IZ KEŠA
    // ==========================================
    function loadLeagues() {
        const leagueIds = [];
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key && key.startsWith('handicapper_followed_league_')) {
                const value = localStorage.getItem(key);
                if (value === 'true') {
                    const leagueId = key.replace('handicapper_followed_league_', '');
                    leagueIds.push(leagueId);
                }
            }
        }

        if (leagueIds.length > 0) {
            $.ajax({
                url: handicapper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'handicapper_get_league_names',
                    league_ids: leagueIds,
                    nonce: handicapper_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        let html = '<table class="widefat">';
                        html += '<thead><tr><th>League</th><th>Country</th><th>Action</th></tr></thead><tbody>';
                        
                        leagueIds.forEach(id => {
                            const league = response.data[id] || { name: 'League ' + id, country: 'Unknown', logo: null };
                            html += `<tr>`;
                            html += `<td>`;
                            if (league.logo) {
                                html += `<img src="${league.logo}" width="20" height="20" style="margin-right: 5px; vertical-align: middle;">`;
                            }
                            html += `<strong>${league.name}</strong>`;
                            html += `</td>`;
                            html += `<td>${league.country}</td>`;
                            html += `<td><button class="button-link delete-item" data-type="league" data-id="${id}">Remove</button></td>`;
                            html += '</tr>';
                        });
                        
                        html += '</tbody></table>';
                        $('#followed-leagues-list').html(html);
                    } else {
                        $('#followed-leagues-list').html('<p>Error loading league names</p>');
                    }
                },
                error: function() {
                    $('#followed-leagues-list').html('<p>Error loading league names</p>');
                }
            });
        } else {
            $('#followed-leagues-list').html('<p>No leagues followed</p>');
        }
    }
    
    // ==========================================
    // BOOKMAKERS - SA IMENIMA IZ KEŠA
    // ==========================================
    function loadBookmakers() {
        const bookmakerIds = [];
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key && key.startsWith('handicapper_followed_bookmaker_')) {
                const value = localStorage.getItem(key);
                if (value === 'true') {
                    const bookmakerId = key.replace('handicapper_followed_bookmaker_', '');
                    bookmakerIds.push(bookmakerId);
                }
            }
        }

        if (bookmakerIds.length > 0) {
            $.ajax({
                url: handicapper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'handicapper_get_bookmaker_names',
                    bookmaker_ids: bookmakerIds,
                    nonce: handicapper_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        let html = '<table class="widefat">';
                        html += '<thead><tr><th>Bookmaker</th><th>Action</th></tr></thead><tbody>';
                        
                        bookmakerIds.forEach(id => {
                            const name = response.data[id] || 'Bookmaker ' + id;
                            html += `<tr>`;
                            html += `<td><strong>${name}</strong></td>`;
                            html += `<td><button class="button-link delete-item" data-type="bookmaker" data-id="${id}">Remove</button></td>`;
                            html += '</tr>';
                        });
                        
                        html += '</tbody></table>';
                        $('#followed-bookmakers-list').html(html);
                    } else {
                        $('#followed-bookmakers-list').html('<p>Error loading bookmaker names</p>');
                    }
                },
                error: function() {
                    $('#followed-bookmakers-list').html('<p>Error loading bookmaker names</p>');
                }
            });
        } else {
            $('#followed-bookmakers-list').html('<p>No bookmakers followed</p>');
        }
    }
    
    // ==========================================
    // MARKETS - ZA SADA SAMO ID
    // ==========================================
    function loadMarkets() {
        const marketIds = [];
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key && key.startsWith('handicapper_followed_market_') && !key.includes('submarket')) {
                const value = localStorage.getItem(key);
                if (value === 'true') {
                    const marketId = key.replace('handicapper_followed_market_', '');
                    marketIds.push(marketId);
                }
            }
        }
        
        if (marketIds.length > 0) {
            let html = '<table class="widefat">';
            html += '<thead><tr><th>Market ID</th><th>Action</th></tr></thead><tbody>';
            
            marketIds.forEach(id => {
                html += `<tr>`;
                html += `<td><strong>Market ${id}</strong></td>`;
                html += `<td><button class="button-link delete-item" data-type="market" data-id="${id}">Remove</button></td>`;
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            $('#followed-markets-list').html(html);
        } else {
            $('#followed-markets-list').html('<p>No markets followed</p>');
        }
    }
    
    // ==========================================
    // SUBMARKETS
    // ==========================================
    function loadSubMarkets() {
        const submarketIds = [];
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key && key.startsWith('handicapper_followed_submarket_')) {
                const value = localStorage.getItem(key);
                if (value === 'true') {
                    const subId = key.replace('handicapper_followed_submarket_', '');
                    submarketIds.push(subId);
                }
            }
        }
        
        if (submarketIds.length > 0) {
            let html = '<table class="widefat">';
            html += '<thead><tr><th>Sub-Market</th><th>Action</th></tr></thead><tbody>';
            
            submarketIds.forEach(id => {
                html += `<tr>`;
                html += `<td><strong>${id}</strong></td>`;
                html += `<td><button class="button-link delete-item" data-type="submarket" data-id="${id}">Remove</button></td>`;
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            $('#followed-submarkets-list').html(html);
        } else {
            $('#followed-submarkets-list').html('<p>No sub-markets followed</p>');
        }
    }
    
    // ==========================================
    // BRISANJE
    // ==========================================
    $(document).on('click', '.delete-item', function() {
        const type = $(this).data('type');
        const id = $(this).data('id');
        
        if (confirm(`Remove this ${type}?`)) {
            // Obriši iz localStorage
            localStorage.removeItem('handicapper_followed_' + type + '_' + id);
            
            // Obriši iz baze ako treba
            $.ajax({
                url: handicapper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'handicapper_clear_followed',
                    type: type,
                    nonce: handicapper_ajax.nonce
                }
            });
            
            // Ponovo učitaj
            loadDebugData();
        }
    });
});