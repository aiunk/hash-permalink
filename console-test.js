var data = {
    action: wphpProBatch.action,
    nonce: wphpProBatch.nonce,
    offset: 0
};
jQuery.post(wphpProBatch.ajaxUrl, data, function(response) {
    console.log("AJAX Success:", response);
    alert("转换成功: " + JSON.stringify(response));
}).fail(function(xhr) {
    console.log("AJAX Failed:", xhr.responseText);
    alert("转换失败，请看控制台日志");
});
