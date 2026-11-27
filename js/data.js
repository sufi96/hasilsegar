/* ============================================================
   data.js: business constants, helpers and MOCK seed data.
   Business rules follow the final business plan.
   All farms, buyers, prices and records are made up for the demo.
   ============================================================ */

const CROPS = {
  kobis:    {n:'Kobis',         en:'Cabbage',  ref:2.80, e:'🥬'},
  tomato:   {n:'Tomato',        en:'Tomato',   ref:3.60, e:'🍅'},
  salad:    {n:'Salad',         en:'Lettuce',  ref:6.00, e:'🥗'},
  brokoli:  {n:'Brokoli',       en:'Broccoli', ref:9.00, e:'🥦'},
  capsicum: {n:'Lada Benggala', en:'Capsicum', ref:8.00, e:'🫑'},
  lobak:    {n:'Lobak Merah',   en:'Carrot',   ref:3.30, e:'🥕'},
};

// Ready-made packages (business plan: Package A (Mini) and Package B)
const PACKAGES = {
  A: {name:'Package A (Mini)', desc:'Everyday mix for a small stall or grocer',
      items:[['kobis',15],['tomato',10],['lobak',10],['salad',5],['brokoli',2]]},
  B: {name:'Package B',        desc:'Bigger volume and wider variety',
      items:[['kobis',25],['tomato',15],['lobak',15],['salad',10],['brokoli',6],['capsicum',5]]},
};

// Launch delivery area (Year 2 adds Kuala Lumpur and Ulu Langat)
const AREAS = {SA:'Shah Alam', PJ:'Petaling Jaya'};
const DELIVERY_DAYS = [2,4,6];          // Tue, Thu, Sat at launch
const PAY_METHODS = {fpx:'FPX online banking', duitnow:'DuitNow QR', card:'Debit / credit card'};

// One delivery cycle. "off" = days relative to delivery day D.
const STEPS = [
  {k:'open',     off:-2, time:'until 22:00',   label:'Orders open'},
  {k:'cutoff',   off:-2, time:'22:00',         label:'Cut-off'},
  {k:'harvest',  off:-1, time:'all day',       label:'Harvest & pack'},
  {k:'dropoff',  off:0,  time:'02:30–04:00',   label:'Brinchang drop-off'},
  {k:'linehaul', off:0,  time:'04:00–08:00',   label:'Chilled linehaul'},
  {k:'hub',      off:0,  time:'08:00–09:30',   label:'Shah Alam hub'},
  {k:'deliver',  off:0,  time:'09:30–13:30',   label:'Delivery'},
  {k:'settle',   off:1,  time:'next day',      label:'Confirm & pay'},
];
const ORDER_FLOW  = ['placed','locked','packed','dropped','in-transit','at-hub','delivered','completed'];
const ORDER_LABEL = {placed:'Placed', locked:'Paid & locked', packed:'Packed at farm', dropped:'Checked at Brinchang',
                     'in-transit':'On chilled truck', 'at-hub':'At Shah Alam hub', delivered:'Delivered', completed:'Completed'};
const SCAN_PLACES = ['Farm (packed)','Brinchang point','Shah Alam hub','Delivered'];

const REC = {tanam:'Tanam (plant)', baja:'Baja (fertiliser)', racun:'Racun (spraying)', tuai:'Tuai (harvest)', lain:'Lain-lain (other)'};
const REC_ICON = {tanam:'🌱', baja:'💧', racun:'🧪', tuai:'🧺', lain:'📝'};
const WD  = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
const MON = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

/* ---------- helpers ---------- */
const pd = s => { const [y,m,d] = s.split('-').map(Number); return new Date(Date.UTC(y,m-1,d)); };
const addDays = (s,n) => { const t = pd(s); t.setUTCDate(t.getUTCDate()+n); return t.toISOString().slice(0,10); };
const wd  = s => pd(s).getUTCDay();
const fd  = s => { const t = pd(s); return `${WD[t.getUTCDay()]} ${t.getUTCDate()} ${MON[t.getUTCMonth()]}`; };
const sum = (a,f) => a.reduce((x,y) => x + f(y), 0);
const r2  = n => Math.round(n*100)/100;
const rm  = n => (n<0?'−':'') + 'RM' + Math.abs(n||0).toLocaleString('en-MY',{minimumFractionDigits:2,maximumFractionDigits:2});
const kgf = n => `${Math.round(n*10)/10} kg`;
const esc = s => String(s==null?'':s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function mulberry32(a){return function(){a|=0;a=a+0x6D2B79F5|0;let t=Math.imul(a^a>>>15,1|a);t=t+Math.imul(t^t>>>7,61|t)^t;return((t^t>>>14)>>>0)/4294967296}}
const nextDeliveryDay = s => { let d = addDays(s,1); while (!DELIVERY_DAYS.includes(wd(d))) d = addDays(d,1); return d; };

/* ---------- seed (shared demo data) ---------- */
function seed(){
  const s = {v:3, seq:1000, recSeq:1, lseq:20, cseq:1,
    cycle:{date:'2026-12-08', step:0},   // Tue 8 Dec delivery; ordering open on Sun 6 Dec
    settings:{commission:20, loyal1:18, loyal2:16, minOrder:150, feeDoor:25, feeSub:20, feeHub:10,
              truck1Cost:650, truck1Cap:18, truck3Cost:1200, truck3Cap:55, vanDrop:16, payFeePct:1.5},
    farms:[
      {id:'F1',name:'Ladang Ah Seng',      area:'Kampung Raja', mygap:true,  verified:true,  records:[]},
      {id:'F2',name:'Kebun Pak Mat',       area:'Tringkap',     mygap:true,  verified:true,  records:[]},
      {id:'F3',name:'Ladang Kumar',        area:'Brinchang',    mygap:false, verified:true,  records:[]},
      {id:'F4',name:'Kebun Siti Highland', area:'Ringlet',      mygap:true,  verified:true,  records:[]},
      {id:'F5',name:'Ladang Lim Bros',     area:'Brinchang',    mygap:false, verified:true,  records:[]},
      {id:'F6',name:'Kebun Bukit Hijau',   area:'Tringkap',     mygap:true,  verified:false, records:[]},
    ],
    buyers:[
      {id:'B1',name:'Gerai Sayur Mak Yam', place:'Pasar Seksyen 6, Shah Alam', type:'Wet-market trader', area:'SA', subMonths:14, completed:40},
      {id:'B2',name:'Kedai Runcit Muthu',  place:'Seksyen 7, Shah Alam',       type:'Grocer',            area:'SA', subMonths:0,  completed:3},
      {id:'B3',name:'Pasar Mini Ah Chong', place:'SS2, Petaling Jaya',         type:'Mini-market',       area:'PJ', subMonths:4,  completed:12},
      {id:'B4',name:'Gerai Hijau',         place:'Pasar Seksyen 17, PJ',       type:'Wet-market trader', area:'PJ', subMonths:26, completed:70},
      {id:'B5',name:'Gerai Raju',          place:'Pasar Seksyen 16, Shah Alam',type:'Wet-market trader', area:'SA', subMonths:8,  completed:25},
      {id:'B6',name:'Kedai Barakah',       place:'Damansara Utama, PJ',        type:'Grocer',            area:'PJ', subMonths:0,  completed:1},
      {id:'B7',name:'Katering Kak Ros',    place:'Kota Damansara, PJ',         type:'Caterer',           area:'PJ', subMonths:13, completed:35},
      {id:'B8',name:'Kafe Daun Pisang',    place:'Seksyen 13, Shah Alam',      type:'Café',              area:'SA', subMonths:0,  completed:0},
    ],
    listings:[
      {id:'L1', farmId:'F1',crop:'kobis',   readyKg:320,baseKg:320,price:2.70,moq:10},
      {id:'L2', farmId:'F1',crop:'brokoli', readyKg:90, baseKg:90, price:8.80,moq:2},
      {id:'L3', farmId:'F2',crop:'kobis',   readyKg:260,baseKg:260,price:2.75,moq:10},
      {id:'L4', farmId:'F2',crop:'lobak',   readyKg:200,baseKg:200,price:3.20,moq:5},
      {id:'L5', farmId:'F3',crop:'tomato',  readyKg:180,baseKg:180,price:3.50,moq:5},
      {id:'L6', farmId:'F3',crop:'capsicum',readyKg:70, baseKg:70, price:7.80,moq:3},
      {id:'L7', farmId:'F4',crop:'salad',   readyKg:140,baseKg:140,price:5.90,moq:3},
      {id:'L8', farmId:'F4',crop:'tomato',  readyKg:120,baseKg:120,price:3.60,moq:5},
      {id:'L9', farmId:'F5',crop:'tomato',  readyKg:150,baseKg:150,price:3.30,moq:10},
      {id:'L10',farmId:'F5',crop:'lobak',   readyKg:130,baseKg:130,price:3.15,moq:10},
      {id:'L11',farmId:'F6',crop:'salad',   readyKg:80, baseKg:80, price:5.70,moq:3},
    ],
    // Subscriptions = standing orders on chosen delivery days (crop or package)
    subs:[
      {id:'S1', buyerId:'B5',crop:'kobis',  kg:30,days:[2,4,6],farmPref:'F1',active:true},
      {id:'S2', buyerId:'B5',crop:'tomato', kg:20,days:[2,6],  farmPref:null,active:true},
      {id:'S3', buyerId:'B5',crop:'brokoli',kg:8, days:[2,4,6],farmPref:'F1',active:true},
      {id:'S4', buyerId:'B1',crop:'kobis',  kg:55,days:[2,4,6],farmPref:'F2',active:true},
      {id:'S5', buyerId:'B1',crop:'lobak',  kg:20,days:[2,6],  farmPref:null,active:true},
      {id:'S6', buyerId:'B4',crop:'salad',  kg:15,days:[2,4,6],farmPref:'F4',active:true},
      {id:'S7', buyerId:'B4',crop:'tomato', kg:20,days:[2,4,6],farmPref:null,active:true},
      {id:'S8', buyerId:'B7',pkg:'B',             days:[2,6],  farmPref:null,active:true},
      {id:'S9', buyerId:'B3',pkg:'A',             days:[4],    farmPref:null,active:true},
    ],
    orders:[], carts:{}, history:{}, ledger:{pending:{},paid:{}}, payouts:[], short:[], complaints:[],
    chats:{}, totals:{gmv:0,revenue:0,net:0,orders:0,cycles:0,ontime:0,refunds:0}, last:null, log:[],
  };
  const R = (f,date,type,crop,note,phi) => s.farms.find(x=>x.id===f).records.push({id:s.recSeq++,date,type,crop,note,phi:phi||0});
  R('F1','2026-09-20','tanam','kobis','Plot A, 2,000 seedlings');  R('F1','2026-09-28','tanam','brokoli','Plot B');
  R('F1','2026-11-10','baja','kobis','NPK 15-15-15');              R('F1','2026-11-18','racun','kobis','Insecticide X (mock)',7);
  R('F2','2026-09-15','tanam','kobis','Plot 1');                   R('F2','2026-09-25','tanam','lobak','Plot 2');
  R('F2','2026-11-20','racun','lobak','Fungicide A (mock)',7);
  R('F3','2026-09-01','tanam','tomato','Rain shelter 1');          R('F3','2026-10-01','tanam','capsicum','Rain shelter 2');
  R('F4','2026-10-10','tanam','salad','Hydroponic rack 1-4');      R('F4','2026-09-12','tanam','tomato','Rain shelter A');
  R('F4','2026-11-25','baja','salad','Nutrient AB mix');           R('F4','2026-11-22','racun','tomato','Fungicide A (mock)',7);
  R('F5','2026-09-05','tanam','tomato','Plot East');               R('F5','2026-09-05','tanam','lobak','Plot West');
  R('F5','2026-12-04','racun','tomato','Fungicide B (mock): heavy rain, blight risk',7);
  R('F6','2026-10-20','tanam','salad','Greenhouse 1');

  // 28 days of one-off order history per crop (mock), used by the forecast
  const rnd = mulberry32(42), base = {kobis:18,tomato:12,salad:6,brokoli:4,capsicum:4,lobak:10};
  Object.keys(CROPS).forEach(c => {
    s.history[c] = [];
    for (let i=28;i>=1;i--){
      const trend = c==='brokoli' ? 0.6+(28-i)*0.035 : c==='salad' ? 1.2-(28-i)*0.012 : 1;
      s.history[c].push({date:addDays('2026-12-06',-i), kg:Math.round(base[c]*(0.7+0.6*rnd())*trend)});
    }
  });

  // One one-off order already placed by a new grocer (meets the RM150 minimum)
  const lines = [['L3',10],['L5',10],['L4',10],['L7',5],['L6',5]].map(([lid,kg]) => {
    const l = s.listings.find(x=>x.id===lid); l.readyKg -= kg;
    return {listingId:lid, farmId:l.farmId, crop:l.crop, kg, price:l.price, scans:[]};
  });
  s.orders.push({id:'HS-'+(++s.seq), buyerId:'B6', date:'2026-12-08', source:'one-off', pay:'fpx', pickup:'door', lines, status:'placed'});

  s.chats = {
    B6:[{from:'B6',t:'Sat 5 Dec 21:10',text:'Hi, can delivery come before 10 am? We open at 9.'},
        {from:'admin',t:'Sat 5 Dec 21:25',text:'Hi! Vans leave the Shah Alam hub at 9:30, so PJ drops are usually 10–11 am. Hub collection from 9:30 is also an option (RM10).',read:true}],
    F5:[{from:'F5',t:'Sun 6 Dec 07:50',text:'Why are my tomatoes not showing in the shop?'}],
  };
  s.log.push({t:'Sun 6 Dec 07:40', role:'Buyer', msg:'Kedai Barakah placed one-off order HS-1001 for Tue 8 Dec (FPX).', kind:''});
  s.log.push({t:'Sun 6 Dec 08:00', role:'System', msg:'Ordering open for delivery Tue 8 Dec (Shah Alam + Petaling Jaya). Cut-off 22:00 tonight.', kind:''});
  return s;
}
