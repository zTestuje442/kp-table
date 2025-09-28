(function($){
  // Tu można dodać dynamiczne przeliczenia np. cena/m2 = cena / powierzchnia.
  $(function(){
    var $area = $('#area'), $price = $('#price'), $ppm = $('#price_per_m2');
    function recalc(){
      var a = parseFloat($area.val() || '0'), p = parseFloat($price.val() || '0');
      if (a > 0) { $ppm.val( (p / a).toFixed(2) ); }
    }
    $area.on('input', recalc);
    $price.on('input', recalc);
  });
})(jQuery);
