/* ============================================================
   tour.js: guided story of one delivery, from listing to payout.
   Each stop sets the cycle step and opens the right role and page.
   ============================================================ */
const TOUR = [
  {cycle:0, role:null, title:'One delivery at HasilSegar',
   text:"We'll follow one delivery day from farm listing to farm payout in 14 short stops. Tip: after the tour, open each role in its own tab from this page."},
  {cycle:0, role:'farmer', page:'listings', farm:'F1', title:'1. Farms list what is ready',
   text:'Ladang Ah Seng sets its own price and minimum quantity (MOQ). HasilSegar adds no mark-up. Click Edit to see the price suggestion and take-home pay (80%).'},
  {cycle:0, role:'buyer', page:'shop', buyer:'B6', title:'2. A grocer shops from many farms',
   text:'Kedai Barakah can mix items from several farms or add Package A or B. Every order must reach the RM150 minimum. Ordering closes at 10 pm, two days before delivery.'},
  {cycle:0, role:'buyer', page:'subs', buyer:'B4', title:'3. Traders subscribe',
   text:'Gerai Hijau has subscriptions on Tue, Thu and Sat. Subscribers pay RM20 delivery, and after 24 months the commission falls to 16%; the saving goes to the buyer.'},
  {cycle:1, role:'farmer', page:'today', farm:'F1', title:'4. 22:00 cut-off',
   text:'Subscriptions become orders, every order is charged, and each farm gets its pick list and QR labels. No buyer, no harvest.'},
  {cycle:1, role:'farmer', page:'listings', farm:'F5', title:'5. Farm records keep food safe',
   text:'Ladang Lim Bros sprayed its tomatoes recently. The record blocks them until the safety period ends, so the system used another farm.'},
  {cycle:2, role:'farmer', page:'records', farm:'F1', title:'6. Harvest is recorded for the farmer',
   text:'Farms harvest only what was sold and pack each order with its QR label (scan 1). The harvest is saved to the farm records automatically.'},
  {cycle:3, role:'logistics', page:'run', title:'7. Brinchang drop-off, 2:30 am',
   text:'Each crate is scanned (scan 2), weighed and graded. The weight goes into the farm records, so the farmer types nothing.'},
  {cycle:4, role:'logistics', page:'run', title:'8. Chilled truck to Shah Alam',
   text:'A 1-tonne or 3-tonne chilled truck carries the orders about 200 km at 2–8 °C. Truck load shows whether the trip pays off.'},
  {cycle:6, role:'buyer', page:'orders', buyer:'B4', title:'9. Delivered within 24 hours of harvest',
   text:'Orders are sorted at the Shah Alam hub (scan 3) and delivered by van with proof of delivery (scan 4). Click "Trace QR" to see all four scans and the spraying record.'},
  {cycle:6, role:'buyer', page:'orders', buyer:'B6', title:'10. Rate or report a problem',
   text:'Buyers rate each order and can report a problem with a photo within 24 hours. The admin sees it live in Support.'},
  {cycle:7, role:'admin', page:'overview', title:'11. Money is split',
   text:'Farms get 80% of their price. HasilSegar keeps the commission plus delivery fees and pays the truck, vans and gateway. Key measures are checked against the business plan targets.'},
  {cycle:7, role:'admin', page:'support', title:'12. Support and complaints',
   text:'Chats and problem reports from every tab arrive here. Approving a refund deducts it from that farm\'s weekly payout.'},
  {cycle:7, role:'admin', page:'forecast', title:'13. Data becomes a forecast',
   text:'Subscriptions plus order history give each farm a demand forecast, so farmers know what to plant.'},
  {cycle:7, role:null, title:'Tour complete',
   text:'Now try it live: open the Buyer, Farm and Admin roles in separate tabs with ↗ New tab, place an order or send a chat, and watch the other tabs update.'},
];

function tourApply(i){
  const t = TOUR[i];
  while (state.cycle.step < t.cycle) nextStep();
  if (t.role){ ui.screen = 'app'; ui.role = t.role; if (t.page) ui.pages[t.role] = t.page; }
  else ui.screen = 'login';
  if (t.farm) ui.farmId = t.farm;
  if (t.buyer) ui.buyerId = t.buyer;
  ui.modal = null; ui.drawer = false; ui.tour = i;
}

function tourCard(){
  const i = ui.tour, t = TOUR[i], last = i===TOUR.length-1;
  return `<div class="tour" role="dialog" aria-label="Guided tour"><div class="k">Guided tour · ${i}/${TOUR.length-1}</div><h3>${t.title}</h3><p>${t.text}</p>
    <div class="row"><button class="btn sm" data-act="tourEnd">Exit tour</button>
    <button class="btn primary sm" data-act="${last?'tourEnd':'tourNext'}">${last?'Finish':'Next →'}</button></div></div>`;
}
