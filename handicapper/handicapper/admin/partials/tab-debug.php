<?php
$api_key = get_option('handicapper_api_key', '');
?>

<div class="handicapper-tab" id="tab-debug">
    
    <?php if (empty($api_key)): ?>
        <div class="notice notice-warning">
            <p>⚠️ Please enter your API key in Status tab first.</p>
        </div>
    <?php else: ?>
        
        <!-- Dugme za ručno učitavanje -->
        <div class="debug-section">
            <h3>Debug Controls</h3>
            <p>
                <button id="refresh-debug" class="button button-primary">Load Debug Data</button>
            </p>
            <p class="description">Click the button to load your followed items</p>
        </div>
        
        <!-- Followed Leagues -->
        <div class="debug-section">
            <h3>Followed Leagues</h3>
            <div id="followed-leagues-list">
                <p>Click "Load Debug Data" to view</p>
            </div>
        </div>
        
        <!-- Followed Bookmakers -->
        <div class="debug-section">
            <h3>Followed Bookmakers</h3>
            <div id="followed-bookmakers-list">
                <p>Click "Load Debug Data" to view</p>
            </div>
        </div>
        
        <!-- Followed Markets -->
        <div class="debug-section">
            <h3>Followed Markets</h3>
            <div id="followed-markets-list">
                <p>Click "Load Debug Data" to view</p>
            </div>
        </div>
        
        <!-- Followed SubMarkets -->
        <div class="debug-section">
            <h3>Followed Sub-Markets</h3>
            <div id="followed-submarkets-list">
                <p>Click "Load Debug Data" to view</p>
            </div>
        </div>
        
        <div class="debug-section">
            <h3>Debug Information</h3>
            <div id="debug-info">
                <table class="widefat">
                    <tr>
                        <td>API Key:</td>
                        <td><?php echo substr($api_key, 0, 10); ?>...</td>
                    </tr>
                    <tr>
                        <td>WordPress Version:</td>
                        <td><?php echo get_bloginfo('version'); ?></td>
                    </tr>
                    <tr>
                        <td>PHP Version:</td>
                        <td><?php echo phpversion(); ?></td>
                    </tr>
                    <tr>
                        <td>Plugin Version:</td>
                        <td>1.0.0</td>
                    </tr>
                </table>
            </div>
        </div>
        
    <?php endif; ?>
</div>