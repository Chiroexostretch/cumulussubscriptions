$(window).on('ajaxUpdateComplete', function(event, context) {
    if (context.handler == "onRefreshSummary") {
        return;
    }
    var form = $("#order-summary").closest('form');
    form.request('onRefreshSummary');
});
