import http from "../../core/https.js";
import { showSuccess, showError } from "../../core/alert";

export default function () {
    const courseSelect     = document.getElementById("courseSelect");
    const modulesBody      = document.getElementById("modulesBody");
    const modulesTableWrap = document.getElementById("modulesTableWrap");
    const moduleEmptyState = document.getElementById("moduleEmptyState");
    const modulesLoading   = document.getElementById("modulesLoading");
    const moduleCount      = document.getElementById("moduleCount");
    const btnAddRow        = document.getElementById("btnAddRow");
    const mainForm         = document.getElementById("mainForm");
    const btnSubmit        = document.getElementById("btnSubmit");
    const btnSubmitText    = document.getElementById("btnSubmitText");

    if (!mainForm) return;

    let rowIndex = 0;

    // Inicializar rowIndex desde filas ya renderizadas (modo edición server-side)
    document.querySelectorAll(".module-row").forEach(() => rowIndex++);
    updateCount();

    // Cambio de curso → cargar módulos via AJAX
    courseSelect?.addEventListener("change", function () {
        const codcourse = this.value;
        if (!codcourse) { showEmpty(); return; }
        loadModules(codcourse);
    });

    async function loadModules(codcourse) {
        showLoading();
        try {
            const { data } = await http.get(`/course_module/modules/${codcourse}`);
            modulesBody.innerHTML = "";
            rowIndex = 0;

            if (data.data.length === 0) {
                addRow(); // fila vacía por defecto
            } else {
                data.data.forEach((mod) => addRow(mod));
            }
            showTable();
        } catch {
            showError("No se pudieron cargar los módulos");
            showEmpty();
        }
    }

    function addRow(mod = null) {
        const idx    = rowIndex++;
        const id     = mod?.codcourse_module ?? "";
        const name   = mod?.name ?? "";
        const order  = mod?.order ?? rowIndex;
        const status = mod?.status ?? "A";

        const tr = document.createElement("tr");
        tr.className = "module-row";
        tr.dataset.index = idx;
        tr.style.borderBottom = "1px solid #f1f5f9";

        tr.innerHTML = `
            <td class="px-4 py-2 text-xs text-slate-400 font-medium row-num">${idx + 1}</td>
            <td class="px-3 py-2">
                <input type="hidden" name="modules[${idx}][codcourse_module]" value="${id}">
                <input type="text"
                    name="modules[${idx}][name]"
                    value="${escHtml(name)}"
                    placeholder="Nombre del módulo"
                    maxlength="100"
                    class="w-full h-9 px-3 text-sm text-slate-700 rounded-md outline-none transition-all duration-200"
                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                    onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.08)';"
                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                <span class="error-message hidden text-[11px] font-medium text-red-500"
                    data-error-for="modules.${idx}.name"></span>
            </td>
            <td class="px-3 py-2">
                <input type="number"
                    name="modules[${idx}][order]"
                    value="${order}"
                    min="1" max="99"
                    class="w-full h-9 px-2 text-sm text-center text-slate-700 rounded-md outline-none transition-all duration-200"
                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                    onfocus="this.style.borderColor='rgba(0,176,202,0.5)'; this.style.boxShadow='0 0 0 3px rgba(0,176,202,0.08)';"
                    onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
            </td>
            <td class="px-3 py-2">
                <select name="modules[${idx}][status]"
                    class="w-full h-9 px-2 text-xs text-slate-700 rounded-md outline-none cursor-pointer transition-all"
                    style="background: #f8fafc; border: 1px solid #e2e8f0;"
                    onfocus="this.style.borderColor='rgba(0,176,202,0.5)';"
                    onblur="this.style.borderColor='#e2e8f0';">
                    <option value="A" ${status === "A" ? "selected" : ""}>Activo</option>
                    <option value="I" ${status === "I" ? "selected" : ""}>Inactivo</option>
                </select>
            </td>
            <td class="px-3 py-2 text-center">
                <button type="button"
                    class="btn-remove-row w-7 h-7 rounded-md flex items-center justify-center mx-auto transition-all"
                    style="color: #cbd5e1; border: 1px solid #e2e8f0;"
                    onmouseover="this.style.color='rgb(220,50,50)'; this.style.borderColor='rgba(220,50,50,0.3)'; this.style.background='rgba(220,50,50,0.04)';"
                    onmouseout="this.style.color='#cbd5e1'; this.style.borderColor='#e2e8f0'; this.style.background='';">
                    <span class="material-symbols-outlined text-[14px]">delete</span>
                </button>
            </td>
        `;

        modulesBody.appendChild(tr);
        updateCount();
    }

    // Eliminar fila con delegación de eventos
    modulesBody?.addEventListener("click", (e) => {
        const btn = e.target.closest(".btn-remove-row");
        if (!btn) return;
        btn.closest("tr").remove();
        renumberRows();
        updateCount();
    });

    function renumberRows() {
        modulesBody.querySelectorAll(".module-row .row-num").forEach((el, i) => {
            el.textContent = i + 1;
        });
    }

    btnAddRow?.addEventListener("click", () => {
        const order = modulesBody.querySelectorAll(".module-row").length + 1;
        addRow({ order });
        modulesBody.querySelector(".module-row:last-child input[type='text']")?.focus();
    });

    // Submit
    mainForm.addEventListener("submit", async (e) => {
        e.preventDefault();

        const codcourse = courseSelect?.value;
        if (!codcourse) {
            showError("Selecciona un curso primero");
            courseSelect?.focus();
            return;
        }

        const rows = modulesBody.querySelectorAll(".module-row");
        if (rows.length === 0) {
            showError("Agrega al menos un módulo");
            return;
        }

        // Validar nombres vacíos
        let hasEmpty = false;
        rows.forEach((row) => {
            const input = row.querySelector("input[type='text']");
            if (!input?.value.trim()) {
                input.style.borderColor = "rgba(220,50,50,0.6)";
                input.style.boxShadow   = "0 0 0 3px rgba(220,50,50,0.08)";
                hasEmpty = true;
            }
        });
        if (hasEmpty) {
            showError("Completa el nombre de todos los módulos");
            return;
        }

        setLoading(true);
        clearErrors();

        try {
            const formData = new FormData(mainForm);
            const { data } = await http.post(`/course_module/store/${codcourse}`, formData);

            if (data.success) {
                showSuccess(data.message ?? "Módulos guardados correctamente");
                setTimeout(() => (window.location.href = "/course_module/list"), 1200);
            } else {
                showError(data.message ?? "Error al guardar");
            }
        } catch (error) {
            if (error.response?.status === 422) {
                handleValidationErrors(error.response.data.errors);
            }
        } finally {
            setLoading(false);
        }
    });

    function showEmpty() {
        if (moduleEmptyState?.classList.contains("hidden"))
            moduleEmptyState.classList.replace("hidden", "flex");
        modulesTableWrap?.classList.add("hidden");
        modulesLoading?.classList.add("hidden");
    }

    function showLoading() {
        if (moduleEmptyState?.classList.contains("flex"))
            moduleEmptyState.classList.replace("flex", "hidden");
        modulesTableWrap?.classList.add("hidden");
        modulesLoading?.classList.remove("hidden");
    }

    function showTable() {
        modulesLoading?.classList.add("hidden");
        if (moduleEmptyState?.classList.contains("flex"))
            moduleEmptyState.classList.replace("flex", "hidden");
        modulesTableWrap?.classList.remove("hidden");
    }

    function updateCount() {
        if (!moduleCount) return;
        const n = modulesBody.querySelectorAll(".module-row").length;
        moduleCount.textContent = `${n} ${n === 1 ? "módulo" : "módulos"}`;
    }

    function setLoading(state) {
        if (btnSubmit)     btnSubmit.disabled = state;
        if (btnSubmitText) btnSubmitText.textContent = state ? "Guardando..." : "Guardar módulos";
    }

    function clearErrors() {
        document.querySelectorAll(".error-message").forEach((el) => {
            el.classList.add("hidden");
            el.textContent = "";
        });
    }

    function handleValidationErrors(errors) {
        clearErrors();
        Object.entries(errors).forEach(([field, messages]) => {
            const span = document.querySelector(`.error-message[data-error-for="${field}"]`);
            if (span) { span.textContent = messages[0]; span.classList.remove("hidden"); }
        });
        showError("Corrige los errores del formulario");
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;");
    }
}
