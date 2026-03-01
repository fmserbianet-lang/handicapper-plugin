/**
 * Leagues Tab JavaScript
 */
jQuery(document).ready(function($) {
    
    let allLeagues = [];
    let selectedCountry = null;
    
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
                // UČITAJ IZBORE IZ BAZE PRE NEGO ŠTO UČITAŠ LIGE
                if (typeof handicapper_load_from_db === 'function') {
                    handicapper_load_from_db();
                }
                loadLeagues();
            } else {
                $('#countries-list').html(`
                    <div class="notice notice-warning">
                        <p>⚠️ API key is not set. Please go to Status tab and enter your API key first.</p>
                    </div>
                `);
            }
        }
    });
    
    // Učitavanje svih liga
    function loadLeagues() {
        $('#countries-list').html('<div class="loading-countries"><span class="spinner is-active"></span> Loading leagues... (this may take a few seconds)</div>');
        
        $.ajax({
            url: handicapper_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'handicapper_get_all_leagues',
                nonce: handicapper_ajax.nonce
            },
            success: function(response) {
                console.log('API Response:', response); // Debug
                
                if (response.success) {
                    allLeagues = response.data;
                    displayCountries(allLeagues);
                } else {
                    $('#countries-list').html(`
                        <div class="notice notice-error">
                            <p>❌ Error: ${response.data}</p>
                            <p>Please check your API key and try again.</p>
                        </div>
                    `);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
                
                $('#countries-list').html(`
                    <div class="notice notice-error">
                        <p>❌ Error loading leagues: ${error}</p>
                        <p>Status: ${status}</p>
                        <button onclick="location.reload()" class="button">Try Again</button>
                    </div>
                `);
            }
        });
    }
    
    // Prikaz svih zemalja
    function displayCountries(leagues) {
        if (!leagues || leagues.length === 0) {
            $('#countries-list').html('<p>No leagues found.</p>');
            return;
        }
        
        // Grupisanje po zemljama
        const countries = {};
        
        leagues.forEach(league => {
            const country = league.country.name;
            if (!countries[country]) {
                countries[country] = {
                    name: country,
                    flag: league.country.flag,
                    code: league.country.code,
                    leagues: []
                };
            }
            countries[country].leagues.push(league);
        });
        
        // Sortiranje zemalja
        const sortedCountries = Object.values(countries).sort((a, b) => a.name.localeCompare(b.name));
        
        let html = '<div class="countries-grid">';
        
        sortedCountries.forEach(country => {
            html += `
                <div class="country-card" data-country="${country.name}">
                    <div class="country-flag">
                        ${country.flag ? `<img src="${country.flag}" alt="${country.name}" width="30" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'30\' height=\'20\'><rect width=\'30\' height=\'20\' fill=\'%23ddd\'/></svg>'">` : '🏳️'}
                    </div>
                    <div class="country-name">${country.name}</div>
                    <div class="league-count">${country.leagues.length} leagues</div>
                </div>
            `;
        });
        
        html += '</div>';
        
        $('#countries-list').html(html);
        
        // Klik na zemlju
        $('.country-card').on('click', function() {
            const countryName = $(this).data('country');
            showCountryLeagues(countryName, countries[countryName]);
        });
    }
    
    // Prikaz liga za odabranu zemlju
    function showCountryLeagues(countryName, countryData) {
        selectedCountry = countryName;
        
        $('#country-title').text(countryName);
        $('#countries-list').hide();
        $('#country-leagues').show();
        
        let html = '<div class="leagues-grid">';
        
        countryData.leagues.forEach(league => {
            // Proveri localStorage za praćene lige (već će biti učitano iz baze)
            const isFollowed = localStorage.getItem('handicapper_followed_league_' + league.league.id) === 'true';
            
            html += `
                <div class="league-card" data-league-id="${league.league.id}">
                    <div class="league-logo">
                        ${league.league.logo ? `<img src="${league.league.logo}" alt="${league.league.name}" width="40" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'40\' height=\'40\'><rect width=\'40\' height=\'40\' fill=\'%23ddd\'/></svg>'">` : '🏆'}
                    </div>
                    <div class="league-info">
                        <div class="league-name">${league.league.name}</div>
                        <div class="league-type">${league.league.type || 'League'}</div>
                    </div>
                    <div class="league-checkbox">
                        <label>
                            <input type="checkbox" class="follow-league" data-id="${league.league.id}" ${isFollowed ? 'checked' : ''}>
                            Follow
                        </label>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        
        $('#leagues-list').html(html);
        
        // Checkbox functionality SA SINHRONIZACIJOM
        $('.follow-league').on('change', function() {
            const leagueId = $(this).data('id');
            const isChecked = $(this).is(':checked');
            
            // Sačuvaj u localStorage
            localStorage.setItem('handicapper_followed_league_' + leagueId, isChecked);
            
            // SINHRONIZUJ SA BAZOM
            if (typeof handicapper_sync_followed === 'function') {
                handicapper_sync_followed();
                console.log('Synced to database');
            } else {
                console.log('Sync function not available');
            }
            
            if (isChecked) {
                console.log('Following league:', leagueId);
                $(this).closest('.league-card').addClass('followed');
            } else {
                console.log('Unfollowed league:', leagueId);
                $(this).closest('.league-card').removeClass('followed');
            }
        });
        
        // Dodaj followed klasu za već praćene
        $('.follow-league:checked').each(function() {
            $(this).closest('.league-card').addClass('followed');
        });
    }
    
    // Nazad na zemlje
    $('#back-to-countries').on('click', function() {
        $('#country-leagues').hide();
        $('#countries-list').show();
        selectedCountry = null;
    });
    
    // Pretraga
    $('#league-search').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        
        if (selectedCountry) {
            // Pretraga unutar trenutne zemlje
            $('.league-card').each(function() {
                const leagueName = $(this).find('.league-name').text().toLowerCase();
                if (leagueName.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        } else {
            // Pretraga zemalja
            $('.country-card').each(function() {
                const countryName = $(this).find('.country-name').text().toLowerCase();
                if (countryName.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
    });
    
});