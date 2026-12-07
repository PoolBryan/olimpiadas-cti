import TableEngine from "../../modules/table/TableEngine";
import { initPreviewModal } from "../../core/modal";
import initTomSelect from "../../plugins/tomselect";

export default function () {
    const selectedIds = new Set();
    let selectAllMode = false;

    const btnMassiveCarnet = document.getElementById("btnMassiveCarnet");
    const selectAllCheckbox = document.getElementById("selectAll");
    const selectAllMobile = document.getElementById("selectAllMobile");

    const filterPeriod = document.getElementById("filterPeriod");
    const filterCourse = document.getElementById("filterCourse");

    /* ===============================
       TABLE ENGINE
    =============================== */
    const table = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    const tableEngine = new TableEngine({
        baseUrl: "/enrollment",
        search: true,
        pagination: true,
        loading: true,

        extraParams: () => ({
            codperiod: filterPeriod?.value ?? "",
            codcourse: filterCourse?.value ?? "",
        }),

        config: {
            recordsPerPage: 10,
        },

        actions: {
            delete: {
                url: "/destroy",
                method: "DELETE",
                modal: "delete",
            },
            edit: {
                url: "/form",
                redirect: true,
            },
        },

        createRow(record) {
            const person = record.person ?? {};
            const logoPath = person.photo_url ?? "/img/women.webp";

            const fullName = [person.lastname_father, person.lastname_mom]
                .filter(Boolean)
                .join(" ");
            const carnetUrl = record.carnet_url ?? null;

            const courseBadges = record.enrollments
                .map(
                    (e) => `
            <span class="text-xs font-bold px-2 py-0.5 rounded truncate max-w-44"
                style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);"
                title="${e.course?.name ?? ""}">
                ${e.course ? `${e.course.code} - ${e.course.name}` : "—"}
            </span>`,
                )
                .join("");

            const checked = selectedIds.has(record.codstudent) ? "checked" : "";

            return `
                <tr style="border-bottom: 1px solid #f1f5f9;"
                    onmouseover="this.style.background='#f8fafc'"
                    onmouseout="this.style.background=''">
                     <td class="px-6 py-4 text-center">
                        <input type="checkbox" class="student-checkbox w-4 h-4" data-id="${record.codstudent}" ${checked}>
                    </td>
                    <td class="px-5 py-3 text-xs">
                        <div class="relative w-12 h-12 group/img">
                            <img src="${logoPath}" data-id="${person.codperson}" 
                                class="btn-preview w-full h-full object-cover rounded-md shadow-sm border-2 border-white group-hover/img:scale-110 transition-transform cursor-pointer"
                                alt="Foto">
                        </div>
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-600">
                        ${person.identify_number ?? "—"}
                    </td>

                    <td class="px-5 py-3 text-xs font-medium text-slate-700">
                        ${person.firstname ?? "—"} ${fullName}
                    </td>
                    
                    <td class="px-5 py-3 text-xs font-medium text-slate-700">
                        ${person.phone ?? "—"}
                    </td>

                    <td class="px-5 py-3">
                        <div class="flex flex-wrap gap-1.5">
                            ${courseBadges}
                        </div>
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-500">
                        ${record.period?.name ?? "—"}
                    </td>

                    <td class="px-5 py-3">
                        ${
                            carnetUrl
                                ? `<img src="${carnetUrl}"
                                class="w-10 h-14 object-cover rounded-lg cursor-pointer border border-slate-200 shadow-sm hover:scale-105 transition-transform"
                                data-carnet-url="${carnetUrl}">`
                                : `<span class="text-slate-300 text-[11px]">Sin carnet</span>`
                        }
                    </td>

                    <td class="px-5 py-3">
                        <div class="flex justify-center gap-1.5">
                            <button class="btn-edit w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color:#64748b"
                                onmouseover="this.style.background='rgba(20,80,200,0.08)';this.style.color='rgb(0,140,165)'"
                                onmouseout="this.style.background='';this.style.color='#64748b'"
                                data-id="${record.codstudent}" title="Editar">
                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                        </svg>
                            </button>
                            <button class="btn-delete w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color:#94a3b8"
                                onmouseover="this.style.background='rgba(239,68,68,0.08)';this.style.color='rgb(220,50,50)'"
                                onmouseout="this.style.background='';this.style.color='#94a3b8'"
                                data-id="${record.codstudent}" title="Eliminar todo">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                            </button>
                        </div>
                    </td>
                </tr>`;
        },

        createCard(record) {
            const person = record.person ?? {};
            const fullName = [person.lastname_father, person.lastname_mom]
                .filter(Boolean)
                .join(" ");
            const carnetUrl = record.carnet_url ?? null;

            const courseBadges = record.enrollments
                .map(
                    (e) => `
            <span class="text-xs font-bold px-2 py-0.5 rounded truncate w-44"
                style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);"
                title="${e.course?.name ?? ""}">
                ${e.course ? `${e.course.code} - ${e.course.name}` : "—"}
            </span>`,
                )
                .join("");

            const checked = selectedIds.has(record.codstudent) ? "checked" : "";

            return `
        <div class="relative bg-white border-b border-slate-100" data-id="${record.codstudent}">
            <div class="p-4">
                <div class="flex items-center gap-3">
                    <input type="checkbox" 
                                class="student-checkbox w-4 h-4 rounded accent-cyan-500 flex-shrink-0" 
                                data-id="${record.codstudent}" ${checked}>
                    ${
                        carnetUrl
                            ? `<img src="${carnetUrl}"
                            class="w-12 h-16 rounded-xl object-cover border-2 border-slate-100 shadow-sm flex-shrink-0 cursor-pointer"
                            data-carnet-url="${carnetUrl}">`
                            : `<div class="w-12 h-16 rounded-xl flex-shrink-0 flex items-center justify-center bg-slate-100">
                            <span class="material-symbols-outlined text-slate-300 text-[20px]">badge</span>
                           </div>`
                    }
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-800 truncate">
                            ${person.firstname ?? "—"} ${fullName}
                        </p>
                        <p class="text-xs text-slate-400 mt-0.5">DNI: ${person.identify_number ?? "—"}</p>
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            ${courseBadges}
                        </div>
                        <p class="text-[10px] text-slate-300 mt-1">${record.period?.name ?? "—"}</p>
                    </div>
                </div>

                <div class="border-t border-slate-100 mt-3 pt-3 flex gap-2">
                    <button class="btn-edit flex-1 flex items-center justify-center gap-1.5 py-1.5 px-3 rounded-lg text-xs font-semibold transition-all"
                        style="background: rgba(99,102,241,0.10); color: rgb(79,70,229);"
                        data-id="${record.codstudent}">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/>
                        </svg>
                        Editar
                    </button>
                    <button class="btn-delete flex items-center justify-center py-1.5 px-3 rounded-lg transition-all"
                        style="background: rgba(239,68,68,0.08); color: rgb(220,50,50);"
                        data-id="${record.codstudent}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>`;
        },
    });

    /* ===============================
       FUNCIONES CHECKBOX
    =============================== */

    function toggleSelectAll(isChecked) {
        const total = tableEngine.totalRecords;

        if (isChecked) {
            const visible =
                document.querySelectorAll(".student-checkbox").length;

            if (visible < total) {
                showSelectAllNotice(visible, total);
            }

            document.querySelectorAll(".student-checkbox").forEach((cb) => {
                cb.checked = true;
                selectedIds.add(cb.dataset.id);
            });
        } else {
            selectedIds.clear();

            document.querySelectorAll(".student-checkbox").forEach((cb) => {
                cb.checked = false;
            });

            selectAllMode = false;

            document
                .querySelector("#tableContainer .select-all-notice")
                ?.remove();
        }

        updateMassiveButton();
    }

    function showSelectAllNotice(visible, total) {
        document.querySelector("#tableContainer .select-all-notice")?.remove();

        const notice = document.createElement("div");

        notice.className =
            "select-all-notice bg-blue-50 border border-blue-200 text-sm p-3 rounded mb-3"; // ✅ clase identificadora

        notice.innerHTML = `
        Has seleccionado <b>${visible}</b> estudiantes.
        <button id="selectAllResults"
        class="text-blue-600 font-semibold ml-2">
        Seleccionar los ${total} resultados
        </button>
    `;

        const container = document.querySelector("#tableContainer");

        container.prepend(notice);

        document
            .getElementById("selectAllResults")
            .addEventListener("click", () => {
                selectAllMode = true;
                selectedIds.clear();

                notice.innerHTML = `Todos los <b>${total}</b> estudiantes han sido seleccionados.`;

                updateMassiveButton();
            });
    }

    /* ===============================
       CHECKBOX INDIVIDUAL
    =============================== */

    document.addEventListener("change", function (e) {
        if (e.target.classList.contains("student-checkbox")) {
            const id = e.target.dataset.id;

            if (selectAllMode) {
                return;
            }

            if (e.target.checked) {
                selectedIds.add(id);
            } else {
                selectedIds.delete(id);
            }

            updateMassiveButton();
        }
    });

    /* ===============================
       SELECT ALL DESKTOP
    =============================== */

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener("change", function () {
            toggleSelectAll(this.checked);

            if (selectAllMobile) {
                selectAllMobile.checked = this.checked;
            }
        });
    }

    /* ===============================
       SELECT ALL MOBILE
    =============================== */

    if (selectAllMobile) {
        selectAllMobile.addEventListener("change", function () {
            toggleSelectAll(this.checked);

            if (selectAllCheckbox) {
                selectAllCheckbox.checked = this.checked;
            }
        });
    }

    const btnRegenerateCarnets = document.getElementById(
        "btnRegenerateCarnets",
    );

    function updateMassiveButton() {
        if (!btnMassiveCarnet) return;

        if (selectAllMode) {
            btnMassiveCarnet.disabled = false;
            if (btnRegenerateCarnets) btnRegenerateCarnets.disabled = false;
            return;
        }

        const hasSelection = selectedIds.size > 0;
        btnMassiveCarnet.disabled = !hasSelection;
        if (btnRegenerateCarnets) btnRegenerateCarnets.disabled = !hasSelection;
    }

    /* ===============================
       CARNET INDIVIDUAL
    =============================== */

    document.addEventListener("click", function (e) {
        if (e.target.closest(".btn-carnet")) {
            const id = e.target.closest(".btn-carnet").dataset.id;

            window.open(`/enrollment/carnet/${id}`, "_blank");
        }
    });

    /* ===============================
       CARNET MASIVO
    =============================== */
    btnMassiveCarnet?.addEventListener("click", function () {
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "/enrollment/carnet-masivo";
        form.target = "_blank";

        const token = document
            .querySelector('meta[name="csrf-token"]')
            .getAttribute("content");

        const csrfInput = document.createElement("input");
        csrfInput.type = "hidden";
        csrfInput.name = "_token";
        csrfInput.value = token;

        form.appendChild(csrfInput);

        if (selectAllMode) {
            const selectAllInput = document.createElement("input");
            selectAllInput.type = "hidden";
            selectAllInput.name = "select_all";
            selectAllInput.value = 1;
            form.appendChild(selectAllInput);

            // 🔎 BÚSQUEDA
            const searchInput = document.querySelector("#searchInput");
            if (searchInput?.value) {
                const search = document.createElement("input");
                search.type = "hidden";
                search.name = "search";
                search.value = searchInput.value;
                form.appendChild(search);
            }

            // 🎓 FILTRO CURSO  ← AGREGAR ESTO
            if (filterCourse?.value) {
                const course = document.createElement("input");
                course.type = "hidden";
                course.name = "codcourse";
                course.value = filterCourse.value;
                form.appendChild(course);
            }

            // 📅 FILTRO PERIODO  ← AGREGAR ESTO
            if (filterPeriod?.value) {
                const period = document.createElement("input");
                period.type = "hidden";
                period.name = "codperiod";
                period.value = filterPeriod.value;
                form.appendChild(period);
            }
        } else {
            const idsInput = document.createElement("input");
            idsInput.type = "hidden";
            idsInput.name = "ids";
            idsInput.value = JSON.stringify(Array.from(selectedIds));

            form.appendChild(idsInput);
        }

        document.body.appendChild(form);
        form.submit();
    });

    /* ===============================
       REGENERAR CARNETS
    =============================== */
    btnRegenerateCarnets?.addEventListener("click", async function () {
        const modal = document.getElementById("regenerateModal");
        const modalContent = modal?.querySelector(".modal-regen-content");
        const stateLoading = document.getElementById("regenStateLoading");
        const stateResult = document.getElementById("regenStateResult");

        if (!modal) return;

        // Mostrar modal en estado cargando
        stateLoading?.classList.remove("hidden");
        stateResult?.classList.add("hidden");
        modal.classList.remove("opacity-0", "pointer-events-none");
        modalContent?.classList.remove("scale-95", "opacity-0");

        const token = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content");

        const body = new URLSearchParams();
        body.append("_token", token);

        if (selectAllMode) {
            body.append("select_all", "1");
            const search = document.querySelector("#searchInput")?.value;
            if (search) body.append("search", search);
            if (filterCourse?.value)
                body.append("codcourse", filterCourse.value);
            if (filterPeriod?.value)
                body.append("codperiod", filterPeriod.value);
        } else {
            body.append("ids", JSON.stringify(Array.from(selectedIds)));
        }

        try {
            const resp = await fetch("/enrollment/regenerar-carnets", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                },
                body: body.toString(),
            });

            const data = await resp.json();

            // Cambiar a estado resultado
            stateLoading?.classList.add("hidden");
            stateResult?.classList.remove("hidden");

            const ok = data.ok ?? 0;
            const failed = data.failed ?? [];
            const total = data.total ?? 0;

            document.getElementById("regenOkCount").textContent = ok;
            document.getElementById("regenFailCount").textContent =
                failed.length;
            document.getElementById("regenResultSub").textContent =
                `${total} seleccionados en total`;

            const iconEl = document.getElementById("regenResultIcon");
            const symbolEl = document.getElementById("regenResultIconSymbol");
            const titleEl = document.getElementById("regenResultTitle");

            if (failed.length === 0) {
                iconEl.style.background = "#f0fdf4";
                symbolEl.style.color = "#22c55e";
                symbolEl.textContent = "check_circle";
                titleEl.textContent = "¡Todo regenerado correctamente!";
            } else if (ok === 0) {
                iconEl.style.background = "#fff7ed";
                symbolEl.style.color = "rgb(245,158,11)";
                symbolEl.textContent = "error";
                titleEl.textContent = "No se pudo regenerar ninguno";
            } else {
                iconEl.style.background = "#fff7ed";
                symbolEl.style.color = "rgb(245,158,11)";
                symbolEl.textContent = "warning";
                titleEl.textContent = "Proceso completado con errores";
            }

            const errorList = document.getElementById("regenErrorList");
            if (failed.length > 0 && errorList) {
                errorList.classList.remove("hidden");
                errorList.innerHTML = failed
                    .map(
                        (f) =>
                            `<div class="mb-1">• <b>${f.name ?? f.id}</b>: ${f.reason}</div>`,
                    )
                    .join("");
            } else if (errorList) {
                errorList.classList.add("hidden");
            }

            // Recargar tabla para reflejar nuevos carnets
            if (ok > 0) tableEngine.loadRecords();
        } catch (err) {
            stateLoading?.classList.add("hidden");
            stateResult?.classList.remove("hidden");

            document.getElementById("regenOkCount").textContent = 0;
            document.getElementById("regenFailCount").textContent = "—";
            document.getElementById("regenResultTitle").textContent =
                "Error de conexión";
            document.getElementById("regenResultSub").textContent =
                err.message ?? "Intenta de nuevo";

            const iconEl = document.getElementById("regenResultIcon");
            const symbolEl = document.getElementById("regenResultIconSymbol");
            iconEl.style.background = "#fef2f2";
            symbolEl.style.color = "rgb(220,50,50)";
            symbolEl.textContent = "error";
        }
    });

    document
        .getElementById("btnCloseRegenModal")
        ?.addEventListener("click", () => {
            const modal = document.getElementById("regenerateModal");
            const modalContent = modal?.querySelector(".modal-regen-content");
            modal?.classList.add("opacity-0", "pointer-events-none");
            modalContent?.classList.add("scale-95", "opacity-0");
        });

    /* ===============================
       FILTROS
    =============================== */
    filterPeriod?.addEventListener("change", () => tableEngine.loadRecords());
    filterCourse?.addEventListener("change", () => tableEngine.loadRecords());

    /* ===============================
       PREVIEW CARNET
    =============================== */
    document.addEventListener("click", function (e) {
        const trigger = e.target.closest("[data-carnet-url]");
        if (!trigger) return;

        const url = trigger.dataset.carnetUrl;
        const previewImg = document.getElementById("previewImg");
        const previewModal = document.getElementById("previewModal");

        if (previewImg && previewModal) {
            previewImg.src = url;
            previewModal.classList.remove("hidden");
        }
    });

    document
        .getElementById("closePreviewModal")
        ?.addEventListener("click", () => {
            document.getElementById("previewModal")?.classList.add("hidden");
            const img = document.getElementById("previewImg");
            if (img) img.src = "";
        });

    /* ===============================
       EXPORTAR
    =============================== */
    function buildExportUrl(base) {
        const params = new URLSearchParams();
        const period = filterPeriod?.value;
        const course = filterCourse?.value;
        const keyword = document.getElementById("searchInput")?.value;

        if (period) params.set("codperiod", period);
        if (course) params.set("codcourse", course);
        if (keyword) params.set("keyword", keyword);

        return `${base}?${params.toString()}`;
    }

    document
        .getElementById("btn-export-excel")
        ?.addEventListener("click", () => {
            window.location.href = buildExportUrl("/enrollment/export/excel");
        });

    document.getElementById("btn-export-pdf")?.addEventListener("click", () => {
        window.location.href = buildExportUrl("/enrollment/export/pdf");
    });

    document.getElementById("btn-export-pdf")?.addEventListener("click", () => {
        const params = new URLSearchParams();
        const period = filterPeriod?.value;
        const course = filterCourse?.value;
        const keyword = document.getElementById("searchInput")?.value;

        if (period) params.set("codperiod", period);
        if (course) params.set("codcourse", course);
        if (keyword) params.set("keyword", keyword);

        window.location.href = `/enrollment/export/pdf?${params.toString()}`;
    });

    /* ===============================
       DROPDOWNS DE ACCIONES (Reportes / Carnets)
    =============================== */
    function initActionDropdown(triggerId, menuId) {
        const trigger = document.getElementById(triggerId);
        const menu = document.getElementById(menuId);
        if (!trigger || !menu) return;

        const chevron = trigger.querySelector(".action-dropdown-chevron");

        const closeMenu = () => {
            menu.classList.add("hidden");
            if (chevron) chevron.style.transform = "";
        };

        trigger.addEventListener("click", (e) => {
            e.stopPropagation();
            const willOpen = menu.classList.contains("hidden");

            document.querySelectorAll(".action-dropdown-menu").forEach((m) => {
                if (m !== menu) m.classList.add("hidden");
            });
            document
                .querySelectorAll(".action-dropdown-chevron")
                .forEach((c) => {
                    if (c !== chevron) c.style.transform = "";
                });

            menu.classList.toggle("hidden", !willOpen);
            if (chevron)
                chevron.style.transform = willOpen ? "rotate(180deg)" : "";
        });

        menu.addEventListener("click", () => closeMenu());
        document.addEventListener("click", (e) => {
            if (!trigger.contains(e.target) && !menu.contains(e.target))
                closeMenu();
        });
    }

    initActionDropdown("btnToggleReportes", "menuReportes");
    initActionDropdown("btnToggleCarnets", "menuCarnets");

    /* ===============================
       INIT
    =============================== */
    initPreviewModal();
    initTomSelect();
}
