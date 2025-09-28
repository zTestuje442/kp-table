(function ($) {
  'use strict';

  // ---------- MODAL ----------
  function openModal(title, html) {
    var $modal = $('#met-modal');
    $modal.find('#met-modal-title').text(title);
    $modal.find('.met-modal__content').html(html);
    $modal.attr('aria-hidden', 'false');
  }
  function closeModal() {
    $('#met-modal').attr('aria-hidden', 'true');
  }

  $(document).on('click', '[data-met-close]', closeModal);
  $(document).on('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  // Historia ceny
  $(document).on('click', '[data-met-price-history]', function () {
    var id = $(this).data('id');
    $.get(MET_AJAX.url, { action: 'met_get_price_history', id: id, nonce: MET_AJAX.nonce })
      .done(function (res) {
        if (!res.success) return;
        var rows = res.data.rows || [];
        var fmt = new Intl.NumberFormat();
        var html = '';
        if (rows.length) {
          html += '<table><thead><tr><th>Data</th><th>Cena</th></tr></thead><tbody>';
          rows.forEach(function (r) {
            html += '<tr><td>' + r.changed_at + '</td><td>' + fmt.format(r.price) + ' zł</td></tr>';
          });
          html += '</tbody></table>';
        } else {
          html = '<p>Brak historii zmian ceny.</p>';
        }
        openModal(res.data.title, html);
      });
  });

  // Szczegóły oferty
  $(document).on('click', '[data-met-offer]', function () {
    var id = $(this).data('id');
    $.get(MET_AJAX.url, { action: 'met_get_offer_info', id: id, nonce: MET_AJAX.nonce })
      .done(function (res) {
        if (!res.success) return;
        openModal(res.data.title, res.data.html || '<p>Brak dodatkowych informacji.</p>');
      });
  });

  // ---------- FILTROWANIE + SORTOWANIE ----------
  $(function () {
    var $table = $('#met-estates-table');
    if (!$table.length) return;

    var $tbody = $table.find('tbody');
    var $rows  = $tbody.find('tr');

    // Jeden suwak: "Cena do" (min z atrybutu min)
    var $max    = $('#met-price-max');
    var $maxLbl = $('#met-price-max-label');

    // Dodatkowe pola
    var $house  = $('#met-filter-house');
    var $rooms  = $('#met-filter-rooms');
    var $status = $('#met-filter-status');

    var fmt = new Intl.NumberFormat(); // do etykiety suwaka

    function toNum(v){
      if (v === undefined || v === null || v === '') return NaN;
      if (typeof v === 'number') return v;
      // obsłuż PL format: spacje/cienkie spacje, przecinek jako separator dziesiętny
      var s = String(v).replace(/\s| |&nbsp;| /g, '').replace(/[^\d,.\-]/g, '');
      // jeśli zawiera przecinek i nie kropkę -> traktuj przecinek jako separator dziesiętny
      if (s.indexOf(',') > -1 && s.indexOf('.') === -1) s = s.replace(',', '.');
      return parseFloat(s);
    }

    function updateMaxLabel(){
      var v = toNum($max.val());
      if (isFinite(v)) $maxLbl.text(fmt.format(v) + ' zł');
    }

    function filter(){
      var minV = toNum($max.attr('min'));   // dolny próg z atrybutu min
      var maxV = toNum($max.val());         // górny próg z suwaka
      var qHouse  = ($house.val() || '').toLowerCase();
      var qRooms  = ($rooms.val() || '').toLowerCase();
      var qStatus = $status.val();

      $rows.each(function(){
        var $r = $(this);
        var price  = toNum($r.data('price'));
        var house  = String($r.data('house') || '').toLowerCase();
        var rooms  = String($r.data('rooms') || '').toLowerCase();
        var status = String($r.data('status') || '');

        var okPrice  = (!isFinite(minV) || price >= minV) && (!isFinite(maxV) || price <= maxV);
        var okHouse  = !qHouse || house.indexOf(qHouse) !== -1;
        var okRooms  = !qRooms || rooms.indexOf(qRooms) !== -1;
        var okStatus = (qStatus === 'all') || (status === qStatus);

        $r.toggle( okPrice && okHouse && okRooms && okStatus );
      });
    }

    // Inicjalizacja etykiety i filtr
    updateMaxLabel();
    filter();

    // Zdarzenia filtrów
    $max.on('input change', function(){ updateMaxLabel(); filter(); });
    $house.on('input', filter);
    $rooms.on('input', filter);
    $status.on('change', filter);

    // ---------- SORTOWANIE po kliknięciu nagłówka ----------
    var $ths = $table.find('thead th');
    $ths.each(function(i){ $(this).addClass('met-sortable').attr('data-index', i).data('order', 'none'); });

    function cellValue(rowEl, idx){
      var $r = $(rowEl);
      switch (idx) {
        case 0:  return String($r.data('house') || '');
        case 1:  return toNum($r.find('td').eq(1).text());            // Powierzchnia
        case 2:  return toNum($r.find('td').eq(2).text());            // Pow. balkonu
        case 3:  return toNum($r.find('td').eq(3).text());            // Ogród
        case 4:  return toNum($r.data('rooms'));                      // Pokoje
        case 5:  return toNum($r.data('price'));                      // Cena
        case 6:  return toNum($r.data('price-m2'));                   // Cena/m2
        case 7:  return $r.find('td').eq(7).text().trim();            // Oferta (tekst przycisku)
        case 8:  return String($r.data('status') || '');              // Status
        case 9:  return $r.find('td').eq(9).text().trim();            // Karta
        default: return $r.find('td').eq(idx).text().trim();
      }
    }

    var collator = new Intl.Collator('pl', { numeric: true, sensitivity: 'base' });

    $table.find('thead').on('click', 'th', function(){
      var $th = $(this);
      var idx = +$th.data('index') || 0;

      // przełącz kierunek: none -> asc -> desc -> asc ...
      var current = $th.data('order') || 'none';
      var order = (current === 'asc') ? 'desc' : 'asc';

      // reset klas i znaczników
      $ths.removeClass('met-sorted-asc met-sorted-desc').data('order', 'none');
      $th.addClass(order === 'asc' ? 'met-sorted-asc' : 'met-sorted-desc').data('order', order);

      // sortuj widoczne wiersze (zachowaj niewidoczne na końcu w niezmienionej kolejności)
      var rows = $rows.get();
      rows.sort(function(a, b){
        var va = cellValue(a, idx);
        var vb = cellValue(b, idx);
        var na = typeof va === 'number' && isFinite(va);
        var nb = typeof vb === 'number' && isFinite(vb);

        if (na && nb) return order === 'asc' ? va - vb : vb - va;
        return order === 'asc' ? collator.compare(String(va), String(vb))
                               : collator.compare(String(vb), String(va));
      });

      $.each(rows, function(_, row){ $tbody.append(row); });
    });
  });

})(jQuery);
