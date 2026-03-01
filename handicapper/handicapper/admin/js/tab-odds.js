/**
 * Odds Tab JavaScript - POTPUNO DINAMIČAN SA POD-MARKETIMA
 */
jQuery(document).ready(function($) {
    
    console.log('Odds tab loaded - dynamic mode');
    
    let currentDate = '<?php echo $today; ?>';
    let followedMarkets = [];      // Glavni marketi (npr. 5, 8)
    let followedSubMarkets = [];   // Pod-marketi (npr. "5_Over 2.5", "8_Yes")
    let followedBookmakers = [];
    let marketNames = {}; // Puni se iz API-ja
    let subMarketMap = {}; // Mapa za grupisanje pod-marketa po glavnom marketu
    
    // Učitaj sve markete iz API-ja (jednom)
    function loadAllMarkets() {
        return new Promise((resolve, reject) => {
            $.ajax({
                url: handicapper_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'handicapper_get_all_markets',
                    nonce: handicapper_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        const markets = {};
                        response.data.markets.forEach(market => {
                            markets[market.id] = {
                                name: market.name,
                                cols: [] // Ne koristimo hardkodirane vrednosti
                            };
                        });
                        console.log('All markets loaded:', markets);
                        resolve(markets);
                    } else {
                        reject(response.data);
                    }
                },
                error: reject
            });
        });
    }
    
    // Učitaj praćene markete, pod-markete i kladionice iz localStorage
    function loadFollowedItems() {
        followedMarkets = [];
        followedSubMarkets = [];
        followedBookmakers = [];
        subMarketMap = {};
        
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            const value = localStorage.getItem(key);
            
            if (key && key.startsWith('handicapper_followed_market_') && value === 'true') {
                const marketId = key.replace('handicapper_followed_market_', '');
                followedMarkets.push(parseInt(marketId));
            }
            
            if (key && key.startsWith('handicapper_followed_submarket_') && value === 'true') {
                const subId = key.replace('handicapper_followed_submarket_', '');
                followedSubMarkets.push(subId);
                
                // Parsiraj subId da dobiješ main market id
                // SubId je u formatu "mainId_value" (npr. "5_Over 2.5", "8_Yes")
                const parts = subId.split('_');
                const mainId = parseInt(parts[0]);
                const value_ = parts.slice(1).join('_');
                
                if (!subMarketMap[mainId]) {
                    subMarketMap[mainId] = [];
                }
                subMarketMap[mainId].push({
                    fullId: subId,
                    value: value_
                });
            }
            
            if (key && key.startsWith('handicapper_followed_bookmaker_') && value === 'true') {
                const bookmakerId = key.replace('handicapper_followed_bookmaker_', '');
                followedBookmakers.push(parseInt(bookmakerId));
            }
        }
        
        console.log('Followed markets:', followedMarkets);
        console.log('Followed sub-markets:', followedSubMarkets);
        console.log('Sub-market map:', subMarketMap);
        console.log('Followed bookmakers:', followedBookmakers);
    }
    
    // Dinamički generiši zaglavlje tabele
    function generateTableHeader() {
        if (followedMarkets.length === 0 && Object.keys(subMarketMap).length === 0) {
            return '<thead><tr><th>No markets selected. Please select markets in Betting Markets tab.</th></tr></thead>';
        }
        
        let html = '<thead>';
        
        // PRVI RED - nazivi marketa (samo oni koji imaju pod-markete ili su sami izabrani)
        html += '<tr>';
        html += '<th class="bookmaker-col">Bookmaker</th>';
        
        // Prvo glavni marketi koji imaju pod-markete
        Object.keys(subMarketMap).forEach(mainId => {
            const mainIdNum = parseInt(mainId);
            if (marketNames[mainIdNum]) {
                const colspan = subMarketMap[mainId].length;
                html += `<th colspan="${colspan}" style="text-align: center;">${marketNames[mainIdNum].name}</th>`;
            }
        });
        
        // Zatim glavni marketi bez pod-marketa (ako ih ima)
        followedMarkets.forEach(marketId => {
            if (!subMarketMap[marketId] && marketNames[marketId]) {
                html += `<th colspan="1" style="text-align: center;">${marketNames[marketId].name}</th>`;
            }
        });
        
        html += '</tr>';
        
        // DRUGI RED - nazivi podmarketa
        html += '<tr>';
        html += '<th></th>'; // Prazno za Bookmaker kolonu
        
        // Pod-marketi za glavne markete
        Object.keys(subMarketMap).forEach(mainId => {
            subMarketMap[mainId].forEach(sub => {
                html += `<th style="text-align: center;">${sub.value}</th>`;
            });
        });
        
        // Glavni marketi bez pod-marketa (prikazujemo "Value")
        followedMarkets.forEach(marketId => {
            if (!subMarketMap[marketId] && marketNames[marketId]) {
                html += `<th style="text-align: center;">Value</th>`;
            }
        });
        
        html += '</tr>';
        html += '</thead>';
        return html;
    }
    
    // Izračunaj ukupan broj kolona za kvote
    function getTotalOddsColumns() {
        let total = 0;
        
        // Pod-marketi
        Object.keys(subMarketMap).forEach(mainId => {
            total += subMarketMap[mainId].length;
        });
        
        // Glavni marketi bez pod-marketa
        followedMarkets.forEach(marketId => {
            if (!subMarketMap[marketId]) {
                total += 1;
            }
        });
        
        return total;
    }
    
    function formatOdd(value) {
        if (!value || value === '-') return '-';
        return parseFloat(value).toFixed(2);
    }
    
    // Izračunaj prosek za sve kladionice
    function calculateAverages(bookmakers, marketId, subValue = null) {
        let sum = 0;
        let count = 0;
        
        bookmakers.forEach(bookmaker => {
            const bets = bookmaker.bets || [];
            const bet = bets.find(b => b.id === marketId);
            
            if (bet && bet.values) {
                if (subValue) {
                    const value = bet.values.find(v => v.value === subValue);
                    if (value && value.odd) {
                        sum += parseFloat(value.odd);
                        count++;
                    }
                } else {
                    if (bet.values.length > 0) {
                        sum += parseFloat(bet.values[0].odd);
                        count++;
                    }
                }
            }
        });
        
        return count > 0 ? (sum / count).toFixed(2) : '-';
    }
    
    // Inicijalizacija - prvo učitamo sve markete
    loadAllMarkets().then(allMarkets => {
        marketNames = allMarkets;
        
        // UČITAJ IZBORE IZ BAZE
        if (typeof handicapper_load_from_db === 'function') {
            handicapper_load_from_db();
        }
        
        loadFollowedItems();
        
        // Tab klikovi
        $('.day-tab').on('click', function() {
            $('.day-tab').removeClass('active');
            $(this).addClass('active');
            currentDate = $(this).data('date');
            loadMatchesForDate(currentDate);
        });
        
        // Pretraga po datumu
        $('#search-odds').on('click', function() {
            const selectedDate = $('#odds-date-picker').val();
            if (selectedDate) {
                currentDate = selectedDate;
                $('.day-tab').removeClass('active');
                loadMatchesForDate(selectedDate);
            }
        });
        
        // Ako u URL-u postoji parametar date
        const urlParams = new URLSearchParams(window.location.search);
        const dateParam = urlParams.get('date');
        if (dateParam) {
            currentDate = dateParam;
            $('.day-tab').removeClass('active');
            $('#odds-date-picker').val(dateParam);
            loadMatchesForDate(dateParam);
        } else {
            // Učitaj za današnji datum
            loadMatchesForDate(currentDate);
        }
        
    }).catch(error => {
        console.error('Failed to load markets:', error);
        $('#odds-matches-container').html('<p class="error">❌ Failed to load markets data</p>');
    });
    
    function loadMatchesForDate(date) {
        $('#odds-matches-container').html('<div class="loading-odds"><span class="spinner is-active"></span> Loading matches for ' + formatDate(date) + '...</div>');
        
        $.ajax({
            url: handicapper_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'handicapper_get_matches_by_date',
                date: date,
                nonce: handicapper_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    if (response.data && response.data.length > 0) {
                        displayMatches(response.data, date);
                    } else {
                        $('#odds-matches-container').html('<p class="no-matches">No matches found for ' + formatDate(date) + ' (no followed leagues)</p>');
                    }
                } else {
                    $('#odds-matches-container').html('<p class="error">❌ ' + response.data + '</p>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading matches:', error);
                $('#odds-matches-container').html('<p class="error">❌ Error loading matches: ' + error + '</p>');
            }
        });
    }
    
    function displayMatches(matches, date) {
        // Sortiraj sve utakmice po vremenu
        const sortedMatches = [...matches].sort((a, b) => {
            const timeA = a.fixture.date || '';
            const timeB = b.fixture.date || '';
            return timeA.localeCompare(timeB);
        });
        
        let html = `<h3 class="date-header">Matches for ${formatDate(date)}</h3>`;
        
        // Prikaz svih utakmica redom
        sortedMatches.forEach(match => {
            const matchTime = match.fixture.date ? match.fixture.date.split('T')[1].substring(0,5) : '00:00';
            
            html += `
                <div class="match-card" data-fixture-id="${match.fixture.id}">
                    <div class="match-header-row">
                        <span class="match-time-badge">${matchTime}</span>
                        <div class="league-info-inline">
                            ${match.league.logo ? `<img src="${match.league.logo}" class="league-logo-small">` : ''}
                            <span class="league-name">${match.league.name}</span>
                        </div>
                    </div>
                    
                    <div class="teams-container">
                        <span class="team home">${match.teams.home.name}</span>
                        <span class="vs">-</span>
                        <span class="team away">${match.teams.away.name}</span>
                    </div>
                    <!-- Tabela sa kvotama -->
                    <div class="odds-table-wrapper">
                        <table class="odds-table">
                            ${generateTableHeader()}
                            <tbody id="odds-${match.fixture.id}">
                                ${getTotalOddsColumns() === 0 ? 
                                    `<tr><td colspan="100%" style="text-align: center; padding: 20px; color: #666;">
                                        No markets selected. Please select markets in Betting Markets tab.
                                    </td></tr>` : 
                                    `<tr><td colspan="${getTotalOddsColumns() + 1}"><span class="spinner is-active"></span> Loading odds...</td></tr>`
                                }
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        });
        
        $('#odds-matches-container').html(html);
        
        // Učitaj kvote za svaku utakmicu
        matches.forEach(match => {
            loadOddsForMatch(match.fixture.id);
        });
    }
    
    function loadOddsForMatch(fixtureId) {
        $.ajax({
            url: handicapper_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'handicapper_get_odds_by_fixture',
                fixture_id: fixtureId,
                nonce: handicapper_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayOddsTable(response.data, fixtureId);
                } else {
                    $(`#odds-${fixtureId}`).html(`<tr><td colspan="${getTotalOddsColumns() + 1}">❌ ${response.data}</td></tr>`);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading odds:', error);
                $(`#odds-${fixtureId}`).html(`<tr><td colspan="${getTotalOddsColumns() + 1}">❌ Error loading odds</td></tr>`);
            }
        });
    }
    
    function displayOddsTable(oddsData, fixtureId) {
        const tbody = $(`#odds-${fixtureId}`);
        
        if (!oddsData || !oddsData.bookmakers || oddsData.bookmakers.length === 0) {
            tbody.html(`<tr><td colspan="${getTotalOddsColumns() + 1}">No odds available for followed bookmakers</td></tr>`);
            return;
        }
        
        // Filtriraj samo praćene kladionice
        const filteredBookmakers = oddsData.bookmakers.filter(bookmaker => 
            followedBookmakers.includes(bookmaker.id)
        );
        
        if (filteredBookmakers.length === 0) {
            tbody.html(`<tr><td colspan="${getTotalOddsColumns() + 1}">No followed bookmakers have odds</td></tr>`);
            return;
        }
        
        let html = '';
        
        // Prikaz svake praćene kladionice
        filteredBookmakers.forEach(bookmaker => {
            const bets = bookmaker.bets || [];
            
            html += '<tr class="bookmaker-row">';
            html += `<td class="bookmaker-name"><strong>${bookmaker.name}</strong></td>`;
            
            // Prikaz pod-marketa
            Object.keys(subMarketMap).forEach(mainId => {
                const mainIdNum = parseInt(mainId);
                const bet = bets.find(b => b.id === mainIdNum);
                
                subMarketMap[mainId].forEach(sub => {
                    if (bet && bet.values) {
                        const value = bet.values.find(v => v.value === sub.value);
                        html += `<td class="odds-cell"><strong>${formatOdd(value ? value.odd : null)}</strong></td>`;
                    } else {
                        html += '<td class="odds-cell">-</td>';
                    }
                });
            });
            
            // Prikaz glavnih marketa bez pod-marketa
            followedMarkets.forEach(marketId => {
                if (!subMarketMap[marketId]) {
                    const bet = bets.find(b => b.id === marketId);
                    if (bet && bet.values && bet.values.length > 0) {
                        html += `<td class="odds-cell"><strong>${formatOdd(bet.values[0].odd)}</strong></td>`;
                    } else {
                        html += '<td class="odds-cell">-</td>';
                    }
                }
            });
            
            html += '</tr>';
        });
        
        // Prosek
        html += '<tr class="average-row">';
        html += '<td class="bookmaker-name"><strong>AVERAGE</strong></td>';
        
        Object.keys(subMarketMap).forEach(mainId => {
            const mainIdNum = parseInt(mainId);
            subMarketMap[mainId].forEach(sub => {
                const avg = calculateAverages(filteredBookmakers, mainIdNum, sub.value);
                html += `<td class="odds-cell"><strong>${avg}</strong></td>`;
            });
        });
        
        followedMarkets.forEach(marketId => {
            if (!subMarketMap[marketId]) {
                const avg = calculateAverages(filteredBookmakers, marketId);
                html += `<td class="odds-cell"><strong>${avg}</strong></td>`;
            }
        });
        
        html += '</tr>';
        
        // MOVEMENT (za sada prazno, može se dodati kasnije)
        // MOVEMENT sa strelicama i treptanjem
        html += '<tr class="movement-row">';
        html += '<td class="bookmaker-name">MOVEMENT</td>'; // Nema <strong>

        // Za svaku kolonu prikaži strelicu ako postoji promena
        Object.keys(subMarketMap).forEach(mainId => {
            subMarketMap[mainId].forEach(sub => {
                const movementKey = mainId + '_' + sub.value;
                const movement = oddsData.movement && oddsData.movement[movementKey];
                
                if (movement) {
                    const direction = movement.direction;
                    const arrowClass = direction === 'up' ? 'movement-up' : 
                                    (direction === 'down' ? 'movement-down' : 'movement-neutral');
                    html += `<td class="odds-cell ${arrowClass}"><span class="arrow"></span> ${movement.value > 0 ? '+' : ''}${movement.value}</td>`;
                } else {
                    html += '<td class="odds-cell">-</td>';
                }
            });
        });

        followedMarkets.forEach(marketId => {
            if (!subMarketMap[marketId]) {
                const movementKey = marketId + '_' + 'value'; // Prilagodi prema potrebi
                const movement = oddsData.movement && oddsData.movement[movementKey];
                
                if (movement) {
                    const direction = movement.direction;
                    const arrowClass = direction === 'up' ? 'movement-up' : 
                                    (direction === 'down' ? 'movement-down' : 'movement-neutral');
                    html += `<td class="odds-cell ${arrowClass}"><span class="arrow"></span> ${movement.value > 0 ? '+' : ''}${movement.value}</td>`;
                } else {
                    html += '<td class="odds-cell">-</td>';
                }
            }
        });

        html += '</tr>';
        
        tbody.html(html);
    }
    
    function formatDate(dateString) {
        if (!dateString) return 'Today';
        try {
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return 'Today';
            return date.toLocaleDateString('en-GB', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        } catch (e) {
            return 'Today';
        }
    }
});