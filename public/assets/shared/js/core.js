/* ==========================================================================
   UGS Core — camada única de dados (Laravel API), sessão e utilitários.
   ========================================================================== */
(function (w, d) {
  "use strict";

  var KEYS = {
    users: "users",
    session: "session",
    products: "products",
    profile: "profile",
    orders: "orders",
    utentes: "utentes",
    atendimentos: "atendimentos"
  };

  var PATHS = {
    login: "/login",
    admin: "/admin",
    psychology: "/psicologia",
    web: "/dashboard",
    produtos: "/servicos",
    categorias: "/especialidades",
    dispensacoes: "/atendimentos",
    relatorios: "/relatorios",
    perfil: "/perfil"
  };

  var DEFAULT_CATEGORIES = [
    "Clínica Geral",
    "Enfermagem & Triagem",
    "Análises Clínicas",
    "Estomatologia",
    "Psicologia Clínica",
    "Pequenos Procedimentos"
  ];

  var boot = w.__UGS_BOOTSTRAP__ || {};
  var state = {
    user: boot.user || null,
    profile: boot.profile || null,
    products: Array.isArray(boot.products) ? boot.products : [],
    categories: Array.isArray(boot.categories) && boot.categories.length ? boot.categories : DEFAULT_CATEGORIES.slice(),
    orders: Array.isArray(boot.orders) ? boot.orders : [],
    patients: Array.isArray(boot.patients) ? boot.patients : [],
    communications: Array.isArray(boot.communications) ? boot.communications : [],
    statistics: boot.statistics || {},
    users: Array.isArray(boot.users) ? boot.users : [],
    auditLogs: Array.isArray(boot.auditLogs) ? boot.auditLogs : [],
    adminStats: boot.adminStats || { patientsCount: 0, hospitalReferrals: 0, emergencyCount: 0, classroomReturns: 0 }
  };

  function csrfToken() {
    var m = d.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute("content") : "";
  }

  function api(url, opts) {
    opts = opts || {};
    var headers = Object.assign({
      "Accept": "application/json",
      "X-Requested-With": "XMLHttpRequest",
      "X-CSRF-TOKEN": csrfToken()
    }, opts.headers || {});
    if (opts.body && typeof opts.body === "object" && !(opts.body instanceof FormData)) {
      headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(opts.body);
    }
    return fetch(url, Object.assign({ credentials: "same-origin" }, opts, { headers: headers }))
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (res.status === 401) {
            w.location.replace(PATHS.login);
            return Promise.reject(new Error("Sessão expirada."));
          }
          if (!res.ok) {
            var msg = data.message || data.error || "Erro na comunicação com o servidor.";
            if (data.errors) {
              var firstKey = Object.keys(data.errors)[0];
              if (firstKey && data.errors[firstKey][0]) msg = data.errors[firstKey][0];
            }
            return Promise.reject(new Error(msg));
          }
          return data;
        });
      });
  }

  /* ---------- utilitários básicos ---------- */
  function pad(n) { return n < 10 ? "0" + n : "" + n; }
  function toISO(dt) { return dt.getFullYear() + "-" + pad(dt.getMonth() + 1) + "-" + pad(dt.getDate()); }
  function startOfToday() { var dt = new Date(); dt.setHours(0, 0, 0, 0); return dt; }
  function daysUntil(iso) {
    if (!iso) return Infinity;
    var t = new Date(iso + "T00:00:00");
    return Math.ceil((t - startOfToday()) / 86400000);
  }
  function addDays(n) { var dt = startOfToday(); dt.setDate(dt.getDate() + n); return toISO(dt); }

  function esc(v) {
    return String(v == null ? "" : v).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  function initials(name) {
    return String(name || "UG").replace(/^(Dr|Dra|Enf)\.?\s*(\(a\)\.?|ª\.?)?\s*/i, "").replace(/\(.*?\)/g, "")
      .trim().split(/\s+/).filter(Boolean).slice(0, 2).map(function (s) { return s[0].toUpperCase(); }).join("") || "UG";
  }

  function money(v) { return new Intl.NumberFormat("pt-AO").format(Number(v) || 0) + " Kz"; }

  function debounce(fn, ms) {
    var t;
    return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); };
  }

  /* ---------- eventos internos ---------- */
  var listeners = [];
  function emit(key) { listeners.forEach(function (cb) { try { cb(key); } catch (e) { console.error(e); } }); }
  function onChange(cb) { listeners.push(cb); }

  /* ---------- sessão ---------- */
  var session = {
    get: function () { return state.user; },
    homeFor: function (role) {
      if (role === "ADMIN") return PATHS.admin;
      if (role === "PSICOLOGIA") return PATHS.psychology;
      return PATHS.web;
    }
  };

  function guard(roles) {
    var s = session.get();
    if (!s) { w.location.replace(PATHS.login); return null; }
    if (roles && roles.indexOf(s.role) === -1) { w.location.replace(session.homeFor(s.role)); return null; }
    return s;
  }

  function logout() {
    if (w.UGS && UGS.loader) UGS.loader.show("A terminar sessão clínica…");
    api("/auth/logout", { method: "POST" })
      .finally(function () { w.location.replace(PATHS.login); });
  }

  /* ---------- serviços clínicos & insumos ---------- */
  var products = {
    all: function () { return state.products.slice(); },
    setLocal: function (list) { state.products = list; emit(KEYS.products); },
    isLow: function (p) { return Number(p.qty) <= 5; },
    categories: function () {
      var extra = state.products.map(function (p) { return p.category; }).filter(function (c) { return state.categories.indexOf(c) === -1; });
      return state.categories.concat(Array.from(new Set(extra)));
    },
    create: function (payload) {
      return api("/api/v1/services", { method: "POST", body: payload }).then(function (res) {
        state.products.unshift(res.service);
        emit(KEYS.products);
        return res.service;
      });
    },
    update: function (code, payload) {
      return api("/api/v1/services/" + encodeURIComponent(code), { method: "PUT", body: payload }).then(function (res) {
        var idx = state.products.findIndex(function (p) { return p.id === code; });
        if (idx !== -1) state.products[idx] = res.service;
        emit(KEYS.products);
        return res.service;
      });
    },
    adjustQty: function (code, delta) {
      return api("/api/v1/services/" + encodeURIComponent(code) + "/quantity", { method: "PATCH", body: { delta: delta } }).then(function (res) {
        var idx = state.products.findIndex(function (p) { return p.id === code; });
        if (idx !== -1) state.products[idx] = res.service;
        emit(KEYS.products);
        return res.service;
      });
    },
    remove: function (code) {
      return api("/api/v1/services/" + encodeURIComponent(code), { method: "DELETE" }).then(function () {
        state.products = state.products.filter(function (p) { return p.id !== code; });
        emit(KEYS.products);
      });
    },
    discard: function (code, reason) {
      return api("/api/v1/services/" + encodeURIComponent(code) + "/discard", { method: "POST", body: { reason: reason || "" } }).then(function (res) {
        var idx = state.products.findIndex(function (p) { return p.id === code; });
        if (idx !== -1) state.products[idx] = res.service;
        emit(KEYS.products);
        return res.service;
      });
    }
  };

  /* ---------- utentes / pacientes (RF01, RF02, RF04) ---------- */
  var patients = {
    all: function () {
      return state.patients.slice();
    },

    create: function (payload) {
      return api("/api/v1/patients", {
        method: "POST",
        body: payload
      }).then(function (res) {
        state.patients.unshift(res.patient);
        emit(KEYS.utentes);
        return res.patient;
      });
    },

    update: function (code, payload) {
      return api("/api/v1/patients/" + encodeURIComponent(code), {
        method: "PUT",
        body: payload
      }).then(function (res) {
        var index = state.patients.findIndex(function (p) {
          return p.id === code;
        });

        if (index !== -1) {
          state.patients[index] = res.patient;
        }

        emit(KEYS.utentes);
        return res.patient;
      });
    },

    history: function (code) {
      return api("/api/v1/patients/" + encodeURIComponent(code) + "/history")
        .then(function (res) {
          return {
            patient: res.patient,
            attendances: res.attendances
          };
        });
    }
  };

  /* ---------- atendimentos & requisições ---------- */
  var orders = {
    all: function () { return state.orders.slice(); },
    setLocal: function (list) { state.orders = list; emit(KEYS.orders); }
  };

  function dispense(input) {
    return api("/api/v1/attendances", { method: "POST", body: input }).then(function (res) {
      if (res.order) state.orders.unshift(res.order);
      if (res.product) {
        var idx = state.products.findIndex(function (p) { return p.id === res.product.id; });
        if (idx !== -1) state.products[idx] = res.product;
      }
      emit(KEYS.products);
      emit(KEYS.orders);
      return { ok: true, order: res.order, product: res.product };
    }).catch(function (err) {
      return { ok: false, error: err.message };
    });
  }

  /* ---------- utilizadores (ADMIN) ---------- */
  var users = {
    all: function () { return state.users.slice(); },
    create: function (payload) {
      return api("/api/v1/admin/users", { method: "POST", body: payload }).then(function (res) {
        state.users.push(res.user);
        emit(KEYS.users);
        return res.user;
      });
    },
    update: function (code, payload) {
      return api("/api/v1/admin/users/" + encodeURIComponent(code), { method: "PUT", body: payload }).then(function (res) {
        var idx = state.users.findIndex(function (u) { return u.id === code; });
        if (idx !== -1) state.users[idx] = res.user;
        if (state.user && state.user.id === code) {
          state.user = Object.assign({}, state.user, res.user);
          if (state.profile) state.profile.avatar = res.user.avatar || "";
          emit(KEYS.profile);
        }
        emit(KEYS.users);
        return res.user;
      });
    },
    remove: function (code) {
      return api("/api/v1/admin/users/" + encodeURIComponent(code), { method: "DELETE" }).then(function () {
        state.users = state.users.filter(function (u) { return u.id !== code; });
        emit(KEYS.users);
      });
    }
  };

  /* ---------- perfil ---------- */
  var profile = {
    get: function () {
      var s = state.user || {};
      return Object.assign({
        name: s.name || "Profissional UGS",
        email: s.email || "",
        phone: "",
        role: s.role === "ADMIN" ? "Direção Clínica" : "Corpo Clínico / Enfermagem",
        license: "",
        dept: "Clínica Universitária • Universidade Gregório Semedo",
        avatar: s.avatar || ""
      }, state.profile || {});
    },
    save: function (p) {
      return api("/api/v1/profile", { method: "PUT", body: p }).then(function (res) {
        state.profile = res.profile;
        if (state.user) {
          state.user.name = res.profile.name;
          state.user.email = res.profile.email;
          state.user.avatar = res.profile.avatar || "";
        }
        emit(KEYS.profile);
        return res.profile;
      });
    }
  };

  /* ---------- imagens ---------- */
  function compressImage(file, maxSize, cb) {
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function (ev) {
      var img = new Image();
      img.onload = function () {
        var wd = img.width, ht = img.height;
        if (wd > ht && wd > maxSize) { ht = Math.round(ht * maxSize / wd); wd = maxSize; }
        else if (ht >= wd && ht > maxSize) { wd = Math.round(wd * maxSize / ht); ht = maxSize; }
        var c = d.createElement("canvas");
        c.width = wd; c.height = ht;
        c.getContext("2d").drawImage(img, 0, 0, wd, ht);
        cb(c.toDataURL("image/jpeg", 0.82));
      };
      img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
  }

  w.UGS = Object.assign(w.UGS || {}, {
    KEYS: KEYS, PATHS: PATHS,
    DEFAULT_CATEGORIES: DEFAULT_CATEGORIES,
    state: state, api: api, onChange: onChange,
    session: session, guard: guard, logout: logout,
    users: users, products: products, patients: patients, orders: orders, dispense: dispense, profile: profile,
    toISO: toISO, daysUntil: daysUntil, addDays: addDays,
    esc: esc, initials: initials, money: money, debounce: debounce, compressImage: compressImage
  });
})(window, document);
