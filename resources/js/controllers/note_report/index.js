import TableEngine from "../../modules/table/TableEngine";

export default function () {
    const filterCourse = document.getElementById("filterCourse");
    const table = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    const scoreColor = (score) => {
        if (score === null || score === undefined) return "#94a3b8";
        return parseFloat(score) >= 14 ? "rgb(34,120,0)" : "rgb(185,30,30)";
    };

    const tableEngine = new TableEngine({
        baseUrl: "/note_report",
        search: true,
        pagination: true,
        loading: true,
        config: { recordsPerPage: 15 },

        extraParams: () => ({
            codcourse: filterCourse?.value ?? "",
        }),

        createRow(record) {
            const person = record.enrollment?.student?.person ?? {};
            const module = record.module ?? {};
            const course = module.course ?? {};
            const score = record.score;
            const scoreStr = score !== null ? score : "N.E.";
            const color = scoreColor(score);

            return `
                <tr style="border-bottom:1px solid #f1f5f9; transition:background .1s;"
                    onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                    <td class="px-5 py-3 text-xs text-slate-500">${person.identify_number ?? "—"}</td>
                    <td class="px-5 py-3 text-xs font-medium text-slate-700">
                        ${[person.lastname_father, person.lastname_mom, person.firstname].filter(Boolean).join(" ")}
                    </td>
                    <td class="px-5 py-3 text-xs text-slate-500">
                        <span class="font-semibold" style="color:rgb(0,144,176);">${course.code ?? ""}</span>
                        ${course.code ? " — " : ""}${course.name ?? "—"}
                    </td>
                    <td class="px-5 py-3 text-xs text-center font-semibold text-slate-600">${module.name ?? "—"}</td>
                    <td class="px-5 py-3 text-center">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold"
                            style="color:${color}; background:${color}18;">
                            ${scoreStr}
                        </span>
                    </td>
                </tr>`;
        },

        createCard(record) {
            const person = record.enrollment?.student?.person ?? {};
            const module = record.module ?? {};
            const course = module.course ?? {};
            const score = record.score;
            const color = scoreColor(score);

            return `
                <div class="p-4 bg-white border-b border-slate-100">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-slate-800 truncate">
                                ${[person.lastname_father, person.lastname_mom, person.firstname].filter(Boolean).join(" ")}
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">DNI: ${person.identify_number ?? "—"}</p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                <span class="font-semibold" style="color:rgb(0,144,176);">${course.code ?? ""}</span>
                                ${course.code ? " — " : ""}${course.name ?? ""}
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">${module.name ?? "—"}</p>
                        </div>
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold"
                            style="color:${color}; background:${color}18;">
                            ${score !== null ? score : "N.E."}
                        </span>
                    </div>
                </div>`;
        },
    });

    filterCourse?.addEventListener("change", () => tableEngine.loadRecords());

    /* ── EXPORTAR ───────────────────────────────────────────── */
    function buildExportUrl(base) {
        const params = new URLSearchParams();
        if (filterCourse?.value) params.set("codcourse", filterCourse.value);
        const kw = document.getElementById("searchInput")?.value?.trim();
        if (kw) params.set("keyword", kw);
        const qs = params.toString();
        return qs ? `${base}?${qs}` : base;
    }

    document.getElementById("btn-export-pdf")?.addEventListener("click", () => {
        window.location.href = buildExportUrl("/note_report/export/pdf");
    });

    document
        .getElementById("btn-export-excel")
        ?.addEventListener("click", () => {
            window.location.href = buildExportUrl("/note_report/export/excel");
        });
}
