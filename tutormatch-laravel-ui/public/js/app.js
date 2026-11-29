/* =========================================================
   TutorMatch BD – frontend logic
   DEMO MODE: accounts, posts and requests are saved in the
   browser (localStorage). Replace the functions marked
   "BACKEND" with API calls when your server is ready.
   ========================================================= */

/* ---------- Constants ---------- */
const SUBJECTS = ["Mathematics","Physics","Chemistry","Biology","English","Bangla"];
const CLASSES  = ["Class 3","Class 4","Class 5","Class 6","Class 7","Class 8","Class 9","Class 10","HSC"];
const AREAS    = ["Mirpur","Pallabi","Mohammadpur","Dhanmondi","Uttara","Demra"];
const TIMES    = ["Morning","Afternoon","Evening","Night"];
const MODES    = ["Home tuition","Online"];
const BUDGETS  = {"Tk 2,000 – 4,000":[2000,4000],"Tk 4,000 – 6,000":[4000,6000],"Tk 6,000 – 8,000":[6000,8000],"Tk 8,000+":[8000,99999]};
const NEAR     = {Mirpur:["Pallabi","Mohammadpur"],Pallabi:["Mirpur","Uttara"],Mohammadpur:["Mirpur","Dhanmondi"],Dhanmondi:["Mohammadpur"],Uttara:["Pallabi"],Demra:[]};
const rng = (a,b) => Array.from({length:b-a+1}, (_,i) => "Class " + (a+i));

/* Sample verified tutors (BACKEND: GET /api/tutors) */
const SEED = [
  {name:"Rafiq Ahmed",i:"RA",c:"a",exp:6,subjects:["Mathematics","Physics"],classes:rng(6,10),areas:["Mirpur","Pallabi"],times:["Evening","Night"],fee:5000,rating:4.8,verified:true,phone:"01711-000000 (sample)",edu:"B.Sc. in Mathematics, University of Dhaka",bio:"Patient teacher who builds concepts step by step and gives weekly practice sheets.",reviews:[["Parent, Mirpur","My son's maths marks improved in two months."],["Student, Class 9","Explains difficult topics in a simple way."]]},
  {name:"Nusrat Sultana",i:"NS",c:"b",exp:4,subjects:["English","Bangla"],classes:rng(3,8),areas:["Dhanmondi"],times:["Afternoon","Evening"],fee:4000,rating:4.7,verified:true,phone:"01711-000001 (sample)",edu:"B.A. in English, Dhaka College",bio:"Focuses on reading, writing and confident speaking for younger students.",reviews:[["Parent, Dhanmondi","Very caring and always on time."]]},
  {name:"Tanvir Hasan",i:"TH",c:"c",exp:5,subjects:["Chemistry","Biology"],classes:["HSC"],areas:["Uttara"],times:["Evening"],fee:7000,rating:4.9,verified:true,phone:"01711-000002 (sample)",edu:"MBBS student, Dhaka Medical College",bio:"HSC specialist with a clear, exam-focused teaching plan.",reviews:[["Student, HSC","Best chemistry tutor I have had."],["Parent, Uttara","Strong results in the board exam."]]},
  {name:"Sabrina Karim",i:"SK",c:"a",exp:3,subjects:["Mathematics"],classes:rng(5,9),areas:["Pallabi","Mirpur"],times:["Morning","Evening"],fee:4500,rating:4.6,verified:true,phone:"01711-000003 (sample)",edu:"B.Sc. in Statistics, Jahangirnagar University",bio:"Friendly and organised. Uses real-life examples to make maths easy.",reviews:[["Parent, Pallabi","My daughter now enjoys maths."]]},
  {name:"Md. Imran",i:"MI",c:"b",exp:2,subjects:["Mathematics","Physics"],classes:rng(7,10),areas:["Mohammadpur"],times:["Evening","Night"],fee:6500,rating:4.4,verified:true,phone:"01711-000004 (sample)",edu:"B.Sc. in EEE, BUET",bio:"Strong in problem solving and exam preparation.",reviews:[["Student, Class 10","Great for tough problems."]]},
  {name:"Farhana Islam",i:"FI",c:"c",exp:7,subjects:["Mathematics","Biology"],classes:rng(6,8),areas:["Demra"],times:["Morning","Afternoon"],fee:3500,rating:4.5,verified:true,phone:"01711-000005 (sample)",edu:"M.Sc. in Mathematics, Dhaka University",bio:"Experienced with school syllabus and regular tests.",reviews:[["Parent, Demra","Reasonable fee and very dedicated."]]}
];
/* Sample tuition posts (BACKEND: GET /api/posts) */
const SEED_POSTS = [
  {id:"s1",subject:"Mathematics",class:"Class 8",area:"Mirpur",min:4000,max:6000,time:["Evening"],mode:"Home tuition",by:"Parent from Mirpur",notes:"Needs help with algebra and geometry. Exam in three months."},
  {id:"s2",subject:"Physics",class:"Class 9",area:"Pallabi",min:5000,max:6000,time:["Night"],mode:"Home tuition",by:"Parent from Pallabi",notes:"Regular practice and weekly tests."},
  {id:"s3",subject:"Chemistry",class:"HSC",area:"Uttara",min:6000,max:8000,time:["Evening"],mode:"Home tuition",by:"Student from Uttara",notes:"HSC final preparation, organic chemistry is the weak part."},
  {id:"s4",subject:"English",class:"Class 5",area:"Dhanmondi",min:3000,max:4000,time:["Afternoon"],mode:"Home tuition",by:"Parent from Dhanmondi",notes:"Spoken English and grammar basics."}
];

/* ---------- State ---------- */
const db = {users:[],posts:[],apps:{},sent:{},session:null};
try { Object.assign(db, JSON.parse(localStorage.getItem("tmbd_db") || "{}")); } catch(e) {}
const save = () => { try { localStorage.setItem("tmbd_db", JSON.stringify(db)); } catch(e) {} };
let user = db.users.find(u => u.email === db.session) || null;

const req = {subject:"Mathematics",class:"Class 8",area:"Mirpur",min:4000,max:6000,time:["Evening"],mode:"Home tuition"};
let pending = null, showAll = false, lastFocus = null, aiNote = "";
if (user && user.req) Object.assign(req, user.req);

/* ---------- Helpers ---------- */
const $ = id => document.getElementById(id);
const esc = s => String(s).replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const fmt = n => n.toLocaleString("en-US");
const tk = n => "Tk " + fmt(n);
const opts = (list, sel) => list.map(x => `<option${x===sel?" selected":""}>${x}</option>`).join("");
const ini = n => n.split(" ").filter(Boolean).map(w => w[0]).slice(0,2).join("").toUpperCase();
const budgetLabel = (min=req.min, max=req.max) =>
  Object.keys(BUDGETS).find(k => BUDGETS[k][0]===min && BUDGETS[k][1]===max) || (min ? `Tk ${fmt(min)} – ${fmt(max)}` : `Up to Tk ${fmt(max)}`);
const ringCol = s => s >= 85 ? "var(--green)" : s >= 65 ? "var(--plum)" : "var(--orange)";
const ver = '<span class="verified"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="#1f9d62"/><path d="m7.5 12.5 3 3 6-6.5" stroke="#fff" stroke-width="2.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>Verified</span>';
const badge = t => t.verified ? ver : '<span class="newtag">New tutor</span>';
let toastTimer;
function toast(m){ const t=$("toast"); t.textContent=m; t.classList.add("show"); clearTimeout(toastTimer); toastTimer=setTimeout(()=>t.classList.remove("show"),2800); }

function fmtClasses(a){
  const n = a.filter(x => x!=="HSC").map(x => +x.slice(6)).sort((x,y) => x-y); let s = "";
  if (n.length) { const run = n.every((v,i) => !i || v===n[i-1]+1);
    s = n.length===1 ? "Class "+n[0] : run ? `Classes ${n[0]}–${n[n.length-1]}` : "Classes "+n.join(", "); }
  if (a.includes("HSC")) s += (s ? ", " : "") + "HSC";
  return s;
}
const toTutor = u => ({name:u.name,i:ini(u.name),c:"abc"[u.name.length%3],exp:0,subjects:u.subjects,classes:u.classes,areas:u.areas,times:u.times,fee:u.fee,rating:null,verified:u.vstatus==="approved",phone:u.phone,edu:"New on TutorMatch BD",bio:"New tutor on TutorMatch BD.",reviews:[]});
const tutors = () => SEED.concat(db.users.filter(u => u.role==="tutor").map(toTutor));
const infoLine = t => `${t.exp ? t.exp+" years teaching" : "New tutor"} · ${t.subjects.join(", ")} · ${fmtClasses(t.classes)}`;

/* ---------- Matching engine (BACKEND: move this to the server) ---------- */
function score(t, r){
  if (!t.subjects.includes(r.subject)) return null;
  let s = 30; const why = [[`Teaches ${r.subject}`,1]];
  if (t.classes.includes(r.class)) { s += 20; why.push([`Teaches ${r.class}`,1]); } else why.push([`Does not list ${r.class}`,0]);
  const near = t.areas.find(a => (NEAR[r.area]||[]).includes(a));
  if (t.areas.includes(r.area)) { s += 20; why.push([`Teaches in ${r.area}`,1]); }
  else if (near) { s += 10; why.push([`Nearby: ${near}`,1]); }
  else why.push([`Not in ${r.area}`,0]);
  const within = t.fee <= r.max;
  if (within) { s += 20; why.push([t.fee < r.min ? "Fee below your budget" : "Fee within budget",1]); }
  else if (t.fee <= r.max*1.2) { s += 10; why.push(["Fee slightly above budget",0]); }
  else why.push(["Fee above budget",0]);
  const shared = r.time.filter(x => t.times.includes(x));
  if (!r.time.length) s += 10;
  else if (shared.length) { s += 10; why.push([`Free in the ${shared[0].toLowerCase()}`,1]); }
  else why.push(["Different time slot",0]);
  return {sc:s, why, within};
}
function results(){
  const only = $("only-budget").checked;
  return tutors().map(t => ({t, ...(score(t, req) || {sc:null})}))
    .filter(x => x.sc !== null && (!only || x.within)).sort((a,b) => b.sc - a.sc);
}
const isSent = n => user && (db.sent[user.email] || []).includes(n);

/* ---------- AI assistant (offline parser; BACKEND: POST /api/ai-search -> Claude) ---------- */
function parseAI(q){
  const t = " " + q.toLowerCase() + " ", p = {}, got = [];
  const SUB = {Mathematics:/math|ganit|ongko|অংক|গণিত/,Physics:/physic|পদার্থ/,Chemistry:/chem|রসায়ন/,Biology:/biolog|জীব/,English:/english|ইংরেজি/,Bangla:/bangla|বাংলা/};
  for (const k in SUB) if (SUB[k].test(t)) { p.subject = k; break; }
  let rest = t, m;
  if (/\bhsc\b/.test(t)) { p.class = "HSC"; rest = rest.replace(/\bhsc\b/,""); }
  else if ((m = t.match(/(?:class|grade|std)\s*-?\s*(\d{1,2})|\b(\d{1,2})\s*(?:st|nd|rd|th)\b/))) {
    const n = m[1] || m[2]; if (CLASSES.includes("Class "+n)) p.class = "Class "+n; rest = rest.replace(m[0],""); }
  const a = AREAS.find(x => t.includes(x.toLowerCase())); if (a) p.area = a;
  const T = {Morning:/morning|shokal|সকাল/,Afternoon:/afternoon|bikal|bikel|dupur|বিকাল/,Evening:/evening|sondha|shondha|সন্ধ্যা/,Night:/night|raat|rat\b|রাত/};
  const tm = TIMES.filter(k => T[k].test(t)); if (tm.length) p.time = tm;
  const nums = [...rest.matchAll(/(\d[\d,]*(?:\.\d+)?)\s*(k\b)?/g)].map(x => Math.round(parseFloat(x[1].replace(/,/g,"")) * (x[2] ? 1000 : 1))).filter(n => n >= 500);
  if (nums.length >= 2) { p.min = Math.min(nums[0],nums[1]); p.max = Math.max(nums[0],nums[1]); }
  else if (nums.length === 1) { if (/above|over|more than|at least/.test(t)) { p.min = nums[0]; p.max = 99999; } else { p.min = 0; p.max = nums[0]; } }
  return p;
}
function askAI(q){
  const p = parseAI(q);
  if (!Object.keys(p).length) { aiNote = "I could not find a subject, class, area, time or budget in that. Try: <b>Class 8 maths tutor in Mirpur, evening, under 5000</b>."; return; }
  Object.assign(req, p); saveReq();
  const bits = [req.subject, req.class, req.area, req.time.length ? req.time.join("/") : "any time", budgetLabel()];
  const miss = ["subject","class","area"].filter(k => !p[k]);
  let note = `I understood: <b>${bits.join(" · ")}</b>.`;
  if (miss.length) note += ` (You did not mention ${miss.join(", ")}, so I kept the earlier value.)`;
  $("only-budget").checked = true;
  const r = results();
  if (r.length) { const top = r[0];
    note += `<br>Top pick: <b>${esc(top.t.name)}</b> (${top.sc}/100): ${top.why.filter(w => w[1]).map(w => w[0].toLowerCase()).join(", ")}.`; }
  else note += "<br>No tutor fits all of this. Try a nearby area or a wider budget.";
  aiNote = note;
}

/* ---------- Persist requirement + publish it as a post for tutors ---------- */
function saveReq(){
  if (!user || user.role !== "student") return;
  user.req = JSON.parse(JSON.stringify(req));
  const post = {...JSON.parse(JSON.stringify(req)), id:"u_"+user.email, by:`${user.name} (student)`, notes:"Posted from TutorMatch BD."};
  db.posts = db.posts.filter(p => p.id !== post.id).concat(post); save();
}

/* ---------- Rendering ---------- */
function fillSearch(){
  $("s1").innerHTML = opts(SUBJECTS, req.subject); $("s2").innerHTML = opts(CLASSES, req.class); $("s3").innerHTML = opts(AREAS, req.area);
  const bl = budgetLabel(), bs = Object.keys(BUDGETS); $("s4").innerHTML = (bs.includes(bl) ? "" : `<option>${bl}</option>`) + opts(bs, bl);
  $("s5").innerHTML = '<option value="">Any time</option>' + TIMES.map(x => `<option${req.time.length===1&&req.time[0]===x?" selected":""}>${x}</option>`).join("");
}
function renderTutors(){
  const list = showAll ? tutors() : tutors().slice(0,3);
  $("tutor-grid").innerHTML = list.map(t => `
    <article class="tcard" data-profile="${esc(t.name)}" tabindex="0" role="button" aria-label="View profile of ${esc(t.name)}" style="cursor:pointer">
      <div class="tcover ${t.c}"><div class="avatar">${esc(t.i)}</div></div>
      <div class="tbody"><div class="tn">${esc(t.name)}${badge(t)}</div>
        <p class="meta" style="margin-top:4px">${t.subjects.join(", ")} · ${fmtClasses(t.classes)} · ${t.areas.join(", ")}</p>
        <div class="tfoot"><span class="fee">${tk(t.fee)} <small>/month</small></span><span class="rate">${t.rating ? "★ "+t.rating : "New"}</span></div>
      </div></article>`).join("");
  $("browse").textContent = showAll ? "Show fewer ←" : "Browse all tutors →";
}
function renderReq(){
  const rows = [["Class",req.class],["Subject",req.subject],["Area",req.area],["Budget",budgetLabel()],["Time",req.time.length ? req.time.join(", ") : "Any time"],["Mode",req.mode]];
  $("req").innerHTML = rows.map(([k,v]) => `<div><span>${k}</span><b>${v}</b></div>`).join("");
}
function renderMatches(){
  renderReq();
  const n = $("ai-note"); n.hidden = !aiNote; n.innerHTML = aiNote;
  const list = results();
  $("count").textContent = list.length ? `${list.length} tutor${list.length>1?"s":""} found` : "No tutors found";
  if (!list.length) { $("match-list").innerHTML = `<div class="empty"><h3>No tutors match yet</h3><p class="meta">Try a nearby area, a wider budget or a flexible time.</p>
    <div class="mfoot"><button class="btn" data-showall>Include tutors above my budget</button><button class="btn primary" id="edit-req2">Edit requirement</button></div></div>`; return; }
  $("match-list").innerHTML = list.map(({t,sc,why},k) => { const done = isSent(t.name); return `
    <article class="match ${k?"":"top"}">
      <div><div class="mtop"><div class="mav">${esc(t.i)}</div><div><h3>${esc(t.name)}${k?"":'<span class="flag">Best match</span>'}</h3>${badge(t)}</div></div>
        <p class="meta" style="margin-top:12px">${infoLine(t)}</p>
        <ul class="why">${why.map(([x,ok]) => `<li class="${ok?"":"warn"}">${x}</li>`).join("")}</ul></div>
      <div class="mright">
        <div class="sc" style="--v:${sc};--c:${ringCol(sc)}" role="img" aria-label="Match score ${sc} out of 100"><span>${sc}</span></div>
        <div class="fee" style="text-align:right">${tk(t.fee)} <small>/month</small></div>
        <div class="mact"><button class="btn sm" data-profile="${esc(t.name)}">View profile</button>
          <button class="btn primary sm" data-send="${esc(t.name)}"${done?" disabled":""}>${done?"Request sent ✓":"Send request"}</button></div>
      </div></article>`; }).join("");
}
const postTitle = p => `${p.class} ${p.subject}`;
const postMeta = p => `${p.area} · ${p.time.length ? p.time.join("/") : "Any time"} · ${p.mode}`;
const postFee = p => p.min ? `${tk(p.min)} – ${fmt(p.max)}` : `Up to ${tk(p.max)}`;
const myApps = () => db.apps[user.email] || [];

function renderTutorDash(){
  if (!user || user.role !== "tutor") return;
  $("wname").textContent = user.name.split(" ")[0];
  const me = toTutor(user), applied = myApps().map(a => a.id);
  const list = SEED_POSTS.concat(db.posts).map(p => ({p, ...(score(me, p) || {sc:null})})).filter(x => x.sc !== null).sort((a,b) => b.sc - a.sc);
  $("st-m").textContent = list.length; $("st-a").textContent = myApps().length;
  $("p1").innerHTML = list.length ? list.map(({p,sc}) => { const done = applied.includes(p.id); return `
    <article class="item"><div><h3>${postTitle(p)} <span class="fit">${sc}% fit</span></h3><p class="meta">${postMeta(p)}</p></div>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap"><span class="fee">${postFee(p)}</span>
        <button class="btn sm" data-details="${p.id}">Details</button>
        <button class="btn primary sm" data-apply="${p.id}"${done?" disabled":""}>${done?"Applied ✓":"Apply"}</button></div></article>`; }).join("")
    : `<div class="empty"><p class="meta">No posts match your subjects yet. Add more subjects in your profile.</p></div>`;
  $("p2").innerHTML = myApps().length ? myApps().map(a => `<article class="item"><div><h3>${esc(a.t)}</h3><p class="meta">${esc(a.m)}</p></div><span class="badge ${a.c}">${a.s}</span></article>`).join("")
    : `<div class="empty"><p class="meta">You have not applied to any post yet.</p></div>`;
  const sub = user.vstatus === "submitted" || user.vstatus === "approved";
  $("vb").textContent = sub ? "Under review" : "Not submitted"; $("sub").disabled = sub; $("sub").textContent = sub ? "Submitted ✓" : "Submit for verification";
}

/* ---------- Modal ---------- */
function openModal(html){ lastFocus = document.activeElement; $("mcontent").innerHTML = html; $("modal").hidden = false; const f = $("mcontent").querySelector("input:not([type=checkbox]),select,button"); if (f) f.focus(); }
function closeModal(){ $("modal").hidden = true; if (lastFocus && lastFocus.focus) lastFocus.focus(); }

const chk = (name, list, sel=[]) => `<div class="chks">${list.map(x => `<label class="ck"><input type="checkbox" name="${name}" value="${x}"${sel.includes(x)?" checked":""}><span>${x}</span></label>`).join("")}</div>`;
const fld = (label, inner) => `<div class="fld"><span>${label}</span>${inner}</div>`;
const tutorFields = (p={}) => fld("Subjects you teach", chk("subjects",SUBJECTS,p.subjects)) + fld("Classes you teach", chk("classes",CLASSES,p.classes)) + fld("Areas you can teach in", chk("areas",AREAS,p.areas)) + fld("Expected monthly fee (Tk)", `<input name="fee" type="number" min="500" max="50000" step="100" value="${p.fee||""}" placeholder="e.g. 5000">`) + fld("Available times", chk("times",TIMES,p.times));
const studentFields = (p={}) => fld("Your area", `<select name="area">${opts(AREAS,p.area)}</select>`) + fld("Preferred study time", chk("times",TIMES,p.times));

function authHTML(mode, role="student", msg=""){
  const reg = mode === "register";
  return `<h2 id="mtitle">${reg ? "Create your account" : "Welcome back"}</h2>
    <p class="meta">${reg ? "Free for students and parents." : "Log in to continue."}</p>
    ${msg ? `<div class="msg">${msg}</div>` : ""}
    <div class="seg"><button type="button" class="${reg?"":"on"}" data-auth="login">Log in</button><button type="button" class="${reg?"on":""}" data-auth="register">Register</button></div>
    <form id="auth-form" data-mode="${mode}" data-role="${role}" novalidate>
      ${reg ? `<div class="seg"><button type="button" class="${role==="student"?"on":""}" data-role="student">Student / Parent</button><button type="button" class="${role==="tutor"?"on":""}" data-role="tutor">Tutor</button></div>
      ${fld("Full name",'<input name="name" autocomplete="name">')}` : ""}
      ${fld("Email",'<input name="email" type="email" autocomplete="email">')}
      ${fld("Password (at least 6 characters)",`<input name="password" type="password" autocomplete="${reg?"new-password":"current-password"}">`)}
      ${reg ? fld("Phone number",'<input name="phone" type="tel" placeholder="01XXXXXXXXX" autocomplete="tel">') + `<div id="role-fields">${role==="tutor" ? tutorFields() : studentFields()}</div>` : ""}
      <div class="err" id="auth-err"></div>
      <button class="btn primary" type="submit">${reg ? "Create account" : "Log in"}</button>
    </form>
    <p class="note">Demo only: your data stays in this browser. Real accounts need the backend.</p>`;
}
const openAuth = (mode, role, msg) => openModal(authHTML(mode, role, msg));

function openProfile(name){
  const t = tutors().find(x => x.name === name); if (!t) return;
  const done = isSent(name);
  const contact = user && user.role === "student" ? `<p><b>Phone:</b> ${esc(t.phone)}</p>`
    : user ? `<p class="meta">Contact details are shown to student accounts.</p>`
    : `<p class="meta">Phone and email are hidden for guests.</p><button class="btn sm" data-auth="login" style="margin-top:8px">Log in to see contact details</button>`;
  openModal(`<div class="phead"><div class="mav big">${esc(t.i)}</div><div><h2 id="mtitle">${esc(t.name)}</h2>${badge(t)}<p class="meta">${esc(t.edu)}</p></div></div>
    <p>${esc(t.bio)}</p>
    <dl class="kv"><div><dt>Rating</dt><dd>${t.rating ? "★ "+t.rating : "No ratings yet"}</dd></div><div><dt>Experience</dt><dd>${t.exp ? t.exp+" years" : "New tutor"}</dd></div>
      <div><dt>Subjects</dt><dd>${t.subjects.join(", ")}</dd></div><div><dt>Classes</dt><dd>${fmtClasses(t.classes)}</dd></div>
      <div><dt>Areas</dt><dd>${t.areas.join(", ")}</dd></div><div><dt>Fee</dt><dd>${tk(t.fee)} / month</dd></div>
      <div><dt>Available</dt><dd>${t.times.join(", ")}</dd></div></dl>
    <h3>Contact</h3>${contact}
    <h3>Reviews</h3>${t.reviews.length ? t.reviews.map(([w,x]) => `<div class="rev">${esc(x)}<span>${esc(w)}</span></div>`).join("") : '<p class="meta">No reviews yet.</p>'}
    <div class="mfoot"><button class="btn" data-close>Close</button><button class="btn primary" data-send="${esc(name)}"${done?" disabled":""}>${done?"Request sent ✓":"Send request"}</button></div>`);
}
function openDetails(id){
  const p = SEED_POSTS.concat(db.posts).find(x => x.id === id); if (!p) return;
  const done = user && myApps().some(a => a.id === id);
  openModal(`<h2 id="mtitle">${postTitle(p)}</h2><p class="meta">Posted by ${esc(p.by)}</p>
    <dl class="kv"><div><dt>Budget</dt><dd>${postFee(p)} / month</dd></div><div><dt>Area</dt><dd>${p.area}</dd></div>
      <div><dt>Time</dt><dd>${p.time.length ? p.time.join(", ") : "Any time"}</dd></div><div><dt>Mode</dt><dd>${p.mode}</dd></div></dl>
    <h3>Notes</h3><p>${esc(p.notes)}</p>
    <div class="mfoot"><button class="btn" data-close>Close</button><button class="btn primary" data-apply="${id}"${done?" disabled":""}>${done?"Applied ✓":"Apply"}</button></div>`);
}
function openEditReq(){
  const bl = budgetLabel(), bs = Object.keys(BUDGETS);
  openModal(`<h2 id="mtitle">Edit requirement</h2><form id="req-form">
    ${fld("Subject",`<select name="subject">${opts(SUBJECTS,req.subject)}</select>`)}
    ${fld("Class",`<select name="class">${opts(CLASSES,req.class)}</select>`)}
    ${fld("Area",`<select name="area">${opts(AREAS,req.area)}</select>`)}
    ${fld("Monthly budget",`<select name="budget">${bs.includes(bl)?"":`<option>${bl}</option>`}${opts(bs,bl)}</select>`)}
    ${fld("Preferred time (choose any)", chk("time",TIMES,req.time))}
    ${fld("Teaching mode",`<select name="mode">${opts(MODES,req.mode)}</select>`)}
    <button class="btn primary" type="submit">Save and update matches</button></form>`);
}
function openEditProfile(){
  openModal(`<h2 id="mtitle">Edit my profile</h2><form id="profile-form" novalidate>
    ${fld("Phone number",`<input name="phone" type="tel" value="${esc(user.phone)}">`)}${tutorFields(user)}
    <div class="err" id="auth-err"></div><button class="btn primary" type="submit">Save profile</button></form>`);
}

/* ---------- Actions ---------- */
function needLogin(fn, what){ if (user) fn(); else { pending = fn; openAuth("login", "student", `Please log in to ${what}.`); } }
function doSend(name){
  if (user.role !== "student") return toast("Tutors cannot send requests. Use a student account.");
  (db.sent[user.email] = db.sent[user.email] || []).push(name); save(); renderMatches(); toast(`Request sent to ${name}`);
}
function doApply(id){
  if (user.role !== "tutor") return toast("Only tutors can apply to tuition posts.");
  const p = SEED_POSTS.concat(db.posts).find(x => x.id === id);
  (db.apps[user.email] = db.apps[user.email] || []).unshift({id, t:postTitle(p), m:`${p.area} · applied just now`, s:"Pending", c:"b-wait"});
  save(); renderTutorDash(); toast(`Applied to ${postTitle(p)}`);
}
function logout(){ user = null; db.session = null; save(); renderUser(); toast("You are logged out"); location.hash = "home"; route(); }
function loginAs(u){
  user = u; db.session = u.email; save();
  if (u.role === "student") { if (u.req) Object.assign(req, u.req); else { req.area = u.area; req.time = [...u.times]; } }
  renderUser();
}
const home = () => user ? (user.role === "tutor" ? "tutor" : "matches") : "home";

/* ---------- Header ---------- */
function renderUser(){
  $("guest").hidden = !!user; $("user").hidden = !user;
  if (user) { $("uname").textContent = user.name + (user.role === "tutor" ? " (Tutor)" : ""); $("udash").setAttribute("href", "#" + home()); }
  fillSearch(); renderTutors(); renderMatches(); renderTutorDash();
}

/* ---------- Events ---------- */
document.addEventListener("click", e => {
  const t = e.target; let el;
  if (t.id === "modal" || t.closest(".mclose") || t.closest("[data-close]")) return closeModal();
  if ((el = t.closest("button[data-role]"))) {
    const f = $("auth-form"); f.dataset.role = el.dataset.role;
    f.querySelectorAll("button[data-role]").forEach(b => b.classList.toggle("on", b === el));
    $("role-fields").innerHTML = el.dataset.role === "tutor" ? tutorFields() : studentFields(); return;
  }
  if ((el = t.closest("[data-auth]"))) return openAuth(el.dataset.auth, "student");
  if ((el = t.closest("[data-join]"))) {
    if (user) return user.role === el.dataset.join ? (location.hash = home()) : toast(`You are logged in as a ${user.role}. Log out to create a ${el.dataset.join} account.`);
    return openAuth("register", el.dataset.join);
  }
  if ((el = t.closest("[data-nav]"))) {
    const k = el.dataset.nav;
    if (k === "posts") { e.preventDefault(); if (!user) return openAuth("register", "tutor", "Tuition posts are for tutors. Create a tutor account or log in."); if (user.role === "student") { toast("Tuition posts are for tutors. Your matches are here."); return (location.hash = "matches"); } return (location.hash = "tutor"); }
    e.preventDefault(); const go = () => (k === "how" ? $("how") : $("ai-home")).scrollIntoView({behavior:"smooth", block:"center"});
    if (location.hash.slice(1) && location.hash !== "#home") { location.hash = "home"; setTimeout(go, 80); } else go(); return;
  }
  if ((el = t.closest("[data-send]")))   { const n = el.dataset.send; return needLogin(() => { doSend(n); closeModal(); }, "send a request"); }
  if ((el = t.closest("[data-apply]")))  { const id = el.dataset.apply; return needLogin(() => { doApply(id); closeModal(); }, "apply"); }
  if ((el = t.closest("[data-profile]"))) return openProfile(el.dataset.profile);
  if ((el = t.closest("[data-details]"))) return openDetails(el.dataset.details);
  if (t.closest("#edit-req") || t.closest("#edit-req2")) return openEditReq();
  if (t.closest("#edit-profile")) return openEditProfile();
  if (t.closest("[data-showall]")) { $("only-budget").checked = false; return renderMatches(); }
  if (t.closest("#browse")) { showAll = !showAll; return renderTutors(); }
  if (t.closest("#logout")) return logout();
  if (t.closest("#sub")) { user.vstatus = "submitted"; save(); renderTutorDash(); return toast("Profile submitted for verification"); }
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
  if (!(+fd.get("fee") >= 500)) return "Enter your expected monthly fee (at least Tk 500).";
  if (!fd.getAll("times").length) return "Choose at least one available time.";
  return "";
}
const tutorData = fd => ({subjects:fd.getAll("subjects"), classes:fd.getAll("classes"), areas:fd.getAll("areas"), times:fd.getAll("times"), fee:+fd.get("fee")});

document.addEventListener("submit", e => {
  e.preventDefault(); const f = e.target, fd = new FormData(f);

  if (f.dataset.ai !== undefined) {
    const q = (fd.get("q") || "").trim(); if (!q) return toast("Type what you need first.");
    if (user && user.role === "tutor") return toast("AI search is for student accounts.");
    askAI(q); f.reset(); fillSearch(); renderMatches(); location.hash = "matches"; return;
  }
  if (f.id === "search-form") {
    if (user && user.role === "tutor") return toast("Search is for student accounts. Your dashboard shows matching posts.");
    const b = BUDGETS[fd.get("budget")]; req.subject = fd.get("subject"); req.class = fd.get("class"); req.area = fd.get("area");
    if (b) [req.min, req.max] = b; req.time = fd.get("time") ? [fd.get("time")] : [];
    aiNote = ""; saveReq(); renderMatches(); location.hash = "matches"; return;
  }
  if (f.id === "req-form") {
    req.subject = fd.get("subject"); req.class = fd.get("class"); req.area = fd.get("area"); req.mode = fd.get("mode"); req.time = fd.getAll("time");
    const b = BUDGETS[fd.get("budget")]; if (b) [req.min, req.max] = b;
    aiNote = ""; saveReq(); renderMatches(); closeModal(); return toast("Requirement updated");
  }
  if (f.id === "profile-form") {
    const err = $("auth-err"); if (!phoneOk(fd.get("phone"))) return err.textContent = "Enter a valid phone number, like 01712345678.";
    const te = tutorErr(fd); if (te) return err.textContent = te;
    Object.assign(user, tutorData(fd), {phone:fd.get("phone").trim()}); save(); renderUser(); closeModal(); return toast("Profile saved");
  }
  if (f.id === "auth-form") {
    const reg = f.dataset.mode === "register", role = f.dataset.role, err = $("auth-err");
    const email = (fd.get("email") || "").trim().toLowerCase(), pass = fd.get("password") || "";
    if (!/^\S+@\S+\.\S+$/.test(email)) return err.textContent = "Enter a valid email address.";
    if (pass.length < 6) return err.textContent = "Password must be at least 6 characters.";
    let u;
    if (reg) {
      const name = (fd.get("name") || "").trim();
      if (name.length < 2) return err.textContent = "Enter your full name.";
      if (!phoneOk(fd.get("phone") || "")) return err.textContent = "Enter a valid phone number, like 01712345678.";
      if (db.users.some(x => x.email === email)) return err.textContent = "This email is already registered. Please log in.";
      if (role === "tutor") { const te = tutorErr(fd); if (te) return err.textContent = te; }
      else if (!fd.getAll("times").length) return err.textContent = "Choose at least one preferred study time.";
      u = {name, email, password:pass, role, phone:fd.get("phone").trim(), vstatus:"none"};
      if (role === "tutor") Object.assign(u, tutorData(fd)); else Object.assign(u, {area:fd.get("area"), times:fd.getAll("times")});
      db.users.push(u);   /* BACKEND: POST /api/register (hash the password on the server) */
    } else {
      u = db.users.find(x => x.email === email && x.password === pass);   /* BACKEND: POST /api/login */
      if (!u) return err.textContent = "Email or password is incorrect.";
    }
    loginAs(u); closeModal(); toast(`Welcome, ${u.name.split(" ")[0]}!`);
    if (pending) { const run = pending; pending = null; run(); } else location.hash = home();
    route();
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
  if (h === "matches") renderMatches(); if (h === "tutor") renderTutorDash();
  scrollTo(0, 0);
}
addEventListener("hashchange", route);

/* ---------- Start ---------- */
renderUser(); route();
