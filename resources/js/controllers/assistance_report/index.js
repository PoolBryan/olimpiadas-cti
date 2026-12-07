import TableEngine from "../../modules/table/TableEngine";

export default function () {
    const filterCourse   = document.getElementById("filterCourse");
    const filterDateFrom = document.getElementById("filterDateFrom");
    const filterDateTo   = document.getElementById("filterDateTo");
    const filterStatus   = document.getElementById("filterStatus");

    const table     = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    /* ── STATUS MAP ─────────────────────────────────── */
    const statusMap = {
        present: { label: "Presente",    bg: "rgba(16,185,129,.10)",  color: "rgb(5,150,105)" },
        late:    { label: "Tardanza",    bg: "rgba(245,158,11,.10)",  color: "rgb(180,100,0)" },
        absent:  { label: "Ausente",     bg: "rgba(239,68,68,.10)",   color: "rgb(220,38,38)" },
        justify: { label: "Justificado", bg: "rgba(59,130,246,.10)",  color: "rgb(37,99,235)" },
    };

    function statusBadge(status) {
        const s = statusMap[status] ?? { label: status, bg: "#f1f5f9", color: "#64748b" };
        return `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold"
                    style="background:${s.bg}; color:${s.color};">${s.label}</span>`;
    }

    function fmtDate(dateStr) {
        if (!dateStr) return "—";
        const [y, m, d] = dateStr.split("-");
        return `${d}/${m}/${y}`;
    }

    function fmtTime(timeStr) {
        if (!timeStr) return "—";
        return String(timeStr).substring(0, 5);
    }

    /* ── TABLE ENGINE ───────────────────────────────── */
    const tableEngine = new TableEngine({
        baseUrl: "/assistance_report",
        search: true,
        pagination: true,
        loading: true,

        config: { recordsPerPage: 15 },

        extraParams: () => ({
            codcourse:  filterCourse?.value   ?? "",
            date_from:  filterDateFrom?.value ?? "",
            date_to:    filterDateTo?.value   ?? "",
            status:     filterStatus?.value   ?? "",
        }),

        createRow(record) {
            const person  = record.student?.person ?? {};
            const session = record.assistance_session ?? {};
            const course  = session.course ?? {};

            const fullName = [person.lastname_father, person.lastname_mom]
                .filter(Boolean)
                .join(" ");

            return `
                <tr style="border-bottom:1px solid #f1f5f9; transition:background .1s;"
                    onmouseover="this.style.background='#f8fafc'"
                    onmouseout="this.style.background=''">

                    <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">
                        ${fmtDate(session.date)}
                    </td>
                    <td class="px-5 py-3 text-xs text-slate-600 font-medium">
                        ${person.identify_number ?? "—"}
                    </td>
                    <td class="px-5 py-3 text-xs font-medium text-slate-700 truncate max-w-52">
                        ${person.firstname ?? "—"} ${fullName}
                    </td>
                    <td class="px-5 py-3 text-xs text-slate-600 truncate max-w-40">
                        <span class="font-semibold" style="color:rgb(20,80,200);">${course.code ?? ""}</span>
                        ${course.code ? "—" : ""} ${course.name ?? "—"}
                    </td>
                    <td class="px-5 py-3 text-center">
                        ${statusBadge(record.status)}
                    </td>
                    <td class="px-5 py-3 text-xs text-center text-slate-500 tabular-nums">
                        ${fmtTime(record.time_entry)}
                    </td>
                    <td class="px-5 py-3 text-xs text-center text-slate-500 tabular-nums">
                        ${fmtTime(record.time_exit)}
                    </td>
                    <td class="px-5 py-3 text-xs text-slate-400 truncate max-w-36">
                        ${record.observation ?? "—"}
                    </td>
                </tr>`;
        },

        createCard(record) {
            const person  = record.student?.person ?? {};
            const session = record.assistance_session ?? {};
            const course  = session.course ?? {};

            const fullName = [person.lastname_father, person.lastname_mom]
                .filter(Boolean)
                .join(" ");

            return `
                <div class="relative bg-white border-b border-slate-100 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-slate-800 truncate">
                                ${person.firstname ?? "—"} ${fullName}
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">DNI: ${person.identify_number ?? "—"}</p>
                        </div>
                        <div>${statusBadge(record.status)}</div>
                    </div>

                    <div class="flex items-center gap-3 mt-2 flex-wrap">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded"
                            style="background:rgba(20,80,200,.08); color:rgb(20,80,200);">
                            ${course.code ?? "—"}
                        </span>
                        <span class="text-xs text-slate-400">${fmtDate(session.date)}</span>
                        <span class="text-xs text-slate-400">
                            <span class="font-medium text-slate-600">${fmtTime(record.time_entry)}</span>
                            ${record.time_exit ? "→ " + fmtTime(record.time_exit) : ""}
                        </span>
                    </div>

                    ${record.observation
                        ? `<p class="text-xs text-slate-400 mt-1.5 truncate">${record.observation}</p>`
                        : ""}
                </div>`;
        },
    });

    /* ── FILTROS ─────────────────────────────────────── */
    [filterCourse, filterDateFrom, filterDateTo, filterStatus].forEach((el) =>
        el?.addEventListener("change", () => tableEngine.loadRecords()),
    );

    /* ── EXPORTAR ────────────────────────────────────── */
    function buildExportUrl(base) {
        const params = new URLSearchParams();
        if (filterCourse?.value)   params.set("codcourse",  filterCourse.value);
        if (filterDateFrom?.value) params.set("date_from",  filterDateFrom.value);
        if (filterDateTo?.value)   params.set("date_to",    filterDateTo.value);
        if (filterStatus?.value)   params.set("status",     filterStatus.value);

const kw = document.getElementById("searchInput")?.value?.trim();
        if (kw) params.set("keyword", kw);

        const qs = params.toString();
        return qs ? `${base}?${qs}` : base;
    }

    document.getElementById("btn-export-pdf")?.addEventListener("click", () => {
        window.location.href = buildExportUrl("/assistance_report/export/pdf");
    });

    document.getElementById("btn-export-excel")?.addEventListener("click", () => {
        window.location.href = buildExportUrl("/assistance_report/export/excel");
    });
}
