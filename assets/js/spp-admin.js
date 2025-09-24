jQuery(document).ready(function($){
    // Namespaced JS
    if ( console && console.log ) {
        console.log("spp-admin loaded.");
    }

    // Example: on slug input, lowercase and sanitize basic spaces
    $('#cpt_slug, #tax_slug').on('input', function(){
        var v = $(this).val().toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-_]/g,'');
        $(this).val(v);
    });
});
