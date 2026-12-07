import TableEngine from "../../modules/table/TableEngine";
import { setTomSelectOptions } from "../../plugins/tomselect";
import {
    openPdfGeneratingModal,
    closePdfGeneratingModal,
} from "../../core/modal";
import registerPageActions from "./actions";

export default function () {
    const olympicFilter = document.getElementById("olympicFilter");
    const schoolFilter = document.getElementById("schoolFilter");
    const gradeFilter = document.getElementById("gradeFilter");
    const sectionFilter = document.getElementById("sectionFilter");
    const scholarshipFilter = document.getElementById("scholarshipFilter"); // NUEVO

    const btnToggleFilters = document.getElementById("btn-toggle-filters");
    const filtersRow = document.getElementById("filters-row");
    const btnClearFilters = document.getElementById("btn-clear-filters");

    const table = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    const tableEngine = new TableEngine({
        baseUrl: "/scholarship_recipient",
        search: true,
        pagination: true,
        loading: true,

        config: {
            recordsPerPage: 10,
        },

        extraParams: () => ({
            olympic: olympicFilter?.value ?? "",
            school: schoolFilter?.value ?? "",
            grade: gradeFilter?.value ?? "",
            section: sectionFilter?.value ?? "",
            scholarship: scholarshipFilter?.value ?? "", // NUEVO
        }),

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
            const person = record.student?.person;
            const fullName = [
                person?.firstname,
                person?.lastname_father,
                person?.lastname_mom,
            ]
                .filter(Boolean)
                .join(" ");

            const school = record.olympic_school?.school?.name ?? "-";
            const grade = record.grade?.name_large ?? "-";
            const section = record.section?.name_large ?? "-";
            const level = record.grade.level?.name_large ?? "-";

            const schBadge = buildScholarshipBadge(record.type_scholarship);

            return `
                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.1s;"
                    onmouseover="this.style.background='#f8fafc'"
                    onmouseout="this.style.background=''">

                    <td class="px-5 py-3 text-xs text-slate-500">
                        ${person?.identify_number ?? "-"}
                    </td>

                    <td class="px-5 py-3 text-xs font-medium text-slate-700 capitalize">
                        ${fullName || "-"}
                    </td>
                       <td class="px-5 py-3 text-xs font-medium text-slate-700 capitalize">
                        ${person?.phone ? "51" + person.phone : "-"}
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-500">
                        ${school}
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-800">
                        <div class="font-semibold capitalize">
                            ${grade} · ${section}
                        </div>
                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] text-slate-600 bg-slate-200 rounded">
                            ${level}
                        </span>
                    </td>


                    <td class="px-5 py-3 text-center">
                        ${schBadge}
                    </td>

                    <td class="px-5 py-3">
                        <div class="flex justify-center gap-1.5">
                            <button type="button" class="btn-pdf w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #64748b;"
                                onmouseover="this.style.background='rgba(220,50,50,0.08)'; this.style.color='rgb(220,50,50)';"
                                onmouseout="this.style.background=''; this.style.color='#64748b';"
                                data-id="${record.codresult}" title="Descargar PDF">
                                <span class="material-symbols-outlined text-[15px]">picture_as_pdf</span>
                            </button>
                            <button class="btn-edit w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #64748b;"
                                onmouseover="this.style.background='rgba(20,80,200,0.08)'; this.style.color='rgb(0,140,165)';"
                                onmouseout="this.style.background=''; this.style.color='#64748b';"
                                data-id="${record.codresult}" title="Editar">
                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </button>
                            <button class="btn-delete w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #94a3b8;"
                                onmouseover="this.style.background='rgba(239,68,68,0.08)'; this.style.color='rgb(220,50,50)';"
                                onmouseout="this.style.background=''; this.style.color='#94a3b8';"
                                data-id="${record.codresult}" title="Eliminar">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        },

        createCard(record) {
            const person = record.student?.person;
            const fullName = [
                person?.firstname,
                person?.lastname_father,
                person?.lastname_mom,
            ]
                .filter(Boolean)
                .join(" ");

            const olympic = record.olympic_school?.olympic?.name ?? "-";
            const school = record.olympic_school?.school?.name ?? "-";
            const grade = record.grade?.name_large ?? "-";
            const section = record.section?.name_large ?? "-";
            const schBadge = buildScholarshipBadge(record.type_scholarship);

            return `
                <div class="relative overflow-hidden rounded-xl border border-slate-100 shadow-sm mb-3 bg-white"
                    data-id="${record.codresult}">
                    <div class="p-4">

                        <div class="flex items-start gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate capitalize">${fullName || "-"}</p>
                                <p class="text-xs text-slate-400 mt-0.5">DNI: ${person?.identify_number ?? "-"}</p>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    <span class="material-symbols-outlined text-[11px]" style="color:rgb(190,140,0);vertical-align:middle;">emoji_events</span>
                                    ${olympic}
                                </p>
                                <p class="text-xs text-slate-400 mt-0.5">${school} · ${grade} ${section}</p>
                            </div>
                            <div class="flex-shrink-0">${schBadge}</div>
                        </div>

                        <div class="border-t border-slate-100 mt-3 mb-3"></div>

                        <div class="flex gap-2">
                            <button type="button" class="btn-pdf flex items-center justify-center py-2 px-3 rounded-lg transition-all"
                                style="background: rgba(239,68,68,0.08); color: rgb(220,50,50);"
                                ontouchstart="this.style.background='rgba(239,68,68,0.18)'"
                                ontouchend="this.style.background='rgba(239,68,68,0.08)'"
                                data-id="${record.codresult}" title="PDF">
                                <span class="material-symbols-outlined text-[15px]">picture_as_pdf</span>
                            </button>
                            <button class="btn-edit flex-1 flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg text-xs font-semibold transition-all"
                                style="background: rgba(20,80,200,0.08); color: rgb(0,140,165);"
                                ontouchstart="this.style.background='rgba(0,176,202,0.18)'"
                                ontouchend="this.style.background='rgba(20,80,200,0.08)'"
                                data-id="${record.codresult}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                                Editar
                            </button>
                            <button class="btn-delete flex items-center justify-center py-2 px-3 rounded-lg transition-all"
                                style="background: rgba(239,68,68,0.08); color: rgb(220,50,50);"
                                ontouchstart="this.style.background='rgba(239,68,68,0.18)'"
                                ontouchend="this.style.background='rgba(239,68,68,0.08)'"
                                data-id="${record.codresult}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        },
    });

    // ── Helpers visuales ────────────────────────────────────────────────────
    function buildScholarshipBadge(type) {
        const map = {
            BC: {
                label: "Beca completa",
                bg: "rgba(0,176,202,0.10)",
                color: "rgb(0,120,145)",
                border: "rgba(0,176,202,0.3)",
            },
            BM: {
                label: "Media beca",
                bg: "rgba(245,158,11,0.10)",
                color: "rgb(180,100,0)",
                border: "rgba(245,158,11,0.3)",
            },
            SB: {
                label: "Sin beca",
                bg: "rgba(148,163,184,0.10)",
                color: "#64748b",
                border: "rgba(148,163,184,0.3)",
            },
        };
        const cfg = map[type] ?? map["SB"];
        return `<span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-bold"
                    style="background:${cfg.bg}; color:${cfg.color}; border:1px solid ${cfg.border};">
                    ${cfg.label}
                </span>`;
    }

    // ── Colegios dinámicos según olimpiada ───────────────────────────────────
    async function loadSchoolsForOlympic(codolympic) {
        schoolFilter.disabled = true;
        schoolFilter.parentElement.style.opacity = "0.6";

        const options = [{ value: "", text: "Todos los colegios" }];

        if (codolympic) {
            try {
                const res = await fetch(
                    `/olympic_school/by-olympic/${codolympic}`,
                );

                if (!res.ok) {
                    console.error(`Error ${res.status} al cargar colegios.`);
                } else {
                    const data = await res.json();

                    if (data.success && data.data.length) {
                        data.data.forEach((os) => {
                            options.push({
                                value: os.codschool,
                                text:
                                    os.school?.name ??
                                    `Colegio ${os.codschool}`,
                            });
                        });
                    }
                }
            } catch (e) {
                console.error("Error cargando colegios:", e);
            }
        }

        setTomSelectOptions(schoolFilter, options);

        schoolFilter.disabled = false;
        schoolFilter.parentElement.style.opacity = "1";
    }

    olympicFilter?.addEventListener("change", async () => {
        await loadSchoolsForOlympic(olympicFilter.value);
        checkActiveFilters();
        reload();
    });

    // ── Estado inicial: si ya viene una olimpiada seleccionada por defecto
    //    (periodo activo), cargar sus colegios antes de que se note el filtro ──
    if (olympicFilter?.value) {
        loadSchoolsForOlympic(olympicFilter.value).then(() => {
            checkActiveFilters();
        });
    }

    // ── Eventos filtros ──────────────────────────────────────────────────────
    [schoolFilter, gradeFilter, sectionFilter, scholarshipFilter].forEach(
        (el) => {
            el?.addEventListener("change", () => {
                checkActiveFilters();
                reload();
            });
        },
    );

    // ── Toggle filtros mobile ────────────────────────────────────────────────
    btnToggleFilters?.addEventListener("click", () => {
        filtersRow.classList.toggle("open");
        const isOpen = filtersRow.classList.contains("open");
        btnToggleFilters.style.background = isOpen
            ? "rgba(20,80,200,0.08)"
            : "#f4f6f8";
        btnToggleFilters.style.color = isOpen ? "rgb(20,80,200)" : "#64748b";
        btnToggleFilters.style.borderColor = isOpen
            ? "rgba(0,176,202,0.3)"
            : "#e2e8f0";
    });

    // ── Limpiar filtros ──────────────────────────────────────────────────────
    btnClearFilters?.addEventListener("click", () => {
        const clearSelect = (el) =>
            el?.tomselect ? el.tomselect.clear(true) : el && (el.value = "");
        clearSelect(olympicFilter);
        setTomSelectOptions(schoolFilter, [
            { value: "", text: "Todos los colegios" },
        ]);
        clearSelect(gradeFilter);
        clearSelect(sectionFilter);
        clearSelect(scholarshipFilter);
        checkActiveFilters();
        reload();
    });

    function checkActiveFilters() {
        const hasFilters =
            olympicFilter?.value ||
            schoolFilter?.value ||
            gradeFilter?.value ||
            sectionFilter?.value ||
            scholarshipFilter?.value; // NUEVO
        if (hasFilters) {
            btnClearFilters.classList.remove("res-hidden");
            btnClearFilters.classList.add("flex");
        } else {
            btnClearFilters.classList.add("res-hidden");
            btnClearFilters.classList.remove("flex");
        }
    }

    function reload() {
        tableEngine.state.currentPage = 1;
        tableEngine.loadRecords(0, tableEngine.config.recordsPerPage);
    }

    // ── Exportar solo PDF ────────────────────────────────────────────────────
    function buildExportUrl(base) {
        const params = new URLSearchParams();
        const olympic = olympicFilter?.value;
        const school = schoolFilter?.value;
        const grade = gradeFilter?.value;
        const section = sectionFilter?.value;
        const scholarship = scholarshipFilter?.value; // NUEVO
        const keyword = document.getElementById("searchInput")?.value;

        if (olympic) params.set("olympic", olympic);
        if (school) params.set("school", school);
        if (grade) params.set("grade", grade);
        if (section) params.set("section", section);
        if (scholarship) params.set("scholarship", scholarship); // NUEVO
        if (keyword) params.set("keyword", keyword);

        return `${base}?${params.toString()}`;
    }

    document.getElementById("btn-export-pdf")?.addEventListener("click", () => {
        downloadPdf(buildExportUrl("/scholarship_recipient/export/pdf"));
    });

    // ── Descargar PDF individual (tabla desktop + cards mobile) ─────────────
    document.addEventListener("click", (e) => {
        const btn = e.target.closest(".btn-pdf");
        if (!btn) return;

        downloadPdf(`/scholarship_recipient/export/pdf/${btn.dataset.id}`);
    });

    // ── Descarga con modal de "generando..." que bloquea la pantalla ───────
    async function downloadPdf(url) {
        openPdfGeneratingModal();

        try {
            const res = await fetch(url, { credentials: "same-origin" });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const blob = await res.blob();

            const disposition = res.headers.get("Content-Disposition") ?? "";
            const match = disposition.match(/filename="?([^"]+)"?/i);
            const filename = match ? match[1] : "documento.pdf";

            const blobUrl = URL.createObjectURL(blob);
            const a = document.createElement("a");
            a.href = blobUrl;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(blobUrl);
        } catch (err) {
            console.error("Error generando el PDF:", err);
            alert("No se pudo generar el PDF. Intenta nuevamente.");
        } finally {
            closePdfGeneratingModal();
        }
    }

    registerPageActions("scholarship_recipient");
}
