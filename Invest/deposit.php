<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Deposit — Modern Fintech</title>

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>

  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"/>

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    :root{
      --primary: #5A4FF7;
      --secondary:#8C4BFF;
      --accent:#36C1FF;
      --success:#22c55e;
      --bg:#f5f7ff;
      --card-bg: #ffffff;
      --text:#0b1220;
    }
    [data-theme="dark"]{
      --bg:#071029;
      --card-bg:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      --text:#e6eef6;
    }

    html,body{ height:100%; }
    body{
      margin:0;
      padding:1rem;
      background:var(--bg);
      color:var(--text);
      font-family: Inter, "Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial;
    }

    .container-main{ max-width:1100px; margin:0 auto; }

    .card-app{
      background: var(--card-bg);
      border-radius:14px;
      padding:1rem;
      box-shadow: 0 10px 30px rgba(8,12,30,0.08);
      border: 1px solid rgba(0,0,0,0.04);
    }

    .header{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:1rem;
      margin-bottom:.75rem;
    }
    .title{
      display:flex;
      align-items:center;
      gap:.8rem;
    }
    .logo {
      width:48px; height:48px; border-radius:10px;
      background: linear-gradient(135deg,var(--accent),var(--primary));
      display:flex;align-items:center;justify-content:center;color:white;font-weight:800;
      box-shadow:0 8px 26px rgba(6,9,25,0.35);
    }
    .title h1{ font-size:1.05rem; margin:0; }
    .subtitle{ color: #6b7280; font-size:.88rem; margin-top:2px; }

    /* layout */
    .grid { display:grid; gap:1rem; grid-template-columns: 1fr; }
    @media(min-width:930px){ .grid{ grid-template-columns: 1fr 380px; } }

    /* left pane */
    .section { margin-bottom:.8rem; }

    /* amount buttons */
    .amount-grid{ display:grid; gap:.5rem; grid-template-columns: repeat(3, 1fr); }
    @media(max-width:480px){ .amount-grid{ grid-template-columns: repeat(2,1fr); } }
    .amt-btn{
      background: linear-gradient(90deg,var(--primary),var(--secondary));
      color:white; border:0; padding:.65rem; border-radius:10px; font-weight:700;
      display:flex;justify-content:space-between;align-items:center;
      transition: transform .12s ease, box-shadow .12s ease;
      box-shadow:0 10px 30px rgba(6,9,25,0.2);
    }
    .amt-btn:hover{ transform:translateY(-6px); box-shadow:0 16px 40px rgba(6,9,25,0.28); cursor:pointer; }

    .input-group-custom .form-control{ border-radius:10px; padding:.7rem; }

    /* right pane */
    .card-right{
      background: linear-gradient(180deg, rgba(124,79,255,0.04), rgba(54,193,255,0.03));
      border-radius:12px; padding:12px; min-height:220px;
      border:1px solid rgba(255,255,255,0.03);
    }

    .small-muted{ color: #6b7280; font-size:.85rem; }
    .big-rate{ font-weight:800; font-size:1.2rem; }

    /* spinner */
    .spinner-overlay{ position:fixed; inset:0; display:flex;align-items:center;justify-content:center; background:rgba(0,0,0,0.12); z-index:9999; }
    .hidden{ display:none; }

    /* floating icons */
    .floating-actions{
      position: fixed; right:18px; bottom:18px; display:flex;flex-direction:column; gap:8px; z-index:1200;
    }
    .fab{ width:48px;height:48px;border-radius:12px;background:linear-gradient(180deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;color:white;box-shadow:0 10px 30px rgba(6,9,25,0.25); cursor:pointer; }

    /* deposit history table small */
    .table-responsive{ max-height:300px; overflow:auto; }

    /* captcha */
    .captcha-box{ letter-spacing:6px; font-weight:800; font-size:28px; padding:.6rem; border-radius:8px; background:rgba(255,255,255,0.04); text-align:center; }

    /* dark tweaks */
    [data-theme="dark"] .small-muted{ color:rgba(230,238,246,0.6); }

    /* export button */
    .btn-export{ background:linear-gradient(90deg,var(--accent),var(--primary)); color:white; border:0; }

    /* subtle animations */
    .fade-in{ animation: fadeIn .35s ease both; } @keyframes fadeIn{ from{opacity:0; transform:translateY(6px)} to{opacity:1; transform:none} }
  </style>
</head>
<body data-theme="">

<div id="spinner" class="spinner-overlay hidden">
  <div class="text-center">
    <div class="spinner-border text-light" role="status" style="width:3rem;height:3rem;"></div>
    <div class="mt-2 text-white">Fetching live rates...</div>
  </div>
</div>

<div class="container-main">
  <div class="card-app fade-in">
    <div class="header">
      <div class="title">
        <div class="logo"><i class="fa-solid fa-coins" style="font-size:20px"></i></div>
        <div>
          <h1>Deposit Funds</h1>
          <div class="subtitle small-muted">Fast deposits — Mobile Money (GHS) or USDT (BEP20). Live conversion & history.</div>
        </div>
      </div>

      <div style="display:flex; gap:.6rem; align-items:center;">
        <button id="themeToggle" class="btn btn-sm" title="Toggle theme"><i class="fa-solid fa-moon"></i></button>
        <button id="openHistoryBtn" class="btn btn-sm" title="Deposit history"><i class="fa-solid fa-list"></i></button>
      </div>
    </div>

    <div class="grid">
      <!-- LEFT: controls -->
      <div>
        <div class="section">
          <label class="form-label small-muted">Payment Method</label>
          <select id="paymentMethod" class="form-select" onchange="onMethodChange()">
            <option value="">-- Select Method --</option>
            <option value="momo">Mobile Money (GHS)</option>
            <option value="usdt">USDT (BEP20)</option>
          </select>
        </div>

        <div class="section" id="amountSection" style="display:none;">
          <div class="d-flex justify-content-between align-items-center">
            <div><p class="mb-1 fw-bold">Select Amount</p><div class="small-muted">Tap a quick amount or enter custom GHS</div></div>
            <div class="small-muted">USD→GHS <strong id="usdGhsVisual">—</strong></div>
          </div>

          <div class="amount-grid mt-2" id="amountButtons"></div>

          <div class="input-group mt-3 input-group-custom">
            <input id="customAmount" class="form-control" type="number" min="1" placeholder="e.g., 200" oninput="onCustomAmount()" />
            <button class="btn btn-primary" onclick="applyCustomAmount()"><i class="fa-solid fa-arrow-right"></i></button>
          </div>

          <div class="mt-3 small-muted">Selected: <span id="selectedDisplay">—</span></div>

          <div class="mt-3 d-grid">
            <button id="getDetailsBtn" class="btn btn-lg" style="background:linear-gradient(90deg,var(--primary),var(--secondary)); color:white;" onclick="showDepositModal()">
              <i class="fa-solid fa-file-invoice-dollar me-2"></i> Get Details
            </button>
          </div>
        </div>

        <div class="section mt-3">
          <div class="card p-3" style="border-radius:12px;">
            <div class="d-flex justify-content-between">
              <div class="small-muted">Charges</div>
              <div class="fw-bold">2% fee</div>
            </div>
            <div class="small-muted mt-2">Note: Proof upload only stored locally in demo. Add server upload when integrating backend.</div>
          </div>
        </div>
      </div>

      <!-- RIGHT: chart + quick info -->
      <div>
        <div class="card-right">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="small-muted">USDT → USD (live)</div>
              <div class="big-rate" id="tickerPrice">—</div>
            </div>
            <div style="text-align:right">
              <div class="small-muted">USD → GHS (live)</div>
              <div class="fw-bold" id="usdGhsBig">—</div>
            </div>
          </div>

          <div style="height:170px;margin-top:.6rem;">
            <canvas id="rateChart"></canvas>
          </div>

          <div class="mt-3 d-flex gap-2">
            <div style="flex:1" class="p-2" >
              <div class="small-muted">Mobile Money</div>
              <div class="mt-1 fw-bold">0551234567</div>
              <div class="small-muted">MTN / Vodafone</div>
              <div class="mt-2"><button class="btn btn-sm" onclick="copyToClipboard('0551234567')"><i class="fa-regular fa-copy"></i> Copy</button></div>
            </div>

            <div style="flex:1" class="p-2">
              <div class="small-muted">USDT (BEP20)</div>
              <div class="mt-1 fw-bold" id="usdtAddrVisual">0x1234...cdef</div>
              <div class="small-muted">Network: BEP20</div>
              <div class="mt-2"><button class="btn btn-sm" onclick="copyToClipboard('0x123456789abcdef')"><i class="fa-regular fa-copy"></i> Copy</button></div>
            </div>
          </div>
        </div>
      </div>
    </div> <!-- grid -->
  </div> <!-- card-app -->
</div> <!-- container-main -->

<!-- Deposit Modal -->
<div class="modal fade" id="depositModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa-solid fa-hand-holding-dollar me-2"></i>Confirm Deposit</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="depositDetails">
        <!-- filled by JS -->
      </div>
      <div class="modal-footer">
        <input type="file" id="txFileInput" class="form-control" />
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary" id="proceedCaptchaBtn">Proceed</button>
      </div>
    </div>
  </div>
</div>

<!-- CAPTCHA Modal -->
<div class="modal fade" id="captchaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content text-center p-3">
      <div class="modal-header border-0 justify-content-center">
        <h5 class="modal-title">Enter CAPTCHA</h5>
      </div>
      <div class="modal-body">
        <div id="captchaBox" class="captcha-box mb-2">000000</div>
        <input id="captchaInput" class="form-control" placeholder="Enter 6-digit code" inputmode="numeric" pattern="[0-9]*" />
        <div class="mt-2 small-muted">Can't read? <a href="#" onclick="regenCaptcha(); return false;">Regenerate</a></div>
      </div>
      <div class="modal-footer border-0 justify-content-center">
        <button class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" id="captchaSubmitBtn">Submit</button>
      </div>
    </div>
  </div>
</div>

<!-- History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa-solid fa-clock-rotate-left me-2"></i> Deposit History</h5>
        <div style="margin-left:auto; display:flex; gap:.5rem;">
          <button id="exportCsvBtn" class="btn btn-export btn-sm"><i class="fa-solid fa-file-csv"></i> Export CSV</button>
          <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
      <div class="modal-body">
        <div class="mb-2 d-flex gap-2">
          <input id="searchHistory" class="form-control" placeholder="Search by reference, method or amount" />
        </div>
        <div class="table-responsive">
          <table class="table table-striped" id="historyTable">
            <thead><tr><th>#</th><th>Timestamp</th><th>Method</th><th>Amount (GHS)</th><th>USDT</th><th>Reference</th><th>Proof</th><th>Status</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Floating actions -->
<div class="floating-actions">
  <div class="fab" title="Open history" onclick="openHistory();"><i class="fa-solid fa-list"></i></div>
  <div class="fab" title="New deposit" onclick="window.scrollTo({top:0,behavior:'smooth'});"><i class="fa-solid fa-plus"></i></div>
</div>

<!-- Bootstrap bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
/* ====================
   Configuration & State
   ==================== */
const USD_GHS_API = 'https://api.exchangerate.host/latest?base=USD&symbols=GHS';
const BINANCE_BASE = 'https://api.binance.com';
const BINANCE_SYMBOL = 'USDTUSD'; // if unavailable the code will fallback to 1.0
const USD_TO_GHS_EL = document.getElementById('usdGhsVisual');
const USD_TO_GHS_BIG = document.getElementById('usdGhsBig');
const TICKER_PRICE_EL = document.getElementById('tickerPrice');
const spinner = document.getElementById('spinner');

let usdToGhs = 15; // will be overwritten by live fetch
let usdtToUsd = 1.0;
let klinesChart = null;
let chartInitialized = false;

let selectedGhs = null;
let selectedUsdt = null;
let currentMethod = '';
let currentReference = '';

let captchaValue = '';

/* ====================
   Helpers & UI
   ==================== */
function showSpinner(){ spinner.classList.remove('hidden'); }
function hideSpinner(){ spinner.classList.add('hidden'); }

function format(n, dp=2){ return Number(n).toLocaleString(undefined, {minimumFractionDigits: dp, maximumFractionDigits: dp}); }
function nowISO(){ return new Date().toISOString(); }

function persistTheme(theme){
  document.body.setAttribute('data-theme', theme === 'dark' ? 'dark' : '');
  localStorage.setItem('theme', theme);
}
function loadTheme(){
  const t = localStorage.getItem('theme') || '';
  persistTheme(t);
}
document.getElementById('themeToggle').addEventListener('click', ()=>{
  const cur = localStorage.getItem('theme') || '';
  const next = cur === 'dark' ? '' : 'dark';
  persistTheme(next);
});

/* ====================
   Live Rates (Binance & Forex)
   ==================== */
async function fetchUsdToGhs(){
  try{
    const res = await fetch(USD_GHS_API);
    const j = await res.json();
    if (j && j.rates && j.rates.GHS) { usdToGhs = Number(j.rates.GHS); }
  }catch(e){ console.warn('Forex fetch failed', e); }
  USD_TO_GHS_EL.textContent = (usdToGhs ? format(usdToGhs,4) : '—');
  USD_TO_GHS_BIG.textContent = usdToGhs ? `${format(usdToGhs,4)} GHS` : '—';
}

async function fetchUsdtToUsd(){
  try{
    // Try ticker price (if pair exists)
    const resp = await fetch(`${BINANCE_BASE}/api/v3/ticker/price?symbol=${BINANCE_SYMBOL}`);
    if(resp.ok){
      const data = await resp.json();
      const p = parseFloat(data.price);
      if(!isNaN(p) && p > 0) { usdtToUsd = p; }
    }
  }catch(e){
    // fallback to 1.0 (USDT ~ 1 USD)
    usdtToUsd = 1.0;
  }
  TICKER_PRICE_EL.textContent = `$${format(usdtToUsd,6)}`;
}

/* ====================
   Chart (Chart.js)
   ==================== */
async function fetchKlines(limit=30, interval='1m'){
  try{
    const resp = await fetch(`${BINANCE_BASE}/api/v3/klines?symbol=${BINANCE_SYMBOL}&interval=${interval}&limit=${limit}`);
    if(resp.ok){
      const arr = await resp.json();
      return arr.map(a=>({ t: a[0], price: Number(a[4]) }));
    }
  }catch(e){ console.warn('Klines fail', e); }
  // fallback synthetic data around last price
  const now = Date.now();
  return Array.from({length:limit}).map((_,i)=>({ t: now - (limit-i)*60000, price: usdtToUsd * (1 + (Math.random()-0.5)*0.002) }));
}

async function initChart(){
  try{
    const ctx = document.getElementById('rateChart').getContext('2d');
    const k = await fetchKlines(40,'1m');
    const labels = k.map(x=> new Date(x.t).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}));
    const values = k.map(x=> x.price);
    klinesChart = new Chart(ctx, {
      type:'line',
      data: { labels, datasets:[{ label:'USDT→USD', data: values, tension:0.3, borderWidth:2, fill:true }] },
      options: { plugins:{legend:{display:false}}, scales:{ x:{ display:false }, y:{ ticks:{ color:'#6b7280' } } }, maintainAspectRatio:false }
    });
    chartInitialized = true;
  }catch(e){ console.warn('Chart init failed', e); }
}

async function refreshChart(){
  try{
    const k = await fetchKlines(40,'1m');
    if(!chartInitialized){ await initChart(); return; }
    klinesChart.data.labels = k.map(x=> new Date(x.t).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}));
    klinesChart.data.datasets[0].data = k.map(x=> x.price);
    klinesChart.update();
  }catch(e){ console.warn(e); }
}

/* ====================
   Amount & Conversion
   ==================== */
const QUICK_AMOUNTS = [10,20,30,50,80,100,150,200,300,400];

function buildAmountButtons(){
  const el = document.getElementById('amountButtons');
  el.innerHTML = '';
  QUICK_AMOUNTS.forEach(a=>{
    const btn = document.createElement('button');
    btn.className = 'amt-btn';
    btn.innerHTML = `<div>${a} GHS</div><div style="text-align:right;font-size:.85rem">≈ <span class="conv-usdt" data-ghs="${a}">—</span> USDT</div>`;
    btn.onclick = ()=> setAmount(a);
    el.appendChild(btn);
  });
  updateQuickConversions();
}

function updateQuickConversions(){
  const spans = document.querySelectorAll('.conv-usdt');
  spans.forEach(s=>{
    const ghs = Number(s.dataset.ghs);
    const usdt = convertGhsToUsdt(ghs);
    s.textContent = format(usdt,4);
  });
}

function convertGhsToUsdt(ghs){
  const usd = ghs / usdToGhs;
  const usdt = usd / usdtToUsd;
  return usdt;
}

function setAmount(ghs){
  selectedGhs = Number(ghs);
  selectedUsdt = convertGhsToUsdt(selectedGhs);
  document.getElementById('customAmount').value = selectedGhs;
  document.getElementById('selectedDisplay').textContent = `${format(selectedGhs,2)} GHS • ≈ ${format(selectedUsdt,4)} USDT`;
}

function onCustomAmount(){
  const val = Number(document.getElementById('customAmount').value);
  if(!val || val<=0){ document.getElementById('selectedDisplay').textContent = '—'; return; }
  setAmount(val);
}

function applyCustomAmount(){ onCustomAmount(); }

/* ====================
   Deposit Modal & Flow
   ==================== */
function genReference(){
  return 'DEP-' + Math.floor(100000 + Math.random()*900000);
}

function showDepositModal(){
  const method = document.getElementById('paymentMethod').value;
  const amt = Number(document.getElementById('customAmount').value);

  if(!method || !amt || amt <= 0){
    Swal.fire('Error','Select payment method and enter amount','error');
    return;
  }

  currentMethod = method;
  currentReference = genReference();

  const charge = +(amt * 0.02);
  const total = +(amt + charge);
  const convertedUsdt = convertGhsToUsdt(amt);
  const convertedTotalUsdt = convertGhsToUsdt(total);

  let html = `<p><strong>Amount:</strong> ${format(amt,2)} GHS</p>
    ${method==='usdt' ? `<p class="small-muted">Converted (approx): <strong>${format(convertedUsdt,4)} USDT</strong></p>` : ''}
    <p><strong>Charge (2%):</strong> ${format(charge,2)} GHS</p>
    <p><strong>Total:</strong> ${format(total,2)} GHS ${method==='usdt'?` • ≈ ${format(convertedTotalUsdt,4)} USDT`:''}</p>
    <hr/>`;

  if(method==='momo'){
    html += `<div class="d-flex gap-2 align-items-center">
      <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/7/72/Mobile_Money_Logo.svg/1200px-Mobile_Money_Logo.svg.png" style="width:38px;border-radius:6px;background:white;padding:3px">
      <div><div style="font-weight:800">0551234567</div><div class="small-muted">MTN / Vodafone</div></div>
    </div>
    <div class="mt-2 small-muted">Reference: <strong>${currentReference}</strong></div>`;
  } else {
    html += `<div class="d-flex gap-2 align-items-center">
      <img src="https://cryptologos.cc/logos/tether-usdt-logo.svg" style="width:38px;border-radius:6px;background:white;padding:4px">
      <div><div style="font-weight:800" id="modalUsdtAddr">0x123456789abcdef</div><div class="small-muted">Network: BEP20</div></div>
    </div>
    <div class="mt-2 small-muted">Reference: <strong>${currentReference}</strong></div>`;
  }

  document.getElementById('depositDetails').innerHTML = html;
  const m = new bootstrap.Modal(document.getElementById('depositModal'));
  m.show();

  // wire proceed button
  document.getElementById('proceedCaptchaBtn').onclick = ()=>{
    m.hide();
    openCaptchaModal();
  };
}

/* CAPTCHA */
function generateCaptcha(){
  // numeric 6-digit
  captchaValue = String(Math.floor(100000 + Math.random()*900000));
  document.getElementById('captchaBox').textContent = captchaValue;
}
function regenCaptcha(){ generateCaptcha(); }
function openCaptchaModal(){ generateCaptcha(); new bootstrap.Modal(document.getElementById('captchaModal')).show(); }

document.getElementById('captchaSubmitBtn').addEventListener('click', ()=>{
  const input = (document.getElementById('captchaInput').value || '').trim();
  if(input === captchaValue){
    bootstrap.Modal.getInstance(document.getElementById('captchaModal')).hide();
    Swal.fire({ icon:'success', title:'Submitted', text:'Deposit submitted for review.', timer:1500, showConfirmButton:false });
    // Build deposit record and save to history
    saveDepositRecord();
    // reset
    document.getElementById('customAmount').value = '';
    document.getElementById('selectedDisplay').textContent = '—';
    selectedGhs = null;
    selectedUsdt = null;
  } else {
    Swal.fire('Invalid','Incorrect captcha. Please try again or regenerate.','error');
  }
});

/* ====================
   Deposit History (localStorage)
   ==================== */
function loadHistory(){
  const raw = localStorage.getItem('deposit_history_v1') || '[]';
  try{ return JSON.parse(raw); } catch(e){ return []; }
}
function saveHistory(arr){ localStorage.setItem('deposit_history_v1', JSON.stringify(arr)); }

function saveDepositRecord(){
  const amt = Number(document.getElementById('customAmount').value) || selectedGhs || 0;
  const charge = +(amt * 0.02);
  const total = +(amt + charge);
  const usdtVal = convertGhsToUsdt(amt);
  const txFileEl = document.getElementById('txFileInput');
  const proofName = txFileEl && txFileEl.files && txFileEl.files[0] ? txFileEl.files[0].name : null;
  const rec = {
    id: 'rec-' + Date.now(),
    timestamp: new Date().toLocaleString(),
    method: currentMethod || document.getElementById('paymentMethod').value,
    amountGhs: amt,
    usdt: usdtVal,
    reference: currentReference || genReference(),
    proof: proofName,
    status: 'Pending'
  };
  const hist = loadHistory();
  hist.unshift(rec);
  saveHistory(hist);
  refreshHistoryTable();
}

/* History UI */
const historyModal = new bootstrap.Modal(document.getElementById('historyModal'));
document.getElementById('openHistoryBtn').addEventListener('click', ()=> openHistory());
function openHistory(){ refreshHistoryTable(); historyModal.show(); }

function refreshHistoryTable(filter=''){
  const hist = loadHistory();
  const tbody = document.querySelector('#historyTable tbody');
  tbody.innerHTML = '';
  const f = (filter||'').toLowerCase();
  hist.forEach((r, idx)=>{
    const match = r.reference.toLowerCase().includes(f) || (r.method||'').toLowerCase().includes(f) || String(r.amountGhs||'').includes(f);
    if(!match) return;
    const tr = document.createElement('tr');
    tr.innerHTML = `<td>${idx+1}</td>
      <td>${r.timestamp}</td>
      <td>${(r.method||'').toUpperCase()}</td>
      <td>${format(r.amountGhs,2)}</td>
      <td>${format(r.usdt||0,4)}</td>
      <td>${r.reference}</td>
      <td>${r.proof ? `<i class="fa-regular fa-file"></i> ${r.proof}` : '-'}</td>
      <td>${r.status}</td>`;
    tbody.appendChild(tr);
  });
}

document.getElementById('searchHistory').addEventListener('input', (e)=> refreshHistoryTable(e.target.value));

/* Export CSV */
document.getElementById('exportCsvBtn').addEventListener('click', ()=>{
  const hist = loadHistory();
  if(!hist.length){ Swal.fire('No data','No deposit history to export','info'); return; }
  const header = ['id','timestamp','method','amountGhs','usdt','reference','proof','status'];
  const rows = hist.map(r => header.map(h => `"${(r[h]||'').toString().replaceAll('"','""')}"`).join(','));
  const csv = [header.join(','), ...rows].join('\n');
  const blob = new Blob([csv], { type:'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url; a.download = 'deposit_history.csv'; a.click();
  URL.revokeObjectURL(url);
});

/* ====================
   Copy to clipboard
   ==================== */
function copyToClipboard(text){
  navigator.clipboard.writeText(text).then(()=> {
    Swal.fire({ icon:'success', title:'Copied', timer:900, showConfirmButton:false });
  }).catch(()=> Swal.fire('Error','Unable to copy','error'));
}

/* ====================
   Startup & Intervals
   ==================== */
async function startup(){
  loadTheme();
  showSpinner();
  await fetchUsdToGhs();
  await fetchUsdtToUsd();
  await initChart();
  buildAmountButtons();
  hideSpinner();

  // set intervals
  setInterval(async ()=>{
    await fetchUsdToGhs();
    await fetchUsdtToUsd();
    updateQuickConversions();
  }, 30000); // every 30s

  setInterval(() => refreshChart(), 60000); // 1min
}
startup();

/* Event wiring for amount section and payment select */
function onMethodChange(){
  const method = document.getElementById('paymentMethod').value;
  currentMethod = method;
  if(method) document.getElementById('amountSection').style.display = 'block';
  else document.getElementById('amountSection').style.display = 'none';
  updateQuickConversions();
}

document.getElementById('getDetailsBtn').addEventListener('click', showDepositModal);

/* Expose some functions to global (for inline handlers) */
window.copyToClipboard = copyToClipboard;
window.setAmount = setAmount;
window.onMethodChange = onMethodChange;
window.applyCustomAmount = applyCustomAmount;
window.openHistory = openHistory;
window.regenCaptcha = regenCaptcha;

/* Ensure history table ready */
refreshHistoryTable();

</script>
</body>
</html>
