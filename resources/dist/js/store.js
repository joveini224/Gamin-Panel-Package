/* ==========================================================================
   Gamino Panel - Mock Data Store & Permission Catalog (Persisted in localStorage)
   Provides realistic CRUD persistence out-of-the-box for Users & Roles
   ========================================================================== */

(function (window) {
  "use strict";

  const STORAGE_KEYS = {
    USERS: "gamino_admin_users_v1",
    ROLES: "gamino_admin_roles_v1"
  };

  const PERMISSIONS_CATALOG = [
    {
      module: "dashboard",
      titleFa: "داشبورد و گزارش‌های تحلیلی",
      titleEn: "Dashboard & Analytics",
      icon: "bi-speedometer2",
      actions: [
        { key: "dashboard.view", labelFa: "مشاهده آمار", labelEn: "View Stats" },
        { key: "dashboard.export", labelFa: "خروجی گزارش", labelEn: "Export Reports" }
      ]
    },
    {
      module: "users",
      titleFa: "مدیریت کاربران",
      titleEn: "User Management",
      icon: "bi-people",
      actions: [
        { key: "users.view", labelFa: "مشاهده لیست", labelEn: "View" },
        { key: "users.create", labelFa: "ایجاد کاربر", labelEn: "Create" },
        { key: "users.edit", labelFa: "ویرایش کاربر", labelEn: "Edit" },
        { key: "users.delete", labelFa: "حذف کاربر", labelEn: "Delete" },
        { key: "users.export", labelFa: "خروجی اکسل", labelEn: "Export" }
      ]
    },
    {
      module: "roles",
      titleFa: "مدیریت نقش‌ها و دسترسی‌ها",
      titleEn: "Roles & Permissions",
      icon: "bi-shield-lock",
      actions: [
        { key: "roles.view", labelFa: "مشاهده نقش‌ها", labelEn: "View" },
        { key: "roles.create", labelFa: "ایجاد نقش", labelEn: "Create" },
        { key: "roles.edit", labelFa: "ویرایش مجوزها", labelEn: "Edit" },
        { key: "roles.delete", labelFa: "حذف نقش", labelEn: "Delete" }
      ]
    },
    {
      module: "content",
      titleFa: "مدیریت محتوا و رسانه‌ها",
      titleEn: "Content & Media",
      icon: "bi-file-earmark-richtext",
      actions: [
        { key: "content.view", labelFa: "مشاهده", labelEn: "View" },
        { key: "content.create", labelFa: "انتشار محتوا", labelEn: "Create" },
        { key: "content.edit", labelFa: "ویرایش", labelEn: "Edit" },
        { key: "content.delete", labelFa: "حذف", labelEn: "Delete" }
      ]
    },
    {
      module: "finance",
      titleFa: "امور مالی و فاکتورها",
      titleEn: "Finance & Billing",
      icon: "bi-credit-card-2-front",
      actions: [
        { key: "finance.view", labelFa: "مشاهده تراکنش", labelEn: "View" },
        { key: "finance.create", labelFa: "صدور فاکتور", labelEn: "Create" },
        { key: "finance.edit", labelFa: "تایید/عودت", labelEn: "Approve/Refund" },
        { key: "finance.export", labelFa: "گزارش مالی", labelEn: "Export" }
      ]
    },
    {
      module: "settings",
      titleFa: "تنظیمات سیستم و لاگ امنیتی",
      titleEn: "System Settings & Logs",
      icon: "bi-sliders",
      actions: [
        { key: "settings.view", labelFa: "مشاهده تنظیمات", labelEn: "View" },
        { key: "settings.edit", labelFa: "تغییر تنظیمات", labelEn: "Update" },
        { key: "settings.logs", labelFa: "مشاهده لاگ‌ها", labelEn: "Audit Logs" }
      ]
    }
  ];

  const ALL_PERMISSION_KEYS = PERMISSIONS_CATALOG.flatMap((m) =>
    m.actions.map((a) => a.key)
  );

  const DEFAULT_ROLES = [
    {
      id: 1,
      nameFa: "مدیر ارشد سیستم",
      nameEn: "Super Administrator",
      slug: "super_admin",
      tone: "primary",
      isSystem: true,
      status: "active",
      priority: 100,
      descFa: "دسترسی کامل و نامحدود به تمام ماژول‌ها، تنظیمات هسته و مدیریت سطوح دسترسی.",
      descEn: "Full unrestricted access to all modules, core settings, and security controls.",
      createdAtFa: "۱۴۰۴/۰۱/۱۵",
      createdAtEn: "2025-04-04",
      permissions: [...ALL_PERMISSION_KEYS]
    },
    {
      id: 2,
      nameFa: "مدیر کاربران",
      nameEn: "User Manager",
      slug: "user_manager",
      tone: "info",
      isSystem: true,
      status: "active",
      priority: 80,
      descFa: "مسئول بررسی هویت، ایجاد، ویرایش وضعیت و مدیریت حساب‌های کاربری سازمان.",
      descEn: "Manages user onboarding, verification, profile updates, and account status.",
      createdAtFa: "۱۴۰۴/۰۲/۱۰",
      createdAtEn: "2025-04-30",
      permissions: [
        "dashboard.view",
        "users.view",
        "users.create",
        "users.edit",
        "users.export",
        "roles.view"
      ]
    },
    {
      id: 3,
      nameFa: "سردبیر محتوا",
      nameEn: "Content Editor",
      slug: "content_editor",
      tone: "purple",
      isSystem: false,
      status: "active",
      priority: 60,
      descFa: "مدیریت مقالات، صفحات، فایل‌های چندرسانه‌ای و بازبینی محتوای منتشر شده.",
      descEn: "Creates, reviews, and publishes articles, landing pages, and media assets.",
      createdAtFa: "۱۴۰۴/۰۳/۲۲",
      createdAtEn: "2025-06-12",
      permissions: [
        "dashboard.view",
        "content.view",
        "content.create",
        "content.edit",
        "content.delete"
      ]
    },
    {
      id: 4,
      nameFa: "کارشناس مالی",
      nameEn: "Finance Specialist",
      slug: "finance_specialist",
      tone: "success",
      isSystem: false,
      status: "active",
      priority: 70,
      descFa: "بررسی صورتحساب‌ها، تراکنش‌های درگاه پرداخت، عودت وجه و خروجی گزارش‌های مالی.",
      descEn: "Handles invoices, payment gateway settlements, refunds, and financial exports.",
      createdAtFa: "۱۴۰۴/۰۴/۰۵",
      createdAtEn: "2025-06-26",
      permissions: [
        "dashboard.view",
        "dashboard.export",
        "users.view",
        "finance.view",
        "finance.create",
        "finance.edit",
        "finance.export"
      ]
    },
    {
      id: 5,
      nameFa: "پشتیبان فنی",
      nameEn: "Support Agent",
      slug: "support_agent",
      tone: "warning",
      isSystem: false,
      status: "active",
      priority: 40,
      descFa: "مشاهده پروفایل کاربران جهت پاسخگویی به تیکت‌ها و پیگیری مشکلات فنی.",
      descEn: "Views user accounts and logs to assist customers and resolve support tickets.",
      createdAtFa: "۱۴۰۴/۰۵/۱۸",
      createdAtEn: "2025-08-09",
      permissions: [
        "dashboard.view",
        "users.view",
        "content.view",
        "settings.logs"
      ]
    },
    {
      id: 6,
      nameFa: "کاربر عادی",
      nameEn: "Standard Member",
      slug: "member",
      tone: "neutral",
      isSystem: true,
      status: "inactive",
      priority: 10,
      descFa: "سطح دسترسی پایه برای اعضای عمومی سامانه بدون دسترسی مدیریتی حساس.",
      descEn: "Baseline member role without administrative privileges.",
      createdAtFa: "۱۴۰۴/۰۱/۱۵",
      createdAtEn: "2025-04-04",
      permissions: ["dashboard.view"]
    }
  ];

  const DEFAULT_USERS = [
    {
      id: 101,
      firstNameFa: "امیرحسین",
      lastNameFa: "رادمنش",
      firstNameEn: "Amirhossein",
      lastNameEn: "Radmanesh",
      username: "a.radmanesh",
      email: "info@gaminoit.ir",
      phone: "09123456789",
      nationalId: "0018492031",
      roleSlug: "super_admin",
      roleSlugs: ["super_admin", "user_manager"],
      departmentFa: "فناوری اطلاعات",
      departmentEn: "Engineering & IT",
      status: "active",
      twoFactor: true,
      avatarTone: "primary",
      joinedAtFa: "۱۴۰۴/۰۱/۱۸",
      joinedAtEn: "2025-04-07",
      lastLoginFa: "۱۰ دقیقه پیش",
      lastLoginEn: "10 mins ago",
      cityFa: "تهران",
      cityEn: "Tehran",
      bioFa: "معمار نرم‌افزار و مدیر زیرساخت ابری با بیش از ۱۰ سال تجربه در سامانه‌های سازمانی.",
      bioEn: "Principal Software Architect & Cloud Infrastructure Lead."
    },
    {
      id: 102,
      firstNameFa: "سارا",
      lastNameFa: "موسوی",
      firstNameEn: "Sara",
      lastNameEn: "Mousavi",
      username: "s.mousavi",
      email: "sara.mousavi@gamino-panel.ir",
      phone: "09129876543",
      nationalId: "0021948372",
      roleSlug: "user_manager",
      roleSlugs: ["user_manager", "support_agent"],
      departmentFa: "منابع انسانی و عملیات",
      departmentEn: "People & Operations",
      status: "active",
      twoFactor: true,
      avatarTone: "info",
      joinedAtFa: "۱۴۰۴/۰۲/۱۲",
      joinedAtEn: "2025-05-02",
      lastLoginFa: "۱ ساعت پیش",
      lastLoginEn: "1 hour ago",
      cityFa: "اصفهان",
      cityEn: "Isfahan",
      bioFa: "مدیر عملیات کاربران و کنترل کیفیت فرآیندهای احراز هویت.",
      bioEn: "Head of User Operations and KYC verification workflows."
    },
    {
      id: 103,
      firstNameFa: "کیان",
      lastNameFa: "فرهمند",
      firstNameEn: "Kian",
      lastNameEn: "Farahmand",
      username: "k.farahmand",
      email: "kian.f@gamino-panel.ir",
      phone: "09354418822",
      nationalId: "0491827364",
      roleSlug: "finance_specialist",
      departmentFa: "مالی و حسابداری",
      departmentEn: "Finance",
      status: "active",
      twoFactor: true,
      avatarTone: "success",
      joinedAtFa: "۱۴۰۴/۰۴/۰۹",
      joinedAtEn: "2025-06-30",
      lastLoginFa: "امروز، ۰۹:۴۰",
      lastLoginEn: "Today, 09:40",
      cityFa: "شیراز",
      cityEn: "Shiraz",
      bioFa: "کارشناس ارشد تسویه‌حساب‌ها و گزارش‌های مالیاتی.",
      bioEn: "Senior Financial Analyst overseeing billing and settlements."
    },
    {
      id: 104,
      firstNameFa: "نگار",
      lastNameFa: "شریفی",
      firstNameEn: "Negar",
      lastNameEn: "Sharifi",
      username: "n.sharifi",
      email: "negar.sharifi@gamino-panel.ir",
      phone: "09192233445",
      nationalId: "0073829104",
      roleSlug: "content_editor",
      roleSlugs: ["content_editor", "support_agent"],
      departmentFa: "تولید محتوا و مارکتینگ",
      departmentEn: "Content & Marketing",
      status: "pending",
      twoFactor: false,
      avatarTone: "purple",
      joinedAtFa: "۱۴۰۴/۰۷/۰۳",
      joinedAtEn: "2025-09-25",
      lastLoginFa: "دیروز، ۱۸:۱۵",
      lastLoginEn: "Yesterday, 18:15",
      cityFa: "تهران",
      cityEn: "Tehran",
      bioFa: "استراتژیست محتوا و سردبیر بخش مستندات محصول.",
      bioEn: "Content Strategist & Product Documentation Lead."
    },
    {
      id: 105,
      firstNameFa: "پویا",
      lastNameFa: "کاظمی",
      firstNameEn: "Pouya",
      lastNameEn: "Kazemi",
      username: "p.kazemi",
      email: "pouya.kazemi@gamino-panel.ir",
      phone: "09137766554",
      nationalId: "1284930211",
      roleSlug: "support_agent",
      departmentFa: "پشتیبانی مشتریان",
      departmentEn: "Customer Success",
      status: "active",
      twoFactor: false,
      avatarTone: "warning",
      joinedAtFa: "۱۴۰۴/۰۶/۱۴",
      joinedAtEn: "2025-09-05",
      lastLoginFa: "۳ ساعت پیش",
      lastLoginEn: "3 hours ago",
      cityFa: "تبریز",
      cityEn: "Tabriz",
      bioFa: "کارشناس پشتیبانی فنی سطح ۲ و ارتباط با مشتریان سازمانی.",
      bioEn: "Tier-2 Technical Support Specialist."
    },
    {
      id: 106,
      firstNameFa: "مهسا",
      lastNameFa: "نیک‌زاد",
      firstNameEn: "Mahsa",
      lastNameEn: "Nikzad",
      username: "m.nikzad",
      email: "mahsa.nikzad@gamino-panel.ir",
      phone: "09115544332",
      nationalId: "2093847561",
      roleSlug: "member",
      departmentFa: "فروش سازمانی",
      departmentEn: "Enterprise Sales",
      status: "suspended",
      twoFactor: false,
      avatarTone: "danger",
      joinedAtFa: "۱۴۰۴/۰۵/۲۹",
      joinedAtEn: "2025-08-20",
      lastLoginFa: "۱۴ روز پیش",
      lastLoginEn: "14 days ago",
      cityFa: "مشهد",
      cityEn: "Mashhad",
      bioFa: "کارشناس توسعه بازار و فروش B2B.",
      bioEn: "B2B Account Executive."
    },
    {
      id: 107,
      firstNameFa: "آرش",
      lastNameFa: "بهرامی",
      firstNameEn: "Arash",
      lastNameEn: "Bahrami",
      username: "a.bahrami",
      email: "arash.b@gamino-panel.ir",
      phone: "09126600112",
      nationalId: "0065432189",
      roleSlug: "content_editor",
      departmentFa: "تولید محتوا و مارکتینگ",
      departmentEn: "Content & Marketing",
      status: "active",
      twoFactor: true,
      avatarTone: "info",
      joinedAtFa: "۱۴۰۴/۰۸/۰۱",
      joinedAtEn: "2025-10-23",
      lastLoginFa: "۳۵ دقیقه پیش",
      lastLoginEn: "35 mins ago",
      cityFa: "کرج",
      cityEn: "Karaj",
      bioFa: "طراح رابط کاربری و تولیدکننده محتوای بصری.",
      bioEn: "Visual Designer & Media Specialist."
    },
    {
      id: 108,
      firstNameFa: "هلیا",
      lastNameFa: "رستگار",
      firstNameEn: "Helia",
      lastNameEn: "Rastegar",
      username: "h.rastegar",
      email: "helia.r@gamino-panel.ir",
      phone: "09361199887",
      nationalId: "0381920495",
      roleSlug: "support_agent",
      departmentFa: "پشتیبانی مشتریان",
      departmentEn: "Customer Success",
      status: "inactive",
      twoFactor: false,
      avatarTone: "neutral",
      joinedAtFa: "۱۴۰۴/۰۸/۱۹",
      joinedAtEn: "2025-11-10",
      lastLoginFa: "۵ روز پیش",
      lastLoginEn: "5 days ago",
      cityFa: "رشت",
      cityEn: "Rasht",
      bioFa: "کارشناس امور مشتریان و مستندسازی سوالات متداول.",
      bioEn: "Customer Support Representative."
    }
  ];

  function readStorage(key, fallback) {
    try {
      const raw = localStorage.getItem(key);
      if (!raw) {
        localStorage.setItem(key, JSON.stringify(fallback));
        return JSON.parse(JSON.stringify(fallback));
      }
      return JSON.parse(raw);
    } catch (e) {
      return JSON.parse(JSON.stringify(fallback));
    }
  }

  function writeStorage(key, value) {
    try {
      localStorage.setItem(key, JSON.stringify(value));
    } catch (e) {
      console.warn("Storage write failed:", e);
    }
  }

  const GaminoStore = {
    getPermissionsCatalog() {
      return PERMISSIONS_CATALOG;
    },

    getAllPermissionKeys() {
      return [...ALL_PERMISSION_KEYS];
    },

    /* ---------------- ROLES CRUD ---------------- */
    getRoles() {
      return readStorage(STORAGE_KEYS.ROLES, DEFAULT_ROLES);
    },

    getRoleById(id) {
      const numId = Number(id);
      return this.getRoles().find((r) => r.id === numId) || null;
    },

    getRoleBySlug(slug) {
      return this.getRoles().find((r) => r.slug === slug) || null;
    },

    saveRole(roleInput) {
      const roles = this.getRoles();
      if (roleInput.id) {
        const idx = roles.findIndex((r) => r.id === Number(roleInput.id));
        if (idx > -1) {
          roles[idx] = { ...roles[idx], ...roleInput, id: Number(roleInput.id) };
          writeStorage(STORAGE_KEYS.ROLES, roles);
          return roles[idx];
        }
      }
      const nextId = roles.reduce((max, r) => Math.max(max, r.id), 0) + 1;
      const newRole = {
        id: nextId,
        nameFa: roleInput.nameFa || roleInput.nameEn || "نقش جدید",
        nameEn: roleInput.nameEn || roleInput.nameFa || "New Role",
        slug: roleInput.slug || "custom_role_" + nextId,
        tone: roleInput.tone || "primary",
        isSystem: false,
        status: roleInput.status || "active",
        priority: Number(roleInput.priority) || 50,
        descFa: roleInput.descFa || "نقش سفارشی ایجاد شده در پنل مدیریت.",
        descEn: roleInput.descEn || roleInput.descFa || "Custom role created via Admin Panel.",
        createdAtFa: "۱۴۰۴/۰۹/۱۶",
        createdAtEn: new Date().toISOString().slice(0, 10),
        permissions: Array.isArray(roleInput.permissions) ? roleInput.permissions : []
      };
      roles.push(newRole);
      writeStorage(STORAGE_KEYS.ROLES, roles);
      return newRole;
    },

    deleteRole(id) {
      const roles = this.getRoles();
      const target = roles.find((r) => r.id === Number(id));
      if (!target) return { ok: false, reason: "not_found" };
      if (target.isSystem) return { ok: false, reason: "system_role" };
      const filtered = roles.filter((r) => r.id !== Number(id));
      writeStorage(STORAGE_KEYS.ROLES, filtered);
      return { ok: true };
    },

    /* ---------------- USERS CRUD ---------------- */
    getUserRoleSlugs(user) {
      if (!user) return [];
      if (Array.isArray(user.roleSlugs) && user.roleSlugs.length) {
        return [...new Set(user.roleSlugs.filter(Boolean))];
      }
      if (user.roleSlug) return [user.roleSlug];
      return ["member"];
    },

    getUserRoles(user) {
      const slugs = this.getUserRoleSlugs(user);
      const roles = this.getRoles();
      return slugs.map((s) => roles.find((r) => r.slug === s)).filter(Boolean);
    },

    getUserEffectivePermissions(user) {
      const roles = this.getUserRoles(user);
      const set = new Set();
      roles.forEach((r) => {
        (r.permissions || []).forEach((p) => set.add(p));
      });
      return [...set];
    },

    userHasRole(user, roleSlug) {
      return this.getUserRoleSlugs(user).includes(roleSlug);
    },

    getUsers() {
      return readStorage(STORAGE_KEYS.USERS, DEFAULT_USERS);
    },

    getUserById(id) {
      const numId = Number(id);
      return this.getUsers().find((u) => u.id === numId) || null;
    },

    getUsersByRole(roleSlug) {
      return this.getUsers().filter((u) => this.userHasRole(u, roleSlug));
    },

    saveUser(userInput) {
      const users = this.getUsers();
      const tones = ["primary", "info", "success", "purple", "warning"];

      const normalizeRolePatch = (input) => {
        if (Array.isArray(input.roleSlugs) && input.roleSlugs.length) {
          const uniq = [...new Set(input.roleSlugs.filter(Boolean))];
          return { roleSlugs: uniq, roleSlug: uniq[0] || "member" };
        }
        if (input.roleSlug) {
          return { roleSlugs: [input.roleSlug], roleSlug: input.roleSlug };
        }
        return null;
      };

      const rolePatch = normalizeRolePatch(userInput);

      if (userInput.id) {
        const idx = users.findIndex((u) => u.id === Number(userInput.id));
        if (idx > -1) {
          users[idx] = {
            ...users[idx],
            ...userInput,
            ...(rolePatch || {}),
            id: Number(userInput.id)
          };
          writeStorage(STORAGE_KEYS.USERS, users);
          return users[idx];
        }
      }
      const nextId = users.reduce((max, u) => Math.max(max, u.id), 100) + 1;
      const finalRoles = rolePatch || { roleSlugs: ["member"], roleSlug: "member" };
      const newUser = {
        id: nextId,
        firstNameFa: userInput.firstNameFa || "کاربر",
        lastNameFa: userInput.lastNameFa || "جدید",
        firstNameEn: userInput.firstNameEn || userInput.firstNameFa || "New",
        lastNameEn: userInput.lastNameEn || userInput.lastNameFa || "User",
        username: userInput.username || "user_" + nextId,
        email: userInput.email || `user${nextId}@gamino-panel.ir`,
        phone: userInput.phone || "09120000000",
        nationalId: userInput.nationalId || "0010000000",
        roleSlug: finalRoles.roleSlug,
        roleSlugs: finalRoles.roleSlugs,
        departmentFa: userInput.departmentFa || "عمومی",
        departmentEn: userInput.departmentEn || "General",
        status: userInput.status || "active",
        twoFactor: Boolean(userInput.twoFactor),
        avatarTone: userInput.avatarTone || tones[nextId % tones.length],
        joinedAtFa: "۱۴۰۴/۰۹/۱۶",
        joinedAtEn: new Date().toISOString().slice(0, 10),
        lastLoginFa: "لحظاتی پیش",
        lastLoginEn: "Just now",
        cityFa: userInput.cityFa || "تهران",
        cityEn: userInput.cityEn || "Tehran",
        bioFa: userInput.bioFa || "",
        bioEn: userInput.bioEn || userInput.bioFa || ""
      };
      users.unshift(newUser);
      writeStorage(STORAGE_KEYS.USERS, users);
      return newUser;
    },

    deleteUser(id) {
      const users = this.getUsers().filter((u) => u.id !== Number(id));
      writeStorage(STORAGE_KEYS.USERS, users);
      return true;
    },

    deleteUsers(ids) {
      const idSet = new Set(ids.map(Number));
      const users = this.getUsers().filter((u) => !idSet.has(u.id));
      writeStorage(STORAGE_KEYS.USERS, users);
      return true;
    },

    updateUsersStatus(ids, status) {
      const idSet = new Set(ids.map(Number));
      const users = this.getUsers().map((u) =>
        idSet.has(u.id) ? { ...u, status } : u
      );
      writeStorage(STORAGE_KEYS.USERS, users);
      return true;
    },

    resetDemoData() {
      writeStorage(STORAGE_KEYS.ROLES, DEFAULT_ROLES);
      writeStorage(STORAGE_KEYS.USERS, DEFAULT_USERS);
    },

    /* ---------------- HELPERS ---------------- */
    getFullName(user, lang) {
      if (!user) return "";
      if (lang === "en") {
        return `${user.firstNameEn || user.firstNameFa} ${user.lastNameEn || user.lastNameFa}`.trim();
      }
      return `${user.firstNameFa || user.firstNameEn} ${user.lastNameFa || user.lastNameEn}`.trim();
    },

    getInitials(user, lang) {
      if (!user) return "NA";
      if (lang === "en") {
        const a = (user.firstNameEn || "N")[0];
        const b = (user.lastNameEn || "A")[0];
        return (a + b).toUpperCase();
      }
      const a = (user.firstNameFa || "ن")[0];
      const b = (user.lastNameFa || "ا")[0];
      return a + "‌" + b;
    }
  };

  window.GaminoStore = GaminoStore;
})(window);
