// Kini ang main JavaScript nga nagdumala sa app state, Supabase API, alerts, ug page rendering.
if (typeof document !== "undefined") {
  document.addEventListener("contextmenu", function (event) {
    if (event.target.closest("input, textarea, [contenteditable='true']")) return;
    event.preventDefault();
  });

  document.addEventListener("selectstart", function (event) {
    if (event.target.closest("input, textarea, [contenteditable='true']")) return;
    event.preventDefault();
  });

  document.addEventListener("copy", function (event) {
    if (event.target.closest("input, textarea, [contenteditable='true']")) return;
    event.preventDefault();
  });
}

const page = window.location.pathname.split("/").pop() || "dashboard.html";
const data = {
  users: [],
  deathNotices: [],
  announcements: [],
  schedules: [],
  notifications: []
};
let currentProfile = null;
let csrfToken = "";
let installPrompt = null;
let notificationChannel = null;

function injectSharedLayoutStyles() {
  if (document.getElementById("shared-layout-overrides")) return;

  const style = document.createElement("style");
  style.id = "shared-layout-overrides";
  style.textContent = `
    body {
      background-color: #000000 !important;
      color: #ffffff !important;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif !important;
    }
    .sidebar {
      width: 56px !important;
      min-width: 56px !important;
      max-width: 56px !important;
      height: 100vh !important;
      position: sticky !important;
      top: 0 !important;
      background-color: #0000ff !important;
      border-right: 0 !important;
      padding: 14px 0 !important;
      gap: 14px !important;
    }
    .brand-icon {
      width: 38px !important;
      height: 38px !important;
      min-width: 38px !important;
      margin: 0 0 4px !important;
      background: transparent !important;
      border: 0 !important;
    }
    .nav-link,
    .nav-link.active {
      width: 38px !important;
      min-width: 38px !important;
      max-width: 38px !important;
      height: 38px !important;
      margin: 0 !important;
      padding: 0 !important;
      border: 0 !important;
      border-radius: 10px !important;
      background-color: #000000 !important;
      color: #ffffff !important;
      box-shadow: none !important;
      flex-shrink: 0 !important;
    }
    .nav-link.active {
      width: 47px !important;
      max-width: 47px !important;
      margin-left: 9px !important;
      padding-right: 9px !important;
      border-radius: 10px 0 0 10px !important;
    }
    .nav-link svg {
      width: 18px !important;
      height: 18px !important;
      stroke: #ffffff !important;
      stroke-width: 2 !important;
    }
    .nav-link,
    .nav-link:hover,
    .nav-link:active,
    .nav-link:focus {
      transform: none !important;
      transition: none !important;
      box-shadow: none !important;
    }
    .main {
      width: auto !important;
      min-width: 0 !important;
      flex: 1 !important;
      padding: 16px 16px 32px !important;
      background-color: #000000 !important;
    }
    .header,
    .top-bar {
      min-height: 0 !important;
      margin-bottom: 6px !important;
      align-items: flex-end !important;
    }
    .header h1,
    .page-title {
      color: #ffffff !important;
      font-size: 22px !important;
      font-weight: 700 !important;
    }
    .header-actions,
    .top-row-pills {
      display: flex !important;
      flex-wrap: wrap !important;
      justify-content: flex-end !important;
      gap: 8px !important;
    }
    .role-pill,
    .logout-button,
    .push-toggle,
    .pill-btn,
    .btn-mark-read,
    .action-btn,
    .btn-report,
    .btn-primary,
    .btn-pink,
    .btn-download {
      min-height: 29px !important;
      padding: 6px 14px !important;
      border: 1px solid #3f3f46 !important;
      border-radius: 999px !important;
      background: #000000 !important;
      color: #ffffff !important;
    }
    .metric-box,
    .content-card,
    .notifications-card,
    .schedule-row,
    .member-item,
    .stat-card {
      border: 1px solid #3f3f46 !important;
      border-radius: 12px !important;
      background: #000000 !important;
      color: #ffffff !important;
    }
    .metric-label,
    .stat-label,
    .section-head h2,
    .section-title,
    .card-header h2,
    .members-section h2,
    .schedules-section h2 {
      color: #ffffff !important;
    }
    .metric-number,
    .stat-value,
    .entry-name,
    .schedule-title,
    .member-name {
      color: #ffffff !important;
    }
    .entry-sub,
    .entry-meta-right,
    .entry-body,
    .member-contact,
    .section-action,
    .calendar-link,
    .empty-state,
    .footer,
    .version-label {
      color: #d4d4d8 !important;
    }
    input,
    select,
    textarea {
      border: 1px solid #3f3f46 !important;
      background: #000000 !important;
      color: #ffffff !important;
    }
    @media (max-width: 500px) {
      .main {
        padding: 16px 12px 32px !important;
      }
    }
  `;
  document.head.append(style);
}

injectSharedLayoutStyles();

function renderStandardSidebar() {
  const sidebar = document.querySelector("aside.sidebar");
  if (!sidebar) return;

  const activePage = window.location.pathname.split("/").pop() || "dashboard.html";
  const activeLink = (fileName) => activePage === fileName ? " active" : "";
  sidebar.innerHTML = `
  <div class="brand-icon" aria-label="Dayong Logo">
    <svg width="24" height="30" viewBox="0 0 24 30" fill="none" stroke="#ffffff" stroke-width="2" stroke-linejoin="round">
      <polygon points="8,2 16,2 20,10 16,28 8,28 4,10"></polygon>
      <line x1="12" y1="7" x2="12" y2="17"></line>
      <line x1="9" y1="10.5" x2="15" y2="10.5"></line>
    </svg>
  </div>
  <a href="dashboard.html" class="nav-link${activeLink("dashboard.html")}" title="Dashboard" aria-label="Dashboard">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <rect x="3" y="3" width="7" height="7" rx="1"></rect>
      <rect x="14" y="3" width="7" height="7" rx="1"></rect>
      <rect x="14" y="14" width="7" height="7" rx="1"></rect>
      <rect x="3" y="14" width="7" height="7" rx="1"></rect>
    </svg>
  </a>
  <a href="announcements.html" class="nav-link${activeLink("announcements.html")}" title="Announcements" aria-label="Announcements">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
      <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
    </svg>
  </a>
  <a href="calendar.html" class="nav-link${activeLink("calendar.html")}" title="Calendar" aria-label="Calendar">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <rect x="3" y="4" width="18" height="18" rx="2"></rect>
      <line x1="16" y1="2" x2="16" y2="6"></line>
      <line x1="8" y1="2" x2="8" y2="6"></line>
      <line x1="3" y1="10" x2="21" y2="10"></line>
    </svg>
  </a>
  <a href="notifications.html" class="nav-link${activeLink("notifications.html")}" title="Notifications" aria-label="Notifications">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <rect x="2" y="4" width="20" height="16" rx="2"></rect>
      <polyline points="22,6 12,13 2,6"></polyline>
    </svg>
  </a>
  <a href="members.html" class="nav-link${activeLink("members.html")}" title="Members" aria-label="Members">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
      <circle cx="9" cy="7" r="4"></circle>
      <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
      <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
    </svg>
  </a>
  <a href="download.html" class="nav-link${activeLink("download.html")}" title="Download App" aria-label="Download">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
      <polyline points="7 10 12 15 17 10"></polyline>
      <line x1="12" y1="15" x2="12" y2="3"></line>
    </svg>
  </a>`;
}

if (page !== "dashboard.html") {
  renderStandardSidebar();
}

const alertTones = {
  default: "DMS Bell",
  church: "Church Bell",
  chime: "Soft Chime",
  alarm: "Alert Alarm",
  none: "Silent"
};

// Gipili ang naka-save nga tono; ang "alarm" maoy default kung walay napili.
function selectedAlertTone() {
  const tone = localStorage.getItem("dms-alert-tone") || "alarm";
  return alertTones[tone] ? tone : "alarm";
}

function playAlertTone(preference = selectedAlertTone()) {
  // "none" mopahilom, samtang ang ubang tono mogamit sa Web Audio API.
  if (preference === "none") return;
  const AudioContextClass = window.AudioContext || window.webkitAudioContext;
  if (!AudioContextClass) return;

  const context = new AudioContextClass();
  const now = context.currentTime;
  // Pattern array: frequency sa Hz, start delay, ug duration sa tone.
  const patterns = {
    default: [[880, 0, 0.18], [660, 0.22, 0.18]],
    church: [[523, 0, 0.42], [659, 0.18, 0.42], [784, 0.36, 0.55]],
    chime: [[988, 0, 0.12], [1318, 0.13, 0.12], [1568, 0.26, 0.2]],
    alarm: [[880, 0, 0.12], [880, 0.18, 0.12], [880, 0.36, 0.12], [660, 0.54, 0.2]]
  };

  for (const [frequency, offset, duration] of patterns[preference] || patterns.default) {
    const oscillator = context.createOscillator();
    const gain = context.createGain();
    oscillator.type = preference === "alarm" ? "square" : "sine";
    oscillator.frequency.value = frequency;
    gain.gain.setValueAtTime(0.0001, now + offset);
    gain.gain.exponentialRampToValueAtTime(0.18, now + offset + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, now + offset + duration);
    oscillator.connect(gain);
    gain.connect(context.destination);
    oscillator.start(now + offset);
    oscillator.stop(now + offset + duration + 0.02);
  }
  window.setTimeout(() => context.close(), 1200);
}

window.addEventListener("beforeinstallprompt", (event) => {
  event.preventDefault();
  installPrompt = event;
  const installButton = document.getElementById("install-app");
  if (installButton) installButton.disabled = false;
});

window.addEventListener("appinstalled", () => {
  installPrompt = null;
});

function showMessage(message, type = "error") {
  // Nagpakita og temporary alert message sa taas sa page.
  let box = document.getElementById("app-message");
  if (!box) {
    box = document.createElement("div");
    box.id = "app-message";
    const main = document.querySelector("main");
    const header = document.querySelector(".header");
    (main || header || document.body).prepend(box);
  }
  box.className = type === "error" ? "alert-error" : "alert-success";
  box.textContent = message;
  box.hidden = false;
}

function escapeHtml(value) {
  // Naglikay sa HTML injection pinaagi sa pag-encode sa special characters.
  return String(value ?? "").replace(/[&<>"']/g, (character) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
  })[character]);
}

// Gibutang ang petsa sa readable nga format nga pormal.
function formatDate(value) {
  if (!value) return "";
  const date = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString();
}

function isAdmin() {
  return currentProfile?.role === "Admin";
}

async function apiRequest(action, options = {}) {
  // Nagpadala sa API request ug nagbalibad sa dili tugot nga aksyon.
  if (window.supabaseClient) {
    // Nakuha ang login session aron ma-verify ang API access.
    const supabase = window.supabaseClient;
    const { data: sessionData } = await supabase.auth.getSession();
    const session = sessionData?.session;
    if (!session) {
      window.location.replace("login.html");
      throw new Error("Please log in again.");
    }
    const authHeaders = {
      apikey: window.SUPABASE_PUBLISHABLE_KEY,
      Authorization: `Bearer ${session.access_token}`,
      "Content-Type": "application/json",
      Accept: "application/json",
      Prefer: "return=representation"
    };
    const rest = async (path, method = "GET", body) => {
      // Helper nga nagpadala og direct REST request ngadto sa Supabase.
      const response = await fetch(`${window.SUPABASE_URL}/rest/v1/${path}`, {
        method,
        headers: authHeaders,
        body: body === undefined ? undefined : JSON.stringify(body)
      });
      if (!response.ok) {
        let detail = "";
        try {
          detail = (await response.json()).message || "";
        } catch {}
        throw new Error(detail || "The Supabase request failed.");
      }
      if (method === "GET" || response.status !== 204) {
        const text = await response.text();
        return text ? JSON.parse(text) : null;
      }
      return null;
    };

    const requireAdmin = () => {
        // Bawal ang content changes gawas sa active admin account.
        if (currentProfile?.role !== "Admin") {
          throw new Error("Only an Admin can create, edit, or delete DMS content.");
        }
    };
    const textField = (body, key, maxLength) => {
        // Nag-clean ug nag-validate sa required text fields.
        const value = String(body?.[key] ?? "").trim();
        if (!value) throw new Error(`${key.replaceAll("_", " ")} is required.`);
        if (value.length > maxLength) throw new Error(`${key.replaceAll("_", " ")} is too long.`);
        return value;
    };
    const addNotificationsForAllUsers = async (title, message, relatedType, relatedId) => {
      // Nagbuhat og notification record para sa tanang active members.
      const users = await rest("users?select=id&disabled=eq.false");
      const notifications = (users || []).map((user) => ({
        user_id: Number(user.id),
        title,
        message,
        related_type: relatedType,
        related_id: relatedId,
        is_read: false
      }));
      if (notifications.length) {
        await rest("notifications", "POST", notifications);
      }
    };

    if (action === "me") {
      // Nakuha ang account profile sa kasamtangang login session.
      const { data: authUser } = await supabase.auth.getUser();
      const email = authUser?.user?.email || session.user.email || "";
      const profiles = await rest(`users?select=id,full_name,email,phone,role,disabled&email=eq.${encodeURIComponent(email)}&limit=1`);
      const profileRow = profiles?.[0];
      const role = String(profileRow?.role || "").toLowerCase() === "admin"
        || email === "log@admin.com"
        ? "Admin"
        : "Member";
      const profile = {
        id: String(profileRow?.id || ""),
        name: profileRow?.full_name || authUser?.user?.user_metadata?.full_name || email || "Member",
        email,
        phone: authUser?.user?.user_metadata?.phone || "",
        role,
        disabled: Boolean(profileRow?.disabled)
      };
      return { user: profile, csrfToken: "" };
    }
    if (action === "dashboard") {
      // Nakuha ang users, death records, ug schedules alang sa dashboard.
      const [users, deathNotices, schedules] = await Promise.all([
        rest("users?select=id,full_name,email,phone,role,disabled"),
        rest("death_records?select=id,deceased_name,date_of_death,location,cause_or_notes&order=date_of_death.desc"),
        rest("schedules?select=id,title,event_type,event_date,event_time,location&order=event_date,event_time")
      ]);
      return {
        users: (users || []).map((item) => ({ id: String(item.id), name: item.full_name, email: item.email, phone: item.phone, role: String(item.role).toLowerCase() === "admin" ? "Admin" : "Member", disabled: item.disabled })),
        deathNotices: (deathNotices || []).map((item) => ({ id: String(item.id), name: item.deceased_name, date: item.date_of_death, location: item.location, note: item.cause_or_notes })),
        schedules: (schedules || []).map((item) => ({ id: String(item.id), title: item.title, type: item.event_type, date: item.event_date, time: item.event_time, location: item.location })),
        notifications: []
      };
    }
    if (action === "announcements") {
      // Nakuha ang announcements page data.
      const [deathNotices, announcements] = await Promise.all([
        rest("death_records?select=id,deceased_name,date_of_death,location,cause_or_notes&order=date_of_death.desc"),
        rest("announcements?select=id,title,message,created_at&order=created_at.desc")
      ]);
      return {
        deathNotices: (deathNotices || []).map((item) => ({ id: String(item.id), name: item.deceased_name, date: item.date_of_death, location: item.location, note: item.cause_or_notes })),
        announcements: (announcements || []).map((item) => ({ id: String(item.id), title: item.title, message: item.message, createdAt: item.created_at }))
      };
    }
    if (action === "calendar") {
      // Nakuha ang calendar schedules pinaagi sa petsa ug oras.
      const schedules = await rest("schedules?select=id,title,event_type,event_date,event_time,location&order=event_date,event_time");
      return { schedules: (schedules || []).map((item) => ({ id: String(item.id), title: item.title, type: item.event_type, date: item.event_date, time: item.event_time, location: item.location })) };
    }
    if (action === "members") {
      // Nakuha ang tanang registered account, apil ang inactive.
      const users = await rest("users?select=id,full_name,email,phone,role,disabled");
      return { users: (users || []).map((item) => ({ id: String(item.id), name: item.full_name, email: item.email, phone: item.phone, role: String(item.role).toLowerCase() === "admin" ? "Admin" : "Member", disabled: item.disabled })) };
    }
    if (action === "notifications") {
      // Nakuha ang personal notifications sa login member.
      if (!currentProfile?.id) return { notifications: [] };
      const notifications = await rest(`notifications?select=id,title,message,is_read,related_type,related_id,created_at&user_id=eq.${encodeURIComponent(currentProfile.id)}&order=created_at.desc`);
      return {
        notifications: (notifications || []).map((item) => ({
          id: String(item.id),
          title: item.title,
          message: item.message,
          read: Boolean(item.is_read),
          createdAt: item.created_at
        }))
      };
    }
    if (action === "push-config") return { enabled: false, publicKey: "" };
    if (action === "mark-notifications-read") {
      // Gihimong read ang tanang unread notifications sa user.
      if (currentProfile?.id) {
        await rest(`notifications?user_id=eq.${encodeURIComponent(currentProfile.id)}&is_read=eq.false`, "PATCH", { is_read: true });
      }
      return { message: "Notifications marked as read." };
    }
    if (action === "create-announcement") {
      // Admin ra ang mahimong mag-post sa bag-ong announcement.
      requireAdmin();
      const title = textField(options.body, "title", 255);
      const message = textField(options.body, "message", 10000);
      const created = await rest("announcements", "POST", {
        title,
        message,
        created_by: currentProfile.id ? Number(currentProfile.id) : null
      });
      await addNotificationsForAllUsers(`New announcement: ${title}`, message, "announcement", created?.[0]?.id);
      return { message: "Announcement posted." };
    }
    if (action === "create-death") {
      // Admin ra ang mahimong mag-post sa death notice.
      requireAdmin();
      const name = textField(options.body, "name", 150);
      const date = textField(options.body, "date", 10);
      const location = String(options.body?.location ?? "").trim().slice(0, 255) || "TBA";
      const note = String(options.body?.note ?? "").trim().slice(0, 10000);
      const created = await rest("death_records", "POST", {
        deceased_name: name,
        date_of_death: date,
        location,
        cause_or_notes: note,
        created_by: currentProfile.id ? Number(currentProfile.id) : null
      });
      await addNotificationsForAllUsers(`New death notice: ${name}`, location === "TBA" ? note : `Location: ${location}. ${note}`, "death_notice", created?.[0]?.id);
      return { message: "Death notice posted." };
    }
    if (action === "update-announcement") {
      // Admin ra ang makausab sa announcement.
      requireAdmin();
      const id = String(options.body?.id || "");
      const title = textField(options.body, "title", 255);
      const message = textField(options.body, "message", 10000);
      await rest(`announcements?id=eq.${encodeURIComponent(id)}`, "PATCH", { title, message, updated_at: new Date().toISOString() });
      return { message: "Announcement updated." };
    }
    if (action === "update-death") {
      // Admin ra ang makausab sa death notice.
      requireAdmin();
      const id = String(options.body?.id || "");
      await rest(`death_records?id=eq.${encodeURIComponent(id)}`, "PATCH", {
        deceased_name: textField(options.body, "name", 150),
        date_of_death: textField(options.body, "date", 10),
        location: String(options.body?.location ?? "").trim().slice(0, 255) || "TBA",
        cause_or_notes: String(options.body?.note ?? "").trim().slice(0, 10000),
        updated_at: new Date().toISOString()
      });
      return { message: "Death notice updated." };
    }
    if (action === "create-schedule") {
      // Admin ra ang makahimo og Wake o Burial schedule.
      requireAdmin();
      const title = textField(options.body, "title", 255);
      const type = textField(options.body, "type", 50);
      if (!["Wake", "Burial"].includes(type)) throw new Error("Schedule type must be Wake or Burial.");
      const created = await rest("schedules", "POST", {
        title,
        event_type: type,
        event_date: textField(options.body, "date", 10),
        event_time: String(options.body?.time ?? "").trim().slice(0, 10) || "18:00",
        location: String(options.body?.location ?? "").trim().slice(0, 255) || "TBA",
        notes: String(options.body?.notes ?? "").trim().slice(0, 10000),
        created_by: currentProfile.id ? Number(currentProfile.id) : null
      });
      await addNotificationsForAllUsers(
        `New ${type.toLowerCase()}: ${title}`,
        `${textField(options.body, "date", 10)} at ${String(options.body?.time ?? "").trim().slice(0, 10) || "18:00"} · ${String(options.body?.location ?? "").trim().slice(0, 255) || "TBA"}`,
        "schedule",
        created?.[0]?.id
      );
      return { message: "Schedule created." };
    }
    if (action === "update-schedule") {
      // Admin ra ang makausab sa schedule.
      requireAdmin();
      const id = String(options.body?.id || "");
      await rest(`schedules?id=eq.${encodeURIComponent(id)}`, "PATCH", {
        title: textField(options.body, "title", 255),
        event_type: textField(options.body, "type", 50),
        event_date: textField(options.body, "date", 10),
        event_time: String(options.body?.time ?? "").trim().slice(0, 10) || "18:00",
        location: String(options.body?.location ?? "").trim().slice(0, 255) || "TBA",
        notes: String(options.body?.notes ?? "").trim().slice(0, 10000),
        updated_at: new Date().toISOString()
      });
      return { message: "Schedule updated." };
    }
    if (action === "delete-announcement" || action === "delete-death" || action === "delete-schedule") {
      // Admin ra ang makapapas sa record.
      requireAdmin();
      const id = String(options.body?.id || "");
      if (!id) throw new Error("Invalid record ID.");
      const table = action === "delete-announcement" ? "announcements" : action === "delete-death" ? "death_records" : "schedules";
      await rest(`${table}?id=eq.${encodeURIComponent(id)}`, "DELETE");
      return { message: "Item deleted." };
    }
    if (action === "update-member") {
      // Admin ra ang makausab sa profile sa member.
      requireAdmin();
      const id = String(options.body?.id || "");
      await rest(`users?id=eq.${encodeURIComponent(id)}&role=eq.member`, "PATCH", {
        full_name: textField(options.body, "name", 150),
        email: textField(options.body, "email", 255),
        phone: String(options.body?.phone ?? "").trim().slice(0, 50)
      });
      return { message: "Member updated." };
    }
    if (action === "deactivate-member") {
      // Admin ra ang makadeactivate sa member account.
      requireAdmin();
      const id = String(options.body?.id || "");
      await rest(`users?id=eq.${encodeURIComponent(id)}&role=eq.member`, "PATCH", { disabled: true });
      return { message: "Member deactivated." };
    }
    throw new Error("This public page action is not available yet.");
  }
  throw new Error("Supabase is not configured. Refresh the page and try again.");
}

function vapidKeyBytes(encodedKey) {
  const padding = "=".repeat((4 - encodedKey.length % 4) % 4);
  const base64 = (encodedKey + padding).replace(/-/g, "+").replace(/_/g, "/");
  const raw = atob(base64);
  return Uint8Array.from(raw, (character) => character.charCodeAt(0));
}

async function configurePushButton() {
  // Nagkontrolar sa pag-enable o pag-disable sa phone alerts.
  const header = document.querySelector(".header");
  if (!header) return;

  let button = header.querySelector(".push-toggle");
  if (!button) button = document.createElement("button");
  button.type = "button";
  button.className = "push-toggle";
  button.textContent = localStorage.getItem("dms-alert-enabled") === "true"
    ? "Disable Phone Alerts"
    : "Enable Phone Alerts";
  if (!button.parentElement) {
    const actions = header.querySelector(".top-row-pills") || header.querySelector(".header-actions");
    if (header.classList.contains("top-bar")) {
      header.append(button);
    } else {
      (actions || header).append(button);
    }
  }
  button.disabled = !("Notification" in window) && !("serviceWorker" in navigator);

  button.addEventListener("click", async () => {
    // Kung enabled na, ma-disable kini human ma-toggle ang local setting.
    const currentlyEnabled = localStorage.getItem("dms-alert-enabled") === "true";
    if (currentlyEnabled) {
      localStorage.setItem("dms-alert-enabled", "false");
      button.textContent = "Enable Phone Alerts";
      showMessage("Phone alerts disabled.", "success");
      return;
    }

    if ("Notification" in window) {
      const permission = await Notification.requestPermission();
      if (permission !== "granted") {
        showMessage("Allow notifications in your browser or phone settings.");
        return;
      }
    }
    if ("serviceWorker" in navigator) {
      await navigator.serviceWorker.register("service-worker.js");
    }
    localStorage.setItem("dms-alert-enabled", "true");
    button.textContent = "Disable Phone Alerts";
    playAlertTone();
    showMessage("Phone alerts enabled.", "success");
  });
}

function setupRealtimeAlerts() {
  // Nagpaminaw sa bag-ong notification gikan sa Supabase realtime.
  if (!window.supabaseClient || !currentProfile?.id) return;
  // Tangtangon ang daan nga subscription aron dili madoble.
  if (notificationChannel) {
    window.supabaseClient.removeChannel(notificationChannel);
  }

  notificationChannel = window.supabaseClient
    .channel(`dms-notifications-${currentProfile.id}`)
    .on("postgres_changes", {
      event: "INSERT",
      schema: "public",
      table: "notifications",
      filter: `user_id=eq.${currentProfile.id}`
    }, (payload) => {
      // Walay notification alert kung wala pa gi-enable ang phone alerts.
      if (localStorage.getItem("dms-alert-enabled") !== "true") return;
      const notification = payload.new;
      if (!notification) return;
      playAlertTone();
      showMessage(`${notification.title}: ${notification.message}`, "success");

      if ("Notification" in window && Notification.permission === "granted") {
        new Notification(notification.title, {
          body: notification.message,
          icon: "icon-192.png",
          tag: `dms-notification-${notification.id}`
        });
      }
      if (typeof reloadPageData === "function") reloadPageData();
    })
    .subscribe();
}

function addLogoutButton() {
  // Nagpakita sa account role ug nagdugang sa logout control.
  const rolePill = document.querySelector(".role-pill");
  if (!rolePill || !currentProfile) return;
  rolePill.textContent = `${currentProfile.name || currentProfile.email} (${currentProfile.role})`;

  const logout = document.createElement("button");
  logout.type = "button";
  logout.textContent = "Log Out";
  logout.className = "logout-button";
  logout.addEventListener("click", async () => {
    if (window.supabaseClient) {
      await window.supabaseClient.auth.signOut();
    }
    window.location.href = "login.html";
  });
  let actions = rolePill.parentElement?.querySelector(":scope > .header-actions");
  if (!actions) {
    actions = document.createElement("div");
    actions.className = "header-actions";
    rolePill.replaceWith(actions);
    actions.append(rolePill);
  }
  actions.append(logout);
}

async function loadPageData() {
  // Nagkuha sa data nga gikinahanglan sa kasamtangang page.
  let result;
  if (page === "dashboard.html") {
    result = await apiRequest("dashboard");
  } else if (page === "announcements.html") {
    result = await apiRequest("announcements");
  } else if (page === "calendar.html") {
    result = await apiRequest("calendar");
  } else if (page === "members.html") {
    result = await apiRequest("members");
  } else if (page === "notifications.html") {
    result = await apiRequest("notifications");
  } else {
    return;
  }
  Object.assign(data, result);
}

function renderAnnouncementFeed() {
  // Nagbutang sa mga announcement ug death notices sa HTML.
  const main = document.querySelector("main");
  if (!main) return;
  let feed = document.getElementById("announcement-feed");
  if (!feed) {
    feed = document.createElement("section");
    feed.className = "section";
    feed.id = "announcement-feed";
    main.append(feed);
  }

  const notices = [...data.deathNotices].sort((a, b) => String(b.date).localeCompare(String(a.date)));
  const announcements = [...data.announcements].sort((a, b) => String(b.createdAt).localeCompare(String(a.createdAt)));
  let cards = "";

  for (const notice of notices) {
    cards += `<article class="content-card">
      <div class="content-card-heading"><strong>Death Notice: ${escapeHtml(notice.name)}</strong><span>${escapeHtml(notice.date)}</span></div>
      <p>Location: ${escapeHtml(notice.location || "TBA")}</p>
      <p>${escapeHtml(notice.note || "")}</p>`;
    if (isAdmin()) {
      cards += `<form class="content-edit-form" data-action="update-death" data-id="${escapeHtml(notice.id)}">
        <label>Name <input name="name" value="${escapeHtml(notice.name)}" required maxlength="150"></label>
        <label>Date <input type="date" name="date" value="${escapeHtml(notice.date)}" required></label>
        <label>Location <input name="location" value="${escapeHtml(notice.location || "")}" maxlength="255"></label>
        <label>Details <textarea name="note" maxlength="10000">${escapeHtml(notice.note || "")}</textarea></label>
        <button class="btn-primary" type="submit">Save Changes</button>
        <button class="btn-delete" type="button" data-delete="delete-death" data-id="${escapeHtml(notice.id)}">Delete Notice</button>
      </form>`;
    }
    cards += "</article>";
  }

  for (const announcement of announcements) {
    cards += `<article class="content-card">
      <div class="content-card-heading"><strong>${escapeHtml(announcement.title)}</strong><span>${escapeHtml(formatDate(announcement.createdAt))}</span></div>
      <p>${escapeHtml(announcement.message)}</p>`;
    if (isAdmin()) {
      cards += `<form class="content-edit-form" data-action="update-announcement" data-id="${escapeHtml(announcement.id)}">
        <label>Title <input name="title" value="${escapeHtml(announcement.title)}" required maxlength="255"></label>
        <label>Message <textarea name="message" required maxlength="10000">${escapeHtml(announcement.message)}</textarea></label>
        <button class="btn-primary" type="submit">Save Changes</button>
        <button class="btn-delete" type="button" data-delete="delete-announcement" data-id="${escapeHtml(announcement.id)}">Delete Announcement</button>
      </form>`;
    }
    cards += "</article>";
  }

  feed.innerHTML = `<h2>Posted Death Notices &amp; Announcements</h2>${cards || '<p class="empty-state">No notices or announcements yet.</p>'}`;
  document.querySelectorAll("#death-form, #announcement-form").forEach((form) => {
    const section = form.closest(".section");
    if (section) section.hidden = !isAdmin();
  });
}

function renderDashboard() {
  // Nagpresentar sa summary, members, ug mga latest nga notice.
  const activeUsers = data.users.filter((item) => !item.disabled);
  const counts = [
    activeUsers.length,
    data.deathNotices.length,
    data.schedules.length,
    data.notifications.filter((item) => !item.read).length
  ];
  document.querySelectorAll(".metric-number").forEach((element, index) => {
    if (counts[index] !== undefined) element.textContent = String(counts[index]);
  });

  const noticesSection = document.querySelector("main .recent-notices") || document.querySelectorAll("main .section")[0];
  const schedulesSection = document.querySelector("main .upcoming-schedules") || document.querySelectorAll("main .section")[1];
  if (noticesSection) {
    noticesSection.querySelectorAll(".entry, .schedule-row").forEach((entry) => entry.remove());
    for (const notice of data.deathNotices) {
      noticesSection.insertAdjacentHTML("beforeend", `<div class="schedule-row">
        <div><div class="schedule-item-title">${escapeHtml(notice.name)}</div><div class="schedule-item-meta">Location: ${escapeHtml(notice.location || "TBA")}</div><div class="entry-body">${escapeHtml(notice.note || "")}</div></div>
        <span class="schedule-tag">${escapeHtml(notice.date)}</span>
      </div>`);
    }
  }
  if (schedulesSection) {
    schedulesSection.querySelectorAll(".entry, .schedule-row").forEach((entry) => entry.remove());
    for (const schedule of data.schedules) {
      schedulesSection.insertAdjacentHTML("beforeend", `<div class="schedule-row">
        <div><div class="schedule-item-title">${escapeHtml(schedule.title)}</div><div class="schedule-item-meta">${escapeHtml(schedule.date)} at ${escapeHtml(schedule.time)} &middot; ${escapeHtml(schedule.location)}</div></div>
        <span class="schedule-tag">${escapeHtml(schedule.type)}</span>
      </div>`);
    }
  }
  const reportButton = document.querySelector(".btn-report");
  if (reportButton) {
    reportButton.onclick = () => { window.location.href = "announcements.html"; };
  }
}

function renderCalendar() {
  // Nagrender sa calendar ug schedule nga data sa piniling bulan.
  const params = new URLSearchParams(window.location.search);
  const now = new Date();
  const year = Number(params.get("year")) || now.getFullYear();
  const month = Math.min(12, Math.max(1, Number(params.get("month")) || now.getMonth() + 1));
  const previous = new Date(year, month - 2, 1);
  const next = new Date(year, month, 1);
  const nav = document.querySelector(".calendar-nav");
  const title = document.querySelector(".month-title");
  const grid = document.querySelector(".calendar-grid");
  const section = document.querySelector(".schedules-section");
  if (!nav || !title || !grid || !section) return;

  title.textContent = new Date(year, month - 1, 1).toLocaleDateString(undefined, { month: "long", year: "numeric" });
  const monthHref = (date) => `calendar.html?year=${date.getFullYear()}&month=${date.getMonth() + 1}`;
  nav.querySelectorAll(".btn-month")[0].href = monthHref(previous);
  nav.querySelectorAll(".btn-month")[1].href = monthHref(next);

  const firstDay = new Date(year, month - 1, 1).getDay();
  const daysInMonth = new Date(year, month, 0).getDate();
  let gridHtml = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"]
    .map((day) => `<div class="day-header">${day}</div>`).join("");
  gridHtml += '<div class="day-cell"></div>'.repeat(firstDay);
  for (let day = 1; day <= daysInMonth; day++) {
    const isoDate = `${year}-${String(month).padStart(2, "0")}-${String(day).padStart(2, "0")}`;
    const events = data.schedules.filter((schedule) => schedule.date === isoDate)
      .map((schedule) => `<div class="event-pill ${schedule.type === "Burial" ? "event-burial" : "event-wake"}">${escapeHtml(schedule.title)}</div>`)
      .join("");
    gridHtml += `<div class="day-cell"><span class="day-number">${day}</span>${events}</div>`;
  }
  const trailingCells = (7 - ((firstDay + daysInMonth) % 7)) % 7;
  gridHtml += '<div class="day-cell"></div>'.repeat(trailingCells);
  grid.innerHTML = gridHtml;

  const formHtml = isAdmin() ? `<form id="schedule-form" class="content-edit-form">
    <label>Event title <input name="title" required maxlength="255"></label>
    <label>Type <select name="type"><option>Wake</option><option>Burial</option></select></label>
    <label>Date <input type="date" name="date" required></label>
    <label>Time <input type="time" name="time" value="18:00"></label>
    <label>Location <input name="location" placeholder="Location" maxlength="255"></label>
    <button class="btn-primary" type="submit">Add Schedule</button>
  </form>` : "";
  const monthSchedules = data.schedules.filter((schedule) => String(schedule.date || "").startsWith(`${year}-${String(month).padStart(2, "0")}-`));
  const rows = monthSchedules.map((schedule) => `<article class="content-card">
    <strong>${escapeHtml(schedule.title)}</strong>
    <p>${escapeHtml(schedule.type)} · ${escapeHtml(schedule.date)} at ${escapeHtml(schedule.time)} · ${escapeHtml(schedule.location)}</p>
    ${isAdmin() ? `<form class="content-edit-form" data-action="update-schedule" data-id="${escapeHtml(schedule.id)}">
      <label>Title <input name="title" value="${escapeHtml(schedule.title)}" required maxlength="255"></label>
      <label>Type <select name="type"><option ${schedule.type === "Wake" ? "selected" : ""}>Wake</option><option ${schedule.type === "Burial" ? "selected" : ""}>Burial</option></select></label>
      <label>Date <input type="date" name="date" value="${escapeHtml(schedule.date)}" required></label>
      <label>Time <input type="time" name="time" value="${escapeHtml(schedule.time)}"></label>
      <label>Location <input name="location" value="${escapeHtml(schedule.location)}" maxlength="255"></label>
      <button class="btn-primary" type="submit">Save</button>
      <button class="btn-delete" type="button" data-delete="delete-schedule" data-id="${escapeHtml(schedule.id)}">Delete</button>
    </form>` : ""}
  </article>`).join("");
  section.innerHTML = `<h2>Schedules in ${escapeHtml(title.textContent)}</h2>${formHtml}${rows || '<p class="empty-state">No schedules for this month.</p>'}`;
}

function renderMembers() {
  // Naglista sa tanang rehistradong members ug ang ilang status.
  const list = document.querySelector(".member-list");
  const heading = document.querySelector(".members-section h2");
  if (!list || !heading) return;
  const members = [...data.users]
    .sort((a, b) => String(a.name || "").localeCompare(String(b.name || "")));
  heading.textContent = `Registered Members (${members.length})`;
  list.innerHTML = members.map((member) => `<div class="member-item content-card">
    <div class="member-info">
      <div class="member-top"><span class="member-name">${escapeHtml(member.name || "")}</span><span class="member-badge">${member.disabled ? "Inactive" : escapeHtml(member.role || "Member")}</span></div>
      ${isAdmin() ? `<div class="member-contact">${escapeHtml(member.email || "")}${member.email && member.phone ? " · " : ""}${escapeHtml(member.phone || "")}</div>
        <div class="member-actions">
          ${member.phone ? `<a href="tel:${escapeHtml(member.phone)}" class="action-btn">Call</a><a href="sms:${escapeHtml(member.phone)}" class="action-btn">SMS</a>` : ""}
          ${member.email ? `<a href="mailto:${escapeHtml(member.email)}" class="action-btn">Email</a>` : ""}
        </div>` : ""}
      ${isAdmin() && member.role === "Member" ? `<form class="content-edit-form" data-action="update-member" data-id="${escapeHtml(member.id)}">
        <label>Name <input name="name" value="${escapeHtml(member.name || "")}" required maxlength="150"></label>
        <label>Email <input type="email" name="email" value="${escapeHtml(member.email || "")}" required maxlength="255"></label>
        <label>Phone <input name="phone" value="${escapeHtml(member.phone || "")}" maxlength="50"></label>
        <button class="btn-primary" type="submit">Save</button>
        <button class="btn-delete" type="button" data-delete="deactivate-member" data-id="${escapeHtml(member.id)}">Delete Member</button>
      </form>` : ""}
    </div>
  </div>`).join("") || '<p class="empty-state">No registered members yet.</p>';
}

function renderNotifications() {
  // Nagpakita sa personal nga alerts ug notification controls.
  const card = document.querySelector(".notifications-card");
  if (!card) return;
  const notifications = [...data.notifications].sort((a, b) => String(b.createdAt).localeCompare(String(a.createdAt)));
  const controls = `${isAdmin() ? '<button id="mark-all-read" type="button" class="btn-mark-read">Mark All Read</button>' : ""}
    <label for="alert-tone">Alert ringtone</label>
    <select id="alert-tone">
      ${Object.entries(alertTones).map(([value, label]) => `<option value="${value}"${selectedAlertTone() === value ? " selected" : ""}>${label}</option>`).join("")}
    </select>
    <button id="preview-alert-tone" type="button" class="btn-mark-read">Preview</button>`;
  const items = notifications.map((notification) => `<article class="content-card">
    <div class="content-card-heading"><strong>${escapeHtml(notification.title)}${notification.read ? "" : " · New"}</strong><span>${escapeHtml(formatDate(notification.createdAt))}</span></div>
    <p>${escapeHtml(notification.message)}</p>
  </article>`).join("");
  card.innerHTML = `<div class="card-header"><h2>Your Alerts &amp; Death Notices</h2>${controls}</div>${items || '<p class="empty-state">You have no notifications yet.</p>'}`;
  document.getElementById("alert-tone")?.addEventListener("change", (event) => {
    localStorage.setItem("dms-alert-tone", event.currentTarget.value);
    playAlertTone(event.currentTarget.value);
  });
  document.getElementById("preview-alert-tone")?.addEventListener("click", () => playAlertTone());
  document.getElementById("mark-all-read")?.addEventListener("click", async () => {
    try {
      await apiRequest("mark-notifications-read", { method: "POST" });
      showMessage("Notifications marked as read.", "success");
      await reloadPageData();
    } catch (error) {
      showMessage(error.message || "Unable to mark notifications as read.");
    }
  });
}

function renderCurrentPage() {
  if (page === "dashboard.html") renderDashboard();
  if (page === "announcements.html") renderAnnouncementFeed();
  if (page === "calendar.html") renderCalendar();
  if (page === "members.html") renderMembers();
  if (page === "notifications.html") renderNotifications();
}

async function reloadPageData() {
  // Nag-reload sa database data ug nag-render pag-usab sa page.
  await loadPageData();
  renderCurrentPage();
}

function formValues(form) {
  // Nag-convert sa form inputs ngadto sa plain JavaScript object.
  return Object.fromEntries(new FormData(form).entries());
}

function attachContentActions() {
  // Nagbutang og submit/click handlers sa death ug announcement forms.
  document.getElementById("death-form")?.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!isAdmin()) {
      showMessage("Only an Admin can post death notices.");
      return;
    }
    try {
      const form = event.currentTarget;
      await apiRequest("create-death", { method: "POST", body: formValues(form) });
      form.reset();
      showMessage("Death notice posted and members notified.", "success");
      await reloadPageData();
    } catch (error) {
      showMessage(error.message || "Could not post the death notice.");
    }
  });

  document.getElementById("announcement-form")?.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!isAdmin()) {
      showMessage("Only an Admin can post announcements.");
      return;
    }
    try {
      const form = event.currentTarget;
      await apiRequest("create-announcement", { method: "POST", body: formValues(form) });
      form.reset();
      showMessage("Announcement posted and members notified.", "success");
      await reloadPageData();
    } catch (error) {
      showMessage(error.message || "Could not post the announcement.");
    }
  });

  document.addEventListener("submit", async (event) => {
    // Nag-handle sa create ug update forms nga dinamiko gihimo.
    const form = event.target.closest("form.content-edit-form");
    if (!form) return;
    event.preventDefault();
    if (!isAdmin()) {
      showMessage("Only an Admin can change DMS content.");
      return;
    }
    try {
      const action = form.id === "schedule-form" ? "create-schedule" : form.dataset.action;
      await apiRequest(action, { method: "POST", body: formValues(form) });
      if (form.id === "schedule-form") form.reset();
      showMessage("Changes saved.", "success");
      await reloadPageData();
    } catch (error) {
      showMessage(error.message || "Could not save your changes.");
    }
  });

  document.addEventListener("click", async (event) => {
    // Nag-handle sa delete button ug admin confirmation.
    const button = event.target.closest("button[data-delete]");
    if (!button) return;
    if (!isAdmin()) {
      showMessage("Only an Admin can delete DMS content.");
      return;
    }
    if (!window.confirm("Delete this item? This cannot be undone.")) return;
    try {
      await apiRequest(button.dataset.delete, {
        method: "POST",
        body: { id: button.dataset.id }
      });
      showMessage("Item deleted.", "success");
      await reloadPageData();
    } catch (error) {
      showMessage(error.message || "Could not delete the item.");
    }
  });
}

async function startApp() {
  // Nagsugod sa session check, page data loading, ug event setup.
  // Nagrehistro sa service worker para sa offline caching.
  if ("serviceWorker" in navigator) {
    navigator.serviceWorker.register("service-worker.js").catch(() => {});
  }
  const installButton = document.getElementById("install-app");
  if (installButton) {
    installButton.disabled = !installPrompt;
    installButton.addEventListener("click", async () => {
      if (!installPrompt) {
        showMessage("Use the browser menu and choose Install App or Add to Home Screen.", "success");
        return;
      }
      installPrompt.prompt();
      await installPrompt.userChoice;
      installPrompt = null;
    });
  }
  const session = await apiRequest("me");
  currentProfile = session.user;
  csrfToken = session.csrfToken;
  addLogoutButton();
  await configurePushButton();
  setupRealtimeAlerts();
  attachContentActions();
  await reloadPageData();
  window.setInterval(async () => {
    if (document.visibilityState !== "visible" || document.activeElement?.closest("form")) return;
    try {
      await reloadPageData();
    } catch (error) {
      showMessage(error.message || "Could not refresh DMS updates.");
    }
  }, 60000);
}

startApp().catch((error) => {
  showMessage(error.message || "Could not load the DMS.");
});
