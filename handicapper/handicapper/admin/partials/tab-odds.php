<?php
$api_key = get_option('handicapper_api_key', '');
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
?>

<div class="handicapper-tab" id="tab-odds">
    <h2>Odds</h2>
    
    <?php if (empty($api_key)): ?>
        <div class="notice notice-warning">
            <p>⚠️ Please enter your API key in Status tab first.</p>
        </div>
    <?php else: ?>
        
        <!-- Tabovi za dva dana -->
        <div class="odds-day-tabs">
            <button class="day-tab active" data-date="<?php echo $today; ?>">Today</button>
            <button class="day-tab" data-date="<?php echo $tomorrow; ?>">Tomorrow</button>
            <div class="date-picker-wrapper">
                <input type="date" id="odds-date-picker" class="regular-text" value="<?php echo $today; ?>">
                <button id="search-odds" class="button">Go</button>
            </div>
        </div>
        
        <!-- Kontejner za mečeve -->
        <div id="odds-matches-container">
            <div class="loading-odds"><span class="spinner is-active"></span> Loading matches...</div>
        </div>
        
    <?php endif; ?>
</div>