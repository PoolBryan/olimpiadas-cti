import initTomSelect from "../../plugins/tomselect";
import initDocumentSearch from "../../plugins/documentSearch";
import { showSuccess, showError } from "../../core/alert";

export default function () {
    const rowsBody = document.getElementById("rowsBody");
    const rowsEmpty = document.getElementById("rowsEmpty");
    if (!rowsBody) return;

    initTomSelect();

    let rowIndex = 0;

    function addRow(data = {}) {
        rowIndex++;
        const index = rowIndex;
        const tr = document.createElement("tr");
        tr.className = "row-participant";
        tr.style.borderBottom = "1px solid #f1f5f9";
        tr.dataset.resultId = data.coduniversity_result ?? "";

        tr.innerHTML = `
            <td class="px-4 py-2">
                <div class="relative">
                    <input type="text" id="row_dni_${index}" class="row-dni w-full h-9 pl-2.5 pr-9 text-xs rounded-md outline-none"
                        style="background:#f8fafc;border:1px solid ${data.dni ? "rgba(160,185,0,0.5)" : "#e2e8f0"};"
                        value="${data.dni ?? ""}" placeholder="DNI" maxlength="8" autocomplete="off">
                    <button type="button" id="btn_search_dni_${index}"
                        class="btn-search-dni absolute right-0.5 top-0.5 h-8 w-8 flex items-center justify-center rounded-md text-white transition-all active:scale-95"
                        style="background:rgb(20,80,200);" title="Buscar por DNI">
                        <span class="material-symbols-outlined text-[15px]">search</span>
                    </button>
                </div>
            </td>
            <td class="px-4 py-2">
                <input type="text" id="row_fullname_${index}" class="row-fullname w-full h-9 px-2.5 text-xs rounded-md outline-none"
                    style="background:#f8fafc;border:1px solid ${data.dni ? "rgba(160,185,0,0.5)" : "#e2e8f0"};" value="${data.fullname ?? ""}"
                    placeholder="Nombres, Ap. Paterno, Ap. Materno">
            </td>
            <td class="px-4 py-2">
                <input type="text" class="row-phone w-full h-9 px-2.5 text-xs rounded-md outline-none"
                    style="background:#f8fafc;border:1px solid #e2e8f0;" value="${data.phone ?? ""}" placeholder="Celular">
            </td>
            <td class="px-4 py-2">
                <input type="email" class="row-email w-full h-9 px-2.5 text-xs rounded-md outline-none"
                    style="background:#f8fafc;border:1px solid #e2e8f0;" value="${data.email ?? ""}" placeholder="correo@ejemplo.com">
            </td>
            <td class="px-4 py-2">
                <input type="number" step="0.01" min="0" max="150" class="row-score w-full h-9 px-2.5 text-xs rounded-md outline-none"
                    style="background:#f8fafc;border:1px solid #e2e8f0;" value="${data.score ?? ""}" placeholder="0.00">
            </td>
            <td class="px-4 py-2">
                <select class="row-scholarship w-full h-9 px-2 text-xs rounded-md outline-none" style="background:#f8fafc;border:1px solid #e2e8f0;">
                    <option value="SB" ${(data.type_scholarship ?? "SB") === "SB" ? "selected" : ""}>Sin beca</option>
                    <option value="BC" ${data.type_scholarship === "BC" ? "selected" : ""}>Beca completa</option>
                    <option value="BM" ${data.type_scholarship === "BM" ? "selected" : ""}>Media beca</option>
                </select>
            </td>
            <td class="px-4 py-2 text-center">
                <input type="checkbox" class="row-oe w-4 h-4 rounded outline-none cursor-pointer" ${data.oe ? "checked" : ""}
                    title="Participó en la Olimpiada Escolar">
            </td>
            <td class="px-4 py-2 text-center">
                <button type="button" class="btn-remove-row w-7 h-7 flex items-center justify-center rounded transition-all"
                    style="color:#94a3b8;">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </td>
        `;

        rowsBody.appendChild(tr);
        bindDniSearch(tr, index);
        updateEmptyState();
    }

    function updateEmptyState() {
        const hasRows = rowsBody.querySelectorAll(".row-participant").length > 0;
        rowsEmpty.classList.toggle("hidden", hasRows);
    }

    // ── Búsqueda por DNI (RENIEC), mismo endpoint que resultados escolares ──
    function bindDniSearch(row, index) {
        const dniInput = row.querySelector(`#row_dni_${index}`);
        const nameInput = row.querySelector(`#row_fullname_${index}`);
        const phoneInput = row.querySelector(".row-phone");
        const searchBtn = row.querySelector(`#btn_search_dni_${index}`);

        if (!dniInput || !nameInput || !searchBtn) return;

        initDocumentSearch({
            inputSelector: `#row_dni_${index}`,
            typeSelector: "#_dummy_type_select",
            btnSelector: searchBtn,
            onSuccess(data) {
                nameInput.value = [data.firstname, data.lastname_father, data.lastname_mom]
                    .filter(Boolean)
                    .join(", ");
                nameInput.style.borderColor = "rgba(160,185,0,0.5)";
                dniInput.style.borderColor = "rgba(160,185,0,0.5)";
                if (phoneInput && data.phone) phoneInput.value = data.phone;
            },
        });

        dniInput.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                searchBtn.click();
            }
        });
    }

    document.getElementById("btnAddRow")?.addEventListener("click", () => addRow());

    rowsBody.addEventListener("click", (e) => {
        const btn = e.target.closest(".btn-remove-row");
        if (!btn) return;
        btn.closest("tr")?.remove();
        updateEmptyState();
    });

    /* ===============================
       CARGAR EXISTENTES DEL CONTEXTO
    =============================== */
    document.getElementById("btnLoadContext")?.addEventListener("click", async () => {
        const codolympic = document.getElementById("codolympic")?.value;
        const codcareer = document.getElementById("codcareer")?.value;
        const codcycle = document.getElementById("codcycle")?.value;

        if (!codolympic || !codcareer || !codcycle) {
            showError("Selecciona olimpiada, carrera y ciclo primero");
            return;
        }

        try {
            const params = new URLSearchParams({ codolympic, codcareer, codcycle });
            const res = await fetch(`/university_result/by-context?${params.toString()}`, {
                headers: { Accept: "application/json" },
            });
            const data = await res.json();

            if (!data.success) {
                showError(data.message ?? "No se pudo cargar el contexto");
                return;
            }

            rowsBody.innerHTML = "";

            data.data.forEach((result) => {
                const person = result.person ?? {};
                addRow({
                    coduniversity_result: result.coduniversity_result,
                    dni: person.identify_number ?? "",
                    fullname: [person.firstname, person.lastname_father, person.lastname_mom]
                        .filter(Boolean)
                        .join(", "),
                    phone: person.phone ?? "",
                    email: person.email ?? "",
                    score: result.score,
                    type_scholarship: result.type_scholarship,
                    oe: result.participated_school_olympic ?? false,
                });
            });

            if (data.data.length === 0) {
                showSuccess("No había resultados previos para este contexto. Agrega filas nuevas.");
            } else {
                showSuccess(`${data.data.length} resultado(s) cargados`);
            }
        } catch (err) {
            showError("Error de conexión al cargar el contexto");
        }
    });

    /* ===============================
       GUARDAR
    =============================== */
    const btnSubmit = document.getElementById("btnSubmit");
    const btnSubmitText = document.getElementById("btnSubmitText");

    btnSubmit?.addEventListener("click", async () => {
        const codolympic = document.getElementById("codolympic")?.value;
        const codcareer = document.getElementById("codcareer")?.value;
        const codcycle = document.getElementById("codcycle")?.value;

        if (!codolympic || !codcareer || !codcycle) {
            showError("Selecciona olimpiada, carrera y ciclo");
            return;
        }

        const participants = Array.from(rowsBody.querySelectorAll(".row-participant")).map((tr) => ({
            coduniversity_result: tr.dataset.resultId || null,
            dni: tr.querySelector(".row-dni")?.value.trim() ?? "",
            fullname: tr.querySelector(".row-fullname")?.value.trim() ?? "",
            phone: tr.querySelector(".row-phone")?.value.trim() ?? "",
            email: tr.querySelector(".row-email")?.value.trim() ?? "",
            score: tr.querySelector(".row-score")?.value ?? "",
            type_scholarship: tr.querySelector(".row-scholarship")?.value ?? "SB",
            oe: tr.querySelector(".row-oe")?.checked ?? false,
        }));

        if (participants.length === 0) {
            showError("Agrega al menos una fila");
            return;
        }

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");

        btnSubmit.disabled = true;
        if (btnSubmitText) btnSubmitText.textContent = "Guardando...";

        try {
            const res = await fetch("/university_result/store", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                    Accept: "application/json",
                },
                body: JSON.stringify({ codolympic, codcareer, codcycle, participants }),
            });
            const data = await res.json();

            if (!data.success) {
                showError(data.message ?? "No se pudo guardar");
                return;
            }

            showSuccess(data.message);
            setTimeout(() => {
                window.location.href = "/university_result/list";
            }, 900);
        } catch (err) {
            showError("Error de conexión al guardar");
        } finally {
            btnSubmit.disabled = false;
            if (btnSubmitText) btnSubmitText.textContent = "Guardar resultados";
        }
    });

    updateEmptyState();
}
