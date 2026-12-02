
'use strict';

/* =====================================================
   1. CONFIGURATION AND APPLICATION STATE
===================================================== */

const SESSION_KEY = 'arthricare_demo_session_v1';

const now = new Date();

const today = [
  now.getFullYear(),
  String(now.getMonth() + 1).padStart(2, '0'),
  String(now.getDate()).padStart(2, '0')
].join('-');

const TYPES = {
  symptoms: ['Pain', 'Stiffness', 'Swelling', 'Fatigue', 'Reduced mobility'],
  joints: ['Knee', 'Hand', 'Wrist', 'Hip', 'Shoulder', 'Ankle', 'Elbow'],
  sides: ['Left', 'Right', 'Both', 'Not specified']
};

const emptyData = () => ({
  patient: null,
  diseases: [],
  location: { address: '', sub_district: '', district: '', country: 'Bangladesh', updated_at: '' },
  symptoms: [],
  joints: [],
  meds: [],
  medical: [],
  visits: [],
  imaging: [],
  summary: [],
  chat: []
});

let currentEmail = sessionStorage.getItem(SESSION_KEY) || '';
let state = emptyData();
let page = 'dashboard';
let recordTab = 'history';
let authScreen = 'welcome';

const API = 'records.php';

/* =====================================================
   2. GENERAL UTILITIES
===================================================== */

const esc = x => String(x ?? '').replace(/[&<>"']/g, c => ({
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;'
}[c]));

const pretty = d => {
  if (!d) return '—';

  const p = String(d).split('T')[0].split('-');

  return p.length === 3
    ? `${p[2]} ${['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][Number(p[1])-1] || p[1]} ${p[0]}`
    : esc(d);
};

const cap = x => String(x)
  .replace(/_/g, ' ')
  .replace(/\b\w/g, a => a.toUpperCase());

function toast(message) {
  let el = document.querySelector('#toast');

  if (!el) {
    el = document.createElement('div');
    el.id = 'toast';
    el.className = 'toast';
    document.body.appendChild(el);
  }

  el.textContent = message;
  el.classList.add('show');

  clearTimeout(toast.t);

  toast.t = setTimeout(() => {
    el.classList.remove('show');
  }, 3200);
}

function initials() {
  const name = state.patient?.full_name || 'Patient';

  return name
    .split(/\s+/)
    .filter(Boolean)
    .map(x => x[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();
}

function titleblock(title, subtitle, action = '') {
  return `<div class="page-heading">
    <div>
      <span class="eyebrow">PATIENT WORKSPACE</span>
      <h1>${title}</h1>
      <p>${subtitle}</p>
    </div>
    ${action}
  </div>`;
}

function input(label, name, type = 'text', value = '', required = false, other = '') {
  return `<div class="field">
    <label for="${name}">${label}</label>
    <input id="${name}" name="${name}" type="${type}"
      value="${esc(value)}" ${required ? 'required' : ''} ${other}>
  </div>`;
}

function select(label, name, options, selected = '', required = true) {
  return `<div class="field">
    <label for="${name}">${label}</label>
    <select name="${name}" id="${name}" ${required ? 'required' : ''}>
      ${options.map(o => {
        const v = typeof o === 'string' ? o : o.value;
        const label = typeof o === 'string' ? o : o.label;

        return `<option value="${esc(v)}" ${v === selected ? 'selected' : ''}>
          ${esc(label)}
        </option>`;
      }).join('')}
    </select>
  </div>`;
}

function textarea(label, name, placeholder = '') {
  return `<div class="field full">
    <label for="${name}">${label}</label>
    <textarea name="${name}" id="${name}" placeholder="${esc(placeholder)}"></textarea>
  </div>`;
}

function stat(title, note, value, icon, accent = '', sqlKey = '') {
  return `<div class="stat-card">
    <div class="stat-upper">
      <span>${title}</span>
      <div class="stat-icon ${accent}">${icon}</div>
    </div>
    <div class="stat-value">${value}</div>
    <span class="stat-sub">${note}</span>
    ${sqlKey ? `<button type="button" class="sql-footnote" data-sql-key="${sqlKey}">SQL</button>` : ''}
  </div>`;
}

function diseaseEditor(prefix, existing = []) {
  const byName = Object.fromEntries((existing || []).map(x => [x.disease_name, x]));
  const configs = [
    {key:'oa', name:'Osteoarthritis', label:'Osteoarthritis (OA)'},
    {key:'ra', name:'Rheumatoid Arthritis', label:'Rheumatoid Arthritis (RA)'}
  ];
  return `<div class="disease-selection-block">
    <h3>Diagnosed arthritis type</h3>
    <p class="small-note">Select only conditions diagnosed by a healthcare professional. You may select both. Leaving both unchecked means no diagnosis has been recorded here; ArthriCare does not diagnose arthritis.</p>
    ${configs.map(c => { const x = byName[c.name] || {}; const checked = !!x.disease_name; return `<div class="disease-choice">
      <label><input type="checkbox" id="${prefix}-${c.key}-selected" ${checked?'checked':''}> ${c.label}</label>
      <div id="${prefix}-${c.key}-details" class="disease-details" ${checked?'':'hidden'}>
        <div class="field"><label for="${prefix}-${c.key}-date">Diagnosis date</label><input id="${prefix}-${c.key}-date" type="date" max="9999-12-31" value="${esc(x.diagnosis_date || '')}" ${checked?'required':''}></div>
        <div class="field"><label for="${prefix}-${c.key}-source">Diagnosis source</label><input id="${prefix}-${c.key}-source" type="text" maxlength="150" placeholder="e.g. specialist consultation" value="${esc(x.diagnosis_source || '')}" ${checked?'required':''}></div>
      </div>
    </div>`; }).join('')}
  </div>`;
}

function diseasePayloadFromForm(form, prefix) {
  const out = {};
  for (const [key, name] of [['oa','Osteoarthritis'],['ra','Rheumatoid Arthritis']]) {
    const selected = form.querySelector(`#${prefix}-${key}-selected`);
    if (!selected?.checked) continue;
    const date = form.querySelector(`#${prefix}-${key}-date`)?.value || '';
    const source = form.querySelector(`#${prefix}-${key}-source`)?.value?.trim() || '';
    if (!date || !safeDate(date) || date > today || !source) throw new Error(`Enter a valid diagnosis date and source for ${name}.`);
    out[name] = {selected:true, diagnosis_date:date, diagnosis_source:source};
  }
  return out;
}

function empty(message) {
  return `<div class="empty">${esc(message)}</div>`;
}

function badge(text) {
  const c = /high|severe|10|9|8|7/i.test(text)
    ? 'red'
    : /active|6|5|4|pending/i.test(text)
      ? 'orange'
      : '';

  return `<span class="tag ${c}">${esc(text)}</span>`;
}

function table(head, rows) {
  return rows.length
    ? `<div class="table-wrap">
        <table class="data-table">
          <thead><tr>${head.map(x => `<th>${x}</th>`).join('')}</tr></thead>
          <tbody>${rows.join('')}</tbody>
        </table>
      </div>`
    : empty('No records yet. Use the form to add an entry.');
}

function row(values, collection, id) {
  return `<tr>
    ${values.map(x => `<td>${x}</td>`).join('')}
    <td>
      <div class="table-actions">
        <button class="icon-delete" title="Delete record"
          data-remove="${collection}" data-id="${esc(id)}"
          aria-label="Delete record">✕</button>
      </div>
    </td>
  </tr>`;
}

function safeDate(d) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(d)) return false;

  const [year, month, day] = d.split('-').map(Number);
  const date = new Date(year, month - 1, day);

  return (
    date.getFullYear() === year &&
    date.getMonth() === month - 1 &&
    date.getDate() === day
  );
}

function sortNewest(xs, key) {
  return [...xs].sort((a, b) =>
    String(b[key] || '').localeCompare(String(a[key] || ''))
  );
}

function fieldData(form) {
  return Object.fromEntries(new FormData(form).entries());
}

/* =====================================================
   3. MYSQL API FUNCTIONS
===================================================== */

async function apiRequest(url, options = {}) {
  const response = await fetch(url, {
    credentials: 'same-origin',
    ...options,
    headers: {
      ...(options.body ? {'Content-Type': 'application/json'} : {}),
      ...(options.headers || {})
    }
  });

  let result;

  try {
    result = await response.json();
  } catch (error) {
    throw new Error('The server returned an invalid response. Check the PHP files for errors.');
  }

  if (!response.ok || result.success === false) {
    throw new Error(result.message || `Server request failed (${response.status}).`);
  }

  return result;
}

function normalizeRecord(record, kind) {
  const x = {...record};

  // Ensure a consistent frontend ID.
  x.id = x.id ?? x.symptom_id
    ?? x.affected_joint_id
    ?? x.medication_history_id
    ?? x.medical_history_id
    ?? x.visit_id
    ?? x.imaging_study_id
    ?? x.summary_id
    ?? x.patient_location_id;

  // Support common date-column aliases.
  if (kind === 'symptoms' || kind === 'joints') {
    x.recorded_date = x.recorded_date || x.visit_date || x.created_at || '';
  }

  if (kind === 'meds') {
    x.start_date = x.start_date || '';
    x.end_date = x.end_date || '';
  }

  if (kind === 'medical') {
    x.recorded_date = x.recorded_date || x.history_date || x.visit_date || '';
  }

  if (kind === 'visits') {
    x.visit_date = x.visit_date || '';
    x.physician_notes = x.physician_notes || x.patient_notes || '';
  }

  if (kind === 'imaging') {
    x.study_date = x.study_date || '';
  }

  if (kind === 'summary') {
    x.generated_at = x.generated_at || '';
  }

  return x;
}

async function loadRecordKind(kind) {
  const result = await apiRequest(`${API}?kind=${encodeURIComponent(kind)}`);

  const records = Array.isArray(result.records)
    ? result.records
    : [];

  const frontendKind = kind === 'meds' ? 'meds' : kind;

  if (frontendKind === 'location') {
    state.location = records[0] || state.location;
  } else {
    state[frontendKind] = records.map(x => normalizeRecord(x, frontendKind));
  }
}

async function loadAllRecords() {
  const kinds = [
    'symptoms',
    'joints',
    'meds',
    'medical',
    'visits',
    'imaging',
    'summary',
    'location'
  ];

  const results = await Promise.allSettled(
    kinds.filter(kind => kind !== 'location').map(kind => loadRecordKind(kind))
  );
  try { const loc = await apiRequest('healthcare.php'); state.location = loc.location || state.location; } catch (e) { console.warn('Location load:', e.message); }
  try { const dx = await apiRequest('patient_diseases.php'); state.diseases = dx.diseases || []; } catch (e) { console.warn('Disease information load:', e.message); }

  const failed = results.filter(x => x.status === 'rejected');

  if (failed.length) {
    console.error('Some record lists could not be loaded:', failed);
    toast('Some records could not be loaded. Check records.php and the database.');
  }
}

async function createRecord(kind, data) {
  const endpoint = kind === 'location' ? 'healthcare.php' : `${API}?kind=${encodeURIComponent(kind)}`;
  const result = await apiRequest(endpoint, { method: 'POST', body: JSON.stringify(data) });
  if (kind === 'location') state.location = result.location || data; else await loadRecordKind(kind);

  return result;
}

async function deleteRecord(kind, id) {
  return apiRequest(
    `${API}?kind=${encodeURIComponent(kind)}&id=${encodeURIComponent(id)}`,
    {method: 'DELETE'}
  );
}

/* =====================================================
   4. AUTHENTICATION SCREEN MANAGEMENT
===================================================== */

function showAuthentication(screen = authScreen) {
  authScreen = ['welcome', 'register', 'login'].includes(screen)
    ? screen
    : 'welcome';

  const welcome = document.querySelector('#welcome-page');
  const register = document.querySelector('#register-page');
  const login = document.querySelector('#login-page');
  const app = document.querySelector('#app-shell');
  const modal = document.querySelector('#signout-modal');

  if (welcome) welcome.hidden = authScreen !== 'welcome';
  if (register) register.hidden = authScreen !== 'register';
  if (login) login.hidden = authScreen !== 'login';

  if (app) app.hidden = true;
  if (modal) modal.hidden = true;

  document.title = 'ArthriCare | Your Arthritis Journey, Monitored and Supported';
}

async function enterApplication() {
  const welcome = document.querySelector('#welcome-page');
  const register = document.querySelector('#register-page');
  const login = document.querySelector('#login-page');
  const app = document.querySelector('#app-shell');
  const modal = document.querySelector('#signout-modal');

  if (welcome) welcome.hidden = true;
  if (register) register.hidden = true;
  if (login) login.hidden = true;
  if (modal) modal.hidden = true;
  if (app) app.hidden = false;

  if (!renders[page]) page = 'dashboard';

  await loadAllRecords();
  render();
}

function openSignoutModal() {
  const modal = document.querySelector('#signout-modal');
  if (modal) modal.hidden = false;
}

function closeSignoutModal() {
  const modal = document.querySelector('#signout-modal');
  if (modal) modal.hidden = true;
}

/* =====================================================
   5. CHART AND TIMELINE
===================================================== */

function lineChart() {
  const entries = sortNewest(state.symptoms, 'recorded_date')
    .reverse()
    .slice(-8);

  if (!entries.length) {
    return empty('Add symptom entries to see the trend.');
  }

  const w = 650, h = 180, left = 42, right = 18, top = 13, bottom = 33;
  const start = left, end = w - right, high = 10;

  const X = i => entries.length === 1
    ? (start + end) / 2
    : start + i * (end - start) / (entries.length - 1);

  const Y = v => top + (high - v) * (h - top - bottom) / 10;

  const points = entries.map((d, i) => [
    X(i),
    Y(Number(d.severity_level) || 0)
  ]);

  const path = points.map((pt, i) =>
    `${i ? 'L' : 'M'}${pt[0]} ${pt[1]}`
  ).join(' ');

  const area = path +
    ` L${points.at(-1)[0]} ${h-bottom}` +
    ` L${points[0][0]} ${h-bottom} Z`;

  return `<div class="trend-wrap">
    <svg viewBox="0 0 ${w} ${h}" role="img"
      aria-label="Symptom severity over time, from 0 to 10">

      <defs>
        <linearGradient id="area" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#d97736" stop-opacity=".24"/>
          <stop offset="1" stop-color="#d97736" stop-opacity="0"/>
        </linearGradient>
      </defs>

      ${[0,2,4,6,8,10].map(v => `
        <line x1="${start}" x2="${end}" y1="${Y(v)}" y2="${Y(v)}"
          stroke="#f0e2d8" stroke-dasharray="3 5"/>
        <text x="${left-13}" y="${Y(v)+4}" font-size="10"
          fill="#9b897e" text-anchor="end">${v}</text>
      `).join('')}

      <path d="${area}" fill="url(#area)"/>
      <path d="${path}" stroke="#c7652b" stroke-width="3"
        stroke-linejoin="round" stroke-linecap="round" fill="none"/>

      ${points.map(([x,y],i) => `
        <circle cx="${x}" cy="${y}" r="5" fill="#fff"
          stroke="#c7652b" stroke-width="3"/>
        <text x="${x}" y="${h-7}" font-size="10"
          text-anchor="middle" fill="#9b897e">
          ${esc(String(entries[i].recorded_date || '').slice(5))}
        </text>
      `).join('')}

    </svg>
  </div>`;
}

function getTimeline() {
  const all = [
    ...state.symptoms.map(x => ({
      date: x.recorded_date,
      title: `${x.symptom_name || 'Symptom'} logged`,
      note: `Severity ${x.severity_level}/10`
    })),
    ...state.visits.map(x => ({
      date: x.visit_date,
      title: 'Clinical visit recorded',
      note: x.visit_type
    })),
    ...state.joints.map(x => ({
      date: x.recorded_date,
      title: `${x.joint_name || 'Joint'} joint record`,
      note: x.laterality
    }))
  ].sort((a,b) => String(b.date || '').localeCompare(String(a.date || '')));

  return all.slice(0,4).map(x => `
    <div class="timeline-item">
      <strong>${esc(x.title)}</strong>
      <span>${pretty(x.date)} · ${esc(x.note || '')}</span>
    </div>
  `).join('') || empty('No recorded events');
}

const KPI_SQL = {
  symptoms: {title:'Symptom entries', description:'Counts symptom entries belonging to the logged-in patient.', sql:'SELECT COUNT(*) AS symptom_entries\nFROM PATIENT_SYMPTOM\nWHERE patient_id = ?;'},
  joints: {title:'Affected joint records', description:'Counts affected-joint records belonging to the logged-in patient.', sql:'SELECT COUNT(*) AS affected_joint_records\nFROM AFFECTED_JOINT\nWHERE patient_id = ?;'},
  medications: {title:'Medication records', description:'Counts medication-history entries belonging to the logged-in patient.', sql:'SELECT COUNT(*) AS medication_records\nFROM MEDICATION_HISTORY\nWHERE patient_id = ?;'},
  visits: {title:'Latest clinical visit', description:'Retrieves the latest clinical visit for the logged-in patient.', sql:'SELECT visit_id, visit_date, visit_type, patient_notes\nFROM CLINICAL_VISIT\nWHERE patient_id = ?\nORDER BY visit_date DESC\nLIMIT 1;'}
};

function openKpiSql(key) {
  const item = KPI_SQL[key]; if (!item) return;
  document.getElementById('sql-modal-title').textContent = `${item.title} — SQL`;
  document.getElementById('sql-modal-description').textContent = item.description;
  const patientId = Number(state.patient?.patient_id || 0);
  document.getElementById('sql-modal-code').textContent = item.sql.replaceAll('?', String(patientId));
  document.getElementById('sql-modal').hidden = false;
}

/* =====================================================
   6. DASHBOARD
===================================================== */

function dashboard() {
  const first = esc((state.patient?.full_name || 'Patient').split(' ')[0]);
  const last = sortNewest(state.visits, 'visit_date')[0];

  return `
  <div class="hero">
    <div class="hero-content">
      <div class="eyebrow">YOUR HEALTH, OVER TIME</div>
      <h1>Welcome, ${first} <span aria-hidden="true">✳</span></h1>
      <p>
        Keep arthritis information in one place. Record symptoms,
        review your history, and prepare for conversations with
        healthcare professionals.
      </p>
      <div class="hero-actions">
        <button class="btn btn-light" data-page="symptoms">＋ Record a symptom</button>
        <button class="btn btn-ghost" data-page="monitoring">View monitoring →</button>
      </div>
    </div>

    <div class="hero-art" aria-hidden="true">
      <div class="hero-ring"></div>
      <div class="hero-heart">♡</div>
      <div class="hero-dot"></div>
      <div class="hero-dot two"></div>
    </div>
  </div>

  <div class="stats-grid">
    ${stat('Symptom entries','Dated patient reports',state.symptoms.length,'◉','','symptoms')}
    ${stat('Affected joint records','Recorded observations',state.joints.length,'◇','orange','joints')}
    ${stat('Medication records','Historical entries',state.meds.length,'✚','green','medications')}
    ${stat('Latest clinical visit',
      last ? pretty(last.visit_date) : 'No visits yet',
      last ? pretty(last.visit_date).replace(/ \d{4}$/,'') : '—',
      '▣','purple','visits')}
  </div>

  <div class="content-grid">
    <div class="card">
      <div class="card-heading">
        <div>
          <h2>Symptom severity trend</h2>
          <div class="card-subtitle">Patient-reported severity (0–10), ordered by date</div>
        </div>
        <button class="text-link" data-page="monitoring">View report →</button>
      </div>
      ${lineChart()}
      <div class="chart-legend">
        <span><i class="legend-dot"></i>Recorded severity</span>
        <span class="small-note">Observations, not a diagnosis</span>
      </div>
    </div>

    <div class="card">
      <div class="card-heading">
        <div>
          <h2>Recent activity</h2>
          <div class="card-subtitle">Your latest recorded events</div>
        </div>
        <button class="text-link" data-page="records">All records →</button>
      </div>
      <div class="timeline">${getTimeline()}</div>
    </div>
  </div>

  <div class="quick-grid">
    <button class="quick-card" data-page="joints">
      <span class="quick-icon">◇</span>
      <span><strong>Track affected joints</strong><small>Record side, location, and date</small></span>
    </button>
    <button class="quick-card" data-page="medications">
      <span class="quick-icon">✚</span>
      <span><strong>Medication history</strong><small>Maintain dated medication entries</small></span>
    </button>
    <button class="quick-card" data-page="care">
      <span class="quick-icon">⌖</span>
      <span><strong>Discover healthcare</strong><small>Search hospitals and clinics in Bangladesh</small></span>
    </button>
  </div>

`;
}

/* =====================================================
   7. SYMPTOM TRACKING
===================================================== */

function symptoms() {
  return `${titleblock(
    'Symptom tracking',
    'Record how symptoms change over time.'
  )}

  <div class="two-col">
    <div class="card">
      <div class="card-heading">
        <div>
          <h2>Add symptom entry</h2>
          <div class="card-subtitle">Enter a dated, patient-reported observation</div>
        </div>
        <span class="tag">PATIENT_SYMPTOM</span>
      </div>

      <form data-form="symptoms">
        <div class="form-grid">
          ${select('Symptom','symptom_name',TYPES.symptoms)}
          ${input('Recorded date','recorded_date','date',today,true)}
          ${input('Severity (0–10)','severity_level','number',4,true,'min="0" max="10"')}
          ${textarea('Personal notes','notes','Optional note')}
        </div>
        <div class="form-actions">
          <button class="btn" type="submit">＋ Save symptom entry</button>
        </div>
      </form>
    </div>

    <div class="card">
      <div class="card-heading">
        <div>
          <h2>Your symptom records</h2>
          <div class="card-subtitle">${state.symptoms.length} entries, latest first</div>
        </div>
      </div>
      ${table(
        ['Date','Symptom','Severity',''],
        sortNewest(state.symptoms,'recorded_date').map(x =>
          row([
            pretty(x.recorded_date),
            `<strong>${esc(x.symptom_name)}</strong>`,
            badge(`${x.severity_level}/10`)
          ],'symptoms',x.id)
        )
      )}
    </div>
  </div>

  <div class="info-banner">
    Symptom entries are self-reported records and do not replace clinical assessment.
  </div>`;
}

/* =====================================================
   8. AFFECTED JOINTS
===================================================== */

function joints() {
  return `${titleblock(
    'Affected-joint tracking',
    'Capture joint location, laterality, and observation date.'
  )}

  <div class="two-col">
    <div class="card">
      <div class="card-heading">
        <h2>Record affected joint</h2>
        <span class="tag">AFFECTED_JOINT</span>
      </div>

      <form data-form="joints">
        <div class="form-grid">
          ${select('Joint','joint_name',TYPES.joints)}
          ${select('Laterality','laterality',TYPES.sides)}
          ${input('Recorded date','recorded_date','date',today,true)}
          ${textarea('Notes','notes','Any relevant observation')}
        </div>

        <div class="form-actions">
          <button class="btn" type="submit">＋ Save joint record</button>
        </div>
      </form>
    </div>

    <div class="card">
      <div class="card-heading">
        <div>
          <h2>Joint observations</h2>
          <div class="card-subtitle">Dated entries across anatomical regions</div>
        </div>
      </div>

      ${table(
        ['Date','Joint','Side',''],
        sortNewest(state.joints,'recorded_date').map(x =>
          row([
            pretty(x.recorded_date),
            `<strong>${esc(x.joint_name)}</strong>`,
            badge(x.laterality)
          ],'joints',x.id)
        )
      )}
    </div>
  </div>`;
}

/* =====================================================
   9. MEDICATION HISTORY
===================================================== */

function medications() {
  return `${titleblock(
    'Medication history',
    'Maintain a chronological record of previously recorded medications.'
  )}

  <div class="two-col">
    <div class="card">
      <div class="card-heading">
        <h2>Add medication history</h2>
        <span class="tag">MEDICATION_HISTORY</span>
      </div>

      <form data-form="meds">
        <div class="form-grid">
          ${input('Medication name','medication_name','text','',true)}
          ${input('Dosage (as previously recorded)','dosage','text','',true)}
          ${input('Frequency','frequency','text','',true)}
          ${select('Status','status',['Recorded','Ongoing','Completed','Stopped'])}
          ${input('Start date','start_date','date',today,true)}
          ${input('End date (optional)','end_date','date','')}
          ${textarea('Prescribed by (optional)','prescribed_by','Name or record reference')}
        </div>

        <div class="form-actions">
          <button class="btn" type="submit">＋ Save history</button>
        </div>
      </form>
    </div>

    <div class="card">
      <div class="card-heading">
        <div>
          <h2>Medication timeline</h2>
          <div class="card-subtitle">Historical records only</div>
        </div>
      </div>

      ${table(
        ['Medication','Period','Frequency','Status',''],
        sortNewest(state.meds,'start_date').map(x =>
          row([
            `<strong>${esc(x.medication_name)}</strong><div class="small-note">${esc(x.dosage)}</div>`,
            `${pretty(x.start_date)} — ${x.end_date ? pretty(x.end_date) : 'Present'}`,
            esc(x.frequency),
            badge(x.status)
          ],'meds',x.id)
        )
      )}
    </div>
  </div>

  <div class="warning-banner">
    Do not start, stop, or change medication based on this prototype.
    Consult a qualified healthcare professional.
  </div>`;
}

/* =====================================================
   10. MEDICAL RECORDS AND IMAGING
===================================================== */

function records() {
  const imaging = recordTab === 'imaging';

  return `${titleblock(
    'Medical records',
    'Keep dated medical-history notes and imaging references together.'
  )}

  <div class="filters" style="margin-bottom:17px">
    <button class="btn ${!imaging ? '' : 'btn-outline'} btn-sm" data-record-tab="history">Medical history</button>
    <button class="btn ${imaging ? '' : 'btn-outline'} btn-sm" data-record-tab="imaging">Imaging study references</button>
  </div>

  ${!imaging ? `
    <div class="two-col">
      <div class="card">
        <div class="card-heading">
          <h2>Add medical-history entry</h2>
          <span class="tag">MEDICAL_HISTORY</span>
        </div>

        <form data-form="medical">
          <div class="form-grid">
            ${select('History category','history_type',[
              'Past medical history','Surgery','Hospitalization',
              'Allergy note','Medical note','Other'
            ])}
            ${input('Recorded date','recorded_date','date',today,true)}
            ${textarea('Description','description','Enter a record note')}
          </div>

          <div class="form-actions">
            <button class="btn" type="submit">＋ Save medical history</button>
          </div>
        </form>
      </div>

      <div class="card">
        <div class="card-heading"><h2>Previous history</h2></div>
        ${table(
          ['Date','Category','Description',''],
          sortNewest(state.medical,'recorded_date').map(x =>
            row([
              pretty(x.recorded_date),
              `<strong>${esc(x.history_type)}</strong>`,
              esc(x.description)
            ],'medical',x.id)
          )
        )}
      </div>
    </div>
  ` : `
    <div class="two-col">
      <div class="card">
        <div class="card-heading">
          <h2>Add imaging reference</h2>
          <span class="tag">IMAGING_STUDY</span>
        </div>

        <form data-form="imaging">
          <div class="form-grid">
            ${select('Imaging type','imaging_type',['X-ray','MRI','CT scan','Ultrasound','Other'])}
            ${select('Laterality','laterality',TYPES.sides)}
            ${input('Study date','study_date','date',today,true)}
            ${input('Reference / filename','dicom_path','text','',true)}
            <div class="field full">
              <div class="small-note">
                Reference text only. Secure file upload requires backend storage.
              </div>
            </div>
          </div>

          <div class="form-actions">
            <button class="btn" type="submit">＋ Save imaging reference</button>
          </div>
        </form>
      </div>

      <div class="card">
        <div class="card-heading"><h2>Imaging records</h2></div>
        ${table(
          ['Study date','Type','Side','Reference',''],
          sortNewest(state.imaging,'study_date').map(x =>
            row([
              pretty(x.study_date),
              `<strong>${esc(x.imaging_type)}</strong>`,
              esc(x.laterality),
              esc(x.dicom_path)
            ],'imaging',x.id)
          )
        )}
      </div>
    </div>
  `}`;
}

/* =====================================================
   11. CLINICAL VISITS
===================================================== */

function visits() {
  return `${titleblock(
    'Clinical visits',
    'Build a dated record of encounters and notes.'
  )}

  <div class="two-col">
    <div class="card">
      <div class="card-heading">
        <h2>Record a clinical visit</h2>
        <span class="tag">CLINICAL_VISIT</span>
      </div>

      <form data-form="visits">
        <div class="form-grid">
          ${input('Visit date','visit_date','date',today,true)}
          ${select('Visit type','visit_type',[
            'Initial consultation','Follow-up','Emergency','Telehealth','Other'
          ])}
          ${textarea('Visit notes (entered by patient)','physician_notes',
            'Record information you wish to note')}
        </div>

        <div class="form-actions">
          <button class="btn" type="submit">＋ Save visit</button>
        </div>
      </form>
    </div>

    <div class="card">
      <div class="card-heading"><h2>Visit history</h2></div>
      ${table(
        ['Visit date','Type','Notes',''],
        sortNewest(state.visits,'visit_date').map(x =>
          row([
            pretty(x.visit_date),
            `<strong>${esc(x.visit_type)}</strong>`,
            esc(x.physician_notes)
          ],'visits',x.id)
        )
      )}
    </div>
  </div>`;
}

/* =====================================================
   12. LONGITUDINAL MONITORING
===================================================== */

function monitoring() {
  const data = [...state.symptoms];

  const avg = data.length
    ? (data.reduce((a,x) => a + Number(x.severity_level),0) / data.length).toFixed(1)
    : '—';

  const unique = new Set(
    state.joints.map(x => `${x.joint_name}:${x.laterality}`)
  );

  const dated = data.map(x => x.recorded_date).filter(Boolean).sort();

  const summary = `This record contains ${data.length} symptom entries and ${state.joints.length} affected-joint records. ${data.length ? 'The average recorded symptom severity is ' + avg + '/10.' : ''} This describes stored entries only and is not a clinical assessment.`;

  return `${titleblock(
    'Longitudinal monitoring',
    'Review manually recorded observations across different dates.',
    `<button class="btn" id="generate-summary">＋ Save summary</button>`
  )}

  <div class="number-list">
    ${[
      ['Recorded symptoms',data.length],
      ['Average severity',avg],
      ['Distinct joint/side entries',unique.size]
    ].map(a => `
      <div class="number-card">
        <small>${a[0]}</small>
        <strong>${a[1]}</strong>
      </div>
    `).join('')}
  </div>

  <div class="content-grid">
    <div class="card">
      <div class="card-heading">
        <div>
          <h2>Recorded symptom trend</h2>
          <div class="card-subtitle">
            Stored severity scores, not disease progression or prediction
          </div>
        </div>
      </div>
      ${lineChart()}
    </div>

    <div class="card">
      <div class="card-heading">
        <div>
          <h2>Plain-language record summary</h2>
          <span class="tag">MONITORING_SUMMARY</span>
        </div>
      </div>

      <p style="font-size:13px;line-height:1.85;color:#826f64">
        ${esc(summary)}
      </p>

      <div class="soft-panel">
        <h3>Observation period</h3>
        <p>
          ${dated.length
            ? `${pretty(dated[0])} to ${pretty(dated.at(-1))}`
            : 'No symptom records available'}
        </p>
      </div>
    </div>
  </div>

  <div class="card section-space">
    <div class="card-heading">
      <div>
        <h2>Saved summaries</h2>
        <div class="card-subtitle">Stored in the MySQL database</div>
      </div>
    </div>

    ${table(
      ['Generated','Period','Summary',''],
      sortNewest(state.summary,'generated_at').map(x =>
        row([
          pretty(x.generated_at),
          `${pretty(x.period_start)}–${pretty(x.period_end)}`,
          esc(x.summary_text)
        ],'summary',x.id)
      )
    )}
  </div>

  <div class="warning-banner">
    Summaries describe self-entered data. They cannot determine clinical improvement or worsening.
  </div>`;
}

/* =====================================================
   13. AI INFORMATIONAL SUPPORT
===================================================== */

function support() {
  return `${titleblock('AI informational support','Ask questions about OA, RA, symptoms, monitoring, and general non-pharmacological support.')}
  <div class="content-grid">
    <div class="card">
      <div class="card-heading"><div><h2>Ask ArthriCare</h2><div class="card-subtitle">Powered by Groq when configured</div></div><span class="tag">INFORMATIONAL</span></div>
      <div class="chat-thread" id="chat-thread">
        ${state.chat.length ? state.chat.map(x => `<div class="chat-bubble ${x.role==='user'?'user':''}"><strong>${x.role==='user'?'You':'ArthriCare'}</strong><br>${esc(x.text).replace(/\n/g,'<br>')}</div>`).join('') : '<div class="chat-bubble">Ask a question about osteoarthritis, rheumatoid arthritis, or your monitoring records.</div>'}
      </div>
      <form class="chat-compose" data-form="chat">
        <input name="question" aria-label="Informational question" placeholder="For example: What is the difference between OA and RA?" maxlength="3000" required>
        <button type="submit" class="btn">Send</button>
      </form>
      <label class="record-context-option"><input type="checkbox" name="include_records" form="chat-context-form" id="include-ai-records"> Include my latest monitoring summaries (optional)</label>
      <div class="warning-banner" style="margin-bottom:0">Educational information only. The assistant cannot diagnose, prescribe, or replace a physician. If you include records, only recent monitoring summaries (without direct identifiers) are sent to Groq to help answer your question.</div>
    </div>
    <div class="card"><div class="card-heading"><h2>What you can ask</h2></div>
      <div class="faq-item"><strong>Osteoarthritis</strong><p>Joint changes, symptoms, monitoring, and general self-management information.</p></div>
      <div class="faq-item"><strong>Rheumatoid arthritis</strong><p>Inflammation, common symptoms, and why clinical follow-up matters.</p></div>
      <div class="faq-item"><strong>Your records</strong><p>Ask about your saved monitoring summaries by optionally enabling record context.</p></div>
      <div class="faq-item"><strong>Non-pharmacological support</strong><p>General information about activity, pacing, and preparing questions for a clinician.</p></div>
    </div>
  </div>`;
}

/* =====================================================
   14. HEALTHCARE DISCOVERY
===================================================== */

function care() {
  const loc = state.location || {};
  const districts = ['Bagerhat','Bandarban','Barguna','Barishal','Bhola','Bogura','Brahmanbaria','Chandpur','Chattogram','Chuadanga','Cox’s Bazar','Cumilla','Dhaka','Dinajpur','Faridpur','Feni','Gaibandha','Gazipur','Gopalganj','Habiganj','Jamalpur','Jashore','Jhalokathi','Jhenaidah','Joypurhat','Khagrachhari','Khulna','Kishoreganj','Kurigram','Kushtia','Lakshmipur','Lalmonirhat','Madaripur','Magura','Manikganj','Meherpur','Moulvibazar','Munshiganj','Mymensingh','Naogaon','Narail','Narayanganj','Narsingdi','Natore','Netrokona','Nilphamari','Noakhali','Pabna','Panchagarh','Patuakhali','Pirojpur','Rajbari','Rajshahi','Rangamati','Rangpur','Satkhira','Shariatpur','Sherpur','Sirajganj','Sunamganj','Sylhet','Tangail','Thakurgaon'];
  return `${titleblock('Find healthcare','Search hospitals and clinics using a Bangladesh address.')}
  <div class="card healthcare-search-card">
    <div class="card-heading"><div><h2>Healthcare search</h2><div class="card-subtitle">Google Maps search links · Bangladesh only</div></div><span class="tag">BANGLADESH</span></div>
    <form data-form="care" class="healthcare-search-form">
      <div class="form-grid">
        ${input('House address','address','text',loc.address || '',true,'maxlength="300" placeholder="House, road, area or neighbourhood"')}
        <p class="small-note">For privacy, consider using a nearby landmark or general area instead of your exact house number when opening Google Maps.</p>
        ${input('Sub-district (Upazila / Thana)','sub_district','text',loc.sub_district || '',true,'maxlength="120" placeholder="Enter Upazila or Thana"')}
        <div class="field"><label for="care-district">District</label><select id="care-district" name="district" required><option value="">Select district</option>${districts.map(c=>`<option ${String(loc.district||'').toLowerCase()===c.toLowerCase()?'selected':''}>${c}</option>`).join('')}</select></div>
        <div class="field"><label for="care-country">Country</label><input id="care-country" value="Bangladesh" readonly></div>
        ${select('Healthcare category','type',['Hospitals','Clinics'])}
      </div>
      <div class="form-actions"><button class="btn" type="submit">Search healthcare</button></div>
    </form>
    <div id="healthcare-status" class="muted" role="status">Enter your address and select a district and category.</div>
    <div id="healthcare-results" class="healthcare-results"></div>
    <p class="small-note">Google Maps opens outside ArthriCare. Provider details and appointment availability must be verified directly with the facility.</p>
  </div>`;
}

/* =====================================================
   15. PATIENT PROFILE
===================================================== */

function profile() {
  const p = state.patient || {};
  const loc = state.location || {};

  return `${titleblock(
    'Patient profile',
    'Review and update your personal information and location records.',
    '<button type="button" id="open-delete-account" class="btn btn-danger">Delete account</button>'
  )}

  <div class="two-col">
    <div class="card">
      <div class="card-heading">
        <h2>Personal information</h2>
        <span class="tag">PATIENT</span>
      </div>

      <form data-form="profile">
        <div class="form-grid">
          ${input('Patient ID / NID','nid','text',p.nid || '',true,'readonly')}
          ${input('Full name','full_name','text',p.full_name || '',true)}
          ${input('Date of birth','date_of_birth','date',p.date_of_birth || '',true)}
          ${input('Email','email','email',p.email || '',true)}
          ${input('Phone','phone','tel',p.phone || '')}
          ${select('Gender','gender',[
            'Prefer not to say',
            'Female',
            'Male',
            'Other'
          ],p.gender || 'Prefer not to say')}
        </div>

        <div class="form-actions">
          <button class="btn" type="submit">Save profile changes</button>
        </div>
      </form>
    </div>

    <div class="card">
      <div class="card-heading"><h2>About this workspace</h2></div>

      <p>
        ArthriCare is designed to help patients maintain
        organized longitudinal health records and access
        understandable arthritis-related support.
      </p>

      <div class="stat-grid">
        <div class="stat-card">
          <span class="stat-label">Patient ID</span>
          <strong>${esc(p.patient_id || '—')}</strong>
        </div>
        <div class="stat-card">
          <span class="stat-label">Account status</span>
          <strong>Active</strong>
        </div>
      </div>

      <p class="muted">
        Your personal information is associated with your patient account.
      </p>
    </div>
  </div>

  <div class="card disease-profile-card">
    <div class="card-heading"><h2>Arthritis information</h2><span class="tag">PATIENT_DISEASE</span></div>
    <form data-form="diseases" id="profile-diseases-form">
      ${diseaseEditor('profile', state.diseases)}
      <div class="form-actions"><button class="btn" type="submit">Save arthritis information</button></div>
    </form>
  </div>

  <div class="card">
    <div class="card-heading">
      <h2>Patient location</h2>
      <span class="tag">PATIENT_LOCATION</span>
    </div>

    <p class="muted">
      Maintain your location information for healthcare discovery.
    </p>

    <form data-form="location">
      <div class="form-grid">
        ${input('House address','address','text',loc.address || '',true,'maxlength="300" placeholder="House, road, area or neighbourhood"')}
        <p class="small-note">For privacy, consider using a nearby landmark or general area instead of your exact house number when opening Google Maps.</p>
        ${input('Sub-district (Upazila / Thana)','sub_district','text',loc.sub_district || '',true,'maxlength="120" placeholder="Enter Upazila or Thana"')}
        <div class="field"><label for="patient-district">District</label><select id="patient-district" name="district" required><option value="">Select district</option>${['Bagerhat','Bandarban','Barguna','Barishal','Bhola','Bogura','Brahmanbaria','Chandpur','Chattogram','Chuadanga','Cox’s Bazar','Cumilla','Dhaka','Dinajpur','Faridpur','Feni','Gaibandha','Gazipur','Gopalganj','Habiganj','Jamalpur','Jashore','Jhalokathi','Jhenaidah','Joypurhat','Khagrachhari','Khulna','Kishoreganj','Kurigram','Kushtia','Lakshmipur','Lalmonirhat','Madaripur','Magura','Manikganj','Meherpur','Moulvibazar','Munshiganj','Mymensingh','Naogaon','Narail','Narayanganj','Narsingdi','Natore','Netrokona','Nilphamari','Noakhali','Pabna','Panchagarh','Patuakhali','Pirojpur','Rajbari','Rajshahi','Rangamati','Rangpur','Satkhira','Shariatpur','Sherpur','Sirajganj','Sunamganj','Sylhet','Tangail','Thakurgaon'].map(c=>`<option ${String(loc.district||'').toLowerCase()===c.toLowerCase()?'selected':''}>${c}</option>`).join('')}</select></div>
        <div class="field"><label for="patient-country">Country</label><input id="patient-country" value="Bangladesh" readonly></div>
      </div>
      <p class="small-note">Your house address, sub-district, district, and Bangladesh country value are saved in MySQL. Coordinates are not collected or stored.</p>
      <div class="form-actions"><button class="btn" type="submit">Save patient location</button></div>
    </form>
  </div>`;
}

/* =====================================================
   16. DATABASE STRUCTURE
===================================================== */

const GROUPS = {
  'Patient & longitudinal records': [
    'PATIENT','DISEASE','PATIENT_DISEASE','JOINT',
    'AFFECTED_JOINT','SYMPTOM','PATIENT_SYMPTOM',
    'PATIENT_LOCATION','MONITORING_SUMMARY','CLINICAL_VISIT',
    'MEDICAL_HISTORY','MEDICATION','MEDICATION_HISTORY'
  ],
  'Imaging & OA measures': [
    'IMAGING_STUDY','KNEE_ALIGNMENT'
  ],
  'Dataset provenance': [
    'DATA_SOURCE','SOURCE_RECORD'
  ],
  'AI-assisted support': [
    'KNOWLEDGE_ARTICLE','AI_MODEL','AI_INTERACTION',
    'SUPPORT_RECOMMENDATION'
  ]
};

function database() {
  return `${titleblock(
    'Database structure',
    'The revised 21 relations, organized into four relational groups.'
  )}

  <div class="stats-grid">
    ${stat('Relations','Revised database','21','▥')}
    ${stat('Table groups','Revised database','4','◫','green')}
    ${stat('Primary application user','Patient only','1','♙','orange')}
    ${stat('Database engine','Backend','MySQL 8','▤','purple')}
  </div>

  <div class="structure-groups section-space">
    ${Object.entries(GROUPS).map(([name,items]) => `
      <div class="structure-card">
        <h3>${esc(name)} <span class="small-note">(${items.length})</span></h3>
        <div class="entity-pills">
          ${items.map(x => `<span>${x}</span>`).join('')}
        </div>
      </div>
    `).join('')}
  </div>

  <div class="info-banner">
    This page displays the logical grouping of the approved 21 database relations.
  </div>`;
}

/* =====================================================
   17. NAVIGATION AND RENDERING
===================================================== */

const renders = {
  dashboard,
  symptoms,
  joints,
  medications,
  records,
  visits,
  monitoring,
  support,
  care,
  profile,
  database
};

const titles = {
  dashboard:'Dashboard',
  symptoms:'Symptoms',
  joints:'Affected joints',
  medications:'Medications',
  records:'Medical records',
  visits:'Clinical visits',
  monitoring:'Health monitoring',
  support:'AI informational support',
  care:'Find healthcare',
  profile:'My profile',
  database:'Database structure'
};

function render() {
  if (!state.patient || !currentEmail) {
    showAuthentication();
    return;
  }

  const view = document.querySelector('#view');
  if (!view) return;

  view.innerHTML = renders[page]();

  const breadcrumb = document.querySelector('#breadcrumb');
  if (breadcrumb) breadcrumb.textContent = titles[page];

  document.title = `${titles[page]} • ArthriCare`;

  document.querySelectorAll('.nav-item[data-page]').forEach(el => {
    el.classList.toggle('active', el.dataset.page === page);
  });

  const sideName = document.querySelector('#side-name');
  const sideAvatar = document.querySelector('#side-avatar');
  const profileAvatar = document.querySelector('#go-profile');

  if (sideName) sideName.textContent = state.patient.full_name;
  if (sideAvatar) sideAvatar.textContent = initials();
  if (profileAvatar) profileAvatar.textContent = initials();

  const date = document.querySelector('#today-date');

  if (date) {
    date.textContent = new Date().toLocaleDateString('en-GB', {
      day:'numeric',
      month:'long',
      year:'numeric'
    });
  }

  const chat = document.querySelector('#chat-thread');
  if (chat) chat.scrollTop = chat.scrollHeight;
}

function nav(p) {
  if (!renders[p]) return;

  page = p;
  history.replaceState(null, '', '#' + p);

  document.querySelector('#sidebar')?.classList.remove('open');

  render();
  if (p === 'support') loadAIHistory();
  window.scrollTo({top:0,behavior:'instant'});
}

/* =====================================================
   18. REGISTRATION
===================================================== */

async function handleRegistration(form) {
  const d = fieldData(form);
  const errorElement = document.getElementById('registration-error');

  if (errorElement) errorElement.textContent = '';

  if (d.password !== d.confirm_password) {
    if (errorElement) errorElement.textContent = 'Passwords do not match.';
    return;
  }

  if (d.password.length < 8) {
    if (errorElement) errorElement.textContent =
      'Password must contain at least 8 characters.';
    return;
  }

  if (!/^1[3-9][0-9]{8}$/.test((d.phone || '').trim())) {
    if (errorElement) {
      errorElement.textContent =
        'Enter a valid 10-digit mobile number after +880.';
    }
    return;
  }

  let diseases;
  try { diseases = diseasePayloadFromForm(form, 'reg'); }
  catch (error) { if (errorElement) errorElement.textContent = error.message; return; }

  const patientData = {
    full_name: d.full_name,
    nid: d.patient_id,
    date_of_birth: d.date_of_birth,
    email: d.email,
    phone: '+880' + d.phone.trim(),
    gender: d.gender,
    password: d.password,
    diseases
  };

  try {
    const result = await apiRequest('register.php', {
      method: 'POST',
      body: JSON.stringify(patientData)
    });

    alert('Patient registered successfully! Please log in.');

    form.reset();
    showAuthentication('login');

    const loginEmail = document.getElementById('login-email');
    if (loginEmail) loginEmail.value = d.email;

  } catch (error) {
    console.error('Registration error:', error);

    if (errorElement) {
      errorElement.textContent = error.message || 'Registration failed.';
    }
  }
}

/* =====================================================
   19. LOGIN
===================================================== */

async function handleLogin(form) {
  const d = fieldData(form);
  const error = document.querySelector('#login-error');

  if (error) error.textContent = '';

  d.email = (d.email || '').trim().toLowerCase();

  if (!d.email || !d.password) {
    if (error) error.textContent = 'Enter your email address and password.';
    return;
  }

  try {
    const result = await apiRequest('login.php', {
      method: 'POST',
      body: JSON.stringify({
        email: d.email,
        password: d.password
      })
    });

    currentEmail = result.patient.email;
    sessionStorage.setItem(SESSION_KEY, currentEmail);

    state = emptyData();
    state.patient = {
      ...result.patient,
      disease: 'Not specified'
    };

    page = 'dashboard';
    history.replaceState(null, '', '#dashboard');

    form.reset();
    await enterApplication();

    toast('Login successful.');

  } catch (error) {
    console.error('Login error:', error);

    if (error) error.message = error.message || 'Login failed.';

    const loginError = document.querySelector('#login-error');
    if (loginError) loginError.textContent = error.message;
  }
}

/* =====================================================
   20. PROFILE UPDATE — MYSQL
===================================================== */

async function handleProfileUpdate(form) {
  const submitButton = form.querySelector('button[type="submit"]');
  const d = fieldData(form);

  const originalEmail = state.patient.email;

  if (!d.full_name || !d.date_of_birth || !d.email || !d.gender) {
    toast('Please complete all required profile fields.');
    return;
  }

  if (!safeDate(d.date_of_birth)) {
    toast('Please enter a valid date of birth.');
    return;
  }

  if (d.date_of_birth > today) {
    toast('Date of birth cannot be in the future.');
    return;
  }

  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email.trim())) {
    toast('Please enter a valid email address.');
    return;
  }

  d.email = d.email.trim().toLowerCase();

  if (submitButton) {
    submitButton.disabled = true;
    submitButton.textContent = 'Saving...';
  }

  try {
    const result = await apiRequest('update_profile.php', {
      method: 'POST',
      body: JSON.stringify({
        full_name: d.full_name.trim(),
        date_of_birth: d.date_of_birth,
        email: d.email,
        phone: d.phone.trim(),
        gender: d.gender
      })
    });

    state.patient = {
      ...state.patient,
      ...result.patient
    };

    currentEmail = result.patient.email;
    sessionStorage.setItem(SESSION_KEY, currentEmail);

    render();

    toast(
      originalEmail.toLowerCase() !== currentEmail.toLowerCase()
        ? 'Profile and email updated. Use your new email next time you log in.'
        : 'Profile updated successfully.'
    );

  } catch (error) {
    console.error('Profile update error:', error);
    toast(error.message || 'Unable to update profile.');

  } finally {
    if (submitButton) {
      submitButton.disabled = false;
      submitButton.textContent = 'Save profile changes';
    }
  }
}

/* =====================================================
   21. MYSQL RECORD FORM HANDLING
===================================================== */

async function loadAIHistory() {
  try { const r=await apiRequest('ai_history.php'); state.chat=(r.records||[]).slice(0,12).reverse().flatMap(x=>[{role:'user',text:x.user_question},{role:'assistant',text:x.ai_response}]); if(page==='support')render(); } catch(e){console.warn('AI history:',e.message);}
}

async function searchHealthcare(address, subDistrict, district, type) {
  const status=document.getElementById('healthcare-status');
  const resultsBox=document.getElementById('healthcare-results');
  if(status) status.textContent='Preparing Google Maps search…';
  if(resultsBox) resultsBox.innerHTML='';
  try {
    const params=new URLSearchParams({address,sub_district:subDistrict,district,type});
    const result=await apiRequest('healthcare_search.php?'+params.toString());
    const label=String(result.search_type || 'healthcare').replace(/^./,c=>c.toUpperCase());
    if(status) status.textContent=`Ready to search ${label.toLowerCase()} near ${result.sub_district}, ${result.district}, Bangladesh.`;
    if(resultsBox) resultsBox.innerHTML=`<article class="provider-card"><div class="provider-card-top"><div><h3>${esc(label)} near ${esc(result.sub_district)}, ${esc(result.district)}</h3><p>Open Google Maps to view current nearby search results.</p></div></div><div class="provider-actions"><a class="btn" href="${esc(result.search_url)}" target="_blank" rel="noopener noreferrer">Open Google Maps results</a></div><p class="small-note">${esc(result.notice)}</p></article>`;
  } catch(error) {
    if(status) status.textContent=error.message;
    if(resultsBox) resultsBox.innerHTML='<div class="error-panel">'+esc(error.message)+'</div>';
  }
}

async function handleForm(form) {
  const kind = form.dataset.form;
  const d = fieldData(form);

  if (kind === 'profile') {
    await handleProfileUpdate(form);
    return;
  }

  if (kind === 'diseases') {
    let diseases;
    try { diseases = diseasePayloadFromForm(form, 'profile'); }
    catch (error) { toast(error.message); return; }
    const button = form.querySelector('button[type="submit"]');
    if (button) { button.disabled = true; button.textContent = 'Saving...'; }
    try {
      await apiRequest('patient_diseases.php', {method:'POST', body:JSON.stringify({diseases})});
      const dx = await apiRequest('patient_diseases.php');
      state.diseases = dx.diseases || [];
      render();
      toast('Arthritis information saved.');
    } catch (error) { toast(error.message || 'Unable to save arthritis information.'); }
    finally { if (button) { button.disabled = false; button.textContent = 'Save arthritis information'; } }
    return;
  }

  if (kind === 'care') {
    await searchHealthcare(d.address, d.sub_district, d.district, String(d.type || 'Hospitals').toLowerCase());
    return;
  }

  if (kind === 'chat') {
    const question = (d.question || '').trim();
    if (!question) return;
    const includeRecords = !!document.getElementById('include-ai-records')?.checked;
    state.chat.push({role:'user',text:question});
    state.chat.push({role:'assistant',text:'Thinking…'});
    render();
    try {
      const result = await apiRequest('ai_support.php', {method:'POST',body:JSON.stringify({question,include_records:includeRecords})});
      state.chat.pop(); state.chat.push({role:'assistant',text:result.response || 'No response was returned.'});
      render();
    } catch (error) {
      state.chat.pop(); state.chat.push({role:'assistant',text:'Unable to answer: '+error.message});
      render();
    }
    return;
  }

  if (kind === 'symptoms') {
    const severity = Number(d.severity_level);

    if (!Number.isInteger(severity) || severity < 0 || severity > 10) {
      toast('Severity must be a whole number from 0 to 10.');
      return;
    }

    if (!safeDate(d.recorded_date)) {
      toast('Please enter a valid date.');
      return;
    }

    d.severity_level = severity;
  }

  if (kind === 'joints' && !safeDate(d.recorded_date)) {
    toast('Please enter a valid date.');
    return;
  }

  if (kind === 'meds') {
    if (!safeDate(d.start_date) || (d.end_date && !safeDate(d.end_date))) {
      toast('Please enter valid medication dates.');
      return;
    }

    if (d.end_date && d.end_date < d.start_date) {
      toast('End date cannot be before start date.');
      return;
    }

    if (!d.end_date) d.end_date = null;
  }

  if (kind === 'medical' && !safeDate(d.recorded_date)) {
    toast('Please enter a valid date.');
    return;
  }

  if (kind === 'imaging' && !safeDate(d.study_date)) {
    toast('Please enter a valid study date.');
    return;
  }

  if (kind === 'visits' && !safeDate(d.visit_date)) {
    toast('Please enter a valid visit date.');
    return;
  }

  if (kind === 'location') {
    if (!d.address?.trim() || !d.sub_district?.trim() || !d.district?.trim()) { toast('Enter your house address, sub-district, and district.'); return; }
    d.address = d.address.trim(); d.sub_district = d.sub_district.trim(); d.country = 'Bangladesh';
  }

  const submitButton = form.querySelector('button[type="submit"]');

  if (submitButton) {
    submitButton.disabled = true;
    submitButton.textContent = 'Saving...';
  }

  try {
    await createRecord(kind, d);

    if (kind === 'location') {
      toast('Location saved to MySQL.');
    } else {
      toast('Record saved to MySQL.');
    }

    render();

  } catch (error) {
    console.error(`${kind} save error:`, error);
    toast(error.message || 'Unable to save record.');

  } finally {
    if (submitButton) {
      submitButton.disabled = false;
    }
  }
}

/* =====================================================
   22. SAVE MONITORING SUMMARY
===================================================== */

async function generateSummary() {
  const dates = state.symptoms
    .map(x => x.recorded_date)
    .filter(Boolean)
    .sort();

  const avg = state.symptoms.length
    ? (
        state.symptoms.reduce(
          (a, x) => a + Number(x.severity_level), 0
        ) / state.symptoms.length
      ).toFixed(1)
    : 'n/a';

  const data = {
    period_start: dates[0] || today,
    period_end: dates.at(-1) || today,
    generated_at: today,
    summary_text:
      `Record summary: ${state.symptoms.length} symptom entries, ` +
      `average reported severity ${avg}/10; ` +
      `${state.joints.length} affected-joint observations. ` +
      `This is a summary of recorded information, not a clinical assessment.`
  };

  try {
    await createRecord('summary', data);
    render();
    toast('Monitoring summary saved to MySQL.');
  } catch (error) {
    console.error('Summary save error:', error);
    toast(error.message || 'Unable to save monitoring summary.');
  }
}

/* =====================================================
   23. DELETE MYSQL RECORD
===================================================== */

async function handleDelete(button) {
  const collection = button.dataset.remove;
  const id = button.dataset.id;

  if (!collection || !id) return;

  const labels = {
    symptoms: 'symptom',
    joints: 'joint record',
    meds: 'medication record',
    medical: 'medical-history entry',
    visits: 'clinical visit',
    imaging: 'imaging reference',
    summary: 'monitoring summary'
  };

  const label = labels[collection] || 'record';

  if (!confirm(`Delete this ${label}? This will remove it from the database.`)) {
    return;
  }

  button.disabled = true;

  try {
    await deleteRecord(collection, id);

    await loadRecordKind(collection);

    render();
    toast('Record deleted from MySQL.');

  } catch (error) {
    console.error('Delete error:', error);
    toast(error.message || 'Unable to delete record.');
    button.disabled = false;
  }
}

/* =====================================================
   24. LOGOUT
===================================================== */

async function logout() {
  const confirmButton = document.querySelector('#confirm-signout');

  if (confirmButton) confirmButton.disabled = true;

  try {
    await apiRequest('logout.php', {
      method: 'POST'
    });

    currentEmail = '';
    sessionStorage.removeItem(SESSION_KEY);

    state = emptyData();
    page = 'dashboard';
    authScreen = 'welcome';

    showAuthentication('welcome');

    history.replaceState(null, '', location.pathname);

  } catch (error) {
    console.error('Logout error:', error);
    toast(error.message || 'Unable to sign out.');

  } finally {
    if (confirmButton) confirmButton.disabled = false;
  }
}

/* =====================================================
   25. CLICK EVENT LISTENER
===================================================== */

document.addEventListener('click', async event => {

  const screenButton = event.target.closest('[data-screen]');

  if (screenButton) {
    showAuthentication(screenButton.dataset.screen);
    return;
  }

  if (event.target.closest('#sign-out')) {
    openSignoutModal();
    return;
  }

  const sqlButton = event.target.closest('[data-sql-key]');
  if (sqlButton) { openKpiSql(sqlButton.dataset.sqlKey); return; }
  if (event.target.closest('#close-sql-modal') || event.target.closest('#close-sql-modal-bottom') || event.target.id === 'sql-modal') { document.getElementById('sql-modal').hidden = true; return; }
  if (event.target.closest('#copy-sql')) {
    const code = document.getElementById('sql-modal-code')?.textContent || '';
    try { await navigator.clipboard.writeText(code); toast('SQL copied.'); } catch (e) { toast('Copy was blocked by the browser. Select and copy the SQL text.'); }
    return;
  }
  if (event.target.closest('#open-delete-account')) { document.getElementById('delete-account-modal').hidden = false; document.getElementById('delete-account-password')?.focus(); return; }
  if (event.target.closest('#cancel-delete-account') || event.target.id === 'delete-account-modal') { document.getElementById('delete-account-modal').hidden = true; document.getElementById('delete-account-form')?.reset(); return; }

  if (event.target.id === 'cancel-signout') {
    closeSignoutModal();
    return;
  }

  if (event.target.id === 'confirm-signout') {
    await logout();
    return;
  }

  if (event.target.id === 'signout-modal') {
    closeSignoutModal();
    return;
  }

  if (event.target.closest('#ai-floating-button')) {
    nav('support');
    return;
  }

  const link = event.target.closest('[data-page]');

  if (link) {
    nav(link.dataset.page);
    return;
  }

  const tab = event.target.closest('[data-record-tab]');

  if (tab) {
    recordTab = tab.dataset.recordTab;
    render();
    return;
  }

  const del = event.target.closest('[data-remove]');

  if (del) {
    await handleDelete(del);
    return;
  }

  if (event.target.closest('#go-profile')) {
    nav('profile');
    return;
  }

  if (event.target.closest('#menu-toggle')) {
    document.querySelector('#sidebar')?.classList.toggle('open');
    return;
  }

  if (event.target.closest('#generate-summary')) {
    await generateSummary();
    return;
  }
});

/* =====================================================
   26. FORM SUBMISSION LISTENER
===================================================== */

document.addEventListener('change', event => {
  const id = event.target?.id || '';
  const match = id.match(/^(reg|profile)-(oa|ra)-selected$/);
  if (match) {
    const [, prefix, key] = match;
    const details = document.getElementById(`${prefix}-${key}-details`);
    if (details) {
      details.hidden = !event.target.checked;
      details.querySelectorAll('input').forEach(input => { input.required = event.target.checked; });
    }
  }
});

document.addEventListener('submit', async event => {

  const deleteAccountForm = event.target.closest('#delete-account-form');
  if (deleteAccountForm) {
    event.preventDefault();
    const errorBox = document.getElementById('delete-account-error');
    if (errorBox) errorBox.textContent = '';
    const button = deleteAccountForm.querySelector('button[type="submit"]');
    if (button) { button.disabled = true; button.textContent = 'Deleting...'; }
    try {
      const password = new FormData(deleteAccountForm).get('password');
      await apiRequest('delete_account.php', {method:'POST', body:JSON.stringify({password})});
      sessionStorage.removeItem(SESSION_KEY); currentEmail = ''; state = emptyData();
      document.getElementById('delete-account-modal').hidden = true;
      showAuthentication('welcome');
      toast('Account deleted.');
    } catch (error) { if (errorBox) errorBox.textContent = error.message || 'Account deletion failed.'; }
    finally { if (button) { button.disabled = false; button.textContent = 'Delete my account'; } }
    return;
  }

  const registerForm = event.target.closest('#registration-form');

  if (registerForm) {
    event.preventDefault();
    await handleRegistration(registerForm);
    return;
  }

  const loginForm = event.target.closest('#login-form');

  if (loginForm) {
    event.preventDefault();
    await handleLogin(loginForm);
    return;
  }

  const form = event.target.closest('form[data-form]');

  if (form) {
    event.preventDefault();
    await handleForm(form);
  }
});

/* =====================================================
   27. APPLICATION STARTUP
===================================================== */

async function startApplication() {
  try {
    const result = await apiRequest('session.php', {
      method: 'GET'
    });

    currentEmail = result.patient.email;
    sessionStorage.setItem(SESSION_KEY, currentEmail);

    state = emptyData();

    state.patient = {
      ...result.patient,
      disease: 'Not specified'
    };

    const hash = location.hash.slice(1);
    page = renders[hash] ? hash : 'dashboard';

    await enterApplication();

  } catch (error) {
    console.error('Session check:', error);

    currentEmail = '';
    sessionStorage.removeItem(SESSION_KEY);

    state = emptyData();

    showAuthentication('welcome');
  }
}

/* =====================================================
   28. PASSWORD VISIBILITY
===================================================== */

document.addEventListener('click', function (event) {
  const toggle = event.target.closest('.password-toggle');

  if (!toggle) return;

  const inputElement = document.getElementById(
    toggle.dataset.togglePassword
  );

  if (!inputElement) return;

  const showPassword = inputElement.type === 'password';

  inputElement.type = showPassword ? 'text' : 'password';

  toggle.classList.toggle('visible', showPassword);

  toggle.setAttribute(
    'aria-label',
    showPassword ? 'Hide password' : 'Show password'
  );
});

/* =====================================================
   29. PHONE INPUT VALIDATION
===================================================== */

document.addEventListener('input', function (event) {
  if (event.target.id === 'reg-phone') {
    event.target.value = event.target.value
      .replace(/\D/g, '')
      .slice(0, 10);
  }
});

/* =====================================================
   30. START APPLICATION
===================================================== */

startApplication();
