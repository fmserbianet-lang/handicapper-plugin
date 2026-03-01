<?php
$api_key = get_option('handicapper_api_key', '');
?>

<div class="handicapper-tab" id="tab-markets">
    <h2>Betting Markets</h2>
    
    <?php if (empty($api_key)): ?>
        <div class="notice notice-warning">
            <p>⚠️ Please enter your API key in Status tab first.</p>
        </div>
    <?php else: ?>
        
        <div class="markets-header">
            <p class="description"><em>Click on a market to see its sub-markets</em></p>
        </div>
        
        <!-- Pretraga -->
        <div class="markets-search">
            <input type="text" id="market-search" placeholder="🔍 Search markets..." class="regular-text">
        </div>
        
        <!-- Markets grid -->
        <div id="markets-list">
            <div class="loading-markets">
                <span class="spinner is-active"></span> Loading all available betting markets...
            </div>
        </div>
        
        <!-- Sub-markets view (hidden by default) -->
        <div id="submarkets-view" style="display: none;">
            <div id="selected-market-name">
                <span id="back-to-markets" class="dashicons dashicons-arrow-left-alt"></span>
                <h3 id="market-title"></h3>
            </div>
            <div id="submarkets-list"></div>
        </div>
        
    <?php endif; ?>
</div>