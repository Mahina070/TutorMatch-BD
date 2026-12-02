/* =========================================================
   TutorMatch BD – frontend logic (connected to the Laravel backend)
   All data now comes from the server through /api/... (see routes/web.php).
   Nothing is stored in the browser any more.
   ========================================================= */

/* ---------- Constants ---------- */
const TIMES   = ["Morning","Afternoon","Evening","Night"];
const MODES   = ["Home tuition","Online"];
const BUDGETS = {"Tk 2,000 – 4,000":[2000,4000],"Tk 4,000 – 6,000":[4000,6000],"Tk 6,000 – 8,000":[6000,8000],"Tk 8,000+":[8000,99999]};
/* Filled from GET /api/meta, so subjects and areas added by the admin appear here */
let SUBJECTS = [], CLASSES = [], AREAS = [];

/* ---------- API helper ---------- */
const csrfMeta = document.querySelector('meta[name="csrf-token"]');
let csrf = csrfMeta ? csrfMeta.content : "";
const setCsrf = t => { csrf = t; if (csrfMeta) csrfMeta.content = t; };

async function api(method, url, body){
  let res;
  try {
    const isFormData = body instanceof FormData;
    res = await fetch("/api" + url, {
      method, credentials: "same-origin",
      headers: {"Accept":"application/json",...(isFormData ? {} : {"Content-Type":"application/json"}),"X-CSRF-TOKEN":csrf,"X-Requested-With":"XMLHttpRequest"},
      body: body === undefined ? undefined : isFormData ? body : JSON.stringify(body)
    });
  } catch (e) {
    throw Object.assign(new Error("Cannot reach the server. Is php artisan serve running?"), {status:0});
  }
  let data = null;
  try { data = await res.json(); } catch (e) {}
  if (!res.ok) {
    const msg = res.status === 419 ? "Your session expired. Please refresh the page."
              : res.status === 429 ? "Too many attempts. Please wait a minute and try again."
              : (data && data.message) || "Something went wrong. Please try again.";
    throw Object.assign(new Error(msg), {status:res.status});
  }
  return data;
}

/* ---------- State ---------- */
let user = null;          // logged-in student/tutor, from GET /api/me
let TUTORS = [];          // verified tutors, from GET /api/tutors
let matchList = [];       // ranked matches, from POST /api/match
let POSTS = [], APPS = [], TUTOR_REVIEWS = []; // tutor dashboard data

const req = {subjects:[],class:"",area:"",min:null,max:null,time:[],mode:""};
let pending = null, showAll = false, lastFocus = null, aiNote = "";

/* ---------- Helpers ---------- */
const $ = id => document.getElementById(id);
const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const fmt = n => n.toLocaleString("en-US");
const tk = n => "Tk " + fmt(n);
const opts = (list, sel) => list.map(x => `<option${x===sel?" selected":""}>${esc(x)}</option>`).join("");
const ini = n => n.split(" ").filter(Boolean).map(w => w[0]).slice(0,2).join("").toUpperCase();
const budgetLabel = (min=req.min, max=req.max) =>
  min === null || max === null ? "Not set" :
    Object.keys(BUDGETS).find(k => BUDGETS[k][0]===min && BUDGETS[k][1]===max) || (min > 0 ? `Tk ${fmt(min)} – ${fmt(max)}` : `Up to Tk ${fmt(max)}`);
const selectedBudget = value => BUDGETS[value] || (value === "custom" && req.min !== null && req.max !== null ? [req.min, req.max] : null);
const ringCol = s => s >= 85 ? "var(--green)" : s >= 65 ? "var(--plum)" : "var(--orange)";
const ver = '<span class="verified"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="#1f9d62"/><path d="m7.5 12.5 3 3 6-6.5" stroke="#fff" stroke-width="2.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>Verified</span>';
let toastTimer;
function toast(m){ const t=$("toast"); t.textContent=m; t.classList.add("show"); clearTimeout(toastTimer); toastTimer=setTimeout(()=>t.classList.remove("show"),3200); }

function fmtClasses(a){
  const n = a.filter(x => x!=="HSC").map(x => +x.slice(6)).sort((x,y) => x-y); let s = "";
  if (n.length) { const run = n.every((v,i) => !i || v===n[i-1]+1);
    s = n.length===1 ? "Class "+n[0] : run ? `Classes ${n[0]}–${n[n.length-1]}` : "Classes "+n.join(", "); }
  if (a.includes("HSC")) s += (s ? ", " : "") + "HSC";
  return s;
}
const missingRequirementFields = () => {
  const missing = [];
  if (!req.subjects.length) missing.push("subject");
  if (!req.class) missing.push("class");
  if (!req.area) missing.push("area");
  if (req.min === null || req.max === null) missing.push("budget");
  if (!req.mode) missing.push("teaching mode");
  return [...new Set(missing)];
};
const hasRequirement = () => missingRequirementFields().length === 0;
const infoLine = t => `${t.exp ? t.exp+" years teaching" : "New tutor"} · ${t.subjects.map(esc).join(", ")} · ${fmtClasses(t.classes)}`;
const avatarColor = t => "abc"[t.name.length % 3];

const statusLabel = s => ({pending:"Pending",accepted:"Accepted",rejected:"Declined",withdrawn:"Withdrawn"}[s] || s);
const statusClass = s => s === "accepted" ? "b-ok" : s === "rejected" ? "b-bad" : "b-wait";
const sentLabel   = s => ({pending:"Request sent ✓",accepted:"Accepted ✓",rejected:"Declined",withdrawn:"Withdrawn"}[s]);

/* ---------- Loading data from the server ---------- */
function syncReqFromUser(){
  if (!user || user.role !== "student") return;
  const r = user.requirement;
  Object.assign(req, r
    ? {subjects:r.subjects || (r.subject ? [r.subject] : []), class:r.class, area:r.area, min:r.min, max:r.max, time:r.time || [], mode:r.mode}
    : {subjects:[], class:"", area:"", min:null, max:null, time:[], mode:""});
}
function clampReq(){
  if (SUBJECTS.length) req.subjects = req.subjects.filter(subject => SUBJECTS.includes(subject));
  if (CLASSES.length && req.class && !CLASSES.includes(req.class)) req.class = CLASSES[0];
  if (AREAS.length && req.area && !AREAS.includes(req.area)) req.area = AREAS[0];
}
async function refreshMe(){
  try {
    const me = (await api("GET", "/me")).user;
    if (me) user = me;
    else if (user) { user = null; renderUser(); toast("You were logged out."); }
  } catch (e) {}
}
setInterval(refreshMe, 15 * 60 * 1000);
document.addEventListener("visibilitychange", () => {
  if (document.visibilityState === "visible") refreshMe();
});
async function loadTutors(){
  try { TUTORS = (await api("GET", "/tutors")).tutors; } catch (e) { TUTORS = []; toast(e.message); }
}
async function refreshMatches(){
  if (!hasRequirement()) { matchList = []; return; }
  try { matchList = (await api("POST", "/match", req)).results; }
  catch (e) { matchList = []; toast(e.message); }
}
async function loadTutorData(){
  if (!user || user.role !== "tutor") return;
  try {
    const [p, a, r] = await Promise.all([api("GET", "/posts"), api("GET", "/applications"), api("GET", "/reviews")]);
    POSTS = p.posts; APPS = a.applications; TUTOR_REVIEWS = r.reviews;
  } catch (e) { POSTS = []; APPS = []; TUTOR_REVIEWS = []; toast(e.message); }
}
async function saveReq(){
  if (!user || user.role !== "student") return;
  const saved = (await api("PUT", "/requirement", req)).requirement;
  Object.assign(req, saved);
  user.requirement = saved;
}
async function afterLogin(){
  syncReqFromUser();
  await Promise.all([refreshMatches(), loadTutorData()]);
  renderUser();
}

const results = () => matchList.filter(x => !$("only-budget").checked || x.within_budget);

/* ---------- AI assistant (offline parser; a Claude-powered version can replace this later) ---------- */
function parseAI(q){
  const t = " " + q.toLowerCase() + " ", p = {};
  const SUB = {Mathematics:/math|ganit|ongko|অংক|গণিত/,Physics:/physic|পদার্থ/,Chemistry:/chem|রসায়ন/,Biology:/biolog|জীব/,English:/english|ইংরেজি/,Bangla:/bangla|বাংলা/,ICT:/\bict\b|computer/};
  const parsedSubjects = Object.keys(SUB).filter(k => SUBJECTS.includes(k) && SUB[k].test(t));
  if (parsedSubjects.length) p.subjects = parsedSubjects;
  let rest = t, m;
  if (/\bhsc\b/.test(t)) { p.class = "HSC"; rest = rest.replace(/\bhsc\b/,""); }
  else if ((m = t.match(/(?:class|grade|std)\s*-?\s*(\d{1,2})|\b(\d{1,2})\s*(?:st|nd|rd|th)\b/))) {
    const n = m[1] || m[2]; if (CLASSES.includes("Class "+n)) p.class = "Class "+n; rest = rest.replace(m[0],""); }
  const a = AREAS.find(x => t.includes(x.toLowerCase())); if (a) p.area = a;
  if (/\bonline\b/.test(t)) p.mode = "Online";
  else if (/home\s*(?:tuition|tutor)|in[- ]?person/.test(t)) p.mode = "Home tuition";
  const T = {Morning:/morning|shokal|সকাল/,Afternoon:/afternoon|bikal|bikel|dupur|বিকাল/,Evening:/evening|sondha|shondha|সন্ধ্যা/,Night:/night|raat|rat\b|রাত/};
  const tm = TIMES.filter(k => T[k].test(t)); if (tm.length) p.time = tm;
  const nums = [...rest.matchAll(/(\d[\d,]*(?:\.\d+)?)\s*(k\b)?/g)].map(x => Math.round(parseFloat(x[1].replace(/,/g,"")) * (x[2] ? 1000 : 1))).filter(n => n >= 500);
  if (nums.length >= 2) { p.min = Math.min(nums[0],nums[1]); p.max = Math.max(nums[0],nums[1]); }
  else if (nums.length === 1) { if (/above|over|more than|at least/.test(t)) { p.min = nums[0]; p.max = 99999; } else { p.min = 0; p.max = nums[0]; } }
  return p;
}
async function askAI(q){
  const p = parseAI(q);
  if (!Object.keys(p).length) { aiNote = "I could not find a subject, class, area, time or budget in that. Try: <b>Class 8 maths tutor in Mirpur, evening, under 5000, online</b>."; return; }
  Object.assign(req, p);
  const missing = missingRequirementFields();
  if (missing.length) {
    aiNote = `Please fill in your ${missing.join(", ")} before searching.`;
    return;
  }
  if (user && user.role === "student") {
    try { await saveReq(); }
    catch (e) { aiNote = esc(e.message); return; }
  }
  $("only-budget").checked = true;
  await refreshMatches();
  const bits = [req.subjects.join(", "), req.class, req.area, req.time.length ? req.time.join("/") : "any time", budgetLabel(), req.mode];
  const miss = ["subjects","class","area"].filter(k => !p[k]);
  let note = `I understood: <b>${bits.map(esc).join(" · ")}</b>.`;
  if (miss.length) note += ` (You did not mention ${miss.join(", ")}, so I kept the earlier value.)`;
  const r = results();
  if (r.length) { const top = r[0];
    note += `<br>Top pick: <b>${esc(top.name)}</b> (${top.score}/100): ${top.reasons.filter(w => w[1]).map(w => esc(w[0]).toLowerCase()).join(", ")}.`; }
  else note += "<br>No tutor fits all of this. Try a nearby area or a wider budget.";
  aiNote = note;
}

/* ---------- Rendering ---------- */
function fillSearch(){
  const selectOptions = (items, selected, prompt) =>
    `<option value="" disabled${selected ? "" : " selected"}>${prompt}</option>` + opts(items, selected);
  const chosenHomeSubject = req.subjects.length === 1 ? req.subjects[0] : "";
  const subjectPrompt = req.subjects.length > 1 ? "Choose one subject" : "Choose subject";
  $("s1").innerHTML = selectOptions(SUBJECTS, chosenHomeSubject, subjectPrompt);
  $("s2").innerHTML = selectOptions(CLASSES, req.class, "Choose class");
  $("s3").innerHTML = selectOptions(AREAS, req.area, "Choose area");
  const bl = budgetLabel(), bs = Object.keys(BUDGETS);
  $("s4").innerHTML = `<option value="" disabled${req.min === null ? " selected" : ""}>Choose budget</option>`
    + (bs.includes(bl) || bl === "Not set" ? "" : `<option value="custom" selected>${esc(bl)}</option>`) + opts(bs, bl);
  $("s5").innerHTML = '<option value="">Any time</option>' + TIMES.map(x => `<option${req.time.length===1&&req.time[0]===x?" selected":""}>${x}</option>`).join("");
  $("s6").innerHTML = selectOptions(MODES, req.mode, "Choose mode");
}
function renderTutors(){
  const list = showAll ? TUTORS : TUTORS.slice(0,3);
  $("tutor-grid").innerHTML = list.length ? list.map(t => `
    <article class="tcard" data-profile="${t.id}" tabindex="0" role="button" aria-label="View profile of ${esc(t.name)}" style="cursor:pointer">
      <div class="tcover ${avatarColor(t)}"><div class="avatar">${esc(ini(t.name))}</div></div>
      <div class="tbody"><div class="tn">${esc(t.name)}${ver}</div>
        <p class="meta" style="margin-top:4px">${t.subjects.map(esc).join(", ")} · ${fmtClasses(t.classes)} · ${t.areas.map(esc).join(", ")}</p>
        <div class="tfoot"><span class="fee">${tk(t.fee)} <small>/month</small></span><span class="rate">${t.rating ? "★ "+t.rating : "New"}</span></div>
      </div></article>`).join("")
    : '<p class="meta">No verified tutors yet. Check back soon.</p>';
  $("browse").textContent = showAll ? "Show fewer ←" : "Browse all tutors →";
  $("browse").hidden = TUTORS.length <= 3;
}
function renderReq(){
  const rows = [["Class",req.class || "Not set"],["Subjects",req.subjects.length ? req.subjects.join(", ") : "Not set"],["Area",req.area || "Not set"],["Budget",budgetLabel()],["Time",hasRequirement() ? (req.time.length ? req.time.join(", ") : "Any time") : "Not set"],["Mode",req.mode || "Not set"]];
  $("req").innerHTML = rows.map(([k,v]) => `<div><span>${k}</span><b>${esc(v)}</b></div>`).join("");
}
function renderNotices(){
  const notices = user && user.notices ? user.notices : [];
  ["student-notification-count", "tutor-notification-count"].forEach(id => {
    const count = $(id);
    if (!count) return;
    count.textContent = notices.length > 99 ? "99+" : String(notices.length);
    count.hidden = notices.length === 0;
  });
}
function renderMatches(){
  renderReq(); renderNotices();
  const n = $("ai-note"); n.hidden = !aiNote; n.innerHTML = aiNote;
  if (!hasRequirement()) {
    $("count").textContent = "Complete your requirement to find matches";
    $("match-list").innerHTML = `<div class="empty"><h3>What kind of tutor do you need?</h3><p class="meta">Choose your subject, class, area, budget and teaching mode to see matching tutors.</p>
      <div class="mfoot"><button class="btn primary" id="edit-req2">Fill in my requirement</button></div></div>`;
    return;
  }
  const list = results();
  $("count").textContent = list.length ? `${list.length} tutor${list.length>1?"s":""} found` : "No tutors found";
  if (!list.length) { $("match-list").innerHTML = `<div class="empty"><h3>No tutors match yet</h3><p class="meta">Try a nearby area, a wider budget or a flexible time.</p>
    <div class="mfoot"><button class="btn" data-showall>Include tutors above my budget</button><button class="btn primary" id="edit-req2">Edit requirement</button></div></div>`; return; }
  $("match-list").innerHTML = list.map((t,k) => { const sent = t.request_status; return `
    <article class="match ${k?"":"top"}">
      <div><div class="mtop"><div class="mav">${esc(ini(t.name))}</div><div><h3>${esc(t.name)}${k?"":'<span class="flag">Best match</span>'}</h3>${ver}</div></div>
        <p class="meta" style="margin-top:12px">${infoLine(t)}</p>
        <ul class="why">${t.reasons.map(([x,ok]) => `<li class="${ok?"":"warn"}">${esc(x)}</li>`).join("")}</ul></div>
      <div class="mright">
        <div class="sc" style="--v:${t.score};--c:${ringCol(t.score)}" role="img" aria-label="Match score ${t.score} out of 100"><span>${t.score}</span></div>
        <div class="fee" style="text-align:right">${tk(t.fee)} <small>/month</small></div>
        <div class="mact"><button class="btn sm" data-profile="${t.id}">View profile</button>
          <button class="btn primary sm" data-send="${t.id}"${sent?" disabled":""}>${sent ? sentLabel(sent) : "Send request"}</button></div>
      </div></article>`; }).join("");
}
const postTitle = p => `${p.class} ${(p.subjects || [p.subject]).join(", ")}`;
const postMeta = p => `${p.area} · ${p.time.length ? p.time.join("/") : "Any time"} · ${p.mode}`;
const postFee = p => p.min ? `${tk(p.min)} – ${fmt(p.max)}` : `Up to ${tk(p.max)}`;

function completeness(pr){
  const parts = [pr.subjects.length, pr.classes.length, pr.areas.length, pr.fee >= 500, pr.times.length, pr.modes.length, pr.education, pr.bio];
  return Math.round(parts.filter(Boolean).length / parts.length * 100);
}
function renderTutorDash(){
  if (!user || user.role !== "tutor") return;
  const pr = user.profile || {status:"draft",subjects:[],classes:[],areas:[],times:[],modes:[],fee:0};
  $("wname").textContent = user.name.split(" ")[0];
  const pc = completeness(pr); $("st-c").textContent = pc + "%"; $("bar").style.width = pc + "%";
  $("st-m").textContent = POSTS.length; $("st-a").textContent = APPS.length;
  renderNotices();

  $("p1").innerHTML = POSTS.length ? POSTS.map(p => `
    <article class="item"><div><h3>${esc(postTitle(p))} <span class="fit">${p.score}% fit</span></h3><p class="meta">${esc(postMeta(p))}</p></div>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap"><span class="fee">${postFee(p)}</span>
        <button class="btn sm" data-details="${p.id}">Details</button>
        <button class="btn primary sm" data-apply="${p.id}"${p.applied?" disabled":""}>${p.applied?"Applied ✓":"Apply"}</button></div></article>`).join("")
    : `<div class="empty"><p class="meta">No posts match your subjects yet. Add more subjects in your profile.</p></div>`;

  $("p2").innerHTML = APPS.length ? APPS.map(a => `
    <article class="item"><div><h3>${esc(a.title)}</h3>
      <p class="meta">${esc(a.who)} · ${a.direction === "received" ? "Request received" : "You applied"}${a.phone ? " · Phone: " + esc(a.phone) : ""}</p></div>
      <div class="iact">${a.can_respond
        ? `<button class="btn primary sm" data-respond="${a.id}" data-decision="accept">Accept</button><button class="btn sm" data-respond="${a.id}" data-decision="reject">Decline</button>`
        : `<span class="badge ${statusClass(a.status)}">${statusLabel(a.status)}</span>`}</div></article>`).join("")
    : `<div class="empty"><p class="meta">You have not applied to any post yet.</p></div>`;

  $("p3").innerHTML = TUTOR_REVIEWS.length ? TUTOR_REVIEWS.map(r => `
    <article class="item"><div><h3>★ ${r.rating}/5 · ${esc(r.who)}</h3>
        <p class="meta">${esc(r.title)} · ${reviewStatusLabel(r.status)}</p>
        ${r.comment ? `<p>${esc(r.comment)}</p>` : ""}</div></article>`).join("")
    : `<div class="empty"><p class="meta">You have not received any reviews yet.</p></div>`;

  const st = pr.status;
  $("vb").textContent = {draft:"Not submitted", submitted:"Under review", approved:"Verified", rejected:"Rejected"}[st] || st;
  $("vb").className = "badge " + (st === "approved" ? "b-ok" : st === "rejected" ? "b-bad" : "b-wait");
  $("sub").disabled = st === "submitted" || st === "approved";
  $("sub").textContent = {draft:"Submit for verification", submitted:"Submitted ✓", approved:"Verified ✓", rejected:"Resubmit for verification"}[st] || "Submit for verification";
}

/* ---------- Modal ---------- */
function openModal(html){ lastFocus = document.activeElement; $("mcontent").innerHTML = html; $("modal").hidden = false; const f = $("mcontent").querySelector("input:not([type=checkbox]),select,button"); if (f) f.focus(); }
function closeModal(){ $("modal").hidden = true; if (lastFocus && lastFocus.focus) lastFocus.focus(); }

const chk = (name, list, sel=[]) => `<div class="chks">${list.map(x => `<label class="ck"><input type="checkbox" name="${name}" value="${esc(x)}"${sel.includes(x)?" checked":""}><span>${esc(x)}</span></label>`).join("")}</div>`;
const fld = (label, inner) => `<div class="fld"><span>${label}</span>${inner}</div>`;
const tutorFields = (p={}) =>
  fld("Subjects you teach", chk("subjects",SUBJECTS,p.subjects)) +
  fld("Classes you teach", chk("classes",CLASSES,p.classes)) +
  fld("Areas you can teach in", chk("areas",AREAS,p.areas)) +
  fld("Teaching mode", chk("modes",MODES,p.modes || ["Home tuition"])) +
  fld("Expected monthly fee (Tk)", `<input name="fee" type="number" min="500" max="50000" step="100" value="${p.fee||""}" placeholder="e.g. 5000">`) +
  fld("Years of teaching experience", `<input name="experience" type="number" min="0" max="50" value="${p.exp ?? 0}">`) +
  fld("Education", `<input name="education" maxlength="255" value="${esc(p.education||"")}" placeholder="e.g. B.Sc. in Mathematics, University of Dhaka">`) +
  fld("Short bio", `<textarea name="bio" maxlength="500" rows="3" placeholder="How do you teach? What makes you a good tutor?">${esc(p.bio||"")}</textarea>`) +
  fld("Available times", chk("times",TIMES,p.times));
const studentFields = (p={}) => fld("Your area", `<select name="area">${opts(AREAS,p.area)}</select>`) + fld("Preferred study time", chk("times",TIMES,p.times)) +
  fld("National ID (NID)", '<input name="nid_document" type="file" accept=".pdf,.jpg,.jpeg,.png" required>') +
  fld("Birth Certificate", '<input name="birth_certificate_document" type="file" accept=".pdf,.jpg,.jpeg,.png" required>');
const verificationDocumentFields = () =>
  fld("Academic document", '<select name="academic_document_type" required><option value="" selected disabled>Choose document type</option><option value="admission_slip">Admission Slip</option><option value="university_id_card">University ID Card</option><option value="academic_certificate">Academic Certificate</option></select>') +
  fld("Upload academic document", '<input name="academic_document" type="file" accept=".pdf,.jpg,.jpeg,.png" required>') +
  fld("Identity document", '<select name="identity_document_type" required><option value="" selected disabled>Choose document type</option><option value="nid">National ID (NID)</option><option value="passport">Passport</option><option value="birth_certificate">Birth Certificate</option></select>') +
  fld("Upload identity document", '<input name="identity_document" type="file" accept=".pdf,.jpg,.jpeg,.png" required>');

function authHTML(mode, role="student", msg=""){
  const reg = mode === "register";
  return `<h2 id="mtitle">${reg ? "Create your account" : "Welcome back"}</h2>
    <p class="meta">${reg ? "Free for students and parents." : "Log in to continue."}</p>
    ${msg ? `<div class="msg">${esc(msg)}</div>` : ""}
    <div class="seg"><button type="button" class="${reg?"":"on"}" data-auth="login">Log in</button><button type="button" class="${reg?"on":""}" data-auth="register">Register</button></div>
    <form id="auth-form" data-mode="${mode}" data-role="${role}" novalidate>
      ${reg ? `<div class="seg"><button type="button" class="${role==="student"?"on":""}" data-role="student">Student / Parent</button><button type="button" class="${role==="tutor"?"on":""}" data-role="tutor">Tutor</button></div>
      ${fld("Full name",'<input name="name" autocomplete="name">')}` : ""}
      ${fld("Email",'<input name="email" type="email" autocomplete="email">')}
      ${fld("Password (at least 8 characters)",`<input name="password" type="password" autocomplete="${reg?"new-password":"current-password"}">`)}
      ${reg ? fld("Phone number",'<input name="phone" type="tel" placeholder="01XXXXXXXXX" autocomplete="tel">') + `<div id="role-fields">${role==="tutor" ? tutorFields() + verificationDocumentFields() : studentFields()}</div>` : ""}
      <div class="err" id="auth-err"></div>
      <button class="btn primary" type="submit">${reg ? "Create account" : "Log in"}</button>
    </form>
    ${reg ? '<p class="note">Upload clear PDF or image copies (up to 5 MB each). Your account can be used after an administrator verifies your documents.</p>' : ""}`;
}
const openAuth = (mode, role, msg) => openModal(authHTML(mode, role, msg));

async function openProfile(id){
  let t;
  try { t = await api("GET", "/tutors/" + id); } catch (e) { return toast(e.message); }
  const sent = (matchList.find(m => m.id === t.id) || {}).request_status;
  const contact = user && user.role === "student" ? (t.phone ? `<p><b>Phone:</b> ${esc(t.phone)}</p>` : `<p class="meta">Contact details are not available.</p>`)
    : user ? `<p class="meta">Contact details are shown to student accounts.</p>`
    : `<p class="meta">Phone and email are hidden for guests.</p><button class="btn sm" data-auth="login" style="margin-top:8px">Log in to see contact details</button>`;
  openModal(`<div class="phead"><div class="mav big">${esc(ini(t.name))}</div><div><h2 id="mtitle">${esc(t.name)}</h2>${ver}<p class="meta">${esc(t.edu)}</p></div></div>
    <p>${esc(t.bio)}</p>
    <dl class="kv"><div><dt>Rating</dt><dd>${t.rating ? "★ "+t.rating : "No ratings yet"}</dd></div><div><dt>Experience</dt><dd>${t.exp ? t.exp+" years" : "New tutor"}</dd></div>
      <div><dt>Subjects</dt><dd>${t.subjects.map(esc).join(", ")}</dd></div><div><dt>Classes</dt><dd>${fmtClasses(t.classes)}</dd></div>
      <div><dt>Areas</dt><dd>${t.areas.map(esc).join(", ")}</dd></div><div><dt>Fee</dt><dd>${tk(t.fee)} / month</dd></div>
      <div><dt>Available</dt><dd>${t.times.join(", ")}</dd></div></dl>
    <h3>Reviews</h3>${t.reviews && t.reviews.length
      ? t.reviews.map(r => `<article class="item"><div><h3>★ ${r.rating}/5 · ${esc(r.who)}</h3>${r.text ? `<p>${esc(r.text)}</p>` : ""}</div></article>`).join("")
      : '<p class="meta">No published reviews yet.</p>'}
    <h3>Contact</h3>${contact}
    <div class="mfoot"><button class="btn" data-close>Close</button><button class="btn primary" data-send="${t.id}"${sent?" disabled":""}>${sent ? sentLabel(sent) : "Send request"}</button></div>`);
}
function openDetails(id){
  const p = POSTS.find(x => String(x.id) === String(id)); if (!p) return;
  openModal(`<h2 id="mtitle">${esc(postTitle(p))}</h2><p class="meta">Posted by ${esc(p.by)}</p>
    <dl class="kv"><div><dt>Budget</dt><dd>${postFee(p)} / month</dd></div><div><dt>Area</dt><dd>${esc(p.area)}</dd></div>
      <div><dt>Time</dt><dd>${p.time.length ? p.time.join(", ") : "Any time"}</dd></div><div><dt>Mode</dt><dd>${esc(p.mode)}</dd></div></dl>
    <h3>Notes</h3><p>${esc(p.notes)}</p>
    <div class="mfoot"><button class="btn" data-close>Close</button><button class="btn primary" data-apply="${p.id}"${p.applied?" disabled":""}>${p.applied?"Applied ✓":"Apply"}</button></div>`);
}
function openEditReq(){
  const bl = budgetLabel(), bs = Object.keys(BUDGETS);
  const select = (name, list, selected, prompt) =>
    `<select name="${name}" required><option value="" disabled${selected ? "" : " selected"}>${prompt}</option>${opts(list, selected)}</select>`;
  const budgetOptions = `<select name="budget" required><option value="" disabled${req.min === null ? " selected" : ""}>Choose monthly budget</option>`
    + (bs.includes(bl) || bl === "Not set" ? "" : `<option value="custom" selected>${esc(bl)}</option>`) + opts(bs, bl) + "</select>";
  openModal(`<h2 id="mtitle">Edit requirement</h2><form id="req-form">
    ${fld("Subjects (choose one or more)",chk("subjects",SUBJECTS,req.subjects))}
    ${fld("Class",select("class",CLASSES,req.class,"Choose class"))}
    ${fld("Area",select("area",AREAS,req.area,"Choose area"))}
    ${fld("Monthly budget",budgetOptions)}
    ${fld("Preferred time (choose any)", chk("time",TIMES,req.time))}
    ${fld("Teaching mode",select("mode",MODES,req.mode,"Choose teaching mode"))}
    <button class="btn primary" type="submit">Save and update matches</button></form>`);
}
function openEditProfile(){
  const pr = user.profile || {};
  openModal(`<h2 id="mtitle">Edit my profile</h2><form id="profile-form" novalidate>
    ${fld("Phone number",`<input name="phone" type="tel" value="${esc(user.phone)}">`)}${tutorFields(pr)}
    <div class="err" id="auth-err"></div><button class="btn primary" type="submit">Save profile</button></form>`);
}

/* Student: applications modal (requests I sent + tutors who applied to my post) */
async function openApplications(){
  if (!user) return openAuth("login", "student", "Please log in to see your applications.");
  if (user.role !== "student") { location.hash = "tutor"; return; }
  let list;
  try { list = (await api("GET", "/applications")).applications; } catch (e) { return toast(e.message); }
  const row = a => `<article class="item"><div><h3>${esc(a.title)}</h3>
      <p class="meta">${esc(a.who)} · ${a.direction === "sent" ? "You sent a request" : "Tutor applied to your post"}${a.phone ? " · Phone: " + esc(a.phone) : ""}</p>
      ${a.review ? `<p class="meta">Your review · ★ ${a.review.rating}/5 · ${reviewStatusLabel(a.review.status)}</p>${a.review.comment ? `<p>${esc(a.review.comment)}</p>` : ""}` : ""}</div>
      <div class="iact">${a.can_respond
        ? `<button class="btn primary sm" data-respond="${a.id}" data-decision="accept">Accept</button><button class="btn sm" data-respond="${a.id}" data-decision="reject">Decline</button>`
        : `<span class="badge ${statusClass(a.status)}">${statusLabel(a.status)}</span>`}
        ${a.can_review ? `<button class="btn sm" data-review="${a.id}">Write review</button>` : ""}
      </div></article>`;
  openModal(`<h2 id="mtitle">My applications</h2><p class="meta">Tutors you contacted and tutors who applied to your post.</p>
    <div class="alist" style="margin-top:14px">${list.length ? list.map(row).join("") : '<div class="empty"><p class="meta">Nothing yet. Send a request to a tutor from your matches.</p></div>'}</div>
    <div class="mfoot"><button class="btn" data-close>Close</button></div>`);
}
const reviewStatusLabel = status => ({pending:"Awaiting moderation",published:"Published",hidden:"Not published"}[status] || status);
function openReview(id){
  openModal(`<h2 id="mtitle">Review this tutor</h2>
    <form id="review-form" data-application="${id}">
      ${fld("Rating",'<select name="rating" required><option value="" selected disabled>Choose a rating</option><option value="5">5 — Excellent</option><option value="4">4 — Very good</option><option value="3">3 — Good</option><option value="2">2 — Fair</option><option value="1">1 — Poor</option></select>')}
      ${fld("Comment (optional)",'<textarea name="comment" maxlength="500" rows="4" placeholder="Share your experience"></textarea>')}
      <div class="err" id="review-err"></div>
      <button class="btn primary" type="submit">Submit review</button>
    </form>`);
}
function openNotifications(){
  const notices = user && user.notices ? user.notices : [];
  const rejectedShown = user && user.profile && user.profile.status === "rejected";
  const list = notices.filter(n => !(rejectedShown && n.message.startsWith("Your tutor profile was not approved")));
  const rejectedNotice = rejectedShown
    ? `<div class="notice bad"><b>Profile not approved:</b> ${esc(user.profile.note || "Please review your details.")} Update your profile and submit again.</div>`
    : "";
  openModal(`<h2 id="mtitle">Notifications</h2>
    ${rejectedNotice}
    ${list.length ? list.map(n => `<div class="notice">${esc(n.message)}</div>`).join("") : rejectedNotice ? "" : '<div class="empty"><p class="meta">You have no new notifications.</p></div>'}
    ${list.length ? '<div class="mfoot"><button class="btn" data-dismiss>Mark all as read</button></div>' : '<div class="mfoot"><button class="btn" data-close>Close</button></div>'}`);
}
/* ---------- Actions ---------- */
function needLogin(fn, what){ if (user) fn(); else { pending = fn; openAuth("login", "student", `Please log in to ${what}.`); } }

async function doSend(id){
  if (user.role !== "student") return toast("Tutors cannot send requests. Use a student account.");
  if (!hasRequirement()) { openEditReq(); return toast("Fill in your requirement before contacting a tutor."); }
  try {
    await saveReq();
    await api("POST", `/tutors/${id}/request`);
    await refreshMatches(); renderMatches();
    const t = TUTORS.find(x => x.id === +id) || matchList.find(x => x.id === +id);
    toast(`Request sent${t ? " to " + t.name : ""}`);
  } catch (e) { toast(e.message); await refreshMatches(); renderMatches(); }
}
async function doApply(id){
  if (user.role !== "tutor") return toast("Only tutors can apply to tuition posts.");
  try {
    await api("POST", `/posts/${id}/apply`);
    await loadTutorData(); renderTutorDash(); toast("Application sent");
  } catch (e) { toast(e.message); }
}
async function doRespond(id, decision){
  try {
    await api("POST", `/applications/${id}/respond`, {decision});
    toast(decision === "accept" ? "Accepted" : "Declined");
    if (user.role === "tutor") { await loadTutorData(); renderTutorDash(); }
    else { await refreshMatches(); renderMatches(); openApplications(); }
  } catch (e) { toast(e.message); }
}
async function logout(){
  try { const r = await api("POST", "/logout"); if (r && r.csrf) setCsrf(r.csrf); } catch (e) {}
  user = null; POSTS = []; APPS = [];
  renderUser(); toast("You are logged out"); location.hash = "home"; route();
  await refreshMatches(); renderMatches();
}
const home = () => user ? (user.role === "tutor" ? "tutor" : "matches") : "home";

/* ---------- Header ---------- */
function renderUser(){
  $("guest").hidden = !!user; $("user").hidden = !user;
  if (user) { $("uname").textContent = user.name + (user.role === "tutor" ? " (Tutor)" : ""); $("udash").setAttribute("href", "#" + home()); }
  fillSearch(); renderTutors(); renderMatches(); renderTutorDash();
}

/* ---------- Events ---------- */
document.addEventListener("click", async e => {
  const t = e.target; let el;
  if (t.id === "modal" || t.closest(".mclose") || t.closest("[data-close]")) return closeModal();
  if ((el = t.closest("button[data-role]"))) {
    const f = $("auth-form"); f.dataset.role = el.dataset.role;
    f.querySelectorAll("button[data-role]").forEach(b => b.classList.toggle("on", b === el));
    $("role-fields").innerHTML = el.dataset.role === "tutor" ? tutorFields() + verificationDocumentFields() : studentFields(); return;
  }
  if ((el = t.closest("[data-auth]"))) return openAuth(el.dataset.auth, "student");
  if ((el = t.closest("[data-join]"))) {
    if (user) return user.role === el.dataset.join ? (location.hash = home()) : toast(`You are logged in as a ${user.role}. Log out to create a ${el.dataset.join} account.`);
    return openAuth("register", el.dataset.join);
  }
  if (t.closest("[data-apps]")) { e.preventDefault(); return openApplications(); }
  if (t.closest("[data-requirement]")) { e.preventDefault(); return openEditReq(); }
  if (t.closest("[data-notification-menu]")) { e.preventDefault(); return openNotifications(); }
  if ((el = t.closest("[data-tutor-section]"))) {
    e.preventDefault();
    if (!user || user.role !== "tutor") return;
    const section = el.dataset.tutorSection;
    if (section === "profile") return openEditProfile();
    if (section === "notifications") return openNotifications();
    const pane = section === "applications" ? "p2" : "p1";
    const tab = document.querySelector(`[data-pane="${pane}"]`);
    if (tab) {
      document.querySelectorAll("[data-pane]").forEach(b => b.classList.toggle("on", b === tab));
      document.querySelectorAll(".pane").forEach(p => p.classList.toggle("on", p.id === pane));
      $(pane).scrollIntoView({behavior:"smooth", block:"start"});
    }
    return;
  }
  if ((el = t.closest("[data-nav]"))) {
    const k = el.dataset.nav;
    if (k === "posts") { e.preventDefault(); if (!user) return openAuth("register", "tutor", "Tuition posts are for tutors. Create a tutor account or log in."); if (user.role === "student") { toast("Tuition posts are for tutors. Your matches are here."); return (location.hash = "matches"); } return (location.hash = "tutor"); }
    e.preventDefault(); const go = () => (k === "how" ? $("how") : $("ai-home")).scrollIntoView({behavior:"smooth", block:"center"});
    if (location.hash.slice(1) && location.hash !== "#home") { location.hash = "home"; setTimeout(go, 80); } else go(); return;
  }
  if ((el = t.closest("[data-send]")))   { const id = el.dataset.send; return needLogin(async () => { closeModal(); await doSend(id); }, "send a request"); }
  if ((el = t.closest("[data-apply]")))  { const id = el.dataset.apply; return needLogin(async () => { closeModal(); await doApply(id); }, "apply"); }
  if ((el = t.closest("[data-respond]"))) return doRespond(el.dataset.respond, el.dataset.decision);
  if ((el = t.closest("[data-review]"))) return openReview(el.dataset.review);
  if ((el = t.closest("[data-profile]"))) return openProfile(el.dataset.profile);
  if ((el = t.closest("[data-details]"))) return openDetails(el.dataset.details);
  if (t.closest("[data-dismiss]")) {
    try { await api("POST", "/notifications/read"); }
    catch (err) { toast(err.message); return; }
    if (user) user.notices = [];
    closeModal();
    renderUser();
    return toast("Notifications marked as read");
  }
  if (t.closest("#edit-req") || t.closest("#edit-req2")) return openEditReq();
  if (t.closest("#edit-profile")) return openEditProfile();
  if (t.closest("[data-showall]")) { $("only-budget").checked = false; return renderMatches(); }
  if (t.closest("#browse")) { showAll = !showAll; return renderTutors(); }
  if (t.closest("#logout")) return logout();
  if (t.closest("#sub")) {
    try { user = (await api("POST", "/profile/submit")).user; renderUser(); toast("Profile submitted for verification"); }
    catch (err) { toast(err.message); }
    return;
  }
  if ((el = t.closest("[data-pane]"))) {
    document.querySelectorAll("[data-pane]").forEach(b => b.classList.toggle("on", b === el));
    document.querySelectorAll(".pane").forEach(p => p.classList.toggle("on", p.id === el.dataset.pane)); return;
  }
  if ((el = t.closest(".tabs a")) && !el.classList.contains("on") && el.getAttribute("href") !== "#home") { e.preventDefault(); toast("This page is coming soon"); }
});
document.addEventListener("change", e => { if (e.target.id === "only-budget") renderMatches(); });
document.addEventListener("keydown", e => {
  if (e.key === "Escape" && !$("modal").hidden) closeModal();
  if (e.key === "Enter" && e.target.matches("article[data-profile]")) openProfile(e.target.dataset.profile);
});

const phoneOk = p => /^(?:\+?88)?01\d{9}$/.test(p.replace(/[\s-]/g, ""));
function tutorErr(fd){
  if (!fd.getAll("subjects").length) return "Choose at least one subject.";
  if (!fd.getAll("classes").length) return "Choose at least one class.";
  if (!fd.getAll("areas").length) return "Choose at least one area.";
  if (!fd.getAll("modes").length) return "Choose at least one teaching mode.";
  if (!(+fd.get("fee") >= 500)) return "Enter your expected monthly fee (at least Tk 500).";
  if (!fd.getAll("times").length) return "Choose at least one available time.";
  return "";
}
const tutorData = fd => ({subjects:fd.getAll("subjects"), classes:fd.getAll("classes"), areas:fd.getAll("areas"), times:fd.getAll("times"), modes:fd.getAll("modes"),
  fee:+fd.get("fee"), experience:+(fd.get("experience") || 0), education:(fd.get("education") || "").trim(), bio:(fd.get("bio") || "").trim()});

document.addEventListener("submit", async e => {
  e.preventDefault(); const f = e.target, fd = new FormData(f);

  if (f.dataset.ai !== undefined) {
    const q = (fd.get("q") || "").trim(); if (!q) return toast("Type what you need first.");
    if (user && user.role === "tutor") return toast("AI search is for student accounts.");
    await askAI(q); f.reset(); fillSearch(); renderMatches(); location.hash = "matches"; return;
  }
  if (f.id === "search-form") {
    if (user && user.role === "tutor") return toast("Search is for student accounts. Your dashboard shows matching posts.");
    const b = selectedBudget(fd.get("budget"));
    const missing = [
      !fd.get("subject") && "subject",
      !fd.get("class") && "class",
      !fd.get("area") && "area",
      !b && "budget",
      !fd.get("mode") && "teaching mode",
    ].filter(Boolean);
    if (missing.length) return toast(`Choose your ${missing.join(", ")}.`);
    Object.assign(req, {
      subjects:[fd.get("subject")], class:fd.get("class"), area:fd.get("area"),
      min:b[0], max:b[1], time:fd.get("time") ? [fd.get("time")] : [], mode:fd.get("mode"),
    });
    aiNote = "";
    try { await saveReq(); } catch (err) { return toast(err.message); }
    await refreshMatches(); renderMatches(); location.hash = "matches"; return;
  }
  if (f.id === "req-form") {
    const b = selectedBudget(fd.get("budget"));
    const missing = [
      !fd.getAll("subjects").length && "at least one subject",
      !fd.get("class") && "class",
      !fd.get("area") && "area",
      !b && "budget",
      !fd.get("mode") && "teaching mode",
    ].filter(Boolean);
    if (missing.length) return toast(`Choose your ${missing.join(", ")}.`);
    Object.assign(req, {
      subjects:fd.getAll("subjects"), class:fd.get("class"), area:fd.get("area"),
      min:b[0], max:b[1], time:fd.getAll("time"), mode:fd.get("mode"),
    });
    aiNote = "";
    try { await saveReq(); } catch (err) { return toast(err.message); }
    fillSearch(); await refreshMatches(); renderMatches(); closeModal(); return toast("Requirement updated");
  }
  if (f.id === "review-form") {
    const err = $("review-err");
    const rating = Number(fd.get("rating"));
    if (!Number.isInteger(rating) || rating < 1 || rating > 5) return err.textContent = "Choose a rating from 1 to 5.";
    try {
      await api("POST", `/applications/${f.dataset.application}/review`, {
        rating,
        comment: (fd.get("comment") || "").trim(),
      });
      toast("Review submitted for moderation");
      await openApplications();
    } catch (ex) { err.textContent = ex.message; }
    return;
  }
  if (f.id === "profile-form") {
    const err = $("auth-err"); err.textContent = "";
    if (!phoneOk(fd.get("phone"))) return err.textContent = "Enter a valid phone number, like 01712345678.";
    const te = tutorErr(fd); if (te) return err.textContent = te;
    try {
      user = (await api("PUT", "/profile", {phone:fd.get("phone").trim(), ...tutorData(fd)})).user;
      await loadTutorData(); renderUser(); closeModal(); toast("Profile saved");
    } catch (ex) { err.textContent = ex.message; }
    return;
  }
  if (f.id === "auth-form") {
    const reg = f.dataset.mode === "register", role = f.dataset.role, err = $("auth-err"); err.textContent = "";
    const email = (fd.get("email") || "").trim().toLowerCase(), pass = fd.get("password") || "";
    if (!/^\S+@\S+\.\S+$/.test(email)) return err.textContent = "Enter a valid email address.";
    if (pass.length < 8) return err.textContent = "Password must be at least 8 characters.";
    let body = {email, password:pass};
    if (reg) {
      const name = (fd.get("name") || "").trim();
      if (name.length < 2) return err.textContent = "Enter your full name.";
      if (!phoneOk(fd.get("phone") || "")) return err.textContent = "Enter a valid phone number, like 01712345678.";
      if (role === "tutor") { const te = tutorErr(fd); if (te) return err.textContent = te; }
      else if (!fd.getAll("times").length) return err.textContent = "Choose at least one preferred study time.";
      const requiredFiles = role === "tutor"
        ? ["academic_document", "identity_document"]
        : ["nid_document", "birth_certificate_document"];
      if (requiredFiles.some(field => !fd.get(field)?.size)) return err.textContent = "Upload all required verification documents.";
      const registration = new FormData();
      for (const [key, value] of Object.entries({role, name, email, password:pass, phone:fd.get("phone").trim()})) registration.append(key, value);
      if (role === "tutor") {
        const tutor = tutorData(fd);
        for (const key of ["subjects", "classes", "areas", "times", "modes"]) {
          for (const value of tutor[key]) registration.append(`${key}[]`, value);
        }
        for (const key of ["fee", "experience", "education", "bio"]) registration.append(key, tutor[key]);
        registration.append("academic_document_type", fd.get("academic_document_type"));
        registration.append("academic_document", fd.get("academic_document"));
        registration.append("identity_document_type", fd.get("identity_document_type"));
        registration.append("identity_document", fd.get("identity_document"));
      } else {
        registration.append("area", fd.get("area"));
        for (const value of fd.getAll("times")) registration.append("times[]", value);
        registration.append("nid_document", fd.get("nid_document"));
        registration.append("birth_certificate_document", fd.get("birth_certificate_document"));
      }
      body = registration;
    }
    const btn = f.querySelector("button[type=submit]"); btn.disabled = true;
    try {
      const result = await api("POST", reg ? "/register" : "/login", body);
      if (reg && !result.user) {
        closeModal(); toast(result.message); return;
      }
      user = result.user;
      await afterLogin(); closeModal(); toast(`Welcome, ${user.name.split(" ")[0]}!`);
      if (pending) { const run = pending; pending = null; run(); } else location.hash = home();
      route();
    } catch (ex) { err.textContent = ex.message; btn.disabled = false; }
  }
});

/* ---------- Hash router with role guards ---------- */
function route(){
  let h = location.hash.slice(1) || "home"; if (!["home","matches","tutor"].includes(h)) h = "home";
  if (h === "matches" && user && user.role === "tutor") { toast("That page is for students. Here is your dashboard."); h = "tutor"; location.hash = "tutor"; }
  if (h === "tutor" && (!user || user.role !== "tutor")) {
    const guest = !user; h = guest ? "home" : "matches"; location.hash = h;
    if (guest) openAuth("login", "tutor", "Log in as a tutor to open the tutor dashboard.");
  }
  ["home","matches","tutor"].forEach(v => $(v).classList.toggle("active", v === h));
  if (h === "matches") { renderMatches(); refreshMe().then(() => refreshMatches()).then(renderMatches); }
  if (h === "tutor") { renderTutorDash(); refreshMe().then(loadTutorData).then(renderTutorDash); }
  scrollTo(0, 0);
}
addEventListener("hashchange", route);

/* ---------- Start ---------- */
async function init(){
  try {
    const [meta, me] = await Promise.all([api("GET", "/meta"), api("GET", "/me")]);
    SUBJECTS = meta.subjects; CLASSES = meta.classes; AREAS = meta.areas; user = me.user;
  } catch (e) { toast(e.message); }
  clampReq(); syncReqFromUser();
  await Promise.all([loadTutors(), refreshMatches(), loadTutorData()]);
  renderUser(); route();
}
init();
