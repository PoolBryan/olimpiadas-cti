import TableEngine from "../../modules/table/TableEngine";
import { setupDeleteModal } from "../../core/modal";

export default function () {
    const filterCourse = document.getElementById("filterCourse");
    const table = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    const tableEngine = new TableEngine({
        baseUrl: "/course_module",
        search: true,
        pagination: true,
        loading: true,

        config: { recordsPerPage: 15 },

        extraParams: () => ({
            codcourse: filterCourse?.value ?? "",
        }),

        actions: {
            delete: { url: "/destroy", method: "DELETE", modal: "delete" },
            edit: { url: "/form", redirect: true },
        },

        createRow(record) {
            const statusBadge =
                record.status === "A"
                    ? `<span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold"
                        style="background: rgba(34,197,94,0.1); color: rgb(22,163,74);">Activo</span>`
                    : `<span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold"
                        style="background: rgba(148,163,184,0.1); color: #94a3b8;">Inactivo</span>`;

            return `
                <tr style="border-bottom: 1px solid #f1f5f9;"
                    onmouseover="this.style.background='#f8fafc'"
                    onmouseout="this.style.background=''">

                    <td class="px-5 py-3 text-sm font-medium text-slate-700">
                        ${record.name ?? "—"}
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-500">
                        <span class="text-xs font-bold px-2 py-0.5 rounded"
                            style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);">
                            ${record.course?.code ?? ""}
                        </span>
                        ${record.course?.code ? " — " : ""}${record.course?.name ?? "—"}
                    </td>

                    <td class="px-5 py-3 text-xs text-center text-slate-500">
                        ${record.order ?? 1}
                    </td>

                    <td class="px-5 py-3 text-center">
                        ${statusBadge}
                    </td>

                    <td class="px-5 py-3">
                        <div class="flex justify-center gap-1.5">
                            <button class="btn-edit w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color:#64748b"
                                onmouseover="this.style.background='rgba(20,80,200,0.08)'; this.style.color='rgb(0,140,165)'"
                                onmouseout="this.style.background=''; this.style.color='#64748b'"
                                data-id="${record.codcourse_module}" title="Editar">
                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </button>
                            <button class="btn-delete w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color:#94a3b8"
                                onmouseover="this.style.background='rgba(239,68,68,0.08)'; this.style.color='rgb(220,50,50)'"
                                onmouseout="this.style.background=''; this.style.color='#94a3b8'"
                                data-id="${record.codcourse_module}" title="Eliminar">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>`;
        },

        createCard(record) {
            const statusBadge =
                record.status === "A"
                    ? `<span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold"
                        style="background: rgba(34,197,94,0.1); color: rgb(22,163,74);">Activo</span>`
                    : `<span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold"
                        style="background: rgba(148,163,184,0.1); color: #94a3b8;">Inactivo</span>`;

            return `
                <div class="relative bg-white border-b border-slate-100" data-id="${record.codcourse_module}">
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate">
                                    ${record.name ?? "—"}
                                </p>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    <span class="font-bold" style="color: rgb(20,80,200);">${record.course?.code ?? ""}</span>
                                    ${record.course?.code ? " — " : ""}${record.course?.name ?? "—"}
                                </p>
                                <p class="text-[10px] text-slate-300 mt-1">Orden: ${record.order ?? 1}</p>
                            </div>
                            ${statusBadge}
                        </div>

                        <div class="border-t border-slate-100 mt-3 pt-3 flex gap-2">
                            <button class="btn-edit flex-1 flex items-center justify-center gap-1.5 py-1.5 px-3 rounded-lg text-xs font-semibold transition-all"
                                style="background: rgba(99,102,241,0.10); color: rgb(79,70,229);"
                                data-id="${record.codcourse_module}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/>
                                </svg>
                                Editar
                            </button>
                            <button class="btn-delete flex items-center justify-center py-1.5 px-3 rounded-lg transition-all"
                                style="background: rgba(239,68,68,0.08); color: rgb(220,50,50);"
                                data-id="${record.codcourse_module}">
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

    filterCourse?.addEventListener("change", () => tableEngine.loadRecords());

    setupDeleteModal();
}
