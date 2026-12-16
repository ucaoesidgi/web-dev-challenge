(() => {
  const $ = (s) => document.querySelector(s),
    API = window.APP_CONFIG.API_BASE;
  async function call(a, b) {
    let r = await fetch(API + "?action=" + a, {
        method: b ? "POST" : "GET",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: b ? JSON.stringify(b) : undefined,
      }),
      d = await r.json();
    if (!r.ok || !d.success) throw Error(d.message || "Erreur");
    return d;
  }
  async function init() {
    try {
      let [m, w] = await Promise.all([call("me"), call("weeks")]);
      if (!m.user || m.user.role !== "admin")
        throw Error("Connectez-vous avec un compte administrateur.");
      document
        .querySelectorAll('select[name="group_id"]')
        .forEach(
          (s) =>
            (s.innerHTML =
              '<option value="">Choisir</option>' +
              Array.from(
                { length: 10 },
                (_, i) => `<option value="${i + 1}">Groupe ${i + 1}</option>`,
              ).join("")),
        );
      document
        .querySelectorAll('select[name="week_id"]')
        .forEach(
          (s) =>
            (s.innerHTML =
              '<option value="">Choisir</option>' +
              w.weeks
                .map(
                  (x) =>
                    `<option value="${x.id}">Semaine ${x.week_number}</option>`,
                )
                .join("")),
        );
    } catch (e) {
      $("#adminMessage").textContent = e.message;
    }
  }
  $("#projectForm").onsubmit = async (e) => {
    e.preventDefault();
    let b = Object.fromEntries(new FormData(e.target));
    b.group_id = +b.group_id;
    b.week_id = +b.week_id;
    try {
      let d = await call("admin_create_project", b);
      $("#adminMessage").textContent = d.message;
      e.target.reset();
    } catch (x) {
      $("#adminMessage").textContent = x.message;
    }
  };
  $("#weekForm").onsubmit = async (e) => {
    e.preventDefault();
    let f = new FormData(e.target);
    try {
      let d = await call("admin_set_week", {
        week_id: +f.get("week_id"),
        status: f.get("status"),
      });
      $("#adminMessage").textContent = d.message;
    } catch (x) {
      $("#adminMessage").textContent = x.message;
    }
  };
  init();
})();
