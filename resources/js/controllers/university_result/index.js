import TableEngine from "../../modules/table/TableEngine";
import { setupDeleteModal } from "../../core/modal";
import { showSuccess, showError } from "../../core/alert";

export default function () {
    const table = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    const filterOlympic = document.getElementById("filterOlympic");
    const filterCareer = document.getElementById("filterCareer");
    const filterCycle = document.getElementById("filterCycle");

    const scholarshipLabels = { SB: "Sin beca", BC: "Beca completa", BM: "Media beca" };

    const tableEngine = new TableEngine({
        baseUrl: "/university_result",
        search: true,
        pagination: true,
        loading: true,

        extraParams: () => ({
            olympic: filterOlympic?.value ?? "",
            career: filterCareer?.value ?? "",
            cycle: filterCycle?.value ?? "",
        }),

        config: { recordsPerPage: 10 },

        actions: {
            delete: { url: "/destroy", method: "DELETE", modal: "delete" },
        },

        createRow(record) {
            const person = record.person ?? {};
            const fullName = [person.lastname_father, person.lastname_mom]
                .filter(Boolean)
                .join(" ");

            return `
                <tr style="border-bottom: 1px solid #f1f5f9; transition: background .1s;"
                    onmouseover="this.style.background='#f8fafc'"
                    onmouseout="this.style.background=''">

                    <td class="px-5 py-3 text-xs text-center font-bold text-slate-600">
                        ${record.position ?? "-"}
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-600">
                        ${person.identify_number ?? "—"}
                    </td>

                    <td class="px-5 py-3 text-xs font-medium text-slate-700">
                        ${person.firstname ?? "—"} ${fullName}
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-500">
                        ${record.career?.name_large ?? "—"}
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-500">
                        ${record.cycle?.name_large ?? "—"}
                    </td>

                    <td class="px-5 py-3 text-xs text-center font-bold">
                        ${record.score ?? "-"}
                    </td>

                    <td class="px-5 py-3 text-xs text-center">
                        ${scholarshipLabels[record.type_scholarship] ?? "-"}
                    </td>

                    <td class="px-5 py-3">
                        <div class="flex justify-center gap-1.5">
                            ${
                                ["BC", "BM"].includes(record.type_scholarship)
                                    ? `<button class="btn-send-email w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #94a3b8;"
                                onmouseover="this.style.background='rgba(20,80,200,0.08)'; this.style.color='rgb(20,80,200)';"
                                onmouseout="this.style.background=''; this.style.color='#94a3b8';"
                                data-id="${record.coduniversity_result}"
                                data-name="${person.firstname ?? ""} ${fullName}"
                                data-email="${person.email ?? ""}"
                                data-scholarship="${scholarshipLabels[record.type_scholarship] ?? ""}"
                                title="Enviar correo de ganador">
                                <span class="material-symbols-outlined text-[16px]">mail</span>
                            </button>`
                                    : ""
                            }
                            <button class="btn-delete w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #94a3b8;"
                                onmouseover="this.style.background='rgba(239,68,68,0.08)'; this.style.color='rgb(220,50,50)';"
                                onmouseout="this.style.background=''; this.style.color='#94a3b8';"
                                data-id="${record.coduniversity_result}" title="Eliminar">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </td>

                </tr>
            `;
        },

        createCard(record) {
            const person = record.person ?? {};
            const fullName = [person.lastname_father, person.lastname_mom]
                .filter(Boolean)
                .join(" ");

            return `
                <div class="relative bg-white border-b border-slate-100" data-id="${record.coduniversity_result}">
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate">
                                    ${person.firstname ?? "—"} ${fullName}
                                </p>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    DNI: ${person.identify_number ?? "—"}
                                </p>
                                <div class="flex items-center gap-1.5 mt-1.5">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded" style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);">
                                        ${record.career?.name_large ?? "—"}
                                    </span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full" style="background: rgba(99,102,241,0.10); color: rgb(79,70,229);">
                                        ${record.cycle?.name_large ?? "—"}
                                    </span>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <p class="text-lg font-black text-slate-700">${record.score ?? "-"}</p>
                                <p class="text-[10px] text-slate-400">Pos. ${record.position ?? "-"}</p>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 mt-3 pt-3 flex items-center justify-between">
                            <span class="text-xs text-slate-500">${scholarshipLabels[record.type_scholarship] ?? "-"}</span>
                            <div class="flex items-center gap-1.5">
                                ${
                                    ["BC", "BM"].includes(record.type_scholarship)
                                        ? `<button class="btn-send-email flex items-center justify-center py-1.5 px-3 rounded-lg transition-all"
                                    style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);"
                                    data-id="${record.coduniversity_result}"
                                    data-name="${person.firstname ?? ""} ${fullName}"
                                    data-email="${person.email ?? ""}"
                                    data-scholarship="${scholarshipLabels[record.type_scholarship] ?? ""}">
                                    <span class="material-symbols-outlined text-[16px]">mail</span>
                                </button>`
                                        : ""
                                }
                                <button class="btn-delete flex items-center justify-center py-1.5 px-3 rounded-lg transition-all"
                                    style="background: rgba(239,68,68,0.08); color: rgb(220,50,50);"
                                    data-id="${record.coduniversity_result}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        },
    });

    /* ===============================
       FILTROS
    =============================== */
    filterOlympic?.addEventListener("change", () => tableEngine.loadRecords());
    filterCareer?.addEventListener("change", () => tableEngine.loadRecords());
    filterCycle?.addEventListener("change", () => tableEngine.loadRecords());

    /* ===============================
       EXPORTAR
    =============================== */
    function buildExportUrl(base) {
        const params = new URLSearchParams();
        if (filterOlympic?.value) params.set("olympic", filterOlympic.value);
        if (filterCareer?.value) params.set("career", filterCareer.value);
        if (filterCycle?.value) params.set("cycle", filterCycle.value);
        return `${base}?${params.toString()}`;
    }

    document.getElementById("btn-export-pdf")?.addEventListener("click", () => {
        window.location.href = buildExportUrl("/university_result/export/pdf");
    });
    document.getElementById("btn-export-excel")?.addEventListener("click", () => {
        window.location.href = buildExportUrl("/university_result/export/excel");
    });
    document.getElementById("btn-export-scholarships-excel")?.addEventListener("click", () => {
        window.location.href = buildExportUrl("/university_result/export/scholarships-excel");
    });

    /* ===============================
       DROPDOWN EXPORTAR
    =============================== */
    (function initExportDropdown() {
        const trigger = document.getElementById("btnToggleExport");
        const menu = document.getElementById("menuExport");
        if (!trigger || !menu) return;

        const chevron = trigger.querySelector(".action-dropdown-chevron");
        const closeMenu = () => {
            menu.classList.add("hidden");
            if (chevron) chevron.style.transform = "";
        };

        trigger.addEventListener("click", (e) => {
            e.stopPropagation();
            const willOpen = menu.classList.contains("hidden");
            menu.classList.toggle("hidden", !willOpen);
            if (chevron) chevron.style.transform = willOpen ? "rotate(180deg)" : "";
        });

        menu.addEventListener("click", () => closeMenu());
        document.addEventListener("click", (e) => {
            if (!trigger.contains(e.target) && !menu.contains(e.target)) closeMenu();
        });
    })();

    setupDeleteModal();

    /* ===============================
       ENVIAR CORREO DE GANADOR
    =============================== */
    (function initSendEmailModal() {
        const modal = document.getElementById("sendEmailModal");
        const nameEl = document.getElementById("sendEmailStudentName");
        const scholarshipEl = document.getElementById("sendEmailScholarship");
        const addressBox = document.getElementById("sendEmailAddressBox");
        const warningEl = document.getElementById("sendEmailNoAddressWarning");
        const btnCancel = document.getElementById("btnCancelSendEmail");
        const btnConfirm = document.getElementById("btnConfirmSendEmail");
        const btnConfirmText = document.getElementById("btnConfirmSendEmailText");

        if (!modal || !btnConfirm) return;

        let currentId = null;

        function openModal() {
            modal.classList.remove("opacity-0", "pointer-events-none");
            modal
                .querySelector(".modal-content")
                ?.classList.remove("scale-95", "opacity-0");
        }

        function closeModal() {
            modal.classList.add("opacity-0", "pointer-events-none");
            modal
                .querySelector(".modal-content")
                ?.classList.add("scale-95", "opacity-0");
        }

        document.addEventListener("click", (e) => {
            const btn = e.target.closest(".btn-send-email");
            if (!btn) return;

            currentId = btn.dataset.id;
            const email = btn.dataset.email ?? "";

            nameEl.textContent = btn.dataset.name?.trim() || "Este estudiante";
            scholarshipEl.textContent = btn.dataset.scholarship ?? "beca";

            if (email) {
                addressBox.textContent = email;
                addressBox.classList.remove("hidden");
                warningEl.classList.add("hidden");
                btnConfirm.disabled = false;
                btnConfirm.style.opacity = "";
            } else {
                addressBox.textContent = "—";
                warningEl.classList.remove("hidden");
                btnConfirm.disabled = true;
                btnConfirm.style.opacity = "0.5";
            }

            openModal();
        });

        btnCancel?.addEventListener("click", closeModal);

        btnConfirm.addEventListener("click", async () => {
            if (!currentId) return;

            const token = document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute("content");

            btnConfirm.disabled = true;
            if (btnConfirmText) btnConfirmText.textContent = "Enviando...";

            try {
                const res = await fetch(`/university_result/send-email/${currentId}`, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": token,
                        Accept: "application/json",
                    },
                });
                const data = await res.json();

                if (!data.success) {
                    showError(data.message ?? "No se pudo enviar el correo");
                    return;
                }

                showSuccess(data.message);
                closeModal();
            } catch (err) {
                showError("Error de conexión al enviar el correo");
            } finally {
                btnConfirm.disabled = false;
                if (btnConfirmText) btnConfirmText.textContent = "Enviar correo";
            }
        });
    })();
}
