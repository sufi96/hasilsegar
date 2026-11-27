/* ============================================================
   logic.js: business rules and the delivery cycle.
   `state` = shared data (all tabs). `ui` = this tab only.
   ============================================================ */
let state, ui;

const farm    = id => state.farms.find(f => f.id===id);
const buyer   = id => state.buyers.find(b => b.id===id);
const listing = id => state.listings.find(l => l.id===id);
const findOrder = id => state.orders.find(o => o.id===id);
const S = () => state.settings;

const today = () => addDays(state.cycle.date, STEPS[state.cycle.step].off);
const lineValue = l => l.kg*l.price;
const goods   = o => sum(o.lines, lineValue);
const orderKg = o => sum(o.lines, l => l.kg);
const areasLabel = () => Object.values(AREAS).join(' + ');

function log(role, msg, kind){
  state.log.push({t:`${fd(today())} ${STEPS[state.cycle.step].time}`, role, msg, kind:kind||''});
}

/* ---------- pricing rules (business plan 1.5 and 5.2) ---------- */
const isSubscriber = b => state.subs.some(s => s.buyerId===b.id && s.active);
function commRate(b){                         // 20%, then 18% and 16% for loyal subscribers
  if (!isSubscriber(b)) return S().commission;
  return b.subMonths>=24 ? S().loyal2 : b.subMonths>=12 ? S().loyal1 : S().commission;
}
const loyaltyPct = b => S().commission - commRate(b);   // saving passed to the buyer
function feeFor(source, pickup){
  return pickup==='hub' ? S().feeHub : source==='sub' ? S().feeSub : S().feeDoor;
}
// Full price breakdown of an order (used by cart, orders, invoices and settlement)
function bill(o){
  const b = buyer(o.buyerId), g = goods(o), disc = r2(g*loyaltyPct(b)/100), fee = feeFor(o.source, o.pickup);
  return {goods:g, disc, fee, total:r2(g-disc+fee), farmShare:r2(g*(100-S().commission)/100), comm:r2(g*commRate(b)/100)};
}

/* ---------- spraying safety: no harvest until the pre-harvest interval has passed ---------- */
function phiBlock(farmId, crop, harvestDate){
  let until = null;
  farm(farmId).records.forEach(r => {
    if (r.type==='racun' && r.crop===crop && r.phi && r.date<=harvestDate){
      const safe = addDays(r.date, r.phi);
      if (harvestDate < safe && (!until || safe > until)) until = safe;
    }
  });
  return until;
}

/* Which delivery day a new one-off order goes to */
const orderDate = () => state.cycle.step===0 ? state.cycle.date : nextDeliveryDay(state.cycle.date);
const onSale = (l, date) => farm(l.farmId).verified && !phiBlock(l.farmId, l.crop, addDays(date,-1)) && l.readyKg>=l.moq;

/* Match an item to farms: preferred farm, then cheapest safe listing (myGAP first on ties), then backups */
function allocate(crop, kg, pref, date, quiet){
  const hd = addDays(date,-1), lines = []; let need = kg;
  const cands = state.listings.filter(l => l.crop===crop && l.readyKg>0 && farm(l.farmId).verified).filter(l => {
    const blk = phiBlock(l.farmId, crop, hd);
    if (blk && !quiet) log('System', `Skipped ${farm(l.farmId).name} ${CROPS[crop].n}: spraying safety period until ${fd(blk)}.`, 'w');
    return !blk;
  }).sort((a,b) => (b.farmId===pref)-(a.farmId===pref) || a.price-b.price || farm(b.farmId).mygap-farm(a.farmId).mygap);
  cands.forEach(l => {
    if (need<=0) return;
    const take = Math.min(l.readyKg, need);
    if (take < Math.min(l.moq, need)) return;
    l.readyKg -= take; need -= take;
    lines.push({listingId:l.id, farmId:l.farmId, crop, kg:take, price:l.price, scans:[], backup: !!pref && l.farmId!==pref});
  });
  return {lines, short:need};
}
const pkgValue = k => sum(PACKAGES[k].items, ([c,kg]) => kg*CROPS[c].ref*0.97);

function newOrder(buyerId, date, source, lines, extra){
  const o = Object.assign({id:'HS-'+(++state.seq), buyerId, date, source, pay:'fpx', pickup:'door', lines, status:'placed'}, extra||{});
  state.orders.push(o); return o;
}

/* ---------- logistics ---------- */
function truckFor(nOrders){
  const s = S();
  return nOrders <= s.truck1Cap ? {name:'1-tonne chilled truck', cap:s.truck1Cap, cost:s.truck1Cost}
                                : {name:'3-tonne chilled truck', cap:s.truck3Cap, cost:s.truck3Cost};
}
// Van route from the Shah Alam hub: door deliveries grouped by area; hub pickups wait at the hub
function buildRoute(date){
  const os = state.orders.filter(o => o.date===date && o.lines.length && o.status!=='placed');
  const door = os.filter(o => o.pickup!=='hub').sort((a,b) => buyer(a.buyerId).area.localeCompare(buyer(b.buyerId).area) || a.id.localeCompare(b.id));
  door.forEach((o,i) => o.eta = 585 + i*20);          // first drop 09:45, then every 20 min
  os.filter(o => o.pickup==='hub').forEach(o => o.eta = 570);   // 09:30 at the hub
  return {door, hub:os.filter(o => o.pickup==='hub'), all:os};
}
const hhmm = m => `${String(Math.floor(m/60)%24).padStart(2,'0')}:${String(m%60).padStart(2,'0')}`;
const hoursFromHarvest = eta => 9 + eta/60;     // harvest about 15:00 on D-1

/* ---------- forecast (simple: subscriptions + 14-day average; not AI yet) ---------- */
function forecastDays(){ let d = state.cycle.step===7 ? nextDeliveryDay(state.cycle.date) : state.cycle.date, out = [d];
  while (out.length<6){ d = nextDeliveryDay(d); out.push(d); } return out; }
function subKg(crop, date, farmId){
  return sum(state.subs.filter(s => s.active && s.days.includes(wd(date)) && (farmId===undefined || s.farmPref===farmId)), s =>
    s.pkg ? sum(PACKAGES[s.pkg].items.filter(([c]) => c===crop), ([,kg]) => kg) : s.crop===crop ? s.kg : 0);
}
function histAvg(crop, n){ const a = (state.history[crop]||[]).slice(-(n||14)); return a.length ? sum(a,x=>x.kg)/a.length : 0; }
function trendPct(crop){
  const h = state.history[crop]||[]; if (h.length<14) return 0;
  const l = sum(h.slice(-7),x=>x.kg), p = sum(h.slice(-14,-7),x=>x.kg); return p ? Math.round((l-p)/p*100) : 0;
}
function suggest(crop){
  const ref = CROPS[crop].ref, t = trendPct(crop), adj = t>10 ? 1.03 : t<-10 ? 0.97 : 1;
  return {ref, low:r2(ref*0.95), high:r2(ref*1.05), mid:r2(ref*adj), trend:t};
}
function dataHealth(f){
  const crops = [...new Set(state.listings.filter(l=>l.farmId===f.id).map(l=>l.crop))];
  const planted = crops.filter(c => f.records.some(r => r.type==='tanam' && r.crop===c)).length;
  const recent = f.records.some(r => r.date >= addDays(today(),-14));
  const sprays = f.records.filter(r => r.type==='racun');
  return Math.round((crops.length ? planted/crops.length*50 : 0) + (recent?25:0) + (sprays.every(r => r.phi>0)?25:0));
}
function farmRating(fid){
  const rs = state.orders.filter(o => o.rating && o.lines.some(l => l.farmId===fid)).map(o => o.rating);
  return rs.length ? (sum(rs,x=>x)/rs.length).toFixed(1) : null;
}

/* ---------- chat ---------- */
const threadName = k => k==='admin' ? 'HasilSegar' : (farm(k)||buyer(k)).name;
function sendMsg(thread, from, text){
  (state.chats[thread] = state.chats[thread] || []).push({from, t:`${fd(today())} ${new Date().toTimeString().slice(0,5)}`, text});
}
const unreadFor = (thread, viewer) => (state.chats[thread]||[]).filter(m => !m.read && (viewer==='admin' ? m.from!=='admin' : m.from==='admin')).length;
function markRead(thread, viewer){ (state.chats[thread]||[]).forEach(m => { if (viewer==='admin' ? m.from!=='admin' : m.from==='admin') m.read = true; }); }
const adminUnread = () => sum(Object.keys(state.chats), k => unreadFor(k,'admin'));
const openComplaints = () => state.complaints.filter(c => c.status==='open');

/* ---------- payout ledger (weekly) ---------- */
function weekLedger(fid){ const w = state.ledger.pending[fid] = state.ledger.pending[fid] || {gross:0, comm:0, refunds:0}; return w; }
const pendingNet = fid => { const w = state.ledger.pending[fid]; return w ? r2(w.gross - w.comm - w.refunds) : 0; };

/* ============================================================
   DELIVERY CYCLE (business plan Table A.12). One step per click.
   ============================================================ */
function nextStep(){
  const st = state.cycle.step;
  if (st===7) return newCycle();
  state.cycle.step = st+1;
  return [null, doCutoff, doHarvest, doDropoff, doLinehaul, doHub, doDeliver, doSettle][st+1]();
}

function doCutoff(){
  const d = state.cycle.date, w = wd(d); let made = 0;
  // 1. Subscriptions become orders (one order per buyer)
  state.buyers.forEach(b => {
    const subs = state.subs.filter(s => s.buyerId===b.id && s.active && s.days.includes(w));
    if (!subs.length) return;
    const lines = [];
    subs.forEach(s => {
      const items = s.pkg ? PACKAGES[s.pkg].items : [[s.crop, s.kg]];
      items.forEach(([c,kg]) => {
        const r = allocate(c, kg, s.farmPref, d);
        r.lines.forEach(l => { if (s.pkg) l.pkg = s.pkg; });
        lines.push(...r.lines);
        if (r.short>0){
          state.short.push({date:d, buyerId:b.id, crop:c, kg:r.short});
          log('System', `Short ${r.short} kg ${CROPS[c].n} for ${b.name}: no farm had enough. Not charged.`, 'w');
        }
      });
    });
    if (lines.length){ newOrder(b.id, d, 'sub', lines, {pay:b.pay||'fpx', pickup:b.pickup||'door'}); made++;
      if (lines.some(l => l.backup)) log('System', `Backup farm used for ${b.name}.`); }
  });
  // 2. Lock and charge every order; issue pick lists and QR labels
  const os = state.orders.filter(o => o.date===d && o.status==='placed');
  os.forEach(o => { o.status = 'locked'; o.bill = bill(o);
    o.lines.forEach((l,i) => l.qr = `HS${d.slice(2).replace(/-/g,'')}-${o.id.slice(3)}-${i+1}`); });
  log('System', `Cut-off: ${made} subscription order(s) created, ${os.length} order(s) paid and locked (${kgf(sum(os,orderKg))}). Pick lists and QR labels sent to farms; truck and vans booked.`);
  return {msg:`${os.length} orders paid and locked. Farms got their pick lists and QR labels.`, go:['farmer','today']};
}
function doHarvest(){
  const d = state.cycle.date, agg = {};
  state.orders.filter(o => o.date===d && o.status==='locked').forEach(o => { o.status = 'packed';
    o.lines.forEach(l => { l.scans.push({p:0, t:`${fd(addDays(d,-1))} 16:00`}); const k = l.farmId+'|'+l.crop; agg[k] = (agg[k]||0) + l.kg; }); });
  Object.entries(agg).forEach(([k,kg]) => { const [f,c] = k.split('|');
    farm(f).records.push({id:state.recSeq++, date:addDays(d,-1), type:'tuai', crop:c, note:`${kg} kg packed for HasilSegar orders (auto-recorded)`, phi:0}); });
  log('Farmer', `Farms harvested and packed ${Object.keys(agg).length} batch(es), only what was sold. QR scan 1 at the farm.`);
  return {msg:'Farms harvested only what was sold, packed and labelled each order (scan 1).', go:['farmer','records']};
}
function doDropoff(){
  const d = state.cycle.date; let crates = 0;
  state.orders.filter(o => o.date===d && o.status==='packed').forEach(o => { o.status = 'dropped';
    o.lines.forEach(l => { crates++; l.scans.push({p:1, t:`${fd(d)} 03:${String(10+crates%40).padStart(2,'0')}`, kg:r2(l.kg*(1+((crates%3)-1)*0.01)), grade:'A'}); }); });
  log('Admin', `Brinchang point: ${crates} crate(s) scanned (scan 2), weighed and graded. All grade A. Weights saved to farm records.`);
  return {msg:`${crates} crates scanned, weighed and graded at Brinchang (scan 2).`, go:['logistics','run']};
}
function doLinehaul(){
  const d = state.cycle.date, os = state.orders.filter(o => o.date===d && o.status==='dropped');
  os.forEach(o => o.status = 'in-transit');
  const t = truckFor(os.length);
  state.cycle.truck = {name:t.name, cost:t.cost, orders:os.length, cap:t.cap, temps:[3.6,4.1,4.8,5.2,4.4]};
  log('Logistics', `${t.name} left Brinchang at 04:00 with ${os.length} order(s) (${Math.round(os.length/t.cap*100)}% of capacity). Temperature 2–8 °C logged.`, os.length/t.cap<0.7?'w':'');
  return {msg:`${t.name} left Brinchang with ${os.length} orders.`, go:['logistics','run']};
}
function doHub(){
  const d = state.cycle.date, os = state.orders.filter(o => o.date===d && o.status==='in-transit');
  os.forEach(o => { o.status = 'at-hub'; o.lines.forEach(l => l.scans.push({p:2, t:`${fd(d)} 08:10`, temp:4.4})); });
  const r = buildRoute(d);
  log('Logistics', `Shah Alam hub: ${os.length} order(s) scanned in (scan 3) and sorted: ${r.door.length} van drop(s), ${r.hub.length} hub collection(s).`);
  return {msg:`Orders sorted at the Shah Alam hub (scan 3). Vans loaded.`, go:['logistics','run']};
}
function doDeliver(){
  const d = state.cycle.date, r = buildRoute(d);
  r.all.filter(o => o.status==='at-hub').forEach(o => { o.status = 'delivered';
    o.lines.forEach(l => l.scans.push({p:3, t:`${fd(d)} ${hhmm(o.eta)}`})); });
  const last = r.door.length ? r.door[r.door.length-1].eta : 570;
  log('Logistics', `${r.door.length} van drop(s) done by ${hhmm(last)} with proof of delivery (scan 4). ${r.hub.length} collected at the hub.`);
  return {msg:`Delivered by ${hhmm(last)}, within 24 hours of harvest. Buyers have 24 hours to report a problem.`, go:['buyer','orders']};
}
function doSettle(){
  const d = state.cycle.date, s = S(), r = buildRoute(d);
  const os = state.orders.filter(o => o.date===d && o.status==='delivered');
  let gmv=0, comm=0, fees=0, disc=0, paid=0;
  os.forEach(o => { o.status = 'completed'; o.invoice = 'INV-' + o.id.slice(3); const bl = o.bill || bill(o);
    gmv += bl.goods; comm += bl.comm; fees += bl.fee; disc += bl.disc; paid += bl.total;
    buyer(o.buyerId).completed++;
    o.lines.forEach(l => { const w = weekLedger(l.farmId), v = lineValue(l); w.gross += v; w.comm += v*s.commission/100; }); });
  const truck = state.cycle.truck || truckFor(os.length);
  const vans = r.door.length*s.vanDrop, payFees = paid*s.payFeePct/100, refunds = sum(state.complaints.filter(c => c.date===d && c.status==='refunded'), c => c.amount);
  const revenue = comm + fees, net = revenue - truck.cost - vans - payFees;
  const ontime = r.all.filter(o => hoursFromHarvest(o.eta||570) <= 24).length;
  state.last = {date:d, orders:os.length, kg:sum(os,orderKg), gmv, comm, fees, disc, revenue, truck:truck.cost, truckName:truck.name, fill:os.length/truck.cap,
    vans, payFees, net, farmers:gmv*(100-s.commission)/100, refunds, ontime, drops:r.door.length,
    avgH: r.all.length ? sum(r.all, o => hoursFromHarvest(o.eta||570))/r.all.length : 0, short:sum(state.short.filter(x=>x.date===d), x=>x.kg)};
  const T = state.totals; T.gmv+=gmv; T.revenue+=revenue; T.net+=net; T.orders+=os.length; T.cycles++; T.ontime+=ontime;
  Object.keys(CROPS).forEach(c => state.history[c].push({date:d,
    kg: sum(state.orders.filter(o => o.date===d && o.source==='one-off'), o => sum(o.lines.filter(l=>l.crop===c), l=>l.kg))}));
  log('Admin', `Settled ${fd(d)}: GMV ${rm(gmv)}, revenue ${rm(revenue)}, trip result ${rm(net)}. Tax invoices issued.`, net<0?'w':'');
  if (wd(d)===6){   // Saturday delivery closes the week: pay farms
    Object.keys(state.ledger.pending).forEach(f => { const w = state.ledger.pending[f], net = r2(w.gross-w.comm-w.refunds);
      if (net>0){ state.payouts.push({farmId:f, date:today(), gross:r2(w.gross), comm:r2(w.comm), refunds:r2(w.refunds), net});
        state.ledger.paid[f] = (state.ledger.paid[f]||0) + net; log('Farmer', `Weekly payout ${rm(net)} sent to ${farm(f).name}.`); } });
    state.ledger.pending = {};
  }
  return {msg:`Day settled: GMV ${rm(gmv)}, farms earn ${rm(gmv*(100-s.commission)/100)}.`, go:['admin','overview']};
}
function newCycle(){
  state.cycle.date = nextDeliveryDay(state.cycle.date); state.cycle.step = 0; state.cycle.truck = null;
  state.listings.forEach(l => l.readyKg = Math.min(l.baseKg, l.readyKg + Math.round(l.baseKg*0.4)));
  log('System', `Ordering open for delivery ${fd(state.cycle.date)}. Cut-off 22:00 on ${fd(addDays(state.cycle.date,-2))}.`);
  return {msg:`Ordering open for ${fd(state.cycle.date)} delivery.`, go:['buyer','shop']};
}
