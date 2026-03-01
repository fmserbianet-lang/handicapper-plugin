<?php
$api_key = get_option('handicapper_api_key', '');
?>

<div class="handicapper-tab" id="tab-status">
    
    <!-- API Key Form -->
    <div class="api-key-form">
        <h2>API Configuration</h2>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="api_key">API Key</label>
                </th>
                <td>
                    <input type="text" 
                           id="api_key" 
                           value="<?php echo esc_attr($api_key); ?>" 
                           class="regular-text" 
                           placeholder="Enter your API-Football key">
                    <p class="description">
                        Get your API key from <a href="https://dashboard.api-football.com" target="_blank">api-football.com</a>
                    </p>
                </td>
            </tr>
        </table>
        
        <p>
            <button id="save-api-key" class="button button-primary">Save API Key</button>
            <span id="save-message" style="margin-left: 10px;"></span>
        </p>
    </div>
    
    <?php if (empty($api_key)): ?>
        <div class="notice notice-warning">
            <p>⚠️ Please enter your API key to check connection status.</p>
        </div>
    <?php else: ?>
        
        <h2>Connection Status</h2>
        
        <div class="status-card">
            <h3>API Connection</h3>
            <div id="connection-status">
                <p><span class="spinner is-active"></span> Checking connection...</p>
            </div>
        </div>
        
        <div class="status-card">
            <h3>Subscription Plan</h3>
            <div id="subscription-info">
                <p>Loading...</p>
            </div>
        </div>
        
        <div class="status-card">
            <h3>API Usage (24h)</h3>
            <div id="api-usage">
                <p>Loading...</p>
            </div>
        </div>
        
        <p>
            <button id="refresh-status" class="button">Refresh Status</button>
        </p>
        
    <?php endif; ?>
</div>