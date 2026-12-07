import TableEngine from "../../modules/table/TableEngine";
import { formatDateShort } from "../../core/utils";
import {
    initPreviewModal,
    setupDeleteModal,
    setupResetModal,
} from "../../core/modal";

export default function () {
    const table = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    const canBulkCarnet = window.isSuperUser === true;

    const selectedIds = new Set();
    let selectAllMode = false;

    const btnMassiveCarnet = document.getElementById("btnMassiveCarnet");
    const btnRegenerateCarnets = document.getElementById(
        "btnRegenerateCarnets",
    );
    const selectAllCheckbox = document.getElementById("selectAll");
    const selectAllMobile = document.getElementById("selectAllMobile");

    const tableEngine = new TableEngine({
        baseUrl: "/user",
        search: true,
        pagination: true,
        loading: true,

        config: {
            recordsPerPage: 10,
        },

        actions: {
            delete: {
                url: "/destroy",
                method: "DELETE",
                modal: "delete",
            },

            reset: {
                url: "/reset",
                method: "POST",
                modal: "reset",
            },

            preview: {
                url: "",
                method: "",
                modal: "preview",
            },

            edit: {
                url: "/form",
                redirect: true,
            },
        },

        createRow(record) {
            const fullName = [
                record.person.lastname_father,
                record.person.lastname_mom,
            ]
                .filter(Boolean)
                .join(" ");

            const logoPath = record.person?.photo_url ?? "/img/person.webp";
            const carnetUrl = record.carnet_url ?? null;
            const checked = selectedIds.has(String(record.coduser))
                ? "checked"
                : "";

            const checkboxCell = canBulkCarnet
                ? `<td class="px-5 py-3 text-center">
                        <input type="checkbox" class="user-checkbox w-4 h-4" data-id="${record.coduser}" ${checked}>
                    </td>`
                : "";

            return `
         <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.1s;"
            onmouseover="this.style.background='#f8fafc'"
            onmouseout="this.style.background=''">

                    ${checkboxCell}

                    <td class="px-5 py-3 text-xs">
                        <div class="relative w-12 h-12 group/img">
                            <img src="${logoPath}" data-id="${record.coduser}"
                                class="btn-preview w-full h-full object-cover rounded-md shadow-sm border-2 border-white group-hover/img:scale-110 transition-transform cursor-pointer"
                                alt="Foto">
                        </div>
                    </td>

                    <td class="px-5 py-3 text-xs">
                        ${record.username}
                    </td>

                    <td class="px-5 py-3 text-xs">
                        ${record.profile?.name_large ?? "—"}
                    </td>

                    <td class="px-5 py-3 text-xs">
                        ${record.person.firstname ?? "—"} ${fullName}
                    </td>

                    <td class="px-5 py-3 text-xs">
                        ${formatDateShort(record.created_at) ?? "-"}
                    </td>

                    <td class="px-5 py-3">
                        ${
                            carnetUrl
                                ? `<img src="${carnetUrl}"
                                class="btn-preview w-10 h-14 object-cover rounded-lg cursor-pointer border border-slate-200 shadow-sm hover:scale-105 transition-transform"
                                data-id="${record.coduser}">`
                                : `<span class="text-slate-300 text-[11px]">Sin carné</span>`
                        }
                    </td>

                    <td class="py-3 text-xs text-center">
                        <label class="switch" title="${record.is_active === "Y" ? "Activo" : "Inactivo"}">
                            <input type="checkbox"
                                class="toggle-active"
                                data-id="${record.coduser}"
                                ${record.is_active === "Y" ? "checked" : ""}
                                ${record.coduser === window.authUserId ? "disabled" : ""}
                            >
                            <span class="slider"></span>
                        </label>
                    </td>

                    <td class="px-6 py-4">
                        <div class="flex justify-center gap-1.5">
                            <button class="btn-generate-carnet w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #64748b;"
                                onmouseover="this.style.background='rgba(5,150,105,0.08)'; this.style.color='rgb(5,150,105)';"
                                onmouseout="this.style.background=''; this.style.color='#64748b';"
                                data-id="${record.coduser}"
                                title="${carnetUrl ? "Regenerar carné" : "Generar carné"}">
                                <span class="material-symbols-outlined text-[18px]">contact_emergency</span>
                            </button>
                            ${
                                carnetUrl
                                    ? `<button class="btn-carnet w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #64748b;"
                                onmouseover="this.style.background='rgba(20,80,200,0.08)'; this.style.color='rgb(0,140,165)';"
                                onmouseout="this.style.background=''; this.style.color='#64748b';"
                                data-id="${record.coduser}"
                                title="Descargar PDF">
                                <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                            </button>`
                                    : ""
                            }
                            <button class="btn-reset w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #64748b;"
                                onmouseover="this.style.background='rgba(22,163,74,0.08)'; this.style.color='#15803d';"
                                onmouseout="this.style.background=''; this.style.color='#64748b';"
                                data-id="${record.coduser}"
                                title="Resetear contraseña">
                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                                </svg>
                            </button>
                             <button class="btn-edit w-7 h-7 flex items-center justify-center rounded transition-all"
                            style="color: #64748b;"
                            onmouseover="this.style.background='rgba(20,80,200,0.08)'; this.style.color='rgb(0,140,165)';"
                            onmouseout="this.style.background=''; this.style.color='#64748b';"
                                data-id="${record.coduser}"
                                title="Editar">
                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </button>
                            <button class="btn-delete w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #94a3b8;"
                                onmouseover="this.style.background='rgba(239,68,68,0.08)'; this.style.color='rgb(220,50,50)';"
                                onmouseout="this.style.background=''; this.style.color='#94a3b8';"
                                data-id="${record.coduser}"
                                title="Eliminar">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                            </div>
                    </td>

                </tr>
            `;
        },

        createCard(record) {
            const fullName = [
                record.person.lastname_father,
                record.person.lastname_mom,
            ]
                .filter(Boolean)
                .join(" ");

            const logoPath = record.person?.photo_url ?? "/img/person.webp";
            const carnetUrl = record.carnet_url ?? null;
            const checked = selectedIds.has(String(record.coduser))
                ? "checked"
                : "";

            const checkbox = canBulkCarnet
                ? `<input type="checkbox"
                        class="user-checkbox w-4 h-4 rounded accent-emerald-600 flex-shrink-0"
                        data-id="${record.coduser}" ${checked}>`
                : "";

            return `
                <div class="relative overflow-hidden rounded-xl border border-slate-100 shadow-sm mb-3 bg-white"
                    data-id="${record.coduser}">
                    <div class="p-4">

                        <!-- Header: foto + datos -->
                        <div class="flex items-center gap-3">
                            ${checkbox}

                            <img src="${logoPath}"
                                class="w-14 h-14 rounded-xl object-cover border-2 border-slate-100 shadow-sm flex-shrink-0 btn-preview cursor-pointer"
                                data-id="${record.coduser}">

                            ${
                                carnetUrl
                                    ? `<img src="${carnetUrl}"
                                    class="btn-preview w-10 h-14 rounded-lg object-cover border border-slate-200 shadow-sm flex-shrink-0 cursor-pointer"
                                    data-id="${record.coduser}">`
                                    : ""
                            }

                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate">
                                    ${record.person.firstname ?? "-"} ${fullName}
                                </p>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    @${record.username} · ${record.profile?.name_large ?? "—"}
                                </p>
                                <p class="text-xs text-slate-300 mt-0.5">
                                    ${formatDateShort(record.created_at) ?? "-"}
                                </p>
                            </div>

                            <label class="switch flex-shrink-0" title="${record.is_active === "Y" ? "Activo" : "Inactivo"}">
                                <input type="checkbox"
                                    class="toggle-active"
                                    data-id="${record.coduser}"
                                    ${record.is_active === "Y" ? "checked" : ""}
                                    ${record.coduser === window.authUserId ? "disabled" : ""}
                                >
                                <span class="slider"></span>
                            </label>

                        </div>

                        <!-- Divider -->
                        <div class="border-t border-slate-100 mt-3 mb-3"></div>

                        <!-- Acciones -->
                        <div class="flex gap-2 flex-wrap">

                            <button class="btn-generate-carnet flex-1 flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg text-xs font-semibold transition-all"
                                style="background: rgba(5,150,105,0.10); color: rgb(4,120,87);"
                                ontouchstart="this.style.background='rgba(5,150,105,0.20)'"
                                ontouchend="this.style.background='rgba(5,150,105,0.10)'"
                                data-id="${record.coduser}">
                                <span class="material-symbols-outlined text-[16px]">contact_emergency</span>
                                ${carnetUrl ? "Regenerar" : "Generar"}
                            </button>

                            ${
                                carnetUrl
                                    ? `<button class="btn-carnet flex items-center justify-center py-2 px-3 rounded-lg transition-all"
                                    style="background: rgba(20,80,200,0.08); color: rgb(0,140,165);"
                                    data-id="${record.coduser}">
                                    <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
                                </button>`
                                    : ""
                            }

                            <button class="btn-reset flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg text-xs font-semibold transition-all"
                                style="background: rgba(22,163,74,0.10); color: rgb(21,128,61);"
                                ontouchstart="this.style.background='rgba(22,163,74,0.20)'"
                                ontouchend="this.style.background='rgba(22,163,74,0.10)'"
                                data-id="${record.coduser}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                                </svg>
                            </button>

                            <button class="btn-edit flex-1 flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg text-xs font-semibold transition-all"
                                style="background: rgba(99,102,241,0.10); color: rgb(79,70,229);"
                                ontouchstart="this.style.background='rgba(99,102,241,0.20)'"
                                ontouchend="this.style.background='rgba(99,102,241,0.10)'"
                                data-id="${record.coduser}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </button>

                            <button class="btn-delete flex items-center justify-center py-2 px-3 rounded-lg transition-all"
                                style="background: rgba(239,68,68,0.08); color: rgb(220,50,50);"
                                ontouchstart="this.style.background='rgba(239,68,68,0.18)'"
                                ontouchend="this.style.background='rgba(239,68,68,0.08)'"
                                data-id="${record.coduser}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>

                        </div>

                    </div>
                </div>
            `;
        },
    });

    /* ---------- PAGE ACTIONS ---------- */
    setupDeleteModal();
    setupResetModal();
    initPreviewModal();

    /* ===============================
       ACTIVAR / DESACTIVAR USUARIO
       (alternativa a eliminar: solo le impide iniciar sesión)
    =============================== */
    document.addEventListener("change", async (e) => {
        if (!e.target.classList.contains("toggle-active")) return;

        const checkbox = e.target;
        const id = checkbox.dataset.id;
        const value = checkbox.checked;

        checkbox.disabled = true;

        try {
            const res = await fetch(`/user/toggle-active/${id}`, {
                method: "PATCH",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                },
                body: JSON.stringify({ is_active: value }),
            });

            const data = await res.json();

            if (!data.success) {
                checkbox.checked = !value;
                alert(data.message ?? "Error al actualizar");
            }
        } catch (error) {
            checkbox.checked = !value;
            console.error(error);
        } finally {
            checkbox.disabled = false;
        }
    });

    if (!canBulkCarnet) return;

    /* ===============================
       SELECCIÓN (checkboxes)
    =============================== */

    function toggleSelectAll(isChecked) {
        const total = tableEngine.totalRecords;

        if (isChecked) {
            const visible = document.querySelectorAll(".user-checkbox").length;

            if (visible < total) {
                showSelectAllNotice(visible, total);
            }

            document.querySelectorAll(".user-checkbox").forEach((cb) => {
                cb.checked = true;
                selectedIds.add(cb.dataset.id);
            });
        } else {
            selectedIds.clear();

            document.querySelectorAll(".user-checkbox").forEach((cb) => {
                cb.checked = false;
            });

            selectAllMode = false;

            document
                .querySelector("#tableContainer .select-all-notice")
                ?.remove();
        }

        updateMassiveButtons();
    }

    function showSelectAllNotice(visible, total) {
        document.querySelector("#tableContainer .select-all-notice")?.remove();

        const notice = document.createElement("div");
        notice.className =
            "select-all-notice bg-emerald-50 border border-emerald-200 text-sm p-3 rounded mb-3";

        notice.innerHTML = `
        Has seleccionado <b>${visible}</b> usuarios.
        <button id="selectAllResults" class="text-emerald-700 font-semibold ml-2">
        Seleccionar los ${total} resultados
        </button>
    `;

        document.querySelector("#tableContainer").prepend(notice);

        document
            .getElementById("selectAllResults")
            .addEventListener("click", () => {
                selectAllMode = true;
                selectedIds.clear();

                notice.innerHTML = `Todos los <b>${total}</b> usuarios han sido seleccionados.`;

                updateMassiveButtons();
            });
    }

    document.addEventListener("change", function (e) {
        if (e.target.classList.contains("user-checkbox")) {
            const id = e.target.dataset.id;

            if (selectAllMode) return;

            if (e.target.checked) {
                selectedIds.add(id);
            } else {
                selectedIds.delete(id);
            }

            updateMassiveButtons();
        }
    });

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener("change", function () {
            toggleSelectAll(this.checked);
            if (selectAllMobile) selectAllMobile.checked = this.checked;
        });
    }

    if (selectAllMobile) {
        selectAllMobile.addEventListener("change", function () {
            toggleSelectAll(this.checked);
            if (selectAllCheckbox) selectAllCheckbox.checked = this.checked;
        });
    }

    function updateMassiveButtons() {
        const hasSelection = selectAllMode || selectedIds.size > 0;
        if (btnMassiveCarnet) btnMassiveCarnet.disabled = !hasSelection;
        if (btnRegenerateCarnets) btnRegenerateCarnets.disabled = !hasSelection;
    }

    /* ===============================
       CARNET INDIVIDUAL (descarga PDF)
    =============================== */
    document.addEventListener("click", function (e) {
        if (e.target.closest(".btn-carnet")) {
            const id = e.target.closest(".btn-carnet").dataset.id;
            window.open(`/user/carnet/${id}`, "_blank");
        }
    });

    /* ===============================
       GENERAR / REGENERAR CARNET INDIVIDUAL
    =============================== */
    document.addEventListener("click", async function (e) {
        const btn = e.target.closest(".btn-generate-carnet");
        if (!btn) return;

        const id = btn.dataset.id;
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.style.opacity = "0.5";

        const token = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content");

        try {
            const resp = await fetch(`/user/carnet/generate/${id}`, {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": token,
                    Accept: "application/json",
                },
            });
            const data = await resp.json();

            if (data.success) {
                tableEngine.loadRecords();
            } else {
                alert(data.message ?? "No se pudo generar el carné");
            }
        } catch (err) {
            alert("Error de conexión al generar el carné");
        } finally {
            btn.disabled = false;
            btn.style.opacity = "";
            btn.innerHTML = original;
        }
    });

    /* ===============================
       CARNET MASIVO (descarga PDF)
    =============================== */
    btnMassiveCarnet?.addEventListener("click", function () {
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "/user/carnet-masivo";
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

            const searchInput = document.querySelector("#searchInput");
            if (searchInput?.value) {
                const search = document.createElement("input");
                search.type = "hidden";
                search.name = "search";
                search.value = searchInput.value;
                form.appendChild(search);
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
       REGENERAR CARNETS (masivo)
    =============================== */
    btnRegenerateCarnets?.addEventListener("click", async function () {
        const modal = document.getElementById("regenerateModal");
        const modalContent = modal?.querySelector(".modal-regen-content");
        const stateLoading = document.getElementById("regenStateLoading");
        const stateResult = document.getElementById("regenStateResult");

        if (!modal) return;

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
        } else {
            body.append("ids", JSON.stringify(Array.from(selectedIds)));
        }

        try {
            const resp = await fetch("/user/carnet/regenerate-massive", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                },
                body: body.toString(),
            });

            const data = await resp.json();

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
       DROPDOWN CARNETS
    =============================== */
    (function initCarnetsDropdown() {
        const trigger = document.getElementById("btnToggleCarnets");
        const menu = document.getElementById("menuCarnets");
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
            if (chevron)
                chevron.style.transform = willOpen ? "rotate(180deg)" : "";
        });

        menu.addEventListener("click", () => closeMenu());
        document.addEventListener("click", (e) => {
            if (!trigger.contains(e.target) && !menu.contains(e.target))
                closeMenu();
        });
    })();
}
