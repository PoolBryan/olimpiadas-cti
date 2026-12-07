import TableEngine from "../../modules/table/TableEngine";
import { formatDateShort } from "../../core/utils";
export default function () {
    const table = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    const tableEngine = new TableEngine({
        baseUrl: "/audit_log",
        search: true,
        pagination: true,
        loading: true,

        config: {
            recordsPerPage: 50,
        },

        // Sin acciones de editar/eliminar — solo lectura
        actions: {},

        createRow(record) {
            const actionBadge = {
                CREATE: { bg: "rgba(34,197,94,0.1)", color: "rgb(22,163,74)" },
                UPDATE: { bg: "rgba(59,130,246,0.1)", color: "rgb(37,99,235)" },
                DELETE: { bg: "rgba(239,68,68,0.1)", color: "rgb(220,38,38)" },
                RESTORE: {
                    bg: "rgba(168,85,247,0.1)",
                    color: "rgb(147,51,234)",
                },
                ERROR: { bg: "rgba(249,115,22,0.1)", color: "rgb(234,88,12)" },
                VALIDATION_FAILED: {
                    bg: "rgba(234,179,8,0.1)",
                    color: "rgb(161,98,7)",
                },
                STORE_COMPLETED: {
                    bg: "rgba(20,184,166,0.1)",
                    color: "rgb(13,148,136)",
                },
            };

            const badge = actionBadge[record.action] ?? {
                bg: "rgba(100,116,139,0.1)",
                color: "#64748b",
            };
            const user = record.user?.person
                ? `${record.user.person.firstname ?? ""} ${record.user.person.lastname_father ?? ""}`.trim()
                : (record.user?.username ?? "—");
            const date = record.created_at ?? "—";
            const entity = record.entity_type
                ? `${record.entity_type}${record.entity_id ? ` #${record.entity_id}` : ""}`
                : "—";

            return `
                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.1s;"
                    onmouseover="this.style.background='#f8fafc'"
                    onmouseout="this.style.background=''">

                    <td class="px-5 py-3 text-xs text-slate-500">${formatDateShort(date)}</td>

                    <td class="px-5 py-3 text-xs">
                        <span style="
                            background: ${badge.bg};
                            color: ${badge.color};
                            padding: 2px 8px;
                            border-radius: 999px;
                            font-weight: 600;
                            font-size: 0.7rem;
                            letter-spacing: 0.03em;
                        ">
                            ${record.action ?? "—"}
                        </span>
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-600">${user}</td>

                    <td class="px-5 py-3 text-xs text-slate-500">${entity}</td>

                    <td class="px-5 py-3 text-xs text-slate-500 max-w-xs truncate" title="${record.description ?? ""}">
                        ${record.description ?? "—"}
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-400">${record.ip_address ?? "—"}</td>

                    <td class="px-5 py-3 text-xs">
                        <div class="flex justify-center">
                            <button class="btn-show w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #64748b;"
                                onmouseover="this.style.background='rgba(20,184,166,0.1)'; this.style.color='rgb(13,148,136)';"
                                onmouseout="this.style.background=''; this.style.color='#64748b';"
                                data-id="${record.codaudit_log}"
                                title="Ver detalle">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.641 0-8.578-3.007-9.964-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </button>
                        </div>
                    </td>

                </tr>
            `;
        },

        createCard(record) {
            const actionColors = {
                CREATE: "rgb(22,163,74)",
                UPDATE: "rgb(37,99,235)",
                DELETE: "rgb(220,38,38)",
                RESTORE: "rgb(147,51,234)",
                ERROR: "rgb(234,88,12)",
                VALIDATION_FAILED: "rgb(161,98,7)",
                STORE_COMPLETED: "rgb(13,148,136)",
            };

            const color = actionColors[record.action] ?? "#64748b";
            const user = record.user?.person
                ? `${record.user.person.firstname ?? ""} ${record.user.person.lastname_father ?? ""}`.trim()
                : (record.user?.username ?? "—");
            const entity = record.entity_type
                ? `${record.entity_type}${record.entity_id ? ` #${record.entity_id}` : ""}`
                : "—";

            return `
                <div class="relative overflow-hidden rounded-xl border border-slate-100 shadow-sm mb-3 bg-white"
                    data-id="${record.codaudit_log}">
                    <div class="p-4">

                        <div class="flex items-center justify-between gap-3">
                            <div class="flex-1 min-w-0">

                                <div class="flex items-center gap-2 mb-1">
                                    <span style="
                                        color: ${color};
                                        font-size: 0.7rem;
                                        font-weight: 700;
                                        letter-spacing: 0.05em;
                                    ">${record.action ?? "—"}</span>
                                    <span class="text-slate-300 text-xs">·</span>
                                    <span class="text-xs text-slate-400">${entity}</span>
                                </div>

                                <p class="text-xs text-slate-600 truncate">
                                    ${record.description ?? "—"}
                                </p>

                                <div class="flex gap-3 mt-1.5">
                                    <span class="text-xs text-slate-400">${user}</span>
                                    <span class="text-xs text-slate-300">${record.ip_address ?? ""}</span>
                                </div>

                                <p class="text-xs text-slate-300 mt-0.5">${record.created_at ?? "—"}</p>

                            </div>
                        </div>

                        <div class="border-t border-slate-100 mt-3 mb-3"></div>

                        <div class="flex gap-2">
                            <button class="btn-show flex-1 flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg text-xs font-semibold transition-all"
                                style="background: rgba(20,184,166,0.08); color: rgb(13,148,136);"
                                ontouchstart="this.style.background='rgba(20,184,166,0.18)'"
                                ontouchend="this.style.background='rgba(20,184,166,0.08)'"
                                data-id="${record.codaudit_log}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.641 0-8.578-3.007-9.964-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                Ver detalle
                            </button>
                        </div>

                    </div>
                </div>
            `;
        },
    });
}
