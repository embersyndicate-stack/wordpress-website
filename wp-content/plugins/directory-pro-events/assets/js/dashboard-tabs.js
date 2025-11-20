jQuery(document).ready(function($){
    function showTab(tab) {
        $('.dpro-dashboard-tabs li').removeClass('active').attr('aria-selected','false');
        $('.dpro-dashboard-tabs li[data-tab="'+tab+'"]').addClass('active').attr('aria-selected','true');
        $('.dpro-dashboard-tabpane').hide();
        if (tab === 'settings') {
            $('#dpro-dashboard-settings').show();
        } else {
            $('#dpro-tab-' + tab).show();
        }
    }

    // Init
    var $active = $('.dpro-dashboard-tabs li.active');
    var init = $active.data('tab') || $('.dpro-dashboard-tabs li').first().data('tab');
    showTab(init);

    // Click handler
    $('.dpro-dashboard-tabs').on('click', 'li', function(e){
        var tab = $(this).data('tab');
        showTab(tab);
    });

    // Keyboard nav (left/right)
    $('.dpro-dashboard-tabs').on('keydown', 'li', function(e){
        var $items = $('.dpro-dashboard-tabs li');
        var idx = $items.index(this);
        if (e.key === 'ArrowRight') { idx = (idx + 1) % $items.length; $items.eq(idx).focus().click(); }
        if (e.key === 'ArrowLeft') { idx = (idx - 1 + $items.length) % $items.length; $items.eq(idx).focus().click(); }
    });

    // Save payment settings via AJAX (delegated)
    $(document).on('click', '#dpro-save-payments', function(e){
        e.preventDefault();
        var $form = $('#dpro-payment-settings-form');
        var data = $form.serialize();
        data += '&action=dpro_save_user_payments';
        $.post(dpro_ajax.ajax_url, data, function(resp){
            $('#dpro-payment-save-msg').html(resp.data || resp);
        }).fail(function(xhr){
            var msg = 'Error saving settings.';
            if (xhr.responseJSON && xhr.responseJSON.data) msg = xhr.responseJSON.data;
            $('#dpro-payment-save-msg').html(msg);
        });
    });

    // Test payflow - simulate a sandbox charge (no real gateway call)
    $(document).on('click', '#dpro-test-payflow', function(e){
        e.preventDefault();
        var $btn = $(this);
        $btn.attr('disabled', 'disabled').text('Testing...');
        $.post(dpro_ajax.ajax_url, { action: 'dpro_test_payflow' }, function(resp){
            alert(resp.data || resp);
            $btn.removeAttr('disabled').text('Test Payflow (Sandbox)');
        }).fail(function(){ alert('Test failed'); $btn.removeAttr('disabled').text('Test Payflow (Sandbox)'); });
    });
});
