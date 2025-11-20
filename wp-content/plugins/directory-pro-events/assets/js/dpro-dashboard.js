(function(){
  const D = window.DPRO_DASH || {};
  document.addEventListener('DOMContentLoaded', function(){
    // Register scanner service worker for offline caching
    if ('serviceWorker' in navigator) { navigator.serviceWorker.register(D.rest_root + 'wp-content/plugins/directory-pro-events/assets/js/dpro-scanner-sw.js').then(()=> console.log('DPRO SW registered')).catch(()=>{}); }

    // Tabs
    const tabs = document.querySelectorAll('.dpro-dash-tab');
    const panes = document.querySelectorAll('.dpro-dash-pane');
    const breadcrumb = document.querySelector('.dpro-breadcrumb-current');
    function setActive(id){
      tabs.forEach(t=> t.classList.toggle('active', t.dataset.tab===id));
      panes.forEach(p=> p.style.display = (p.dataset.pane===id ? 'block' : 'none'));
      if (breadcrumb) breadcrumb.textContent = tabs && Array.from(tabs).find(t=>t.dataset.tab===id)?.textContent || id;
    }
    if(tabs.length){
      tabs.forEach(t=> t.addEventListener('click', ()=> setActive(t.dataset.tab)));
      setActive('my-events');
    }
    // Create event button
    document.body.addEventListener('click', function(e){
      const t = e.target;
      if (t.closest && t.closest('.dpro-create-event')) setActive('create-event');
      if (t.matches('.dpro-open-scanner')) window.open(t.dataset.href || '/?dpro_scanner=1','_blank');
    });

    // Wizard logic
    const form = document.getElementById('dpro-wizard-form');
    if (form){
      let step = 1;
      const total = 5;
      const showStep = (s)=>{
        form.querySelectorAll('.wizard-pane').forEach(p=> p.style.display = p.dataset.step==s ? 'block' : 'none');
        form.querySelectorAll('.dpro-wizard-steps .step').forEach(st=> st.classList.toggle('active', st.dataset.step==s));
        // update controls visibility
        document.querySelectorAll('.dpro-prev-step').forEach(b=> b.style.display = s>1 ? 'inline-block' : 'none');
        document.querySelectorAll('.dpro-next-step').forEach(b=> b.textContent = s<total ? 'Next' : 'Review');
      };
      showStep(step);
      document.querySelectorAll('.dpro-next-step').forEach(b=> b.addEventListener('click', function(){
        if (step<total) {
          step++; showStep(step);
        } else {
          // build review
          const review = document.getElementById('dpro-review');
          review.innerHTML = '<strong>' + (form.querySelector('[name=\"post_title\"]').value || 'Untitled') + '</strong><p>' + (form.querySelector('[name=\"post_content\"]').value || '') + '</p>';
          showStep(step);
        }
      }));
      document.querySelectorAll('.dpro-prev-step').forEach(b=> b.addEventListener('click', function(){ if (step>1){ step--; showStep(step);} }));

      // Add tier button
      document.querySelectorAll('.dpro-add-tier').forEach(btn=> btn.addEventListener('click', function(){
        const container = document.getElementById('ticket-tiers');
        const idx = container.querySelectorAll('.tier').length;
        const div = document.createElement('div'); div.className='tier';
        div.innerHTML = '<label>Tier Name<br/><input name="tiers['+idx+'][name]" /></label><label>Price<br/><input name="tiers['+idx+'][price]" type="number" step="0.01"/></label><label>Stock<br/><input name="tiers['+idx+'][stock]" type="number" /></label>';
        container.appendChild(div);
      }));

      // Featured image preview
      const featured = document.getElementById('dpro-featured');
      const preview = document.getElementById('dpro-featured-preview');
      if (featured && preview){
        featured.addEventListener('change', function(ev){
          preview.innerHTML='';
          const f = ev.target.files && ev.target.files[0];
          if (f){
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            preview.appendChild(img);
          }
        });
      }

      // Gallery via wp.media (if wp is loaded)
      const galleryBtn = document.getElementById('dpro-gallery-uploader');
      const galleryList = document.getElementById('dpro-gallery-list');
      let gallerySelection = [];
      if (galleryBtn && window.wp && wp.media){
        galleryBtn.addEventListener('click', function(ev){
          ev.preventDefault();
          const frame = wp.media({ title: 'Select Images', button: { text: 'Select' }, multiple: true });
          frame.on('select', function(){
            const selection = frame.state().get('selection').toArray();
            gallerySelection = selection.map(s=> s.toJSON());
            galleryList.innerHTML='';
            gallerySelection.forEach(i=>{
              const img = document.createElement('img'); img.src = i.sizes && i.sizes.thumbnail ? i.sizes.thumbnail.url : i.url;
              galleryList.appendChild(img);
            });
            // store ids in a hidden input
            let hid = form.querySelector('input[name=\"gallery_ids\"]');
            if (!hid){ hid = document.createElement('input'); hid.type='hidden'; hid.name='gallery_ids'; form.appendChild(hid); }
            hid.value = gallerySelection.map(i=>i.id).join(',');
          });
          frame.open();
        });
      } else if (galleryBtn){
        // fallback: inform user WP media unavailable
        galleryBtn.addEventListener('click', function(){ alert('Media library not available'); });
      }

      // Autosave draft (AJAX every 20s if changes)
      let autosaveTimer = null;
      const status = document.querySelector('.dpro-autosave-status');
      const autosave = ()=>{
        if (!form) return;
        const fd = new FormData();
        fd.append('action','dpro_autosave_event');
        fd.append('nonce', form.querySelector('[name=\"dpro_autosave_nonce\"]').value || '');
        // gather a subset of fields
        ['post_title','post_content','start','end','capacity'].forEach(k=>{ const el=form.querySelector('[name=\"'+k+'\"]'); if(el) fd.append(k, el.value); });
        fetch(D.ajax_url, { method:'POST', body:fd, credentials:'same-origin' }).then(r=>r.json()).then(j=>{
          if (j && j.success) { if (status) status.textContent = 'Draft saved'; setTimeout(()=>{ if(status) status.textContent='';},2000); }
        }).catch(()=>{ if (status) status.textContent='Auto-save failed'; });
      };
      form.addEventListener('input', function(){ if (autosaveTimer) clearTimeout(autosaveTimer); autosaveTimer = setTimeout(autosave, 25000); });
    }

    // Chart.js dynamic loading and rendering
    function loadChartJsAndRender(){
      if (window.Chart) return Promise.resolve();
      return new Promise((resolve, reject)=>{
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/chart.js';
        s.onload = ()=> resolve();
        s.onerror = ()=> reject();
        document.head.appendChild(s);
      });
    }
    const analyticsPane = document.querySelector('[data-pane=\"analytics\"]');
    if (analyticsPane){
      analyticsPane.addEventListener('click', function(){
        // lazy-load charts when user opens analytics
        if (!analyticsPane.dataset.loaded){
          loadChartJsAndRender().then(()=>{
            // fetch analytics via REST route
            const restUrl = (D.rest_root || '') + 'dpro-events/v1/vendor/analytics?user_id=' + (D.user_id || '');
            fetch(restUrl, { headers:{ 'X-WP-Nonce': D.nonce } }).then(r=>r.json()).then(data=>{
              // render charts if data present
              const salesCtx = document.getElementById('dpro-chart-sales');
              const revCtx = document.getElementById('dpro-chart-revenue');
              const labels = data.labels || [];
              const tickets = data.tickets || [];
              const revenue = data.revenue || [];
              if (window.Chart && salesCtx){
                new Chart(salesCtx.getContext('2d'), { type:'line', data:{ labels:labels, datasets:[{ label:'Tickets Sold', data:tickets, fill:false }] }, options:{} });
              }
              if (window.Chart && revCtx){
                new Chart(revCtx.getContext('2d'), { type:'line', data:{ labels:labels, datasets:[{ label:'Revenue', data:revenue, fill:false }] }, options:{} });
              }
            });
            analyticsPane.dataset.loaded = '1';
          }).catch(()=>{ console.warn('Chart.js failed to load'); });
        }
      });
    }

    // Delete event quick action (AJAX)
    document.body.addEventListener('click', function(e){
      const t = e.target;
      if (t.matches('.dpro-delete')){
        const id = t.dataset.id;
        if (!confirm('Delete this event?')) return;
        const fd = new FormData(); fd.append('action','dpro_delete_event'); fd.append('event_id', id); fd.append('nonce', D.nonce);
        fetch(D.ajax_url, { method:'POST', body:fd, credentials:'same-origin' }).then(r=>r.json()).then(j=>{
          if (j && j.success){ t.closest('.dpro-event-card').remove(); }
          else alert('Delete failed');
        });
      }
    });

    // Infinite scroll / Load more (placeholder)
    const loadMore = document.querySelector('.dpro-load-more');
    if (loadMore){
      loadMore.addEventListener('click', function(){
        loadMore.textContent = 'Loading...';
        setTimeout(()=>{ loadMore.textContent = 'Load more'; alert('Load more sample - implement REST pagination'); }, 800);
      });
    }
  });
})();


    // Offline scan caching (store scans in localStorage when offline)
    function saveScanLocally(scan) {
      try { const key = 'dpro_scans_cache'; const arr = JSON.parse(localStorage.getItem(key) || '[]'); arr.push(scan); localStorage.setItem(key, JSON.stringify(arr)); } catch(e){}
    }
    function syncScans() {
      try {
        const key = 'dpro_scans_cache'; const arr = JSON.parse(localStorage.getItem(key) || '[]');
        if (!arr.length) return;
        fetch(D.rest_root + 'dpro-events/v1/vendor/scan-sync', { method:'POST', headers:{ 'Content-Type':'application/json','X-WP-Nonce': D.nonce }, body: JSON.stringify({scans: arr}) }).then(r=>r.json()).then(j=>{ if (j.success) localStorage.removeItem(key); }).catch(()=>{});
      } catch(e){}
    }
    // try sync on load
    window.addEventListener('online', syncScans);
    syncScans();
