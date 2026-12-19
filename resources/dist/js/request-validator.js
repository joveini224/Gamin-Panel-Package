/* ==========================================================================
   RequestValidator — Single-Source-of-Truth Client + Laravel Precognition
   ========================================================================== */
(function (window, document) {
  "use strict";

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
  const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const ALPHA_REGEX = /^[\p{L}]+$/u;
  const ALPHA_NUM_REGEX = /^[\p{L}\p{N}]+$/u;
  const ALPHA_DASH_REGEX = /^[\p{L}\p{N}_-]+$/u;

  function parseSchema(form) {
    const raw = form.getAttribute("data-validate-schema");
    if (!raw) return null;
    try {
      return JSON.parse(raw);
    } catch {
      return null;
    }
  }

  function getFieldElements(form, fieldName) {
    const escaped = typeof CSS !== "undefined" && CSS.escape ? CSS.escape(fieldName) : fieldName.replace(/(["\\])/g, "\\$1");
    let els = Array.from(form.querySelectorAll(`[name="${escaped}"], [name="${escaped}[]"]`));
    if (!els.length && fieldName.includes(".")) {
      const bracketName = fieldName
        .split(".")
        .map((part, idx) => (idx === 0 ? part : `[${part}]`))
        .join("");
      const escapedBracket = typeof CSS !== "undefined" && CSS.escape ? CSS.escape(bracketName) : bracketName;
      els = Array.from(form.querySelectorAll(`[name="${escapedBracket}"]`));
    }
    return els;
  }

  function getFieldValue(form, fieldName) {
    const els = getFieldElements(form, fieldName);
    if (!els.length) return { exists: false, value: "", files: [], isFile: false, isCheckbox: false };

    const first = els[0];
    if (first.type === "file") {
      return { exists: true, value: first.value, files: Array.from(first.files || []), isFile: true, isCheckbox: false };
    }

    if (first.type === "checkbox") {
      if (els.length > 1) {
        const checked = els.filter((el) => el.checked).map((el) => el.value);
        return { exists: true, value: checked, files: [], isFile: false, isCheckbox: true };
      }
      return { exists: true, value: first.checked ? (first.value || "1") : "", files: [], isFile: false, isCheckbox: true };
    }

    if (first.type === "radio") {
      const checked = els.find((el) => el.checked);
      return { exists: true, value: checked ? checked.value : "", files: [], isFile: false, isCheckbox: false };
    }

    return { exists: true, value: first.value ?? "", files: [], isFile: false, isCheckbox: false };
  }

  function isEmptyValue(fieldData) {
    if (fieldData.isFile) {
      return fieldData.files.length === 0;
    }
    if (Array.isArray(fieldData.value)) {
      return fieldData.value.length === 0;
    }
    return String(fieldData.value ?? "").trim() === "";
  }

  function parsePhpRegex(pattern) {
    if (!pattern) return null;
    const trimmed = pattern.trim();
    const delimiter = trimmed[0];
    const lastIdx = trimmed.lastIndexOf(delimiter);
    if (lastIdx > 0) {
      const body = trimmed.slice(1, lastIdx);
      const flags = trimmed.slice(lastIdx + 1).replace(/[^gimsuy]/g, "");
      try {
        return new RegExp(body, flags);
      } catch {
        return null;
      }
    }
    try {
      return new RegExp(trimmed);
    } catch {
      return null;
    }
  }

  function evaluateRule(form, fieldName, fieldSchema, rule, fieldData) {
    const { name, params = [] } = rule;
    const valueType = fieldSchema.type || "string";
    const empty = isEmptyValue(fieldData);

    if (name === "nullable" || name === "file") {
      return true;
    }

    if (name === "required") {
      return !empty;
    }

    if (name === "accepted") {
      const val = String(fieldData.value ?? "").toLowerCase();
      return !empty && ["yes", "on", "1", "true"].includes(val);
    }

    // Non-required rules pass when empty (unless required already failed above)
    if (empty) {
      return true;
    }

    const strVal = String(fieldData.value ?? "");
    const trimmed = strVal.trim();

    switch (name) {
      case "string":
        return typeof fieldData.value === "string";

      case "boolean":
        return ["true", "false", "1", "0", "yes", "no", "on", "off"].includes(trimmed.toLowerCase());

      case "numeric":
        return trimmed !== "" && !Number.isNaN(Number(trimmed));

      case "integer":
        return /^-?\d+$/.test(trimmed);

      case "email":
        return EMAIL_REGEX.test(trimmed);

      case "url":
        try {
          const parsed = new URL(trimmed);
          return parsed.protocol === "http:" || parsed.protocol === "https:";
        } catch {
          return false;
        }

      case "alpha":
        return ALPHA_REGEX.test(trimmed);

      case "alpha_num":
        return ALPHA_NUM_REGEX.test(trimmed);

      case "alpha_dash":
        return ALPHA_DASH_REGEX.test(trimmed);

      case "regex": {
        const re = parsePhpRegex(params[0]);
        return re ? re.test(strVal) : true;
      }

      case "digits": {
        const len = Number(params[0]);
        return /^\d+$/.test(trimmed) && trimmed.length === len;
      }

      case "digits_between": {
        const minD = Number(params[0]);
        const maxD = Number(params[1]);
        return /^\d+$/.test(trimmed) && trimmed.length >= minD && trimmed.length <= maxD;
      }

      case "in":
        return params.includes(strVal);

      case "not_in":
        return !params.includes(strVal);

      case "same": {
        const other = getFieldValue(form, params[0] || "");
        return strVal === String(other.value ?? "");
      }

      case "different": {
        const other = getFieldValue(form, params[0] || "");
        return strVal !== String(other.value ?? "");
      }

      case "confirmed": {
        const confirmField = getFieldValue(form, `${fieldName}_confirmation`);
        return strVal === String(confirmField.value ?? "");
      }

      case "image":
        if (!fieldData.isFile) return true;
        return fieldData.files.every((f) => {
          const mime = (f.type || "").toLowerCase();
          return mime.startsWith("image/") || /\.(jpe?g|png|gif|webp|bmp|svg)$/i.test(f.name || "");
        });

      case "mimes":
        if (!fieldData.isFile) return true;
        return fieldData.files.every((f) => {
          const ext = (f.name || "").split(".").pop()?.toLowerCase() || "";
          return params.map((p) => p.toLowerCase()).includes(ext);
        });

      case "min": {
        const limit = Number(params[0]);
        if (fieldData.isFile || valueType === "file") {
          return fieldData.files.every((f) => f.size / 1024 >= limit);
        }
        if (valueType === "numeric") {
          return !Number.isNaN(Number(trimmed)) && Number(trimmed) >= limit;
        }
        return strVal.length >= limit;
      }

      case "max": {
        const limit = Number(params[0]);
        if (fieldData.isFile || valueType === "file") {
          return fieldData.files.every((f) => f.size / 1024 <= limit);
        }
        if (valueType === "numeric") {
          return !Number.isNaN(Number(trimmed)) && Number(trimmed) <= limit;
        }
        return strVal.length <= limit;
      }

      case "between": {
        const minL = Number(params[0]);
        const maxL = Number(params[1]);
        if (fieldData.isFile || valueType === "file") {
          return fieldData.files.every((f) => {
            const kb = f.size / 1024;
            return kb >= minL && kb <= maxL;
          });
        }
        if (valueType === "numeric") {
          const n = Number(trimmed);
          return !Number.isNaN(n) && n >= minL && n <= maxL;
        }
        return strVal.length >= minL && strVal.length <= maxL;
      }

      case "size": {
        const target = Number(params[0]);
        if (fieldData.isFile || valueType === "file") {
          return fieldData.files.every((f) => Math.round(f.size / 1024) === target);
        }
        if (valueType === "numeric") {
          return !Number.isNaN(Number(trimmed)) && Number(trimmed) === target;
        }
        return strVal.length === target;
      }

      default:
        return true;
    }
  }

  function findFeedbackAnchor(inputEl) {
    const picker = inputEl.closest("[data-media-picker]");
    if (picker) return { container: picker, afterEl: null };

    const iconWrap = inputEl.closest(".input-with-icon");
    if (iconWrap && iconWrap.parentElement) {
      return { container: iconWrap.parentElement, afterEl: iconWrap };
    }

    const inputGroup = inputEl.closest(".input-group");
    if (inputGroup && inputGroup.parentElement) {
      return { container: inputGroup.parentElement, afterEl: inputGroup };
    }

    const formCheck = inputEl.closest(".form-check");
    if (formCheck) {
      return { container: formCheck, afterEl: null };
    }

    return { container: inputEl.parentElement, afterEl: inputEl };
  }

  function getOrCreateFeedbackEl(inputEl) {
    const { container, afterEl } = findFeedbackAnchor(inputEl);
    if (!container) return null;

    let feedback = container.querySelector(":scope > .invalid-feedback");
    if (!feedback) {
      feedback = document.createElement("div");
      feedback.className = "invalid-feedback";
      feedback.setAttribute("data-vr-feedback", "true");
      if (afterEl && afterEl.nextSibling) {
        container.insertBefore(feedback, afterEl.nextSibling);
      } else {
        container.appendChild(feedback);
      }
    }
    return feedback;
  }

  function findFieldLabel(form, inputEl) {
    if (!inputEl) return null;
    if (inputEl.id) {
      const escapedId = typeof CSS !== "undefined" && CSS.escape ? CSS.escape(inputEl.id) : inputEl.id;
      const byFor = form.querySelector(`label[for="${escapedId}"]`);
      if (byFor) return byFor;
    }
    const wrapper = inputEl.closest("[data-media-picker], .mb-3, .mb-2, .mb-0, .form-check, .col-12, .col-md-6");
    return wrapper ? wrapper.querySelector("label.form-label, label.form-check-label") : null;
  }

  function appendRequiredStar(labelEl) {
    if (!labelEl) return;
    if (labelEl.querySelector(".vr-required-star")) return;
    if (labelEl.textContent && labelEl.textContent.includes("*")) return;

    const star = document.createElement("span");
    star.className = "vr-required-star";
    star.setAttribute("aria-hidden", "true");
    star.textContent = "*";
    labelEl.appendChild(star);
  }

  function markRequiredLabels(form, schema) {
    Object.entries(schema.fields || {}).forEach(([fieldName, fieldSchema]) => {
      const rules = fieldSchema?.rules || [];
      const isRequired = rules.some((r) => r.name === "required");
      if (!isRequired) return;

      const els = getFieldElements(form, fieldName);
      if (els.length) {
        appendRequiredStar(findFieldLabel(form, els[0]));
      }

      const hasConfirmed = rules.some((r) => r.name === "confirmed");
      if (hasConfirmed) {
        const confirmEls = getFieldElements(form, `${fieldName}_confirmation`);
        if (confirmEls.length) {
          appendRequiredStar(findFieldLabel(form, confirmEls[0]));
        }
      }
    });
  }

  function renderFieldState(form, fieldName, errorMessage, showValid) {
    const els = getFieldElements(form, fieldName);
    if (!els.length) return;

    const primary = els[0];
    const feedback = getOrCreateFeedbackEl(primary);

    if (errorMessage) {
      els.forEach((el) => {
        el.classList.add("is-invalid");
        el.classList.remove("is-valid");
      });
      if (feedback) {
        feedback.textContent = "";
        const icon = document.createElement("i");
        icon.className = "bi bi-exclamation-circle-fill vr-feedback-icon";
        icon.setAttribute("aria-hidden", "true");
        const text = document.createElement("span");
        text.textContent = errorMessage;
        feedback.appendChild(icon);
        feedback.appendChild(text);
        feedback.classList.add("d-block");
      }
    } else {
      els.forEach((el) => {
        el.classList.remove("is-invalid");
        if (showValid) {
          el.classList.add("is-valid");
        } else {
          el.classList.remove("is-valid");
        }
      });
      if (feedback) {
        feedback.textContent = "";
        feedback.classList.remove("d-block");
      }
    }
  }

  function validateFieldClient(form, schema, fieldName) {
    const fieldSchema = schema.fields?.[fieldName];
    if (!fieldSchema) return null;

    const fieldData = getFieldValue(form, fieldName);
    if (!fieldData.exists) return null;

    for (const rule of fieldSchema.rules || []) {
      const valid = evaluateRule(form, fieldName, fieldSchema, rule, fieldData);
      if (!valid) {
        return fieldSchema.messages?.[rule.name] || "Invalid value.";
      }
    }

    return null;
  }

  function attachForm(form) {
    if (form.dataset.vrBound === "true") return;
    const schema = parseSchema(form);
    if (!schema || !schema.fields) return;

    form.dataset.vrBound = "true";
    markRequiredLabels(form, schema);

    const state = {
      schema,
      timers: new Map(),
      controllers: new Map(),
      serverErrors: new Map(),
    };
    form._vrState = state;

    async function runPrecognition(fieldName) {
      if (!schema.precognition) return;
      const action = form.getAttribute("action");
      if (!action) return;

      const prevController = state.controllers.get(fieldName);
      if (prevController) prevController.abort();

      const controller = new AbortController();
      state.controllers.set(fieldName, controller);

      const formData = new FormData(form);

      try {
        const response = await fetch(action, {
          method: "POST",
          headers: {
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfToken,
            "X-Requested-With": "XMLHttpRequest",
            Precognition: "true",
            "Precognition-Validate-Only": fieldName,
          },
          body: formData,
          signal: controller.signal,
        });

        if (response.status === 204) {
          state.serverErrors.delete(fieldName);
          renderFieldState(form, fieldName, null, schema.showValid);
          return;
        }

        if (response.status === 422) {
          const payload = await response.json();
          const msg = payload?.errors?.[fieldName]?.[0] || null;
          if (msg) {
            state.serverErrors.set(fieldName, msg);
            renderFieldState(form, fieldName, msg, false);
          } else {
            state.serverErrors.delete(fieldName);
            renderFieldState(form, fieldName, null, schema.showValid);
          }
        }
      } catch (err) {
        if (err?.name !== "AbortError") {
          // Ignore transient network errors so regular form submission still works
        }
      }
    }

    function validateField(fieldName, { triggerPrecognition = true, debounceMs = 0 } = {}) {
      const clientError = validateFieldClient(form, schema, fieldName);

      if (clientError) {
        const prevTimer = state.timers.get(fieldName);
        if (prevTimer) clearTimeout(prevTimer);
        state.serverErrors.delete(fieldName);
        renderFieldState(form, fieldName, clientError, false);
        return false;
      }

      const fieldSchema = schema.fields[fieldName];
      const fieldData = getFieldValue(form, fieldName);

      if (triggerPrecognition && schema.precognition && fieldSchema?.server && !isEmptyValue(fieldData)) {
        const prevTimer = state.timers.get(fieldName);
        if (prevTimer) clearTimeout(prevTimer);

        if (debounceMs > 0) {
          state.timers.set(
            fieldName,
            setTimeout(() => runPrecognition(fieldName), debounceMs)
          );
        } else {
          runPrecognition(fieldName);
        }
      } else {
        state.serverErrors.delete(fieldName);
        renderFieldState(form, fieldName, null, schema.showValid && !isEmptyValue(fieldData));
      }

      return true;
    }

    // Bind field events
    const validateOnSubmitOnly = schema.validateOn === "submit";
    Object.keys(schema.fields).forEach((fieldName) => {
      const els = getFieldElements(form, fieldName);
      els.forEach((el) => {
        const isChoice = el.type === "checkbox" || el.type === "radio" || el.type === "file" || el.tagName === "SELECT";

        el.addEventListener("blur", () => {
          if (validateOnSubmitOnly && !el.classList.contains("is-invalid")) return;
          validateField(fieldName, { triggerPrecognition: true, debounceMs: 0 });
        });

        el.addEventListener(isChoice ? "change" : "input", () => {
          if (validateOnSubmitOnly && !el.classList.contains("is-invalid")) return;
          validateField(fieldName, { triggerPrecognition: true, debounceMs: isChoice ? 0 : 400 });
        });
      });

      // If this field has a `confirmed` rule, also watch `<field>_confirmation`
      const hasConfirmed = (schema.fields[fieldName].rules || []).some((r) => r.name === "confirmed");
      if (hasConfirmed) {
        const confirmEls = getFieldElements(form, `${fieldName}_confirmation`);
        confirmEls.forEach((el) => {
          const revalidate = () => {
            const error = validateFieldClient(form, schema, fieldName);
            renderFieldState(form, fieldName, error, schema.showValid && !error);
            if (error && error === schema.fields[fieldName].messages?.confirmed) {
              el.classList.add("is-invalid");
            } else {
              el.classList.remove("is-invalid");
            }
          };
          el.addEventListener("input", revalidate);
          el.addEventListener("blur", revalidate);
        });
      }
    });

    // Submit gate
    form.addEventListener("submit", (e) => {
      let firstInvalidEl = null;

      Object.keys(schema.fields).forEach((fieldName) => {
        const clientError = validateFieldClient(form, schema, fieldName);
        const serverError = state.serverErrors.get(fieldName) || null;
        const effectiveError = clientError || serverError;

        if (effectiveError) {
          renderFieldState(form, fieldName, effectiveError, false);
          if (!firstInvalidEl) {
            const els = getFieldElements(form, fieldName);
            firstInvalidEl = els.find((el) => el.type !== "hidden") || els[0] || null;
          }
        }
      });

      if (firstInvalidEl) {
        e.preventDefault();
        firstInvalidEl.focus?.({ preventScroll: true });
        firstInvalidEl.scrollIntoView?.({ behavior: "smooth", block: "center" });
      }
    });
  }

  function init(root = document) {
    root.querySelectorAll('form[data-validate-request="true"]').forEach(attachForm);
  }

  function validateForm(form) {
    if (!form) return true;
    const schema = form._vrState?.schema || parseSchema(form);
    if (!schema || !schema.fields) return true;

    let allValid = true;
    Object.keys(schema.fields).forEach((fieldName) => {
      const error = validateFieldClient(form, schema, fieldName);
      renderFieldState(form, fieldName, error, schema.showValid && !error);
      if (error) allValid = false;
    });
    return allValid;
  }

  window.RequestValidator = { init, attachForm, validateForm };
  document.addEventListener("DOMContentLoaded", () => {
    init(document);

    if (typeof MutationObserver === "function") {
      new MutationObserver(() => {
        document.querySelectorAll('form[data-validate-request="true"]').forEach((form) => {
          if (form._vrState?.schema) {
            markRequiredLabels(form, form._vrState.schema);
          }
        });
      }).observe(document.documentElement, { attributes: true, attributeFilter: ["lang"] });
    }
  });
})(window, document);
