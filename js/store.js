/* ============================================================
   store.js: where the shared demo data lives.

   Two kinds of data:
   - SHARED data (farms, orders, chats …) lives in Store. Every open tab
     reads the same copy, so a Buyer tab and an Admin tab see each other's
     actions straight away.
   - TAB data (which role you are, which page is open) lives in TabStore,
     so each browser tab can be a different role.

   Store is the only place that knows HOW data is saved. Today it uses the
   browser (localStorage + the "storage" event between tabs). To go online
   later (e.g. Supabase), replace these three functions; nothing else changes:
     load()            -> the shared data, or null
     save(data)        -> write the shared data
     subscribe(onChange) -> call onChange() when another tab/device saves
   ============================================================ */
const Store = {
  key: 'hasilsegar-db-v3',
  mode: 'local',     // 'local' = this browser only. Planned: 'online'.
  load(){
    try { const s = JSON.parse(localStorage.getItem(this.key)); if (s && s.v===3) return s; } catch(e){}
    return null;
  },
  save(data){
    try { localStorage.setItem(this.key, JSON.stringify(data)); return true; }
    catch(e){ console.warn('Could not save shared data', e); return false; }
  },
  subscribe(onChange){
    window.addEventListener('storage', e => { if (e.key===this.key) onChange(); });
  },
};

const TabStore = {
  key: 'hasilsegar-tab-v3',
  load(){ try { return JSON.parse(sessionStorage.getItem(this.key)); } catch(e){ return null; } },
  save(ui){ try { sessionStorage.setItem(this.key, JSON.stringify(ui)); } catch(e){} },
};
