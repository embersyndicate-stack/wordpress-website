(function(){
  function qs(s, ctx){return (ctx||document).querySelector(s);}
  function qsa(s, ctx){return Array.from((ctx||document).querySelectorAll(s));}
  function initSeatmapBuilder(modal){
    if (!modal) return;
    var wrap = qs('.dpro-seatmap-builder', modal);
    if (wrap) return;
    wrap = document.createElement('div'); wrap.className='dpro-seatmap-builder';
    wrap.innerHTML = '<label>Rows: <input type="number" name="rows" value="5" min="1" /></label> <label>Cols: <input type="number" name="cols" value="8" min="1" /></label> <button class="dpro-build-seatmap button">Build</button> <div class="dpro-seatmap-grid" style="margin-top:12px;"></div> <p><button class="dpro-save-seatmap button">Save Seatmap</button></p>';
    modal.querySelector('.dpro-modal-inner').appendChild(wrap);
    var grid = wrap.querySelector('.dpro-seatmap-grid');
    function build(r,c){
      grid.innerHTML='';
      for(var i=0;i<r;i++){
        var row = document.createElement('div'); row.className='dpro-seat-row';
        for(var j=0;j<c;j++){
          var cell = document.createElement('button'); cell.type='button'; cell.className='dpro-seat-cell'; cell.dataset.r=i; cell.dataset.c=j; cell.textContent=(i+1)+'-'+(j+1);
          cell.addEventListener('click', function(){ this.classList.toggle('active'); });
          row.appendChild(cell);
        }
        grid.appendChild(row);
      }
    }
    wrap.querySelector('.dpro-build-seatmap').addEventListener('click', function(){
      var r = parseInt(wrap.querySelector('input[name="rows"]').value)||5;
      var c = parseInt(wrap.querySelector('input[name="cols"]').value)||8;
      build(r,c);
    });
    wrap.querySelector('.dpro-save-seatmap').addEventListener('click', function(){
      var rows = wrap.querySelectorAll('.dpro-seat-row');
      var out = { rows: rows.length, cols: rows[0] ? rows[0].children.length : 0, seats: [] };
      rows.forEach(function(row,i){
        Array.from(row.children).forEach(function(cell,j){
          if (cell.classList.contains('active')) out.seats.push({ r:i, c:j, id: (i+1)+'-'+(j+1) });
        });
      });
      // put into seatmap_json textarea in modal
      var txt = modal.querySelector('textarea[name="seatmap_json"]');
      if (txt) txt.value = JSON.stringify(out);
      alert('Seatmap saved to the form. Save the event to persist.');
    });
    // initial build
    build(5,8);
  }

  document.addEventListener('click', function(e){
    var btn = e.target.closest && e.target.closest('.dpro-open-seatmap');
    if (btn){
      var modal = document.getElementById('dpro-event-modal');
      if (modal) initSeatmapBuilder(modal);
    }
  });
})();