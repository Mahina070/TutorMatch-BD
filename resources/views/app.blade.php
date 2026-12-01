<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TutorMatch BD – Home tutors in Dhaka</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%2334184f'/%3E%3Cpath d='M10 16h12' stroke='%23f5740a' stroke-width='2.500'/%3E%3Ccircle cx='10' cy='16' r='4' fill='%23fbf6ef'/%3E%3Ccircle cx='22' cy='16' r='4' fill='%23f5740a'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="logo" viewBox="0 0 32 32"><rect width="32" height="32" rx="9" fill="#34184f"/><path d="M10 16h12" stroke="#f5740a" stroke-width="2.500"/><circle cx="10" cy="16" r="4" fill="#fbf6ef"/><circle cx="22" cy="16" r="4" fill="#f5740a"/></symbol></svg>

<header class="topbar"><div class="topbar-in">
  <a class="brand" href="#home" aria-label="TutorMatch BD home"><svg aria-hidden="true"><use href="#logo"/></svg>TutorMatch BD</a>
  <nav class="nav" aria-label="Main"><a href="#home" data-nav="find">Find Tutors</a><a href="#tutor" data-nav="posts">Tuition Posts</a><a href="#home" data-nav="how">How it works</a></nav>
  <span class="spacer"></span>
  <div id="guest" class="hgroup"><button class="btn sm" data-auth="login">Log in</button><button class="btn dark sm" data-auth="register">Register</button></div>
  <div id="user" class="hgroup" hidden><span class="uname" id="uname"></span><a class="btn sm" id="udash" href="#matches">Dashboard</a><button class="btn sm" id="logout">Log out</button></div>
</div></header>

<!-- HOME -->
<main id="home" class="view">
  <section class="hero wrap">
    <span class="eyebrow">Home tuition across Dhaka</span>
    <h1>Find a tutor who <em>truly fits</em> your child.</h1>
    <p class="lead">Browse verified tutors, post your requirement, and let smart matching show you the best fits with clear reasons.</p>
    <form class="aibox" id="ai-home" data-ai><span class="spark" aria-hidden="true">✦</span><input name="q" aria-label="Describe the tutor you need" placeholder="Try: Class 8 maths tutor in Mirpur, evening, under 5000, online" autocomplete="off"><button class="btn primary" type="submit">Ask AI</button></form>
    <p class="aihint">or choose the filters yourself</p>
    <form class="pill" id="search-form">
      <div class="pf"><label for="s1">Subject</label><select id="s1" name="subject"></select></div>
      <div class="pf"><label for="s2">Class</label><select id="s2" name="class"></select></div>
      <div class="pf"><label for="s3">Area</label><select id="s3" name="area"></select></div>
      <div class="pf"><label for="s4">Budget</label><select id="s4" name="budget"></select></div>
      <div class="pf"><label for="s5">Time</label><select id="s5" name="time"></select></div>
      <div class="pf"><label for="s6">Teaching mode</label><select id="s6" name="mode"></select></div>
      <button class="btn primary" type="submit">Search tutors</button>
    </form>
    <div class="chips" aria-label="Popular searches"><button type="button" class="chip" data-s="Mathematics" data-c="Class 8">Class 8 Maths</button><button type="button" class="chip" data-s="Chemistry" data-c="HSC">HSC Chemistry</button><button type="button" class="chip" data-s="English" data-a="Dhanmondi">English in Dhanmondi</button><button type="button" class="chip" data-s="Physics" data-a="Uttara">Physics in Uttara</button></div>
    <div class="trust"><span>Verified tutors</span><span>Clear match reasons</span><span>Free for students and parents</span></div>
  </section>

  <section class="section wrap">
    <div class="sh"><h2>Verified tutors</h2><button type="button" class="link linkbtn" id="browse">Browse all tutors →</button></div>
    <div class="grid3" id="tutor-grid"></div>
    <p class="note">Sample data. Phone and email stay hidden for guests.</p>
  </section>

  <section class="section wrap" id="how">
    <div class="sh"><h2>How it works</h2></div>
    <div class="how">
      <div><b>1</b><h3>Post your requirement</h3><p class="meta">Class, subject, area, budget, schedule and teaching mode.</p></div>
      <div><b>2</b><h3>Get matched tutors</h3><p class="meta">Ranked by a 0–100 score, with short reasons for each match.</p></div>
      <div><b>3</b><h3>Review and decide</h3><p class="meta">Compare profiles, accept an application or send a request. You choose.</p></div>
    </div>
    <div class="cta">
      <div class="grow"><h2>Are you a tutor?</h2><p>Create a profile, get verified and apply to tuition posts that match your subjects and areas.</p></div>
      <div class="row"><button class="btn primary" data-join="tutor">Join as a tutor</button><button class="btn" data-join="student">I am a parent or student</button></div>
    </div>
  </section>
  <footer><div class="wrap" style="padding:0">TutorMatch BD · Team DevSphere · Free for students and parents</div></footer>
</main>

<!-- MATCHES -->
<div id="matches" class="view"><div class="page">
  <h1>Best matches for your requirement</h1>
  <p class="sub">Suggestions only. No request is sent until you choose.</p>
  <nav class="tabs" aria-label="Student menu"><a href="#matches">Dashboard</a><a href="#matches" data-requirement>My Requirements</a><a href="#home">Find Tutors</a><a class="on" href="#matches" aria-current="page">AI Matches</a><a href="#matches" data-apps>Applications</a><a href="#matches" data-notification-menu>Notifications <span id="student-notification-count" class="notice-count" hidden></span></a><a href="#matches">Account</a></nav>
  <div class="mgrid">
    <aside class="panel">
      <h3>Your requirement</h3>
      <div class="req" id="req"></div>
      <button class="btn" id="edit-req">Edit requirement</button>
      <div class="tip"><b>Too few matches?</b> Try a nearby area, a wider budget or a flexible schedule.</div>
    </aside>
    <div class="mmain">
    <form class="aibox" id="ai-match" data-ai><span class="spark" aria-hidden="true">✦</span><input name="q" aria-label="Ask the AI assistant" placeholder="Ask AI: e.g. Physics class 9, Pallabi, night, up to 6000" autocomplete="off"><button class="btn primary" type="submit">Ask AI</button></form>
      <div id="ai-note" class="ainote" hidden></div>
      <div class="mhead"><b id="count"></b><label class="toggle"><input type="checkbox" id="only-budget" checked> Only tutors within my budget</label></div>
      <div id="match-list"></div>
    </div>
  </div>
</div></div>

<!-- TUTOR -->
<div id="tutor" class="view"><div class="page">
  <h1>Welcome back, <span id="wname"></span></h1>
  <nav class="tabs" aria-label="Tutor menu"><a class="on" href="#tutor" aria-current="page">Dashboard</a><a href="#tutor" data-tutor-section="profile">My Profile</a><a href="#tutor" data-tutor-section="posts">Tuition Posts</a><a href="#tutor" data-tutor-section="applications">My Applications</a><a href="#tutor" data-tutor-section="notifications" data-notification-menu>Notifications <span id="tutor-notification-count" class="notice-count" hidden></span></a></nav>
  <div class="stats">
    <div class="stat"><b id="st-m">0</b><span>Matching posts</span></div>
    <div class="stat"><b id="st-a">0</b><span>Applications</span></div>
    <div class="stat"><b id="st-c">0%</b><span>Profile complete</span></div>
  </div>
  <div class="verify">
    <div class="vh"><h2>Profile verification</h2><span class="badge b-wait" id="vb">Not submitted</span></div>
    <div class="bar"><i id="bar" style="width:0%"></i></div>
    <div class="vsteps"><span>Contact and phone</span><span>Subjects, classes and areas</span><span>Fee and availability</span></div>
    <div class="actions"><button class="btn dark" id="edit-profile">Edit my profile</button><button class="btn primary" id="sub">Submit for verification</button></div>
  </div>
  <div class="tabs" role="tablist" style="margin-top:34px">
    <button class="on" role="tab" data-pane="p1">Matching tuition posts</button>
    <button role="tab" data-pane="p2">My applications</button>
    <button role="tab" data-pane="p3">Reviews</button>
  </div>
  <div id="p1" class="pane on list"></div>
  <div id="p2" class="pane list"></div>
  <div id="p3" class="pane list"></div>
</div></div>

<div id="modal" class="modal" hidden><div class="mbox" role="dialog" aria-modal="true" aria-labelledby="mtitle"><button class="mclose" aria-label="Close">×</button><div id="mcontent"></div></div></div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>

<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
