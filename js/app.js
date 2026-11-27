/* ============================================================
   app.js: user actions, cross-tab sync and start-up
   ============================================================ */
function toast(msg, go){
  const box = document.getElementById('toasts'), el = document.createElement('div');
  el.className = 'toast'; el.setAttribute('role','status');
  el.innerHTML = `<span>${msg}</span>${go && ui.screen==='app' ? `<button class="btn sm">View</button>` : ''}`;
  const btn = el.querySelector('button');
  if (btn) btn.onclick = () => { openRole(go[0], go[1]); el.remove(); };
  box.appendChild(el);
  while (box.children.length > 2) box.firstChild.remove();
  setTimeout(() => el.remove(), 7000);
}
const warn = msg => toast('⚠ ' + msg);

function defaultUI(){
  return {screen:'login', role:null, farmId:'F1', buyerId:'B6', pickFarm:'F1', pickBuyer:'B6',
          pages:{farmer:'today', buyer:'shop', logistics:'run', admin:'overview'},
          crop:'all', pickup:'door', pay:'fpx', modal:null, drawer:false, tour:null, seenLog:0, chatWith:null};
}
function openRole(role, page){
  ui.screen = 'app'; ui.role = role; if (page) ui.pages[role] = page;
  ui.modal = null; render(); window.scrollTo(0,0);
}

/* ---------- saving: shared data only when it changed (avoids echo between tabs) ---------- */
let lastSaved = '', pendingRemote = false;
function persist(){
  const js = JSON.stringify(state);
  if (js !== lastSaved){ Store.save(state); lastSaved = js; }
  TabStore.save(ui);
}
function onRemoteChange(){
  if (ui.modal){ pendingRemote = true; return; }   // a form is open in a dialog: update after it closes
  applyRemote();
}
function applyRemote(){
  const s = Store.load(); pendingRemote = false;
  if (!s) return;
  state = s; lastSaved = JSON.stringify(state);
  if (ui.screen==='app' && !(ui.role==='farmer' ? farm(ui.farmId) : ui.role==='buyer' ? buyer(ui.buyerId) : true)) ui.screen = 'login';
  // keep whatever the user is typing (e.g. a chat message) through the refresh
  const a = document.activeElement, keep = a && a.closest('#app') && (a.id || a.name) ?
    {sel: a.id ? '#'+CSS.escape(a.id) : `form[data-form="${a.form && a.form.dataset.form}"] [name="${a.name}"]`, val:a.value, pos:a.selectionStart} : null;
  render();
  if (keep){ const el = document.querySelector(keep.sel);
    if (el){ el.value = keep.val; el.focus(); try { el.setSelectionRange(keep.pos, keep.pos); } catch(e){} } }
}

/* ---------- small photo for complaints (kept small so it fits in browser storage) ---------- */
function shrinkPhoto(file){
  return new Promise(res => {
    if (!file || !file.size) return res(null);
    const img = new Image(), url = URL.createObjectURL(file);
    img.onload = () => { const k = Math.min(1, 240/Math.max(img.width, img.height)), c = document.createElement('canvas');
      c.width = Math.round(img.width*k); c.height = Math.round(img.height*k);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(url); res(c.toDataURL('image/jpeg', 0.6)); };
    img.onerror = () => res(null); img.src = url;
  });
}

const ACT = {
  login: v => { if (v==='farmer') ui.farmId = ui.pickFarm; if (v==='buyer') ui.buyerId = ui.pickBuyer; openRole(v); },
  logout: () => { ui.screen = 'login'; ui.modal = null; render(); window.scrollTo(0,0); },
  home: () => openRole(ui.role, PAGES[ui.role][0][0]),
  how: () => { ui.screen = 'how'; render(); window.scrollTo(0,0); },
  info: () => { ui.modal = {type:'info'}; render(); },
  page: v => openRole(ui.role, v),
  next: () => { const r = nextStep(); render(); if (ui.tour===null) toast(r.msg, r.go); },
  reset: () => { state = seed(); ui.chatWith = null; render(); toast('Demo data reset for all tabs.'); },
  drawer: () => { ui.drawer = !ui.drawer; ui.seenLog = state.log.length; render(); },
  crop: v => { ui.crop = v; render(); },

  addCart: v => {
    const l = listing(v), kg = Math.round(Number(document.getElementById('q-'+v).value));
    if (!(kg >= l.moq)) return warn(`This farm's minimum (MOQ) is ${l.moq} kg.`);
    const cart = state.carts[ui.buyerId] = state.carts[ui.buyerId] || [];
    const ex = cart.find(i => i.listingId===v && !i.pkg), total = kg + (ex ? ex.kg : 0);
    if (total > l.readyKg) return warn(`Only ${l.readyKg} kg ready in the field.`);
    if (ex) ex.kg = total; else cart.push({listingId:v, kg});
    render(); toast(`Added ${kg} kg ${CROPS[l.crop].n}.`);
  },
  addPkg: v => {
    const date = orderDate(), items = [], miss = [];
    PACKAGES[v].items.forEach(([c,kg]) => {    // cheapest safe farm(s) for each item, without reserving stock yet
      let need = kg;
      state.listings.filter(l => l.crop===c && onSale(l,date)).sort((a,b) => a.price-b.price).forEach(l => {
        if (need<=0) return; const take = Math.min(need, l.readyKg); if (take<=0) return; items.push({listingId:l.id, kg:take, pkg:v}); need -= take; });
      if (need>0) miss.push(CROPS[c].n);
    });
    if (miss.length) return warn(`${PACKAGES[v].name} is not available: not enough ${miss.join(', ')}.`);
    (state.carts[ui.buyerId] = state.carts[ui.buyerId] || []).push(...items);
    render(); toast(`${PACKAGES[v].name} added (${items.length} items from ${new Set(items.map(i=>listing(i.listingId).farmId)).size} farms).`);
  },
  rmCart: v => { state.carts[ui.buyerId].splice(Number(v),1); render(); },
  placeOrder: () => {
    const b = buyer(ui.buyerId), cart = state.carts[b.id]||[], date = orderDate();
    for (const i of cart){ const l = listing(i.listingId);
      if (i.kg > l.readyKg || !farm(l.farmId).verified) return warn(`${farm(l.farmId).name} ${CROPS[l.crop].n} is no longer available in that amount.`);
      if (phiBlock(l.farmId,l.crop,addDays(date,-1))) return warn(`${farm(l.farmId).name} ${CROPS[l.crop].n} is in its spraying safety period.`); }
    const lines = cart.map(i => { const l = listing(i.listingId); l.readyKg -= i.kg; return {listingId:l.id, farmId:l.farmId, crop:l.crop, kg:i.kg, price:l.price, scans:[], pkg:i.pkg}; });
    const o = newOrder(b.id, date, 'one-off', lines, {pay:ui.pay, pickup:ui.pickup});
    state.carts[b.id] = [];
    log('Buyer', `${b.name} placed order ${o.id}: ${kgf(orderKg(o))}, ${rm(bill(o).total)} for ${fd(date)} (${PAY_METHODS[o.pay]}, ${o.pickup==='hub'?'hub collection':'to premises'}).`);
    openRole('buyer','orders'); toast(`Order ${o.id} placed for ${fd(date)}. Charged at cut-off.`);
  },
  subToggle: v => { const s = state.subs.find(x=>x.id===v); s.active = !s.active;
    log('Buyer', `${buyer(s.buyerId).name} ${s.active?'resumed':'paused'} a subscription.`); render(); },
  subDel: v => { state.subs = state.subs.filter(x => x.id!==v); render(); },
  qr: v => { const [oid,li] = v.split('|'); ui.modal = {type:'qr', oid, li:Number(li)}; render(); },
  complain: v => { const [oid,li] = v.split('|'); ui.modal = {type:'complain', oid, li:Number(li)}; render(); },
  invoice: v => { ui.modal = {type:'invoice', oid:v}; render(); },
  rate: v => { const [oid,n] = v.split('|'), o = findOrder(oid); o.rating = Number(n);
    log('Buyer', `${buyer(o.buyerId).name} rated ${oid} ${'★'.repeat(o.rating)}.`); render(); toast('Thanks for rating!'); },
  labels: () => { ui.modal = {type:'labels'}; render(); },

  verify: v => { const f = farm(v); f.verified = true; log('Admin', `${f.name} verified after farm visit and seller agreement. Listings now visible.`); render(); toast(`${f.name} verified.`); },
  thread: v => { ui.chatWith = v; render(); },
  refund: v => { const c = state.complaints.find(x => x.id===v); c.status = 'refunded';
    weekLedger(c.farmId).refunds += c.amount; state.totals.refunds++;
    log('Admin', `Refund ${rm(c.amount)} to ${buyer(c.buyerId).name} approved; deducted from ${farm(c.farmId).name}'s payout.`, 'w');
    sendMsg(c.buyerId, 'admin', `Your report on ${c.orderId} was approved. ${rm(c.amount)} will be refunded.`);
    sendMsg(c.farmId, 'admin', `A buyer reported a problem with ${CROPS[findOrder(c.orderId).lines[c.li].crop].n} (${c.orderId}). ${rm(c.amount)} is deducted from this week's payout.`);
    render(); },
  reject: v => { const c = state.complaints.find(x => x.id===v); c.status = 'rejected';
    sendMsg(c.buyerId, 'admin', `We checked your report on ${c.orderId} and could not approve a refund. Reply here if you have more details.`); render(); },

  editListing: v => { ui.modal = {type:'listing', id:v}; render(); },
  newListing:  () => { ui.modal = {type:'listing'}; render(); },
  rec: v => { ui.modal = {type:'rec', kind:v}; render(); },
  closeModal: () => { ui.modal = null; render(); if (pendingRemote) applyRemote(); },
  closeModalBg: (v,el,e) => { if (e.target===el) ACT.closeModal(); },
  useSug: v => { document.getElementById('lf-price').value = v; updateHint(); },

  tourStart: () => { state = seed(); tourApply(0); render(); },
  tourNext:  () => { tourApply(ui.tour+1); render(); window.scrollTo(0,0); },
  tourEnd:   () => { ui.tour = null; render(); },
};

const CHG = {
  pickFarm:  v => { ui.pickFarm = v; render(); },
  pickBuyer: v => { ui.pickBuyer = v; render(); },
  pickup: v => { ui.pickup = v; render(); },
  pay:    v => { ui.pay = v; },
  subPickup: v => { buyer(ui.buyerId).pickup = v; render(); toast('Subscription delivery updated.'); },
};

const FORM = {
  listing: f => {
    const id = f.get('id'), price = r2(Number(f.get('price'))), readyKg = Math.max(0,Math.round(Number(f.get('readyKg')))), moq = Math.max(1,Math.round(Number(f.get('moq'))));
    if (id){ const l = listing(id); Object.assign(l, {price, readyKg, moq, baseKg:Math.max(l.baseKg, readyKg)});
      log('Farmer', `${farm(l.farmId).name} updated ${CROPS[l.crop].n}: ${readyKg} kg at ${rm(price)}/kg, MOQ ${moq} kg.`); }
    else { const crop = f.get('crop');
      state.listings.push({id:'L'+(++state.lseq), farmId:ui.farmId, crop, readyKg, baseKg:readyKg, price, moq});
      log('Farmer', `${farm(ui.farmId).name} listed ${CROPS[crop].n}: ${readyKg} kg at ${rm(price)}/kg.`); }
    ui.modal = null; render(); toast('Listing saved. Buyers see it now.');
  },
  record: f => {
    const fm = farm(ui.farmId), type = f.get('type'), crop = f.get('crop');
    fm.records.push({id:state.recSeq++, date:today(), type, crop, note:f.get('note'), phi:type==='racun' ? Number(f.get('phi')) : 0});
    log('Farmer', `${fm.name} recorded ${REC[type].split(' (')[0]} for ${CROPS[crop].n}.`);
    ui.modal = null; render();
    toast(type==='racun' ? `Saved. ${CROPS[crop].n} sales paused for ${f.get('phi')} days.` : 'Record saved.');
  },
  sub: f => {
    const b = buyer(ui.buyerId), days = f.getAll('days').map(Number), item = f.get('item');
    if (!days.length) return warn('Pick at least one delivery day.');
    const s = {id:'S'+Date.now(), buyerId:b.id, days, farmPref:f.get('farm')||null, active:true};
    if (item.startsWith('pkg:')) s.pkg = item.slice(4); else { s.crop = item; s.kg = Math.max(1, Math.round(Number(f.get('kg')))); }
    state.subs.push(s);
    log('Buyer', `${b.name} subscribed to ${s.pkg ? PACKAGES[s.pkg].name : s.kg+' kg '+CROPS[s.crop].n} every ${daysTxt(days)}.`);
    render(); toast('Subscription created. It becomes an order at each cut-off.');
  },
  chat: f => {
    const text = String(f.get('text')||'').trim(); if (!text) return;
    sendMsg(f.get('thread'), f.get('from'), text); render();
    const inp = document.querySelector('.chat-form input[name=text]'); if (inp) inp.focus();
  },
  complain: async f => {
    const [oid, li] = f.get('ref').split('|'), o = findOrder(oid), l = o.lines[Number(li)], reason = f.get('reason');
    const photo = await shrinkPhoto(f.get('photo'));
    if (!photo && reason!=='Not delivered') return warn('Please add a photo for quality problems.');
    state.complaints.push({id:'C'+(state.cseq++), orderId:oid, li:Number(li), buyerId:o.buyerId, farmId:l.farmId, date:o.date,
      reason, note:f.get('note'), photo, amount:r2(lineValue(l)), status:'open'});
    log('Buyer', `${buyer(o.buyerId).name} reported "${reason}" on ${oid} (${CROPS[l.crop].n}).`, 'w');
    ui.modal = null; render(); toast('Report sent. HasilSegar will reply in Chat.');
  },
  settings: f => {
    Object.keys(state.settings).forEach(k => { const v = Number(f.get(k)); if (f.has(k) && !isNaN(v) && v>=0) state.settings[k] = v; });
    log('Admin', 'Business settings updated.'); render(); toast('Settings saved for all tabs. Run a day to see the effect.');
  },
};

function updateHint(){
  const c = document.getElementById('lf-crop'), p = document.getElementById('lf-price'), h = document.getElementById('price-hint');
  if (c && p && h) h.innerHTML = priceHint(c.value, Number(p.value)||0);
}

/* ---------- event wiring ---------- */
document.addEventListener('click', e => {
  const el = e.target.closest('[data-act]'); if (!el) return;
  const fn = ACT[el.dataset.act]; if (fn) fn(el.dataset.v, el, e);
});
document.addEventListener('change', e => {
  const el = e.target.closest('[data-chg]');
  if (el && CHG[el.dataset.chg]) CHG[el.dataset.chg](el.value, el);
  if (e.target.id==='lf-crop'){ document.getElementById('lf-price').value = suggest(e.target.value).mid; updateHint(); }
});
document.addEventListener('input', e => { if (e.target.id==='lf-price') updateHint(); });
document.addEventListener('submit', e => {
  const f = e.target.closest('form[data-form]'); if (!f) return;
  e.preventDefault(); FORM[f.dataset.form](new FormData(f));
});
document.addEventListener('keydown', e => { if (e.key==='Escape' && (ui.modal || ui.drawer)){ ui.modal = null; ui.drawer = false; render(); } });

/* ---------- start-up ---------- */
state = Store.load() || seed();
ui = Object.assign(defaultUI(), TabStore.load() || {});
ui.modal = null; ui.drawer = false;
// "#role=buyer&id=B3" opens straight into that role (used by the "↗ New tab" links)
const hp = new URLSearchParams(location.hash.slice(1));
if (hp.get('role') && ROLES[hp.get('role')]){
  const r = hp.get('role'), id = hp.get('id');
  if (r==='farmer' && id && farm(id)) ui.farmId = id;
  if (r==='buyer' && id && buyer(id)) ui.buyerId = id;
  ui.screen = 'app'; ui.role = r; ui.tour = null;
  history.replaceState(null, '', location.pathname + location.search);
}
if (ui.screen==='app' && !ROLES[ui.role]) ui.screen = 'login';
Store.subscribe(onRemoteChange);
render();
