<?php
$api_key = get_option('handicapper_api_key', '');
?>

<div class="handicapper-tab" id="tab-leagues">
    <h2>Leagues</h2>
    
    <?php if (empty($api_key)): ?>
        <div class="notice notice-warning">
            <p>⚠️ Please enter your API key in Status tab first.</p>
        </div>
    <?php else: ?>
        
        <!-- Pretraga -->
        <div class="leagues-search">
            <input type="text" id="league-search" placeholder="Search leagues..." class="regular-text">
        </div>
        
        <!-- Pregled po zemljama -->
        <div id="countries-list">
            <div class="loading-countries">
                <span class="spinner is-active"></span> Loading countries...
            </div>
        </div>
        
        <!-- Leagues of selected country (hidden by default) -->
        <div id="country-leagues" style="display: none;">
            <h3 id="selected-country-name">
                <span id="back-to-countries" class="dashicons dashicons-arrow-left-alt" style="cursor: pointer;"></span>
                <span id="country-title"></span>
            </h3>
            <div id="leagues-list"></div>
        </div>
        
    <?php endif; ?>
</div>