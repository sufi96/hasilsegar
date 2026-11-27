/* ============================================================
   views.js: all screens. One page is shown at a time.
   ============================================================ */
const ROLES = {
  farmer:    {label:'Farm (seller)',     icon:'🧑‍🌾', desc:'List produce, get the pick list and QR labels, keep farm records, see weekly payouts.'},
  buyer:     {label:'Business buyer',    icon:'🏪', desc:'Order from many farms in one basket, packages, subscriptions, trace every crate.'},
  logistics: {label:'Logistics partner', icon:'🚚', desc:'Brinchang drop-off, chilled linehaul, Shah Alam hub and van route.'},
  admin:     {label:'HasilSegar admin',  icon:'📊', desc:'Money split, KPIs, forecast, farm verification, chat and complaints.'},
};
const PAGES = {
  farmer:   [['today','Today'],['listings','Listings'],['records','Farm records'],['outlook','Demand outlook'],['payouts','Payouts'],['chat','Chat']],
  buyer:    [['shop','Shop'],['cart','Cart'],['subs','Subscriptions'],['orders','My orders'],['chat','Chat']],
  logistics:[['run',"Today's run"]],
  admin:    [['overview','Overview'],['forecast','Forecast'],['people','Farms & buyers'],['support','Support'],['settings','Settings']],
};

/* ---------- small building blocks ---------- */
const badge = (t,tone) => `<span class="badge ${tone||''}">${t}</span>`;
const stat  = (v,k,tone) => `<div class="stat ${tone||''}"><div class="v">${v}</div><div class="k">${k}</div></div>`;
const head  = (title,sub,actions) => `<div class="ph"><div><h1>${title}</h1>${sub?`<p>${sub}</p>`:''}</div>${actions||''}</div>`;
const empty = msg => `<div class="empty">${msg}</div>`;
const cropCell = c => `<div class="crop"><span class="e">${CROPS[c].e}</span><div>${CROPS[c].n}${CROPS[c].n!==CROPS[c].en?`<small>${CROPS[c].en}</small>`:''}</div></div>`;
const me = () => ui.role==='farmer' ? farm(ui.farmId) : ui.role==='buyer' ? buyer(ui.buyerId) : null;
const daysTxt = ds => ds.map(x=>WD[x]).join(', ');

/* ============================================================ SHELL */
function render(){
  const body = ui.screen==='login' ? vLogin() : ui.screen==='how' ? vHow() : VIEWS[ui.role][ui.pages[ui.role]]();
  document.getElementById('app').innerHTML =
    topbar() + (ui.screen==='app' ? rolebar() : '') +
    `<main class="page">${body}</main>` +
    `<footer>Prototype · all farms, buyers, prices and records are mock data</footer>` +
    (ui.drawer ? drawer() : '') +
    (ui.modal ? `<div class="scrim" data-act="closeModal"></div><div class="modal-wrap" data-act="closeModalBg"><div class="modal" role="dialog" aria-modal="true">${vModal()}</div></div>` : '') +
    (ui.tour!==null ? tourCard() : '');
  persist();
}

function topbar(){
  const st = state.cycle.step, d = state.cycle.date, unread = state.log.length - (ui.seenLog||0);
  return `<header class="topbar"><div class="tb-inner">
    <button class="logo" data-act="${ui.screen==='app'?'home':'logout'}" title="Home"><img src="assets/logo.svg" alt=""><span><b>HasilSegar</b><small>Clickable prototype</small></span></button>
    <div class="cycle">
      <div class="cy-time"><b>${fd(today())}, ${STEPS[st].time}</b><span>${STEPS[st].label}</span></div>
      <div class="cy-bar">${STEPS.map((s,i) => `<i class="${i<st?'done':i===st?'cur':''}" title="${s.label}"></i>`).join('')}</div>
      <div class="cy-sub">Delivery ${fd(d)} · ${areasLabel()} <span class="sync" title="All open tabs share this data">● shared across tabs</span></div>
    </div>
    <div class="tb-actions">
      <button class="btn hide-s" data-act="drawer">Activity ${unread>0?`<span class="count">${unread}</span>`:''}</button>
      <button class="btn primary" data-act="next">${st===7 ? 'Next delivery day' : 'Next step'} →</button>
      <button class="btn" data-act="reset" title="Reset demo data for all tabs" aria-label="Reset demo">↺</button>
    </div></div></header>`;
}

function rolebar(){
  const r = ui.role, who = me(), page = ui.pages[r];
  const chatCount = r==='admin' ? adminUnread() + openComplaints().length : who ? unreadFor(who.id, 'user') : 0;
  const cartN = r==='buyer' ? (state.carts[ui.buyerId]||[]).length : 0;
  return `<div class="rolebar"><div class="rb-inner">
    <div class="rb-who"><span class="ic">${ROLES[r].icon}</span><div><span class="muted small">Logged in as</span><br><b>${who ? who.name : ROLES[r].label}</b></div>
      <button class="btn sm" data-act="logout">Switch role</button></div>
    <nav class="subnav">${PAGES[r].map(([k,l]) => { const n = k==='cart' ? cartN : (k==='chat'||k==='support') ? chatCount : 0;
      return `<button class="${page===k?'on':''}" data-act="page" data-v="${k}">${l}${n?` <span class="count">${n}</span>`:''}</button>`; }).join('')}</nav>
  </div></div>`;
}

function drawer(){
  return `<div class="scrim" data-act="drawer"></div><aside class="drawer">
    <div class="card-h"><h2>Activity</h2><button class="btn sm" data-act="drawer">Close</button></div>
    <div class="log">${state.log.slice().reverse().map(l => `<div class="${l.kind==='w'?'w':''}"><span class="t">${l.t} · ${l.role}</span>${esc(l.msg)}</div>`).join('')}</div>
  </aside>`;
}

/* ============================================================ LOGIN (choose role) */
function vLogin(){
  const tabLink = (role, id) => `<a class="btn sm" href="#role=${role}${id?'&id='+id:''}" target="_blank" rel="opener" title="Open this role in a new browser tab">↗ New tab</a>`;
  const card = (k, picker, id) => `<div class="role"><div class="ic">${ROLES[k].icon}</div><b>${ROLES[k].label}</b><span>${ROLES[k].desc}</span>
      ${picker||''}<div class="row"><button class="btn primary sm" data-act="login" data-v="${k}">Log in</button>${tabLink(k,id)}</div></div>`;
  return `<section class="hero">
      <h1>From highland farms to your business, fresh and traceable.</h1>
      <p>HasilSegar connects Cameron Highlands farms with Klang Valley wet-market traders, grocers and caterers. Buyers order first, farms harvest only what is sold, and a chilled supply chain delivers within 24 hours of harvest.</p>
      <div class="row"><button class="btn light" data-act="tourStart">▶ Guided tour (3 min)</button>
      <button class="btn outline" data-act="info">ⓘ Project info</button>
      <button class="btn outline" data-act="how">How it works</button></div>
    </section>
    <div class="ph"><div><h2 style="margin:0">Choose a role to log in</h2><p class="muted small" style="margin:4px 0 0">Tip: open each role in its own tab (↗). All tabs share the same data, so an order placed in the Buyer tab appears in the Farm and Admin tabs straight away.</p></div></div>
    <div class="roles">
      ${card('farmer', `<select data-chg="pickFarm" aria-label="Farm">${state.farms.map(f => `<option value="${f.id}" ${f.id===ui.pickFarm?'selected':''}>${f.name}${f.verified?'':' (pending verification)'}</option>`).join('')}</select>`, ui.pickFarm)}
      ${card('buyer', `<select data-chg="pickBuyer" aria-label="Business">${state.buyers.map(b => `<option value="${b.id}" ${b.id===ui.pickBuyer?'selected':''}>${b.name} · ${b.type}</option>`).join('')}</select>`, ui.pickBuyer)}
      ${card('logistics')}
      ${card('admin')}
    </div>
    <div class="card" style="margin-top:20px"><div class="card-h"><h2>Right now in the demo</h2>${badge(STEPS[state.cycle.step].label,'good')}</div>
      <p class="muted" style="margin:0">Preparing delivery for <b>${fd(state.cycle.date)}</b>. ${state.orders.filter(o => o.date===state.cycle.date).length} order(s) so far. Press <b>Next step →</b> at the top in any tab to move the day forward; every tab follows.</p></div>`;
}

function vProjectInfo(){
  const s = S();
  const row = (k,v) => `<tr><td class="muted">${k}</td><td>${v}</td></tr>`;
  return `<div class="card-h"><h2>ⓘ How HasilSegar charges and delivers</h2><button class="btn sm" data-act="closeModal">Close</button></div>
    <h3 class="sub">Money</h3><table>
      ${row('Commission', `<b>${s.commission}%</b> of produce value, taken from the farm's weekly payout. Farms keep <b>${100-s.commission}%</b> of their own price. No mark-up on the farm's price.`)}
      ${row('Loyal subscribers', `Commission falls to <b>${s.loyal1}%</b> after 12 months and <b>${s.loyal2}%</b> after 24 months; the saving goes to the buyer.`)}
      ${row('Minimum order', `<b>${rm(s.minOrder)}</b> per delivery. Each farm also sets a minimum quantity (MOQ) per item.`)}
      ${row('Packages', Object.values(PACKAGES).map(p => `${p.name} (about ${rm(sum(p.items,([c,kg])=>kg*CROPS[c].ref*0.97))})`).join(' · '))}
      ${row('Delivery fee', `<b>${rm(s.feeDoor)}</b> to your premises · <b>${rm(s.feeSub)}</b> for subscription orders · <b>${rm(s.feeHub)}</b> if you collect at the Shah Alam hub. No free delivery.`)}
      ${row('Payment', `${Object.values(PAY_METHODS).join(', ')} through Billplz. Charged at cut-off. Tax invoice after delivery.`)}
      ${row('Farm payouts', 'Weekly, minus commission and any approved refunds.')}
    </table>
    <h3 class="sub">Delivery</h3><table>
      ${row('Delivery days', `${daysTxt(DELIVERY_DAYS)} (five days a week from Year 2)`)}
      ${row('Area', `${areasLabel()} at launch; Kuala Lumpur and Ulu Langat in Year 2`)}
      ${row('Order cut-off', '<b>10:00 pm, two days before delivery</b>')}
      ${row('Delivery window', '9:30 am – 1:30 pm, or hub collection from 9:30 am')}
      ${row('Freshness', 'Within <b>24 hours of harvest</b>, chilled at 2–8 °C, from verified Cameron Highlands farms (myGAP preferred)')}
      ${row('Traceability', 'Every order is QR-scanned 4 times: farm, Brinchang, Shah Alam hub, delivery')}
      ${row('Problems', 'Report with a photo within 24 hours of delivery; refunds come off the farm payout')}
    </table>`;
}

function vHow(){
  return head('How HasilSegar works', 'The whole service on one page.', `<button class="btn" data-act="logout">← Back to roles</button>`) +
  `<div class="card"><h2>We shorten the chain</h2>
    <div class="flow"><span class="node">Farmer</span><span class="arrow">→</span><span class="node">Collector</span><span class="arrow">→</span><span class="node">Wholesaler</span><span class="arrow">→</span><span class="node">Retailer</span> ${badge('2–4 days from harvest','bad')}</div>
    <div class="flow"><span class="node">Farmer</span><span class="arrow">→</span><span class="node hs">HasilSegar platform + logistics partner</span><span class="arrow">→</span><span class="node">Retailer</span> ${badge('within 24 hours','good')}</div>
    <p class="muted small" style="margin-top:8px">HasilSegar never buys, stores or owns produce. Farms sell; we run the platform, verify farms, collect payment and coordinate chilled delivery.</p></div>
  <div class="cols">
    <div class="card"><h2>One delivery, eight steps</h2><ul class="timeline">
      <li><span class="when">D-2 · until 22:00</span><div><b>Orders open</b>Buyers order; subscriptions are waiting.</div></li>
      <li><span class="when">D-2 · 22:00</span><div><b>Cut-off</b>Subscription orders created, payment charged, pick lists and QR labels sent.</div></li>
      <li><span class="when">D-1</span><div><b>Harvest & pack</b>Farms harvest only what was sold. Scan 1.</div></li>
      <li><span class="when">D · 02:30–04:00</span><div><b>Brinchang drop-off</b>Scanned, weighed, graded. Scan 2.</div></li>
      <li><span class="when">D · 04:00–08:00</span><div><b>Chilled linehaul</b>~200 km to Shah Alam at 2–8 °C.</div></li>
      <li><span class="when">D · 08:00–09:30</span><div><b>Shah Alam hub</b>Cross-dock onto van routes. Scan 3.</div></li>
      <li><span class="when">D · 09:30–13:30</span><div><b>Delivery</b>Vans to premises, proof of delivery. Scan 4.</div></li>
      <li><span class="when">D+1</span><div><b>Confirm & pay</b>24 h to report a problem; tax invoice; farms paid weekly.</div></li></ul></div>
    <div class="card"><h2>Who does what</h2><table>
      <tr><td><b>Farms</b></td><td>List produce, price and MOQ; harvest, pack and label orders; drop off at Brinchang.</td></tr>
      <tr><td><b>Business buyers</b></td><td>Order above ${rm(S().minOrder)}, choose packages or subscriptions, pay, receive and rate.</td></tr>
      <tr><td><b>Logistics partner</b></td><td>Chilled truck Brinchang → Shah Alam; vans from the hub to buyers.</td></tr>
      <tr><td><b>HasilSegar</b></td><td>Web app, farm verification, payments and payouts, Brinchang point and Shah Alam hub, quality control, support.</td></tr></table>
      <button class="btn" style="margin-top:12px" data-act="info">ⓘ Fees and rules</button></div>
  </div>`;
}

/* ============================================================ FARM (seller) */
const VIEWS = {farmer:{}, buyer:{}, logistics:{}, admin:{}};

function farmLines(fid, d){
  const out = [];
  state.orders.filter(o => o.date===d).forEach(o => o.lines.forEach((l,i) => { if (l.farmId===fid) out.push({o, l, i}); }));
  return out;
}

VIEWS.farmer.today = () => {
  const f = me(), d = state.cycle.date, st = state.cycle.step, lines = farmLines(f.id, d), rating = farmRating(f.id);
  const crops = [...new Set(state.listings.filter(l=>l.farmId===f.id).map(l=>l.crop))];
  const expected = st===0 ? crops.map(c => [c, subKg(c,d,f.id)]).filter(x=>x[1]>0) : [];
  const status = st===0 ? badge('Provisional until 22:00 cut-off','warn') : st===1 ? badge('Final: harvest tomorrow','info') : badge(st>=3?'Dropped off':'Packed','good');
  return (f.verified ? '' : `<div class="note warn">Your farm is waiting for HasilSegar verification (farm visit and seller agreement). Your listings are hidden from buyers until then.</div>`) +
    head(f.name, `${f.area}, Cameron Highlands ${f.mygap?'· myGAP certified':''}`) +
    `<div class="stats">${stat(rm(pendingNet(f.id)),'This week\'s payout so far')}${stat(state.listings.filter(l=>l.farmId===f.id).length,'Listings')}${stat(rating?rating+' ★':'–','Buyer rating')}${stat(dataHealth(f)+'%','Farm records', dataHealth(f)>=75?'good':'')}</div>
    <div class="card"><div class="card-h"><h2>Pick list for ${fd(d)} delivery</h2><div>${status} ${st>=1 && lines.length ? `<button class="btn sm" data-act="labels">🏷 QR labels (${lines.length})</button>` : ''}</div></div>
    ${lines.length || expected.length ? `<div class="tw"><table><tr><th>Order</th><th>Buyer</th><th>Item</th><th class="n">Pick</th><th>Label</th></tr>
      ${lines.map(({o,l}) => `<tr><td class="small">${o.id}${l.pkg?' '+badge('Pkg '+l.pkg):''}</td><td class="small">${buyer(o.buyerId).name}</td><td>${cropCell(l.crop)}</td><td class="n"><b>${l.kg} kg</b></td><td class="small muted">${l.qr||'after cut-off'}</td></tr>`).join('')}
      ${expected.map(([c,kg]) => `<tr><td class="small muted">Subscriptions</td><td class="small muted">created at cut-off</td><td>${cropCell(c)}</td><td class="n">~${kg} kg</td><td></td></tr>`).join('')}</table></div>
      <p class="muted small" style="margin-top:10px">Harvest only what is on this list on ${fd(addDays(d,-1))}, pack each order in its crate with its QR label, and drop off at Brinchang between 2:30 and 4:00 am.</p>`
      : empty(`No orders for your farm on ${fd(d)} yet.`)}</div>`;
};

VIEWS.farmer.listings = () => {
  const f = me(), hd = addDays(state.cycle.date,-1), mine = state.listings.filter(l => l.farmId===f.id);
  return head('My listings', 'What is ready in your field. You set the price and the minimum quantity (MOQ).', `<button class="btn primary" data-act="newListing">+ Add listing</button>`) +
    `<div class="card"><div class="tw"><table><tr><th>Crop</th><th class="n">Ready</th><th class="n">Price/kg</th><th class="n">MOQ</th><th>Status</th><th></th></tr>
    ${mine.map(l => { const blk = phiBlock(f.id,l.crop,hd);
      return `<tr><td>${cropCell(l.crop)}</td><td class="n">${l.readyKg} kg</td><td class="n">${rm(l.price)}</td><td class="n">${l.moq} kg</td>
        <td>${!f.verified ? badge('Hidden until verified','warn') : blk ? badge('Blocked until '+fd(blk)+' (spraying)','bad') : l.readyKg<l.moq ? badge('Sold out') : badge('On sale','good')}</td>
        <td class="n"><button class="btn sm" data-act="editListing" data-v="${l.id}">Edit</button></td></tr>`; }).join('')}
    </table></div></div>
    <p class="muted small">Stock updates in real time and sold-out items are hidden. Click Edit to see the price suggestion and your take-home pay.</p>`;
};

VIEWS.farmer.records = () => {
  const f = me(), recs = f.records.slice().sort((a,b) => b.date.localeCompare(a.date) || b.id-a.id);
  return head('Farm records', 'Planting, fertiliser and spraying in a few taps. Harvests and drop-off weights are recorded for you.') +
    `<div class="card"><div class="card-h"><h2>Add a record</h2><span class="muted small">About 10 seconds</span></div>
      <div class="frow">${['tanam','baja','racun','lain'].map(k => `<button class="btn" data-act="rec" data-v="${k}">${REC_ICON[k]} ${REC[k]}</button>`).join('')}</div></div>
    <div class="card"><div class="card-h"><h2>History</h2>${badge('Record completeness '+dataHealth(f)+'%', dataHealth(f)>=75?'good':'warn')}</div>
    <div class="tw"><table><tr><th>Date</th><th>Activity</th><th>Crop</th><th>Note</th></tr>
    ${recs.slice(0,15).map(r => `<tr><td class="small">${fd(r.date)}</td><td>${REC_ICON[r.type]} ${REC[r.type].split(' (')[0]}</td><td>${CROPS[r.crop]?CROPS[r.crop].n:'-'}</td>
      <td class="small">${esc(r.note)}${r.phi?' '+badge('safe after '+r.phi+' days','warn'):''}</td></tr>`).join('')}</table></div>
    <p class="muted small" style="margin-top:10px">Buyers see planting and spraying dates when they scan a crate's QR code.</p></div>`;
};

VIEWS.farmer.outlook = () => {
  const f = me(), mine = state.listings.filter(l => l.farmId===f.id), days = forecastDays();
  const crops = [...new Set(mine.map(l=>l.crop))], tips = crops.filter(c => trendPct(c)>10);
  return head('Demand outlook', 'Expected orders for your crops over the next six delivery days.') +
    tips.map(c => `<div class="note good">🌱 Demand for <b>${CROPS[c].n}</b> is up ${trendPct(c)}% on last week. Consider planting more.</div>`).join('') +
    `<div class="card"><div class="tw"><table><tr><th>Crop</th>${days.map(x=>`<th class="n">${fd(x).slice(0,6)}</th>`).join('')}<th class="n">Trend</th></tr>
    ${crops.map(c => { const tot = sum(state.listings.filter(l=>l.crop===c), l=>l.baseKg), share = sum(mine.filter(l=>l.crop===c), l=>l.baseKg)/(tot||1), t = trendPct(c);
      return `<tr><td>${cropCell(c)}</td>${days.map(x => { const locked = subKg(c,x,f.id), open = (subKg(c,x,null)+histAvg(c))*share;
        return `<td class="n">${Math.round(locked+open)}${locked?`<br><span class="small" style="color:var(--accent)">${locked} confirmed</span>`:''}</td>`; }).join('')}
        <td class="n">${t>10?badge('▲ '+t+'%','good'):t<-10?badge('▼ '+Math.abs(t)+'%','bad'):badge('steady')}</td></tr>`; }).join('')}</table></div>
    <p class="muted small" style="margin-top:10px">kg per delivery day. "Confirmed" = subscriptions that chose your farm. The rest is your share of expected demand (moving average; AI crop advice planned for Year 3).</p></div>`;
};

VIEWS.farmer.payouts = () => {
  const f = me(), s = S(), w = state.ledger.pending[f.id] || {gross:0,comm:0,refunds:0}, pays = state.payouts.filter(p => p.farmId===f.id).slice().reverse();
  const sold = state.orders.filter(o => o.status==='completed').flatMap(o => o.lines.filter(l=>l.farmId===f.id).map(l => ({...l, date:o.date, b:buyer(o.buyerId).name}))).reverse();
  return head('Payouts', `Paid weekly. You keep ${100-s.commission}% of your own price; refunds for approved complaints are deducted.`) +
    `<div class="cols"><div class="card"><h2>This week (paid after the Saturday delivery)</h2><table>
      <tr><td>Sales at your price</td><td class="n">${rm(w.gross)}</td></tr>
      <tr><td>− HasilSegar commission (${s.commission}%)</td><td class="n">${rm(-w.comm)}</td></tr>
      <tr><td>− Refunds</td><td class="n">${rm(-w.refunds)}</td></tr>
      <tr><td><b>You will receive</b></td><td class="n"><b>${rm(pendingNet(f.id))}</b></td></tr></table></div>
    <div class="card"><h2>Payout statements</h2>${pays.length ? `<table><tr><th>Paid</th><th class="n">Sales</th><th class="n">Commission</th><th class="n">Refunds</th><th class="n">Net</th></tr>
      ${pays.map(p => `<tr><td class="small">${fd(p.date)}</td><td class="n">${rm(p.gross)}</td><td class="n">${rm(-p.comm)}</td><td class="n">${rm(-p.refunds)}</td><td class="n"><b>${rm(p.net)}</b></td></tr>`).join('')}</table>`
      : empty('No payouts yet. The first one is after the Saturday delivery.')}</div></div>
    <div class="card"><h2>Sales</h2>${sold.length ? `<div class="tw"><table><tr><th>Delivery</th><th>Item</th><th>Buyer</th><th class="n">You receive</th></tr>
      ${sold.slice(0,15).map(l => `<tr><td class="small">${fd(l.date)}</td><td>${CROPS[l.crop].n}, ${l.kg} kg</td><td class="small">${l.b}</td><td class="n">${rm(lineValue(l)*(100-s.commission)/100)}</td></tr>`).join('')}</table></div>`
      : empty('No completed sales yet. Press Next step until "Confirm & pay".')}</div>`;
};

VIEWS.farmer.chat = () => chatView(ui.farmId, 'user');
VIEWS.buyer.chat  = () => chatView(ui.buyerId, 'user');

function chatView(thread, viewer){
  markRead(thread, viewer);
  const msgs = state.chats[thread] || [];
  return head('Chat with HasilSegar', 'Questions about orders, payments or deliveries. The admin sees this live in the Support tab.') +
    `<div class="card chat">${msgs.length ? msgs.map(m => { const mine = viewer==='admin' ? m.from==='admin' : m.from!=='admin';
      return `<div class="msg ${mine?'me':''}"><div class="bubble">${esc(m.text)}</div><span class="t">${m.from==='admin'?'HasilSegar':threadName(m.from)} · ${m.t}</span></div>`; }).join('')
      : empty('No messages yet. Say hello!')}
    <form data-form="chat" class="chat-form"><input type="hidden" name="thread" value="${thread}"><input type="hidden" name="from" value="${viewer==='admin'?'admin':thread}">
      <input name="text" placeholder="Type a message" autocomplete="off" required aria-label="Message"><button class="btn primary">Send</button></form></div>`;
}

/* ============================================================ BUYER */
function buyerSub(b){
  const loyal = loyaltyPct(b);
  return `<p class="muted small" style="margin:-8px 0 16px">${b.type} · ${b.place} · delivery ${daysTxt(DELIVERY_DAYS)}${isSubscriber(b)?' · '+badge('Subscriber','good'):''}${loyal?' · '+badge(`loyalty −${loyal}%`,'good'):''}</p>`;
}

VIEWS.buyer.shop = () => {
  const b = me(), date = orderDate(), sel = ui.crop, s = S();
  const cart = state.carts[b.id]||[], cartTotal = sum(cart, i => i.kg*listing(i.listingId).price);
  const ls = state.listings.filter(l => farm(l.farmId).verified && (sel==='all' || l.crop===sel)).sort((a,c) => a.crop.localeCompare(c.crop) || a.price-c.price);
  const when = state.cycle.step===0 ? `order by <b>${fd(addDays(date,-2))}, 22:00</b>` : `pre-order (this delivery is past cut-off)`;
  return head('Shop', `Delivery <b>${fd(date)}, 9:30 am – 1:30 pm</b> · ${when} · minimum ${rm(s.minOrder)}`, `<button class="btn" data-act="info">ⓘ Fees & rules</button>`) + buyerSub(b) +
    `<h2>Ready-made packages</h2><div class="pkgs">${Object.entries(PACKAGES).map(([k,p]) => `<div class="card pkg"><div class="card-h"><b>${p.name}</b><span class="price">≈ ${rm(pkgValue(k))}</span></div>
      <p class="muted small">${p.desc}</p><p class="small">${p.items.map(([c,kg]) => `${CROPS[c].e} ${CROPS[c].n} ${kg} kg`).join(' · ')}</p>
      <button class="btn primary sm" data-act="addPkg" data-v="${k}">Add package</button></div>`).join('')}</div>
    <h2 style="margin-top:6px">Single items from farms</h2>
    <div class="chips"><button class="chip ${sel==='all'?'on':''}" data-act="crop" data-v="all">All</button>${Object.keys(CROPS).map(c => `<button class="chip ${sel===c?'on':''}" data-act="crop" data-v="${c}">${CROPS[c].e} ${CROPS[c].n}</button>`).join('')}</div>
    <div class="card">${ls.map(l => { const f = farm(l.farmId), blk = phiBlock(l.farmId,l.crop,addDays(date,-1)), ok = onSale(l,date), r = farmRating(f.id);
      return `<div class="item">
        <div>${cropCell(l.crop)}<div class="meta" style="margin-top:4px">${f.name}, ${f.area} ${f.mygap?badge('myGAP','good'):''} ${r?`<span class="small">★ ${r}</span>`:''}</div></div>
        <div><div class="price">${rm(l.price)}/kg</div><div class="meta">${l.readyKg} kg ready · MOQ ${l.moq} kg</div></div>
        <div class="buy">${ok ? `<input type="number" id="q-${l.id}" min="${l.moq}" max="${l.readyKg}" value="${l.moq}" aria-label="kg"><button class="btn primary sm" data-act="addCart" data-v="${l.id}">Add</button>`
          : blk ? badge('Available from '+fd(blk),'bad') : badge('Sold out')}</div></div>`; }).join('')}</div>
    <p class="muted small">Prices are set by each farm. HasilSegar adds no mark-up.</p>
    ${cart.length ? `<div class="cartbar"><span>${cart.length} item(s) · <b>${rm(cartTotal)}</b></span><button class="btn sm" data-act="page" data-v="cart" style="background:#fff">View cart →</button></div>` : ''}`;
};

VIEWS.buyer.cart = () => {
  const b = me(), cart = state.carts[b.id]||[], s = S(), date = orderDate();
  if (!cart.length) return head('Cart','') + empty('Your cart is empty. <button class="btn link" data-act="page" data-v="shop">Go to shop →</button>');
  const draft = {buyerId:b.id, source:'one-off', pickup:ui.pickup, lines:cart.map(i => ({kg:i.kg, price:listing(i.listingId).price}))}, bl = bill(draft);
  const short = bl.goods < s.minOrder;
  return head('Cart', `Delivery <b>${fd(date)}</b> · charged at cut-off${state.cycle.step===0?` (${fd(addDays(date,-2))}, 22:00)`:''}`) + buyerSub(b) +
    `<div class="card"><div class="tw"><table><tr><th>Item</th><th>Farm</th><th class="n">Qty</th><th class="n">Subtotal</th><th></th></tr>
    ${cart.map((i,ix) => { const l = listing(i.listingId); return `<tr><td>${cropCell(l.crop)}${i.pkg?badge(PACKAGES[i.pkg].name):''}</td><td class="small">${farm(l.farmId).name}</td><td class="n">${i.kg} kg</td><td class="n">${rm(i.kg*l.price)}</td><td class="n"><button class="btn sm" data-act="rmCart" data-v="${ix}" aria-label="Remove">✕</button></td></tr>`; }).join('')}
    <tr><td colspan="3">Produce (farm prices)</td><td class="n">${rm(bl.goods)}</td><td></td></tr>
    ${bl.disc ? `<tr><td colspan="3">Loyalty saving (−${loyaltyPct(b)}%)</td><td class="n">${rm(-bl.disc)}</td><td></td></tr>` : ''}
    <tr><td colspan="3">Delivery fee (${ui.pickup==='hub'?'hub collection':'to your premises'})</td><td class="n">${rm(bl.fee)}</td><td></td></tr>
    <tr><td colspan="3"><b>Total</b></td><td class="n"><b>${rm(bl.total)}</b></td><td></td></tr></table></div></div>
    <div class="cols"><div class="card"><h2>Minimum order ${rm(s.minOrder)}</h2>
      <div class="bar ${short?'warn':''}"><i style="width:${Math.min(100,bl.goods/s.minOrder*100)}%"></i></div>
      <p class="small" style="margin-top:8px">${short ? `Add <b>${rm(s.minOrder-bl.goods)}</b> more. Tip: mix items from several farms, or add a package.` : 'Minimum reached ✓'}</p></div>
    <div class="card"><h2>Delivery and payment</h2>
      <div class="frow"><label class="radio"><input type="radio" name="pickup" data-chg="pickup" value="door" ${ui.pickup!=='hub'?'checked':''}> To my premises (${rm(s.feeDoor)})</label>
      <label class="radio"><input type="radio" name="pickup" data-chg="pickup" value="hub" ${ui.pickup==='hub'?'checked':''}> Collect at Shah Alam hub from 9:30 am (${rm(s.feeHub)})</label></div>
      <label class="f">Pay with (Billplz, mock)</label><select data-chg="pay">${Object.entries(PAY_METHODS).map(([k,v]) => `<option value="${k}" ${ui.pay===k?'selected':''}>${v}</option>`).join('')}</select>
      <div style="margin-top:12px"><button class="btn primary" data-act="placeOrder" ${short?'disabled':''}>Place order · ${rm(bl.total)}</button></div></div></div>`;
};

VIEWS.buyer.subs = () => {
  const b = me(), s = S(), mine = state.subs.filter(x => x.buyerId===b.id), rate = commRate(b);
  return head('Subscriptions', 'A standing order on your chosen delivery days, created automatically at each cut-off. Change or pause any time. No monthly fee.') + buyerSub(b) +
    `<div class="note good">Subscribers pay <b>${rm(s.feeSub)}</b> delivery instead of ${rm(s.feeDoor)}. After 12 months the commission falls to ${s.loyal1}%, after 24 months to ${s.loyal2}%, and the saving goes to you. You: ${b.subMonths} month(s) subscribed, commission ${rate}%${rate<s.commission?` (saving ${s.commission-rate}% on every order)`:''}.</div>
    <div class="card">${mine.length ? `<div class="tw"><table><tr><th>Item</th><th class="n">Qty</th><th>Every</th><th>Farm</th><th></th></tr>
      ${mine.map(x => `<tr style="${x.active?'':'opacity:.5'}"><td>${x.pkg ? `📦 ${PACKAGES[x.pkg].name}` : cropCell(x.crop)}</td><td class="n">${x.pkg?'1 package':x.kg+' kg'}</td><td>${daysTxt(x.days)}</td>
        <td class="small">${x.farmPref?farm(x.farmPref).name:'Best available'}</td>
        <td class="n"><button class="btn sm" data-act="subToggle" data-v="${x.id}">${x.active?'Pause':'Resume'}</button> <button class="btn sm" data-act="subDel" data-v="${x.id}">Delete</button></td></tr>`).join('')}</table></div>`
      : empty('No subscriptions yet.')}</div>
    <div class="card"><h2>New subscription</h2><form data-form="sub"><div class="frow">
      <div><label class="f">Item</label><select name="item">${Object.entries(PACKAGES).map(([k,p]) => `<option value="pkg:${k}">📦 ${p.name}</option>`).join('')}${Object.keys(CROPS).map(c => `<option value="${c}">${CROPS[c].e} ${CROPS[c].n}</option>`).join('')}</select></div>
      <div><label class="f">Kg each time (single items)</label><input type="number" name="kg" min="1" value="20"></div>
      <div><label class="f">Every</label><div class="frow" style="padding-top:6px">${DELIVERY_DAYS.map(x => `<label class="small"><input type="checkbox" name="days" value="${x}" checked> ${WD[x]}</label>`).join('')}</div></div>
      <div><label class="f">Preferred farm</label><select name="farm"><option value="">Best available</option>${state.farms.filter(f=>f.verified).map(f => `<option value="${f.id}">${f.name}</option>`).join('')}</select></div>
    </div><button class="btn primary" style="margin-top:14px">Create subscription</button></form></div>
    <div class="card"><h2>Subscription orders are delivered</h2><div class="frow">
      <label class="radio"><input type="radio" name="spick" data-chg="subPickup" value="door" ${b.pickup!=='hub'?'checked':''}> To my premises (${rm(s.feeSub)})</label>
      <label class="radio"><input type="radio" name="spick" data-chg="subPickup" value="hub" ${b.pickup==='hub'?'checked':''}> Collect at the hub (${rm(s.feeHub)})</label></div></div>`;
};

VIEWS.buyer.orders = () => {
  const b = me(), d = state.cycle.date;
  const os = state.orders.filter(o => o.buyerId===b.id).sort((a,c) => c.date.localeCompare(a.date) || c.id.localeCompare(a.id));
  const sh = state.short.filter(x => x.buyerId===b.id).slice(-2);
  return head('My orders', 'Track every order from farm to your premises.') + buyerSub(b) +
    sh.map(x => `<div class="note warn">${fd(x.date)}: ${x.kg} kg ${CROPS[x.crop].n} could not be filled. You were not charged for it.</div>`).join('') +
    (os.length ? os.slice(0,8).map(o => { const ix = ORDER_FLOW.indexOf(o.status), bl = o.bill || bill(o), window24 = ix>=6 && o.date===d;
      return `<div class="card"><div class="card-h"><h2>${o.id} · ${fd(o.date)}</h2><div>${badge(o.source==='sub'?'Subscription':'One-off', o.source==='sub'?'good':'info')} ${badge(ORDER_LABEL[o.status], ix>=6?'good':'')}</div></div>
        <div class="track">${ORDER_FLOW.map((_,i) => `<span class="${i<=ix?'on':''}"></span>`).join('')}</div>
        <div class="track-l"><span>Placed</span><span>Packed</span><span>On truck</span><span>Delivered</span></div>
        <div class="tw" style="margin-top:10px"><table>${o.lines.map((l,i) => { const c = state.complaints.find(x => x.orderId===o.id && x.li===i);
          return `<tr><td>${cropCell(l.crop)}</td><td class="small">${farm(l.farmId).name}${l.backup?' '+badge('backup farm','warn'):''}${l.pkg?' '+badge('Pkg '+l.pkg):''}</td><td class="n">${l.kg} kg</td><td class="n">${rm(lineValue(l))}</td>
          <td class="n">${l.scans.length ? `<button class="btn sm" data-act="qr" data-v="${o.id}|${i}">Trace QR</button>` : ''}
            ${c ? badge(c.status==='open'?'Problem reported':c.status==='refunded'?'Refunded '+rm(c.amount):'Not approved', c.status==='refunded'?'good':'warn')
                : window24 ? `<button class="btn sm" data-act="complain" data-v="${o.id}|${i}">Report problem</button>` : ''}</td></tr>`; }).join('')}</table></div>
        <div class="card-h" style="margin:10px 0 0"><span class="muted small">${PAY_METHODS[o.pay]} · ${o.pickup==='hub'?'hub collection':'to premises'} · total ${rm(bl.total)}${o.status==='placed'?' (charged at cut-off)':''}</span>
          <div>${o.invoice ? `<button class="btn sm" data-act="invoice" data-v="${o.id}">🧾 Tax invoice</button>` : ''}
          ${ix>=6 ? (o.rating ? badge('Rated '+'★'.repeat(o.rating),'good') : `<span class="stars">${[1,2,3,4,5].map(n => `<button class="star" data-act="rate" data-v="${o.id}|${n}" aria-label="${n} stars">★</button>`).join('')}</span>`) : ''}</div></div></div>`; }).join('')
      : empty('No orders yet.'));
};

/* ============================================================ LOGISTICS */
VIEWS.logistics.run = () => {
  const d = state.cycle.date, st = state.cycle.step, s = S(), r = buildRoute(d);
  const os = state.orders.filter(o => o.date===d && o.status!=='placed'), t = state.cycle.truck || truckFor(os.length), byFarm = {};
  os.forEach(o => o.lines.forEach(l => { const x = byFarm[l.farmId] = byFarm[l.farmId] || {kg:0, crates:0}; x.kg += l.kg; x.crates++; }));
  const phase = st<1 ? badge('Provisional until cut-off','warn') : st<3 ? badge('Booked','info') : st<6 ? badge('In progress','info') : badge('Delivered','good');
  const fill = os.length/t.cap;
  return head("Today's run", `SejukLink Logistics (mock partner) · Brinchang → Shah Alam hub → ${areasLabel()} · ${fd(d)}`, phase) +
    `<div class="stats">${stat(os.length,'Orders')}${stat(kgf(sum(os,orderKg)),'Load')}${stat(r.door.length,'Van drops')}${stat(rm(t.cost + r.door.length*s.vanDrop),'Partner fees')}</div>
    <div class="cols">
      <div class="card"><h2>1 · Brinchang drop-off, 02:30–04:00</h2>${Object.keys(byFarm).length ? `<table><tr><th>Farm</th><th class="n">Crates</th><th class="n">Kg</th><th>Scan 2</th></tr>${Object.entries(byFarm).map(([f,x]) => `<tr><td>${farm(f).name}</td><td class="n">${x.crates}</td><td class="n">${x.kg}</td><td>${st>=3?badge('weighed · grade A','good'):badge('waiting')}</td></tr>`).join('')}</table>` : empty('Nothing booked yet. Orders lock at cut-off.')}</div>
      <div class="card"><h2>2 · Chilled linehaul, 04:00–08:00</h2>
        <p><b>${t.name}</b> · ${rm(t.cost)} per trip · about ${t.cap} orders</p>
        <div class="bar ${fill<0.7?'warn':''}"><i style="width:${Math.min(100,fill*100)}%"></i></div>
        <p class="small" style="margin-top:8px">${Math.round(fill*100)}% of capacity. ${fill<0.7 ? 'Under the 70% target: we need more buyers per delivery day.' : 'Good load.'}</p>
        ${state.cycle.truck && st>=4 ? `<p class="small">Temperature log (target 2–8 °C): ${state.cycle.truck.temps.map(x => `<span class="temp">${x} °C</span>`).join(' ')} ${badge('within range','good')}</p>` : ''}</div>
    </div>
    <div class="card"><h2>3 · Shah Alam hub and van route, from 09:30</h2>${r.all.length ? `<div class="tw"><table><tr><th>ETA</th><th>Buyer</th><th>Area</th><th class="n">Kg</th><th>Status</th></tr>
      ${r.door.map(o => { const bb = buyer(o.buyerId); return `<tr><td>${st>=5?hhmm(o.eta):'–'}</td><td>${bb.name}<br><span class="muted small">${bb.place}</span></td><td>${AREAS[bb.area]}</td><td class="n">${orderKg(o)}</td><td>${o.status==='delivered'||o.status==='completed'?badge('POD · scan 4','good'):badge(ORDER_LABEL[o.status])}</td></tr>`; }).join('')}
      ${r.hub.map(o => `<tr><td>09:30</td><td>${buyer(o.buyerId).name}</td><td>Hub collection</td><td class="n">${orderKg(o)}</td><td>${o.status==='delivered'||o.status==='completed'?badge('Collected','good'):badge(ORDER_LABEL[o.status])}</td></tr>`).join('')}</table></div>
      ${st>=5 && r.door.length ? `<p class="muted small" style="margin-top:8px">Last drop ${hhmm(r.door[r.door.length-1].eta)} → about ${hoursFromHarvest(r.door[r.door.length-1].eta).toFixed(1)} hours after harvest (target: within 24).</p>` : ''}`
      : empty('No orders yet.')}</div>`;
};

/* ============================================================ ADMIN */
VIEWS.admin.overview = () => {
  const L = state.last, T = state.totals, s = S(), d = state.cycle.date, now = state.orders.filter(o => o.date===d);
  const live = `<div class="card"><div class="card-h"><h2>Live: delivery ${fd(d)}</h2>${badge(STEPS[state.cycle.step].label,'info')}</div>
    <div class="stats" style="margin:0">${stat(now.length,'Orders')}${stat(rm(sum(now, o => goods(o))),'GMV')}${stat(openComplaints().length,'Open complaints', openComplaints().length?'bad':'')}${stat(adminUnread(),'Unread chats')}</div></div>`;
  if (!L) return head('Overview', 'Results of the last completed delivery day.') + live + empty('No delivery completed yet. Press <b>Next step →</b> until "Confirm & pay" to see the money split.');
  const kpi = (k, actual, target, ok) => `<tr><td>${k}</td><td class="n">${actual}</td><td class="n muted">${target}</td><td>${ok?badge('on target','good'):badge('below','warn')}</td></tr>`;
  const refundRate = T.orders ? state.complaints.filter(c=>c.status==='refunded').length/T.orders*100 : 0;
  const recs = state.farms.filter(f => f.verified), recOk = recs.filter(f => dataHealth(f)>=75).length/recs.length*100;
  return head('Overview', `Results for ${fd(L.date)}. All time: ${T.cycles} delivery day(s), ${rm(T.gmv)} GMV, ${T.orders} orders.`) + live +
    `<div class="stats">${stat(rm(L.gmv),'GMV')}${stat(rm(L.revenue),'HasilSegar revenue')}${stat(rm(L.net),'Trip result', L.net<0?'bad':'good')}${stat(Math.round(L.fill*100)+'%','Truck load', L.fill<0.7?'bad':'good')}${stat(L.avgH.toFixed(1)+' h','Harvest to buyer')}</div>
    ${L.fill<0.7 ? `<div class="note warn">The truck carried ${L.orders} of about ${Math.round(L.orders/L.fill)} orders. At roughly ${rm((L.revenue-L.vans-L.payFees)/Math.max(1,L.orders))} margin per order, a ${L.truckName} needs about ${Math.ceil(L.truck/Math.max(1,(L.revenue-L.vans-L.payFees)/Math.max(1,L.orders)))} orders to cover its cost. This is why buyer growth is the main risk.</div>` : ''}
    <div class="cols"><div class="card"><h2>Where the money goes</h2><table>
      <tr><td>Produce sold (GMV, farm prices)</td><td class="n"><b>${rm(L.gmv)}</b></td></tr>
      <tr><td>Paid to farms (${100-s.commission}%)</td><td class="n">${rm(L.farmers)}</td></tr>
      <tr><td>Loyalty savings given to subscribers</td><td class="n">${rm(-L.disc)}</td></tr>
      <tr><td>HasilSegar commission (net of loyalty)</td><td class="n">${rm(L.comm)}</td></tr>
      <tr><td>+ Delivery fees</td><td class="n">${rm(L.fees)}</td></tr>
      <tr><td>− Chilled truck (${L.truckName})</td><td class="n">${rm(-L.truck)}</td></tr>
      <tr><td>− Vans (${L.drops} drops × ${rm(s.vanDrop)})</td><td class="n">${rm(-L.vans)}</td></tr>
      <tr><td>− Payment gateway fees (${s.payFeePct}%)</td><td class="n">${rm(-L.payFees)}</td></tr>
      <tr><td><b>Trip result</b></td><td class="n"><b>${rm(L.net)}</b></td></tr></table></div>
    <div class="card"><h2>Key operating measures</h2><table><tr><th>Measure</th><th class="n">Actual</th><th class="n">Target</th><th></th></tr>
      ${kpi('Delivered within 24 h of harvest', Math.round(T.ontime/Math.max(1,T.orders)*100)+'%', '≥ 95%', T.ontime/Math.max(1,T.orders)>=0.95)}
      ${kpi('Orders refunded', refundRate.toFixed(1)+'%', '< 3%', refundRate<3)}
      ${kpi('Truck load', Math.round(L.fill*100)+'%', '≥ 70%', L.fill>=0.7)}
      ${kpi('Farms with complete records', Math.round(recOk)+'%', '≥ 90%', recOk>=90)}
      ${kpi('Linehaul within 2–8 °C', '100%', '100%', true)}</table></div></div>`;
};

VIEWS.admin.forecast = () => {
  const days = forecastDays();
  return head('Demand forecast', 'Next six delivery days. Subscriptions are confirmed demand; order history gives the rest.') +
    `<div class="card"><div class="legend"><span><i style="background:var(--accent)"></i>Confirmed (subscriptions)</span><span><i style="background:#a9d7b5"></i>Expected one-off orders (14-day average)</span></div></div>
    <div class="fc-grid">${Object.keys(CROPS).map(c => { const v = days.map(x => ({s:subKg(c,x), p:Math.round(histAvg(c))})), mx = Math.max(...v.map(a=>a.s+a.p),1), t = trendPct(c);
      return `<div class="card" style="margin:0"><div class="card-h"><h2>${CROPS[c].e} ${CROPS[c].n}</h2><span class="small muted">${sum(v,a=>a.s+a.p)} kg · ${t>0?'+':''}${t}%</span></div>
        <div class="fc">${v.map((a,i) => `<div class="col"><div class="p" style="height:${a.p/mx*85}px"></div><div class="s" style="height:${a.s/mx*85}px"></div><div class="lb">${WD[wd(days[i])]}</div></div>`).join('')}</div></div>`; }).join('')}</div>
    <p class="muted small" style="margin-top:14px">Launch: moving average. Year 2: planting suggestions. Year 3: AI crop advice (Farm insights plan) and IoT sensors.</p>`;
};

VIEWS.admin.people = () => head('Farms & buyers', 'Verify new farms, watch record completeness, ratings and subscriber loyalty.') +
  `<div class="card"><h2>Farms</h2><div class="tw"><table><tr><th>Farm</th><th>myGAP</th><th>Records</th><th class="n">Rating</th><th>Status</th></tr>
    ${state.farms.map(f => `<tr><td>${f.name}<br><span class="muted small">${f.area}</span></td><td>${f.mygap?badge('myGAP','good'):'–'}</td>
      <td style="min-width:120px"><div class="bar ${dataHealth(f)<75?'warn':''}"><i style="width:${dataHealth(f)}%"></i></div><span class="small">${dataHealth(f)}%</span></td>
      <td class="n">${farmRating(f.id)||'–'}</td>
      <td>${f.verified ? badge('Verified','good') : `<button class="btn primary sm" data-act="verify" data-v="${f.id}">Verify farm</button>`}</td></tr>`).join('')}</table></div></div>
  <div class="card"><h2>Business buyers</h2><div class="tw"><table><tr><th>Buyer</th><th>Area</th><th>Subscriber</th><th class="n">Commission</th><th class="n">Deliveries</th></tr>
    ${state.buyers.map(b => `<tr><td>${b.name}<br><span class="muted small">${b.type}</span></td><td>${AREAS[b.area]}</td><td>${isSubscriber(b)?badge(b.subMonths+' months','good'):'–'}</td><td class="n">${commRate(b)}%</td><td class="n">${b.completed}</td></tr>`).join('')}</table></div></div>`;

VIEWS.admin.support = () => {
  const threads = Object.keys(state.chats).sort((a,b) => unreadFor(b,'admin')-unreadFor(a,'admin'));
  const sel = ui.chatWith && state.chats[ui.chatWith] ? ui.chatWith : threads[0];
  const comp = state.complaints.slice().reverse();
  return head('Support', 'Chats and problem reports from farms and buyers, live from their tabs.') +
    `<div class="cols"><div class="card"><h2>Chats</h2>${threads.length ? `<div class="threads">${threads.map(k => { const n = unreadFor(k,'admin');
        return `<button class="${k===sel?'on':''}" data-act="thread" data-v="${k}">${esc(threadName(k))}${n?` <span class="count">${n}</span>`:''}</button>`; }).join('')}</div>
      ${sel ? chatPane(sel) : ''}` : empty('No chats yet.')}</div>
    <div class="card"><h2>Problem reports</h2>${comp.length ? comp.map(c => { const o = findOrder(c.orderId), l = o.lines[c.li];
      return `<div class="complaint">${c.photo ? `<img src="${c.photo}" alt="Photo from buyer">` : '<div class="nophoto">no photo</div>'}
        <div><b>${buyer(c.buyerId).name}</b> · ${o.id}<br><span class="small">${CROPS[l.crop].n} ${l.kg} kg from ${farm(c.farmId).name} · ${esc(c.reason)}</span>
        ${c.note?`<br><span class="small muted">"${esc(c.note)}"</span>`:''}<br>
        ${c.status==='open' ? `<button class="btn primary sm" data-act="refund" data-v="${c.id}">Refund ${rm(c.amount)}</button> <button class="btn sm" data-act="reject" data-v="${c.id}">Reject</button>`
          : badge(c.status==='refunded'?'Refunded '+rm(c.amount)+' (from farm payout)':'Rejected', c.status==='refunded'?'good':'')}</div></div>`; }).join('')
      : empty('No problem reports. Buyers can report within 24 hours of delivery.')}</div></div>`;
};
function chatPane(k){
  markRead(k,'admin');
  return `<div class="chat">${(state.chats[k]||[]).map(m => `<div class="msg ${m.from==='admin'?'me':''}"><div class="bubble">${esc(m.text)}</div><span class="t">${m.from==='admin'?'HasilSegar':threadName(m.from)} · ${m.t}</span></div>`).join('')}
    <form data-form="chat" class="chat-form"><input type="hidden" name="thread" value="${k}"><input type="hidden" name="from" value="admin">
    <input name="text" placeholder="Reply to ${esc(threadName(k))}" autocomplete="off" required aria-label="Reply"><button class="btn primary">Send</button></form></div>`;
}

VIEWS.admin.settings = () => {
  const s = S(), F = (k,l,step) => `<div><label class="f">${l}</label><input type="number" step="${step||1}" name="${k}" value="${s[k]}"></div>`;
  return head('Settings', 'Business rules from the business plan. Change one and run a day to see the effect. All tabs update.') +
    `<div class="card"><form data-form="settings">
      <h3 class="sub">Commission and order rules</h3><div class="frow">${F('commission','Commission %')}${F('loyal1','After 12 months %')}${F('loyal2','After 24 months %')}${F('minOrder','Minimum order (RM)')}</div>
      <h3 class="sub">Delivery fees</h3><div class="frow">${F('feeDoor','To premises (RM)')}${F('feeSub','Subscription (RM)')}${F('feeHub','Hub collection (RM)')}</div>
      <h3 class="sub">Logistics and payment costs</h3><div class="frow">${F('truck1Cost','1-tonne trip (RM)')}${F('truck1Cap','1-tonne capacity (orders)')}${F('truck3Cost','3-tonne trip (RM)')}${F('truck3Cap','3-tonne capacity (orders)')}${F('vanDrop','Van per drop (RM)')}${F('payFeePct','Gateway fee %',0.1)}</div>
      <button class="btn primary" style="margin-top:16px">Save settings</button></form></div>`;
};

/* ============================================================ MODALS */
function vModal(){
  const m = ui.modal, close = `<button class="btn sm" data-act="closeModal">Close</button>`;
  if (m.type==='info') return vProjectInfo();
  if (m.type==='qr'){
    const o = findOrder(m.oid), l = o.lines[m.li], f = farm(l.farmId), hd = addDays(o.date,-1);
    const plant = f.records.filter(r => r.type==='tanam' && r.crop===l.crop).sort((a,b)=>b.date.localeCompare(a.date))[0];
    const spray = f.records.filter(r => r.type==='racun' && r.crop===l.crop && r.date<hd).sort((a,b)=>b.date.localeCompare(a.date))[0];
    const gap = spray ? Math.round((pd(hd) - pd(spray.date))/864e5) : null, last = l.scans[l.scans.length-1];
    return `<div class="card-h"><h2>Crate trace</h2>${close}</div>
      <div class="frow" style="align-items:center">${qrSvg(l.qr)}<div><b>${CROPS[l.crop].e} ${CROPS[l.crop].n}, ${l.kg} kg</b><br>${f.name}, ${f.area} ${f.mygap?badge('myGAP','good'):''}<br><span class="muted small">${l.qr}</span></div></div>
      <table style="margin-top:12px">
        <tr><td class="muted">Planted</td><td>${plant ? fd(plant.date) : 'not recorded'}</td></tr>
        <tr><td class="muted">Last spraying</td><td>${spray ? `${fd(spray.date)} · ${esc(spray.note)}<br>${badge(`${gap} days before harvest (safety period ${spray.phi} days)`,'good')}` : 'none recorded'}</td></tr>
        <tr><td class="muted">Harvested</td><td>${fd(hd)}</td></tr></table>
      <h3 class="sub">Scans</h3><ol class="scans">${SCAN_PLACES.map((p,i) => { const sc = l.scans.find(x => x.p===i);
        return `<li class="${sc?'on':''}"><b>${i+1}. ${p}</b><span>${sc ? sc.t + (sc.kg?` · ${sc.kg} kg · grade ${sc.grade}`:'') + (sc.temp?` · ${sc.temp} °C`:'') : 'not yet'}</span></li>`; }).join('')}</ol>
      ${last && last.p===3 ? `<p class="small">Harvest to delivery: <b>${hoursFromHarvest(o.eta||570).toFixed(1)} hours</b>.</p>` : ''}
      <p class="muted small">Note: traceability shows origin and handling. It does not by itself certify pesticide safety.</p>`;
  }
  if (m.type==='labels'){
    const lines = farmLines(ui.farmId, state.cycle.date);
    return `<div class="card-h"><h2>QR labels for ${fd(state.cycle.date)}</h2>${close}</div><p class="muted small">Stick one on each order crate when you pack it (scan 1).</p>
      <div class="labels">${lines.map(({o,l}) => `<div class="label">${qrSvg(l.qr, 70)}<div><b>${o.id}</b><br>${buyer(o.buyerId).name}<br>${CROPS[l.crop].n} ${l.kg} kg<br><span class="muted small">${l.qr}</span></div></div>`).join('')}</div>`;
  }
  if (m.type==='complain'){
    const o = findOrder(m.oid), l = o.lines[m.li];
    return `<div class="card-h"><h2>Report a problem</h2>${close}</div>
      <p class="small">${o.id} · ${CROPS[l.crop].n} ${l.kg} kg from ${farm(l.farmId).name} · value ${rm(lineValue(l))}</p>
      <form data-form="complain"><input type="hidden" name="ref" value="${m.oid}|${m.li}">
        <label class="f">What went wrong?</label><select name="reason"><option>Damaged or wilted</option><option>Short weight</option><option>Wrong item</option><option>Not delivered</option></select>
        <label class="f">Photo (required for quality problems)</label><input type="file" name="photo" accept="image/*" id="cp-photo">
        <label class="f">Note</label><input name="note" style="width:100%" placeholder="e.g. 3 heads of salad wilted">
        <p class="muted small" style="margin-top:8px">Reports are accepted within 24 hours of delivery. Approved refunds come off the farm's payout.</p>
        <button class="btn primary" style="margin-top:8px">Send report</button></form>`;
  }
  if (m.type==='invoice'){
    const o = findOrder(m.oid), b = buyer(o.buyerId), bl = o.bill || bill(o);
    return `<div class="card-h"><h2>🧾 Tax invoice ${o.invoice}</h2>${close}</div>
      <p class="small">HasilSegar · Shah Alam, Selangor<br>Bill to: <b>${b.name}</b>, ${b.place}<br>Delivery ${fd(o.date)} · order ${o.id} · paid by ${PAY_METHODS[o.pay]}</p>
      <table>${o.lines.map(l => `<tr><td>${CROPS[l.crop].n} (${farm(l.farmId).name})</td><td class="n">${l.kg} kg × ${rm(l.price)}</td><td class="n">${rm(lineValue(l))}</td></tr>`).join('')}
        ${bl.disc?`<tr><td colspan="2">Subscriber loyalty saving</td><td class="n">${rm(-bl.disc)}</td></tr>`:''}
        <tr><td colspan="2">Delivery fee</td><td class="n">${rm(bl.fee)}</td></tr>
        <tr><td colspan="2"><b>Total paid</b></td><td class="n"><b>${rm(bl.total)}</b></td></tr></table>
      <p class="muted small" style="margin-top:8px">Mock invoice for the prototype.</p>`;
  }
  if (m.type==='listing'){
    const l = m.id ? listing(m.id) : {crop:'kobis', readyKg:100, moq:10, price:suggest('kobis').mid};
    return `<div class="card-h"><h2>${m.id?'Edit listing':'New listing'}</h2>${close}</div>
      <form data-form="listing"><input type="hidden" name="id" value="${m.id||''}">
      <label class="f">Crop</label><select name="crop" id="lf-crop" ${m.id?'disabled':''}>${Object.keys(CROPS).map(c => `<option value="${c}" ${c===l.crop?'selected':''}>${CROPS[c].e} ${CROPS[c].n} (${CROPS[c].en})</option>`).join('')}</select>
      <div class="frow"><div><label class="f">Ready in field (kg)</label><input type="number" name="readyKg" min="0" value="${l.readyKg}"></div>
        <div><label class="f">MOQ (kg)</label><input type="number" name="moq" min="1" value="${l.moq}"></div>
        <div><label class="f">Your price (RM/kg)</label><input type="number" step="0.05" min="0.1" name="price" id="lf-price" value="${l.price}"></div></div>
      <div id="price-hint" style="margin-top:14px">${priceHint(l.crop, l.price)}</div>
      <button class="btn primary">Save listing</button></form>`;
  }
  if (m.type==='rec'){
    const crops = [...new Set(state.listings.filter(l=>l.farmId===ui.farmId).map(l=>l.crop))];
    return `<div class="card-h"><h2>${REC_ICON[m.kind]} ${REC[m.kind]}</h2>${close}</div>
      <form data-form="record"><input type="hidden" name="type" value="${m.kind}">
      <p class="muted small">Date: ${fd(today())} (today)</p>
      <label class="f">Crop</label><select name="crop">${Object.keys(CROPS).map(c => `<option value="${c}" ${crops[0]===c?'selected':''}>${CROPS[c].e} ${CROPS[c].n}</option>`).join('')}</select>
      <label class="f">${m.kind==='racun'?'Product name':'Note'}</label><input name="note" style="width:100%" placeholder="${m.kind==='racun'?'e.g. Fungicide A':m.kind==='tanam'?'e.g. Plot C, 1,500 seedlings':'e.g. NPK 15-15-15'}" required>
      ${m.kind==='racun' ? `<label class="f">Safety period before harvest (days, from the label)</label><input type="number" name="phi" min="1" value="7" required>
        <p class="muted small" style="margin-top:6px">HasilSegar stops selling this crop from your farm until the period is over.</p>` : ''}
      <button class="btn primary" style="margin-top:14px">Save record</button></form>`;
  }
  return '';
}

function priceHint(crop, price){
  const s = suggest(crop), c = S().commission/100, net = price*(1-c), gate = s.ref*0.45;
  const pos = price > s.ref*1.10 ? ['bad','Too high: buyers may go elsewhere.'] : price < s.ref*0.90 ? ['warn','Below market: you could earn more.'] : ['good','Competitive for business buyers.'];
  return `<div class="note"><b>Suggested: ${rm(s.low)} – ${rm(s.high)}/kg</b> <button type="button" class="btn sm" data-act="useSug" data-v="${s.mid}">Use ${rm(s.mid)}</button><br>
      <span class="small muted">Based on a wholesale reference (mock) of ${rm(s.ref)} and a demand trend of ${s.trend>0?'+':''}${s.trend}%.</span></div>
    <div class="note ${pos[0]}">${pos[1]} You take home <b>${rm(net)}/kg</b> after ${S().commission}% commission, about <b>${(net/gate).toFixed(1)}×</b> the usual farm-gate price (${rm(gate)}).</div>`;
}

/* Decorative QR-style image (not a real QR code) */
function qrSvg(text, size){
  let h = 0; for (const ch of String(text)) h = (h*31 + ch.charCodeAt(0))>>>0;
  const rnd = mulberry32(h), n = 21; let r = '';
  for (let y=0;y<n;y++) for (let x=0;x<n;x++){
    const fx = x<7 ? x : x>=n-7 ? x-(n-7) : -1, fy = y<7 ? y : y>=n-7 ? y-(n-7) : -1;
    let on;
    if (fx>=0 && fy>=0 && !(x>=n-7 && y>=n-7)) on = fx===0||fx===6||fy===0||fy===6||(fx>=2&&fx<=4&&fy>=2&&fy<=4);
    else if ((x===7||y===7||x===n-8||y===n-8) && (x<8||y<8)) on = false;
    else on = rnd() < .5;
    if (on) r += `<rect x="${x}" y="${y}" width="1" height="1"/>`;
  }
  const px = size||110;
  return `<svg viewBox="-1 -1 23 23" width="${px}" height="${px}" style="background:#fff;border:1px solid var(--line);border-radius:8px;flex:none" shape-rendering="crispEdges" aria-hidden="true"><g fill="#111">${r}</g></svg>`;
}
