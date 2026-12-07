//import initFormHandler from "../../modules/form/FormEngine";
import initTomSelect from "../../plugins/tomselect";
import initDocumentSearch from "../../plugins/documentSearch";
import initNameSearch from "../../plugins/nameSearch";
import { showSuccess, showError } from "../../core/alert";
const DEFAULT_ROWS = 2;
const ADD_ROWS_STEP = 1;

// ─── Helpers de campo unificados ──────────────────────────────────────────────
function setField(id, value) {
    const el = document.getElementById(id);
    if (el) el.value = value ?? "";
}

function setBorder(id, color) {
    const el = document.getElementById(id);
    if (el) el.style.borderColor = color;
}

export default function initResultForm() {
    let currentMode = "single";

    const el = (id) => document.getElementById(id);

    const btnModeSingle = el("btn-mode-single");
    const btnModeBulk = el("btn-mode-bulk");
    const inputMode = el("inputMode");
    const btnFetchExternal = el("btnFetchExternal");
    const bulkLoadPanel = el("bulk-load-panel");
    const bulkModeBadge = el("bulk-mode-badge");
    const btnAddRowsWrap = el("btn-add-rows-wrap");
    const bulkRowCount = el("bulk-row-count");
    const bulkCountNum = el("bulk-count-num");
    const btnLoadBulk = el("btnLoadBulk");
    const studentsRows = el("studentsRows");
    const btnSubmitText = el("btnSubmitText");
    const btnSubmitIcon = el("btnSubmitIcon");
    const btnSubmit = el("btnSubmit");

    // ─────────────────────────────────────────────────────────────────────────
    // SUBMIT PROPIO — reemplaza FormEngine.submit
    //
    // Por qué NO usamos FormEngine para el submit:
    //   1. Su setLoading hace $button.text(...) que pisa nuestros estilos/iconos
    //   2. Su onError solo se llama en catch (errores de red), no en 422/success:false
    //   3. No podemos controlar cuándo desbloquear el botón desde afuera
    // ─────────────────────────────────────────────────────────────────────────
    el("mainForm")?.addEventListener("submit", async (e) => {
        e.preventDefault();

        // Guard: no enviar si ya está en proceso
        if (btnSubmit?.disabled) return;

        clearFieldErrors();
        lockSubmitButton();

        const formData = new FormData(e.target);
        const recordId = el("recordId")?.value;
        const url = recordId ? `/result/store/${recordId}` : "/result/store";

        try {
            const res = await fetch(url, {
                method: "POST",
                headers: { "X-Requested-With": "XMLHttpRequest" },
                body: formData,
            });

            let json = null;
            try {
                json = await res.json();
            } catch (_) {}

            // ── Cualquier error: desbloquear y mostrar mensaje ────────────────
            if (!res.ok || json?.success === false) {
                unlockSubmitButton();

                // ✅ Caso 1: errores de validación Laravel {field: ["msg"]}
                if (
                    json?.errors &&
                    typeof json.errors === "object" &&
                    !Array.isArray(json.errors)
                ) {
                    renderFieldErrors(json.errors);
                    // Extraer todos los mensajes para el alert
                    const allMessages = Object.values(json.errors)
                        .flat()
                        .join(" | ");
                    showInlineAlert(allMessages, "error");
                    return;
                }

                // ✅ Caso 2: {success: false, message: "No hay estudiantes..."}
                if (json?.message) {
                    showInlineAlert(json.message, "error");
                    return;
                }

                // ✅ Caso 3: error genérico
                showInlineAlert(
                    "Ocurrió un error al guardar. Intenta de nuevo.",
                    "error",
                );
                return;
            }

            // Éxito: warnings de DNIs omitidos
            if (Array.isArray(json?.errors) && json.errors.length) {
                json.errors.forEach((warnMsg) =>
                    showInlineAlert(warnMsg, "warning"),
                );
            }

            showInlineAlert(
                json?.message || "Guardado correctamente.",
                "success",
            );

            setTimeout(() => {
                window.location.href =
                    json?.redirect || `/${window.controller || "result"}/list`;
            }, 1200);
        } catch (networkErr) {
            unlockSubmitButton();
            showInlineAlert(
                "Error de conexión. Verifica tu internet e intenta de nuevo.",
                "error",
            );
            console.error("[resultForm] submit network error:", networkErr);
        }
    });

    // ── Limpiar todos los errores de campo ───────────────────────────────────────
    function clearFieldErrors() {
        document.querySelectorAll(".error-message").forEach((span) => {
            span.textContent = "";
            span.classList.add("hidden");
        });
    }

    // ── Pintar errores de campo (validación Laravel) ──────────────────────────────
    function renderFieldErrors(errors) {
        clearFieldErrors(); // por si acaso
        Object.entries(errors).forEach(([field, messages]) => {
            const span = document.querySelector(`[data-error-for="${field}"]`);
            if (span) {
                span.textContent = Array.isArray(messages)
                    ? messages[0]
                    : messages;
                span.classList.remove("hidden");
            }
        });
    }

    initTomSelect();

    // ── Init según contexto ───────────────────────────────────────────────────
    if (window.editData?.codresult) {
        preloadEditData(window.editData);
    } else {
        setMode("single");
        addRows(DEFAULT_ROWS);
    }

    el("btnAddRows")?.addEventListener("click", () => addRows(ADD_ROWS_STEP));
    btnModeSingle?.addEventListener("click", () => setMode("single"));
    btnModeBulk?.addEventListener("click", () => setMode("bulk"));

    // ── Modo ──────────────────────────────────────────────────────────────────
    function setMode(mode) {
        currentMode = mode;
        inputMode.value = mode;
        const isBulk = mode === "bulk";

        [btnModeSingle, btnModeBulk].forEach((btn) => {
            btn.style.background = "";
            btn.style.boxShadow = "";
            btn.style.color = "#94a3b8";
        });

        const activeBtn = isBulk ? btnModeBulk : btnModeSingle;
        activeBtn.style.background = "white";
        activeBtn.style.boxShadow = "0 1px 3px rgba(0,0,0,0.08)";
        activeBtn.style.color = "rgb(20,80,200)";

        bulkLoadPanel?.classList.toggle("hidden", !isBulk);
        bulkModeBadge?.classList.toggle("hidden", !isBulk);
        btnAddRowsWrap?.classList.toggle("hidden", isBulk);
        bulkRowCount?.classList.toggle("hidden", !isBulk);

        clearStudentRows();

        if (!isBulk) {
            addRows(DEFAULT_ROWS);
            if (btnSubmitText) btnSubmitText.textContent = "Guardar resultados";
        } else {
            showBulkEmptyState(true);
            if (btnSubmitText) btnSubmitText.textContent = "Guardar bloque";
        }
    }

    // ── Cargar bloque ─────────────────────────────────────────────────────────
    btnLoadBulk?.addEventListener("click", async () => {
        const codolympic_school = el("codolympic_school")?.value;
        const codgrade = el("codgrade")?.value;
        const codsection = el("codsection")?.value;

        if (!codolympic_school || !codgrade || !codsection) {
            showInlineAlert(
                "Selecciona Colegio-Olimpiada, Grado y Sección antes de cargar.",
                "warning",
            );
            return;
        }

        btnLoadBulk.disabled = true;
        btnLoadBulk.innerHTML = `<span class="material-symbols-outlined text-[15px] animate-spin">progress_activity</span> Cargando...`;

        try {
            const params = new URLSearchParams({
                codolympic_school,
                codgrade,
                codsection,
            });
            const res = await fetch(`/result/bulk?${params}`);
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const json = await res.json();
            clearStudentRows();
            showBulkEmptyState(false);

            if (json.success && json.data?.length) {
                json.data.forEach((record, i) => {
                    const row = buildRow(i, record);
                    studentsRows.appendChild(row);
                    bindRowPlugins(row, i);
                });
                updateBulkCount(json.data.length);
                showInlineAlert(
                    `${json.data.length} registros cargados correctamente.`,
                    "success",
                );
            } else {
                addRows(DEFAULT_ROWS);
                updateBulkCount(0);
                showInlineAlert(
                    "No hay resultados para ese bloque. Puedes ingresar los nuevos.",
                    "info",
                );
            }
        } catch (err) {
            console.error("Error al cargar bloque:", err);
            showInlineAlert(
                "Error al cargar registros. Intenta de nuevo.",
                "error",
            );
        } finally {
            btnLoadBulk.disabled = false;
            btnLoadBulk.innerHTML = `<span class="material-symbols-outlined text-[15px]">download</span> Cargar registros del bloque`;
        }
    });

    // ── Traer estudiantes desde el sistema de asistencia del colegio ─────────
    btnFetchExternal?.addEventListener("click", async () => {
        const codolympic_school = el("codolympic_school")?.value;
        const codgrade = el("codgrade")?.value;
        const codsection = el("codsection")?.value;

        if (!codolympic_school || !codgrade || !codsection) {
            showInlineAlert(
                "Selecciona Colegio-Olimpiada, Grado y Sección antes de traer estudiantes.",
                "warning",
            );
            return;
        }

        const originalHtml = btnFetchExternal.innerHTML;
        btnFetchExternal.disabled = true;
        btnFetchExternal.innerHTML = `<span class="material-symbols-outlined text-[13px] animate-spin">progress_activity</span> Trayendo...`;

        try {
            const params = new URLSearchParams({
                codolympic_school,
                codgrade,
                codsection,
            });
            const res = await fetch(`/result/external-students?${params}`);
            const json = await res.json();

            if (!json.success) {
                showInlineAlert(
                    json.message || "No se pudo traer la lista de estudiantes.",
                    "error",
                );
                return;
            }

            if (!json.data?.length) {
                showInlineAlert(
                    "El sistema del colegio no devolvió estudiantes para ese grado y sección.",
                    "info",
                );
                return;
            }

            clearStudentRows();

            json.data.forEach((student, i) => {
                const row = buildRow(i);
                studentsRows.appendChild(row);
                bindRowPlugins(row, i);

                const fullName = [
                    student.firstname ? student.firstname + "," : "",
                    student.lastname_father ? student.lastname_father + "," : "",
                    student.lastname_mom ?? "",
                ]
                    .filter(Boolean)
                    .join(" ")
                    .trim();

                setField(`student_dni_${i}`, student.dni);
                setField(`student_name_${i}`, fullName);
                setField(`student_phone_${i}`, student.phone);

                if (student.dni) setBorder(`student_dni_${i}`, "rgba(160,185,0,0.5)");
                if (fullName) setBorder(`student_name_${i}`, "rgba(160,185,0,0.5)");
            });

            showInlineAlert(
                `${json.data.length} estudiante(s) traídos correctamente. Completa el puntaje de cada uno.`,
                "success",
            );
        } catch (err) {
            console.error("Error al traer estudiantes externos:", err);
            showInlineAlert(
                "Error al conectar con el sistema del colegio. Intenta de nuevo.",
                "error",
            );
        } finally {
            btnFetchExternal.disabled = false;
            btnFetchExternal.innerHTML = originalHtml;
        }
    });

    // ── Botón lock / unlock ───────────────────────────────────────────────────
    function lockSubmitButton() {
        if (!btnSubmit) return;
        btnSubmit.disabled = true;
        btnSubmit.style.background = "#94a3b8";
        btnSubmit.style.boxShadow = "none";
        btnSubmit.style.cursor = "not-allowed";
        btnSubmit.style.pointerEvents = "none";
        if (btnSubmitIcon) {
            btnSubmitIcon.textContent = "progress_activity";
            btnSubmitIcon.style.animation = "spin 1s linear infinite";
        }
        if (btnSubmitText) btnSubmitText.textContent = "Guardando...";
    }

    function unlockSubmitButton() {
        if (!btnSubmit) return;
        btnSubmit.disabled = false;
        btnSubmit.style.background = "rgb(20,80,200)";
        btnSubmit.style.boxShadow = "0 2px 8px rgba(0,176,202,0.3)";
        btnSubmit.style.cursor = "";
        btnSubmit.style.pointerEvents = "";
        if (btnSubmitIcon) {
            btnSubmitIcon.textContent = "save";
            btnSubmitIcon.style.animation = "";
        }
        if (btnSubmitText) {
            const isEdit = !!window.editData?.codresult;
            btnSubmitText.textContent = isEdit
                ? "Actualizar registro"
                : currentMode === "bulk"
                  ? "Guardar bloque"
                  : "Guardar resultados";
        }
    }

    // ── Errores de campo (validación Laravel) ─────────────────────────────────
    function renderFieldErrors(errors) {
        document.querySelectorAll(".error-message").forEach((span) => {
            span.textContent = "";
            span.classList.add("hidden");
        });
        Object.entries(errors).forEach(([field, messages]) => {
            const span = document.querySelector(`[data-error-for="${field}"]`);
            if (span) {
                span.textContent = Array.isArray(messages)
                    ? messages[0]
                    : messages;
                span.classList.remove("hidden");
            }
        });
    }

    // ── Helpers filas ─────────────────────────────────────────────────────────
    function clearStudentRows() {
        studentsRows
            ?.querySelectorAll(".student-row")
            .forEach((r) => r.remove());
        showBulkEmptyState(false);
    }

    function showBulkEmptyState(show) {
        const emptyEl = document.getElementById("bulk-empty-state");
        if (!emptyEl) return;
        emptyEl.classList.toggle("hidden", !show);
        emptyEl.style.display = show ? "flex" : "none";
    }

    function updateBulkCount(n) {
        if (bulkCountNum) bulkCountNum.textContent = n;
        bulkRowCount?.classList.remove("hidden");
    }

    function showInlineAlert(msg, type = "info") {
        if (type === "success") {
            showSuccess(msg);
        } else {
            showError(msg);
        }
    }
}

// ─── Precargar datos en modo edición ─────────────────────────────────────────
function preloadEditData(data) {
    setTimeout(() => {
        ["codolympic_school", "codgrade", "codsection"].forEach((field) => {
            if (!data[field]) return;
            const input = document.querySelector(`#${field}`);
            if (!input) return;
            input.tomselect
                ? input.tomselect.setValue(data[field])
                : (input.value = data[field]);
        });
    }, 100);

    const studentsRows = document.getElementById("studentsRows");
    const row = buildRow(0);
    studentsRows?.appendChild(row);
    bindRowPlugins(row, 0);

    if (data.student?.person) {
        const p = data.student.person;
        const fullName = [p.firstname, p.lastname_father, p.lastname_mom]
            .filter(Boolean)
            .join(" ");

        setField("student_dni_0", p.identify_number);
        setField("student_name_0", fullName);
        setField("student_cod_0", data.codstudent);
        setField("student_phone_0", p.phone);

        setBorder("student_dni_0", "rgba(160,185,0,0.5)");
        setBorder("student_name_0", "rgba(160,185,0,0.5)");
    }

    const scoreInput = studentsRows?.querySelector(".student-score");
    if (scoreInput) scoreInput.value = data.score ?? "";

    if (data.type_scholarship) {
        setTimeout(() => {
            studentsRows
                ?.querySelectorAll(".scholarship-option")
                .forEach((label) => {
                    const input = label.querySelector("input");
                    if (input?.value === data.type_scholarship) {
                        input.checked = true;
                        label.click();
                    }
                });
        }, 150);
    }
}

// ─── Agregar filas vacías ─────────────────────────────────────────────────────
function addRows(n) {
    const studentsRows = document.getElementById("studentsRows");
    const current = studentsRows?.querySelectorAll(".student-row").length ?? 0;

    for (let i = 0; i < n; i++) {
        const index = current + i;
        const row = buildRow(index);
        studentsRows?.appendChild(row);
        bindRowPlugins(row, index);
    }
}

// ─── Construir HTML de una fila ───────────────────────────────────────────────
function buildRow(index, record = null) {
    const dni = record?.student?.person?.identify_number ?? "";
    console.log("Construyendo fila para:", { index, dni, record });
    const fullName = record
        ? [
              record.student?.person?.firstname,
              record.student?.person?.lastname_father,
              record.student?.person?.lastname_mom,
          ]
              .filter(Boolean)
              .join(" ")
        : "";
    const phone = record?.student?.person?.phone ?? "";
    const score = record?.score ?? "";
    const codResult = record?.codresult ?? "";
    const isBulk = !!record;

    const div = document.createElement("div");
    div.className =
        "student-row grid gap-3 items-center px-4 py-2.5 transition-colors";
    div.style.gridTemplateColumns = `180px 1fr 120px 120px 160px${!isBulk ? " 28px" : ""}`;
    div.dataset.codresult = codResult;
    div.addEventListener("mouseover", () => (div.style.background = "#fafbfc"));
    div.addEventListener("mouseout", () => (div.style.background = ""));

    div.innerHTML = `
        ${codResult ? `<input type="hidden" name="students[${index}][codresult]" value="${codResult}">` : ""}

        <div class="relative">
            <input type="text"
                id="student_dni_${index}"
                name="students[${index}][dni]"
                placeholder="DNI" maxlength="8" autocomplete="off"
                value="${dni}"
                ${isBulk ? "readonly" : ""}
                class="student-dni w-full h-9 px-3 text-sm rounded-md outline-none transition-all ${isBulk ? "text-slate-400 cursor-not-allowed select-none" : "text-slate-700 pr-10"}"
                style="background:${isBulk ? "#f1f5f9" : "#f8fafc"}; border:1px solid ${dni ? "rgba(160,185,0,0.5)" : "#e2e8f0"};">
            ${
                isBulk
                    ? `<span class="absolute right-2 top-1/2 -translate-y-1/2 material-symbols-outlined text-[14px]" style="color:#cbd5e1;" title="DNI no editable">lock</span>`
                    : `<button type="button" class="btn-search-dni absolute right-1 top-0.5 h-8 w-8 flex items-center justify-center rounded-md text-white transition-all active:scale-95"
                        style="background:rgb(20,80,200);" title="Buscar por DNI"
                        onmouseover="this.style.background='rgb(0,140,165)'"
                        onmouseout="this.style.background='rgb(20,80,200)'">
                        <span class="material-symbols-outlined text-[15px]">search</span>
                    </button>`
            }
        </div>

        <div class="relative">
            <input type="text"
                id="student_name_${index}"
                name="students[${index}][fullname]"
                placeholder="Buscar por nombre..." autocomplete="off"
                value="${fullName}"
                class="student-name w-full h-9 px-3 text-sm text-slate-700 rounded-md outline-none transition-all"
                style="background:#f8fafc; border:1px solid ${fullName ? "rgba(160,185,0,0.5)" : "#e2e8f0"};">
            <input type="hidden"
                id="student_cod_${index}"
                name="students[${index}][codstudent]"
                class="student-codstudent"
                value="${record?.codstudent ?? ""}">
        </div>

        <input type="text"
            id="student_phone_${index}"
            name="students[${index}][phone]"
            placeholder="999 999 999" maxlength="9" autocomplete="off"
            value="${phone}"
            class="student-phone w-full h-9 px-3 text-sm text-slate-700 rounded-md outline-none transition-all text-center"
            style="background:#f8fafc; border:1px solid #e2e8f0;">

        <input type="number"
            name="students[${index}][score]"
            placeholder="0-150" min="0" max="150" step="0.5"
            value="${score}"
            class="student-score w-full h-9 px-3 text-sm text-slate-700 rounded-md outline-none transition-all text-center"
            style="background:#f8fafc; border:1px solid #e2e8f0;">

        <div class="flex items-center justify-center gap-1">
            ${buildScholarshipOptions(index, record?.type_scholarship ?? "SB")}
        </div>

        ${
            !isBulk
                ? `<button type="button" class="btn-remove-row w-7 h-7 flex items-center justify-center rounded transition-all"
                    style="color:#cbd5e1;"
                    onmouseover="this.style.background='rgba(239,68,68,0.08)'; this.style.color='rgb(220,50,50)'"
                    onmouseout="this.style.background=''; this.style.color='#cbd5e1'"
                    title="Quitar fila">
                    <span class="material-symbols-outlined text-[15px]">close</span>
                </button>`
                : ""
        }
    `;

    return div;
}

// ─── Opciones de beca ─────────────────────────────────────────────────────────
function buildScholarshipOptions(index, selected = "SB") {
    const options = [
        {
            value: "SB",
            label: "SB",
            color: "#94a3b8",
            bg: "rgba(148,163,184,0.1)",
        },
        {
            value: "BM",
            label: "BM",
            color: "#f59e0b",
            bg: "rgba(245,158,11,0.1)",
        },
        {
            value: "BC",
            label: "BC",
            color: "rgb(20,80,200)",
            bg: "rgba(0,176,202,0.1)",
        },
    ];
    return options
        .map((opt) => {
            const isActive = opt.value === selected;
            return `
        <label class="scholarship-option flex items-center gap-1 cursor-pointer px-2 py-1 rounded-md transition-all"
            style="border:1px solid ${isActive ? opt.color : "#e2e8f0"}; background:${isActive ? opt.bg : "#f8fafc"};"
            title="${opt.value}">
            <input type="radio" name="students[${index}][type_scholarship]" value="${opt.value}"
                class="student-scholarship hidden" ${isActive ? "checked" : ""}>
            <span class="text-[10px] font-bold" style="color:${opt.color};">${opt.label}</span>
        </label>`;
        })
        .join("");
}

// ─── Bind plugins ─────────────────────────────────────────────────────────────
function bindRowPlugins(row, index) {
    const dniInput = row.querySelector(`#student_dni_${index}`);
    const nameInput = row.querySelector(`#student_name_${index}`);
    const phoneInput = row.querySelector(`#student_phone_${index}`);
    const codInput = row.querySelector(`#student_cod_${index}`);
    const searchBtn = row.querySelector(".btn-search-dni");

    if (searchBtn && dniInput) {
        // ─────────────────────────────────────────────────────────────────────
        // BÚSQUEDA POR DNI — diseño correcto:
        //
        // initDocumentSearch registra $btn.on("click") y $number.on("keyup")
        // internamente. Si lo llamáramos dentro del click, cada click registra
        // un nuevo listener → se acumula y nunca funciona bien.
        //
        // Flujo correcto:
        //   1. initDocumentSearch() UNA sola vez — registra el click del plugin
        //   2. listener capture en el botón (corre ANTES del plugin) para:
        //      - validar 8 dígitos y bloquear si no cumple (stopImmediatePropagation)
        //      - resetear borde si sí cumple
        //   3. setTimeout → quitar el keyup automático del plugin
        //   4. keydown Enter → click manual (no búsqueda automática)
        // ─────────────────────────────────────────────────────────────────────

        // PASO 1 — Init único del plugin
        initDocumentSearch({
            inputSelector: `#student_dni_${index}`,
            typeSelector: "#_dummy_type_select",
            btnSelector: searchBtn,
            onSuccess(data) {
                if (nameInput) {
                    nameInput.value = [
                        data.firstname + ",",
                        data.lastname_father + ",",
                        data.lastname_mom,
                    ]
                        .filter(Boolean)
                        .join(" ");
                    nameInput.style.borderColor = "rgba(160,185,0,0.5)";
                }
                if (phoneInput) phoneInput.value = data.phone ?? "";
                if (codInput) codInput.value = data.codstudent ?? "";
                dniInput.style.borderColor = "rgba(160,185,0,0.5)";
            },
        });

        // PASO 2 — Capture listener: validar ANTES de que el plugin dispare
        searchBtn.addEventListener(
            "click",
            (e) => {
                const val = dniInput.value.trim();
                if (!/^\d{8}$/.test(val)) {
                    e.stopImmediatePropagation(); // bloquea el listener del plugin
                    dniInput.style.borderColor = "rgba(239,68,68,0.5)";
                    dniInput.focus();
                    showError("El DNI debe tener 8 dígitos.");
                    return;
                }
                dniInput.style.borderColor = "#e2e8f0"; // reset antes de buscar
            },
            true,
        ); // ← capture = true, corre ANTES del listener jQuery del plugin

        // PASO 3 — Eliminar keyup automático que registró el plugin
        // (usamos setTimeout 0 para que corra después de que el plugin se init)
        setTimeout(() => {
            if (window.$ && typeof $(dniInput).off === "function") {
                $(dniInput).off("keyup");
            }
        }, 0);

        // PASO 4 — Enter dispara click (UX natural, sin auto-búsqueda)
        dniInput.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                searchBtn.click();
            }
        });

        // Limpiar borde rojo mientras escribe
        dniInput.addEventListener("input", () => {
            if (dniInput.style.borderColor === "rgba(239,68,68,0.5)") {
                dniInput.style.borderColor = "#e2e8f0";
            }
        });
    }

    // ── Búsqueda por nombre ───────────────────────────────────────────────────
    initNameSearch({
        nameSelector: `#student_name_${index}`,
        dniSelector: `#student_dni_${index}`,
        codSelector: `#student_cod_${index}`,
        onSuccess() {},
    });

    // ── Score: clampar entre 0 y 150 ─────────────────────────────────────────
    row.querySelector(".student-score")?.addEventListener(
        "change",
        function () {
            const v = parseFloat(this.value);
            if (!isNaN(v)) this.value = Math.min(150, Math.max(0, v));
        },
    );

    // ── Becas: estilos visuales ───────────────────────────────────────────────
    const SCHOLARSHIP_STYLES = {
        SB: { color: "#94a3b8", bg: "rgba(148,163,184,0.1)" },
        BM: { color: "#f59e0b", bg: "rgba(245,158,11,0.1)" },
        BC: { color: "rgb(20,80,200)", bg: "rgba(0,176,202,0.1)" },
    };

    row.querySelectorAll(".scholarship-option").forEach((label) => {
        label.addEventListener("click", () => {
            row.querySelectorAll(".scholarship-option").forEach((l) => {
                l.style.background = "#f8fafc";
                l.style.borderColor = "#e2e8f0";
            });
            const val = label.querySelector("input")?.value;
            const styles = SCHOLARSHIP_STYLES[val];
            if (styles) {
                label.style.background = styles.bg;
                label.style.borderColor = styles.color;
            }
        });
    });

    // Aplicar estilo a la beca ya marcada al cargar
    row.querySelector("input[type=radio]:checked")
        ?.closest(".scholarship-option")
        ?.click();

    // ── Quitar fila ───────────────────────────────────────────────────────────
    row.querySelector(".btn-remove-row")?.addEventListener("click", () => {
        row.remove();
        const countEl = document.getElementById("bulk-count-num");
        if (countEl)
            countEl.textContent =
                document.querySelectorAll(".student-row").length;
    });
}
