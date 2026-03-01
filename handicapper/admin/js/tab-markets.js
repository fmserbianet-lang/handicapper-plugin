/**
 * Betting Markets Tab JavaScript
 */
jQuery(document).ready(function($) {
    
    let allMarkets = [];
    let allSubMarkets = [];
    let selectedMarketId = null;
    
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
                loadMarkets();
            } else {
                $('#markets-list').html(`
                    <div class="notice notice-warning">
                        <p>⚠️ API key is not set. Please go to Status tab and enter your API key first.</p>
                    </div>
                `);
            }
        }
    });
    
    // Učitavanje svih mogućih betting markets
    function loadMarkets() {
        $('#markets-list').html('<div class="loading-markets"><span class="spinner is-active"></span> Loading all available betting markets...</div>');
        
        $.ajax({
            url: handicapper_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'handicapper_get_all_markets',
                nonce: handicapper_ajax.nonce
            },
            success: function(response) {
                console.log('Markets response:', response);
                
                if (response.success) {
                    allMarkets = response.data.markets || [];
                    allSubMarkets = response.data.submarkets || [];
                    
                    if (!allMarkets || allMarkets.length === 0) {
                        $('#markets-list').html(`
                            <div class="notice notice-warning">
                                <p>No betting markets found at the moment.</p>
                            </div>
                        `);
                    } else {
                        displayMarkets(allMarkets);
                    }
                } else {
                    $('#markets-list').html(`
                        <div class="notice notice-error">
                            <p>❌ ${response.data}</p>
                            <button onclick="location.reload()" class="button">Try Again</button>
                        </div>
                    `);
                }
            },
            error: function(xhr, status, error) {
                $('#markets-list').html(`
                    <div class="notice notice-error">
                        <p>❌ Error loading markets: ${error}</p>
                        <button onclick="location.reload()" class="button">Try Again</button>
                    </div>
                `);
            }
        });
    }
    
    // Prikaz glavnih markets
    function displayMarkets(markets) {
        // Sortiranje po imenu
        const sorted = markets.sort((a, b) => a.name.localeCompare(b.name));
        
        let html = `<div class="markets-count">Found ${markets.length} main betting markets</div>`;
        html += '<div class="markets-grid">';
        
        sorted.forEach(market => {
            const hasSubmarkets = allSubMarkets.some(sm => sm.main_id === market.id);
            const subCount = allSubMarkets.filter(sm => sm.main_id === market.id).length;
            const isFollowed = localStorage.getItem('handicapper_followed_market_' + market.id) === 'true';
            
            html += `
                <div class="market-card main-market" data-market-id="${market.id}" data-has-sub="${hasSubmarkets}">
                    <div class="market-info">
                        <div class="market-name">${market.name}</div>
                        <div class="market-id">ID: ${market.id}</div>
                        ${hasSubmarkets ? `<div class="market-subcount">${subCount} sub-markets</div>` : ''}
                    </div>
                    <div class="market-checkbox">
                        <label>
                            <input type="checkbox" class="follow-market" data-id="${market.id}" ${isFollowed ? 'checked' : ''}>
                            Follow
                        </label>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        
        $('#markets-list').html(html);
        
        // Klik na glavni market
        $('.main-market').on('click', function(e) {
            if ($(e.target).is('input[type="checkbox"]') || $(e.target).closest('label').length) {
                return;
            }
            
            const marketId = $(this).data('market-id');
            const hasSub = $(this).data('has-sub');
            
            if (hasSub) {
                showSubMarkets(marketId);
            }
        });
        
        // Checkbox functionality SA SINHRONIZACIJOM
        $('.follow-market').on('change', function(e) {
            e.stopPropagation();
            const marketId = $(this).data('id');
            const isChecked = $(this).is(':checked');
            
            // Sačuvaj u localStorage
            localStorage.setItem('handicapper_followed_market_' + marketId, isChecked);
            
            // SINHRONIZUJ SA BAZOM
            if (typeof handicapper_sync_followed === 'function') {
                handicapper_sync_followed();
            }
            
            if (isChecked) {
                $(this).closest('.market-card').addClass('followed');
            } else {
                $(this).closest('.market-card').removeClass('followed');
            }
        });
        
        // Dodaj followed klasu za već praćene
        $('.follow-market:checked').each(function() {
            $(this).closest('.market-card').addClass('followed');
        });
    }
    
    // Prikaz sub-markets za odabrani glavni market
    function showSubMarkets(mainMarketId) {
        selectedMarketId = mainMarketId;
        
        const mainMarket = allMarkets.find(m => m.id === mainMarketId);
        const subMarkets = allSubMarkets.filter(sm => sm.main_id === mainMarketId);
        
        $('#market-title').text(mainMarket.name);
        $('#markets-list').hide();
        $('#submarkets-view').show();
        
        let html = '<div class="submarkets-grid">';
        
        subMarkets.forEach(sub => {
            const isFollowed = localStorage.getItem('handicapper_followed_submarket_' + sub.id) === 'true';
            
            html += `
                <div class="market-card sub-market" data-sub-id="${sub.id}" data-main-id="${mainMarketId}">
                    <div class="market-info">
                        <div class="market-name">${sub.name}</div>
                        <div class="market-value">Value: ${sub.value}</div>
                    </div>
                    <div class="market-checkbox">
                        <label>
                            <input type="checkbox" class="follow-submarket" data-id="${sub.id}" data-main="${mainMarketId}" ${isFollowed ? 'checked' : ''}>
                            Follow
                        </label>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        
        $('#submarkets-list').html(html);
        
        // Checkbox za sub-markets SA SINHRONIZACIJOM
        $('.follow-submarket').on('change', function() {
            const subId = $(this).data('id');
            const mainId = $(this).data('main');
            const isChecked = $(this).is(':checked');
            
            // Sačuvaj u localStorage
            localStorage.setItem('handicapper_followed_submarket_' + subId, isChecked);
            
            // SINHRONIZUJ SA BAZOM
            if (typeof handicapper_sync_followed === 'function') {
                handicapper_sync_followed();
            }
            
            if (isChecked) {
                $(this).closest('.market-card').addClass('followed');
            } else {
                $(this).closest('.market-card').removeClass('followed');
            }
        });
        
        // Dodaj followed klasu za već praćene sub-markets
        $('.follow-submarket:checked').each(function() {
            $(this).closest('.market-card').addClass('followed');
        });
    }
    
    // Nazad na glavne markets
    $('#back-to-markets').on('click', function() {
        $('#submarkets-view').hide();
        $('#markets-list').show();
        selectedMarketId = null;
    });
    
    // Pretraga
    $('#market-search').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        
        if (selectedMarketId) {
            $('.sub-market').each(function() {
                const marketName = $(this).find('.market-name').text().toLowerCase();
                if (marketName.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        } else {
            $('.main-market').each(function() {
                const marketName = $(this).find('.market-name').text().toLowerCase();
                if (marketName.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
    });
});