/**
 * Status Tab JavaScript
 */
jQuery(document).ready(function($) {
    
    // Čuvanje API ključa
    $('#save-api-key').on('click', function(e) {
        e.preventDefault();
        
        var api_key = $('#api_key').val();
        var $message = $('#save-message');
        
        if (!api_key) {
            alert('Please enter API key');
            return;
        }
        
        $.ajax({
            url: handicapper_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'handicapper_save_api_key',
                api_key: api_key,
                nonce: handicapper_ajax.nonce
            },
            beforeSend: function() {
                $('#save-api-key').prop('disabled', true).val('Saving...');
                $message.html('Saving...').css('color', '#2271b1');
            },
            success: function(response) {
                if (response.success) {
                    $message.html('✅ Saved successfully').css('color', '#008a20');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    $message.html('❌ ' + response.data).css('color', '#d63638');
                    $('#save-api-key').prop('disabled', false).val('Save API Key');
                }
            },
            error: function() {
                $message.html('❌ Error saving API key').css('color', '#d63638');
                $('#save-api-key').prop('disabled', false).val('Save API Key');
            }
        });
    });
    
    // Provera statusa - uvek proveravamo, server će vratiti grešku ako nema ključa
    $.ajax({
        url: handicapper_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'handicapper_get_api_status',
            nonce: handicapper_ajax.nonce
        },
        success: function(response) {
            if (response.success) {
                $('#connection-status').html('<p>✅ ' + response.data.connection + '</p>');
                $('#subscription-info').html('<p>📋 Plan: <strong>' + response.data.subscription + '</strong></p>');
                $('#api-usage').html('<p>📊 Requests today: <strong>' + response.data.usage + '</strong></p>');
            } else {
                // Ako nema ključa ili je greška, samo prikaži poruku
                $('#connection-status').html('<p>⚠️ ' + response.data + '</p>');
            }
        },
        error: function() {
            $('#connection-status').html('<p>❌ Error checking API status</p>');
        }
    });
    
    // Ručno osvežavanje
    $('#refresh-status').on('click', function() {
        location.reload();
    });
});