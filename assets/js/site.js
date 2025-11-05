document.addEventListener('DOMContentLoaded', () => {
  const mainInput = document.getElementById('searchInput');
  const navInput = document.getElementById('navSearch');
  const list = document.getElementById('bureauList');
  const emptyState = document.getElementById('emptyState');

  // unified search function
  function performSearch(query, filters = {}) {
    if(!list) return;
    const items = Array.from(list.querySelectorAll('.bureau-item'));
    const q = (query || '').trim().toLowerCase();
    let visible = 0;
    items.forEach(item => {
      const text = (item.dataset.search || '').toLowerCase();
      let show = !q || text.includes(q);

      // numeric rate filter
      const rateRaw = item.dataset.rate !== undefined ? parseFloat(item.dataset.rate) : NaN;
      if (show && (filters.minRate !== null || filters.maxRate !== null)) {
        if (!isNaN(rateRaw)) {
          if (filters.minRate !== null && rateRaw < filters.minRate) show = false;
          if (filters.maxRate !== null && rateRaw > filters.maxRate) show = false;
        } else {
          show = false;
        }
      }

      // fee-free filter
      if (show && filters.feeFree) {
        const feeText = (item.dataset.fee || '').trim();
        if (feeText !== '' && feeText.toLowerCase() !== 'no fee' && feeText !== '0' && feeText !== '0.00') show = false;
      }

      // fast pickup
      if (show && filters.fastPickup) {
        if (item.dataset.fast !== '1') show = false;
      }

      item.style.display = show ? '' : 'none';
      if (show) visible++;
    });

    if (emptyState) emptyState.style.display = visible === 0 ? 'block' : 'none';
  }

  // build filters from UI
  function readFiltersFromUI() {
    const min = parseFloat(document.getElementById('minRate')?.value || '');
    const max = parseFloat(document.getElementById('maxRate')?.value || '');
    return {
      minRate: Number.isFinite(min) ? min : null,
      maxRate: Number.isFinite(max) ? max : null,
      feeFree: !!document.getElementById('feeFree')?.checked,
      fastPickup: !!document.getElementById('fastPickup')?.checked
    };
  }

  // exposed functions for header actions
  window.applyAdvancedFilters = function(fromNav = false) {
    const q = fromNav ? (navInput?.value || '') : (mainInput?.value || '');
    const filters = readFiltersFromUI();
    // keep both inputs in sync
    if (mainInput && navInput) { mainInput.value = q; navInput.value = q; }
    performSearch(q, filters);
    // close bootstrap dropdown if open (optional)
    const advBtn = document.getElementById('advancedFiltersBtn');
    if (advBtn) {
      const drp = bootstrap.Dropdown.getInstance(advBtn);
      if (drp) drp.hide();
    }
  };

  window.clearAdvancedFilters = function() {
    ['minRate','maxRate','feeFree','fastPickup'].forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      if (el.type === 'checkbox') el.checked = false;
      else el.value = '';
    });
    // re-run search with cleared filters
    const q = mainInput?.value || navInput?.value || '';
    performSearch(q, {});
  };

  // sync typing between nav & main
  if (mainInput && navInput) {
    mainInput.addEventListener('input', () => { navInput.value = mainInput.value; performSearch(mainInput.value, readFiltersFromUI()); });
    navInput.addEventListener('input', () => { /* wait for user to submit advanced or press search */ });
  } else if (mainInput) {
    mainInput.addEventListener('input', () => performSearch(mainInput.value, readFiltersFromUI()));
  }

  // first-run: apply any persisted currency/theme and run empty search to show all
  performSearch('', {});
});

/* ----- Navbar helpers & theme toggle ----- */
(function(){
  // sync nav search to main search
  window.syncNavSearch = function() {
    const nav = document.getElementById('navSearch');
    const main = document.getElementById('searchInput');
    if(!nav || !main) return;
    main.value = nav.value;
    main.dispatchEvent(new Event('input', { bubbles: true }));
    // scroll to main search in case user is on another section
    main.scrollIntoView({ behavior: 'smooth', block: 'center' });
  };

  // copy main search -> nav when typing main input (keeps states in sync)
  document.addEventListener('DOMContentLoaded', ()=> {
    const nav = document.getElementById('navSearch');
    const main = document.getElementById('searchInput');
    if(nav && main){
      main.addEventListener('input', ()=> { nav.value = main.value; });
      nav.addEventListener('input', ()=> { /* live typing handled on submit */ });
    }

    // Theme toggle
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const preferred = localStorage.getItem('fxlink-theme') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    const applyTheme = (t) => {
      if(t === 'dark'){
        document.documentElement.classList.add('dark');
        if(themeIcon) { themeIcon.className = 'fa fa-moon'; }
        if(themeToggle) themeToggle.setAttribute('aria-pressed','true');
      } else {
        document.documentElement.classList.remove('dark');
        if(themeIcon) { themeIcon.className = 'fa fa-sun'; }
        if(themeToggle) themeToggle.setAttribute('aria-pressed','false');
      }
      localStorage.setItem('fxlink-theme', t);
    };
    applyTheme(preferred);

    if(themeToggle){
      themeToggle.addEventListener('click', ()=> {
        const now = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
        applyTheme(now);
      });
    }

    // currency selector (demo-only: just stores selection)
    const cur = document.getElementById('currencySelect');
    if(cur){
      const saved = localStorage.getItem('fxlink-currency');
      if(saved) cur.value = saved;
      cur.addEventListener('change', ()=> { localStorage.setItem('fxlink-currency', cur.value); });
    }
  });

  document.addEventListener('DOMContentLoaded', ()=> {
    // add button or auto request location when user enters amount
    const geoBtn = document.getElementById('getLocationBtn');
    if (geoBtn) {
      geoBtn.addEventListener('click', ()=> {
        if (!navigator.geolocation) return alert('Geolocation not supported');
        navigator.geolocation.getCurrentPosition(pos => {
          const q = new URLSearchParams(window.location.search);
          q.set('lat', pos.coords.latitude);
          q.set('lng', pos.coords.longitude);
          // keep any existing amount/from/to
          window.location.search = q.toString();
        }, err => alert('Location denied or unavailable'));
      });
    }

    // inline locate button (for mobile)
    const inline = document.getElementById('locateBtnInline');
    if (inline) inline.addEventListener('click', () => document.getElementById('locateBtn')?.click());
  });
})();