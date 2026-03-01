<?php
$api_key = get_option('handicapper_api_key', '');
?>

<div class="handicapper-tab" id="tab-bookmakers">
    <h2>Bookmakers</h2>
    
    <?php if (empty($api_key)): ?>
        <div class="notice notice-warning">
            <p>⚠️ Please enter your API key in Status tab first.</p>
        </div>
    <?php else: ?>
        
        <!-- Pretraga -->
        <div class="bookmakers-search">
            <input type="text" id="bookmaker-search" placeholder="Search bookmakers..." class="regular-text">
        </div>
        
        <!-- Bookmakers grid -->
        <div id="bookmakers-list">
            <div class="loading-bookmakers">
                <span class="spinner is-active"></span> Loading bookmakers...
            </div>
        </div>
        
    <?php endif; ?>
</div>