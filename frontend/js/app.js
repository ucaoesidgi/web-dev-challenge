(() => {
  "use strict";
  const $ = (s) => document.querySelector(s),
    API = window.APP_CONFIG.API_BASE;
  let user = null,
    projects = [],
    weeks = [];
  const demo = [
    {
      id: 1,
      title: "Gestionnaire de tâches",
      description:
        "Organisez vos activités quotidiennes avec une interface claire.",
      group_id: 1,
      group_name: "Groupe 01",
      week_id: 1,
      week_number: 1,
      technologies: "HTML, CSS, JavaScript",
      status: "published",
    },
    {
      id: 2,
      title: "Carte de visite numérique",
      description: "Une carte de visite moderne et responsive.",
      group_id: 2,
      group_name: "Groupe 02",
      week_id: 1,
      week_number: 1,
      technologies: "HTML, CSS",
      status: "published",
    },
    {
      id: 3,
      title: "Calculatrice simple",
      description:
        "Les opérations essentielles dans une interface interactive.",
      group_id: 3,
      group_name: "Groupe 03",
      week_id: 2,
      week_number: 2,
      technologies: "HTML, CSS, JavaScript",
      status: "published",
    },
  ];
  async function api(action, body) {
    let r = await fetch(API + "?action=" + action, {
      method: body ? "POST" : "GET",
      credentials: "include",
      headers: { "Content-Type": "application/json" },
      body: body ? JSON.stringify(body) : undefined,
    });
    let d = await r.json();
    if (!r.ok || !d.success) throw Error(d.message || "Erreur serveur");
    return d;
  }
  const esc = (s) =>
    String(s ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  function toast(s) {
    $("#toast").textContent = s;
    $("#toast").classList.add("show");
    setTimeout(() => $("#toast").classList.remove("show"), 2600);
  }
  function filters() {
    $("#weekFilter").innerHTML =
      '<option value="">Toutes les semaines</option>' +
      Array.from(
        { length: 11 },
        (_, i) => `<option value="${i + 1}">Semaine ${i + 1}</option>`,
      ).join("");
    $("#groupFilter").innerHTML =
      '<option value="">Tous les groupes</option>' +
      Array.from(
        { length: 10 },
        (_, i) => `<option value="${i + 1}">Groupe ${i + 1}</option>`,
      ).join("");
    $("#resultWeek").innerHTML =
      '<option value="">Choisir une semaine clôturée</option>' +
      weeks
        .filter((w) => w.status === "closed")
        .map((w) => `<option value="${w.id}">${esc(w.title)}</option>`)
        .join("");
  }
  function render() {
    let q = $("#searchInput").value.toLowerCase(),
      w = $("#weekFilter").value,
      g = $("#groupFilter").value;
    let list = projects.filter(
      (p) =>
        (!q ||
          (p.title + " " + p.description + " " + p.group_name)
            .toLowerCase()
            .includes(q)) &&
        (!w || String(p.week_number) === w) &&
        (!g || String(p.group_id) === g),
    );
    $("#projectGrid").innerHTML = list.length
      ? list
          .map(
            (p) =>
              `<article class="project"><div class="cover">${p.image_url ? `<img src="${esc(p.image_url)}" alt="">` : "&lt;/&gt;"}<span class="week">SEMAINE ${p.week_number}</span></div><div class="pbody"><div class="meta"><span>${esc(p.group_name)}</span><span>#${p.id}</span></div><h3>${esc(p.title)}</h3><p>${esc(p.description)}</p><div class="tags">${esc(
                p.technologies || "HTML, CSS, JavaScript",
              )
                .split(",")
                .slice(0, 3)
                .map((t) => `<span class="tag">${esc(t.trim())}</span>`)
                .join(
                  "",
                )}</div><div class="pfoot"><button data-detail="${p.id}">Voir le projet →</button><small class="${p.results_visible ? "" : "hidden-count"}">${p.results_visible ? (p.vote_count || 0) + " votes" : "Votes masqués"}</small></div></div></article>`,
          )
          .join("")
      : "<p>Aucun projet trouvé. Les projets seront publiés par l’administration.</p>";
    $("#totalVotes").textContent = projects.reduce(
      (n, p) => n + (+p.vote_count || 0),
      0,
    );
    $("#groupGrid").innerHTML = Array.from(
      { length: 10 },
      (_, i) =>
        `<div class="group"><b>${String(i + 1).padStart(2, "0")}</b><small>Groupe ${String(i + 1).padStart(2, "0")} · 11 défis</small></div>`,
    ).join("");
  }
  function authState() {
    $("#userLabel").textContent = user ? user.name : "Visiteur";
    $("#authButton").textContent = user ? "Déconnexion" : "Se connecter";
  }
  function auth(mode) {
    $("#authDialog").showModal();
    setMode(mode);
  }
  function setMode(m) {
    window.authMode = m;
    document
      .querySelectorAll("[data-mode]")
      .forEach((b) => b.classList.toggle("active", b.dataset.mode === m));
    $("#nameField").classList.toggle("hidden", m !== "register");
    $("#authTitle").textContent =
      m === "login" ? "Bienvenue !" : "Créer votre compte";
    $("#authIntro").textContent =
      m === "login"
        ? "Connectez-vous pour voter."
        : "Inscrivez-vous pour soutenir vos projets préférés.";
    $("#authSubmit").textContent =
      m === "login" ? "Se connecter" : "Créer mon compte";
    $("#authMessage").textContent = "";
  }
  async function refresh() {
    try {
      let [p, w, m] = await Promise.all([
        api("projects"),
        api("weeks"),
        api("me"),
      ]);
      projects = p.projects;
      weeks = w.weeks;
      user = m.user;
      $("#projectNotice").textContent = "";
    } catch (e) {
      projects = demo;
      weeks = Array.from({ length: 11 }, (_, i) => ({
        id: i + 1,
        week_number: i + 1,
        status: i === 0 ? "open" : "scheduled",
      }));
      $("#projectNotice").textContent =
        "Mode aperçu : configurez le backend PHP/MySQL pour publier les projets et activer les votes réels.";
    }
    filters();
    render();
    authState();
    overall();
  }
  async function overall() {
    try {
      let d = await api("overall");
      $("#overallResults").innerHTML = d.results.length
        ? d.results
            .slice(0, 3)
            .map((x, i) => `${i + 1}. ${esc(x.group_name)} — ${x.votes} votes`)
            .join("<br>")
        : "Classement en attente.";
    } catch {
      $("#overallResults").textContent = "Classement en attente.";
    }
  }
  async function showProject(id) {
    let p = projects.find((x) => String(x.id) === String(id));
    if (!p) return;
    let safe = (u) => {
      try {
        let x = new URL(u);
        return ["http:", "https:"].includes(x.protocol) ? x.href : "";
      } catch {
        return "";
      }
    };
    $("#projectDetail").innerHTML =
      `<label>SEMAINE ${p.week_number} · ${esc(p.group_name)}</label><h2>${esc(p.title)}</h2><p>${esc(p.description)}</p><p>Technologies : ${esc(p.technologies)}</p><p>${safe(p.demo_url) ? `<a class="outline" target="_blank" rel="noopener" href="${esc(safe(p.demo_url))}">Voir la démonstration ↗</a>` : ""} ${safe(p.github_url) ? `<a class="outline" target="_blank" rel="noopener" href="${esc(safe(p.github_url))}">Code source ↗</a>` : ""}</p><button class="primary full" data-vote="${p.id}">♥ Voter pour ce projet</button><p id="detailMessage" class="notice"></p>`;
    $("#projectDialog").showModal();
  }
  async function vote(id) {
    if (!user) {
      $("#projectDialog").close();
      auth("login");
      toast("Connectez-vous pour voter.");
      return;
    }
    try {
      let d = await api("vote", { project_id: +id });
      toast(d.message);
      $("#projectDialog").close();
      refresh();
    } catch (e) {
      $("#detailMessage").textContent = e.message;
    }
  }
  async function results(id) {
    if (!id) {
      $("#weeklyResults").textContent = "Sélectionnez une semaine clôturée.";
      return;
    }
    try {
      let d = await api("results");
      let rows = d.results
        .filter((x) => String(x.week_id) === String(id))
        .sort((a, b) => b.votes - a.votes);
      $("#weeklyResults").innerHTML = rows.length
        ? rows
            .map(
              (r, i) =>
                `<div class="result"><b>${i + 1}</b><span>${esc(r.project_title)} · ${esc(r.group_name)}</span><strong>${r.votes} votes</strong></div>`,
            )
            .join("")
        : "Aucun résultat publié.";
    } catch (e) {
      $("#weeklyResults").textContent = e.message;
    }
  }
  $("#menuToggle").onclick = () => $("#nav").classList.toggle("open");
  $("#authButton").onclick = async () => {
    if (!user) return auth("login");
    try {
      await api("logout", {});
      user = null;
      authState();
      toast("Déconnexion effectuée.");
    } catch (e) {
      toast(e.message);
    }
  };
  document
    .querySelectorAll("[data-mode]")
    .forEach((b) => (b.onclick = () => setMode(b.dataset.mode)));
  $("#authForm").onsubmit = async (e) => {
    e.preventDefault();
    let f = new FormData(e.target),
      body = { email: f.get("email"), password: f.get("password") };
    if (window.authMode === "register") body.name = f.get("name");
    try {
      let d = await api(
        window.authMode === "login" ? "login" : "register",
        body,
      );
      user = d.user;
      $("#authDialog").close();
      toast(d.message);
      refresh();
    } catch (err) {
      $("#authMessage").textContent = err.message;
    }
  };
  $("#projectGrid").onclick = (e) => {
    let b = e.target.closest("[data-detail]");
    if (b) showProject(b.dataset.detail);
  };
  $("#projectDetail").onclick = (e) => {
    let b = e.target.closest("[data-vote]");
    if (b) vote(b.dataset.vote);
  };
  ["searchInput", "weekFilter", "groupFilter"].forEach(
    (id) => ($("#" + id).oninput = render),
  );
  $("#resultWeek").onchange = (e) => results(e.target.value);
  $("#year").textContent = new Date().getFullYear();
  refresh();
})();
