import TableEngine from "../../modules/table/TableEngine";
import registerPageActions from "./actions";
import { initPreviewModal } from "../../core/modal";
import { showSuccess, showError } from "../../core/alert";

export default function () {
    const courseFilter = document.getElementById("courseFilter");
    const dateFilter = document.getElementById("dateFilter");

    const table = document.getElementById("recordContainer");
    const tableBody = document.getElementById("tableBody");

    if (!table || !tableBody) return;

    /* ===============================
       TABLE ENGINE
    =============================== */
    const tableEngine = new TableEngine({
        baseUrl: "/assistance",
        search: true,
        pagination: true,
        loading: true,

        config: { recordsPerPage: 10 },

        extraParams: () => ({
            codcourse: courseFilter?.value ?? "",
            date: dateFilter?.value ?? "",
        }),

        actions: {
            delete: {
                url: "/destroy",
                method: "DELETE",
                modal: "delete",
            },
            preview: {
                url: "",
                method: "",
                modal: "preview",
            },
        },

        createRow(record) {
            const person = record.student?.person ?? {};
            const fullName = [person.lastname_father, person.lastname_mom]
                .filter(Boolean)
                .join(" ");
            const photo = person.photo_url ?? "/img/person.webp";

            const statusMap = {
                present: {
                    label: "Presente",
                    cls: "bg-emerald-100 text-emerald-700",
                },
                late: { label: "Tardanza", cls: "bg-amber-100 text-amber-700" },
                absent: { label: "Ausente", cls: "bg-red-100 text-red-600" },
                justify: {
                    label: "Justificado",
                    cls: "bg-blue-100 text-blue-700",
                },
            };
            const status = statusMap[record.status] ?? statusMap.present;

            return `
                <tr style="border-bottom: 1px solid #f1f5f9; transition: background .1s;"
                    onmouseover="this.style.background='#f8fafc'"
                    onmouseout="this.style.background=''">

                    <td class="px-5 py-3">
                        <img src="${photo}"
                            class="btn-preview w-10 h-10 rounded-lg object-cover border border-slate-200 shadow-sm cursor-pointer hover:scale-105 transition-transform">
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-600">
                        ${record.status === "absent" ? "—" : (record.time_entry ?? "—")}
                    </td>
                      <td class="px-5 py-3 text-xs text-slate-600">
                        ${record.status === "absent" ? "—" : (record.time_exit ?? "—")}
                    </td>

                    <td class="px-5 py-3 text-xs text-slate-600">
                        <div>${person.identify_number ?? "—"}</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">${person.phone ?? "—"}</div>
                    </td>

                    <td class="px-5 py-3 text-xs font-medium text-slate-700 truncate max-w-44">
                        ${person.firstname ?? "—"} ${fullName}
                    </td>

                    <td class="px-5 py-3 text-xs">
                        <div class="flex flex-wrap gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold truncate max-w-44"
                                style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);">
                                ${record.assistance_session?.course?.name ?? "—"}
                            </span>
                        </div>
                    </td>

                    <td class="px-5 py-3 text-center">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold ${status.cls}">
                            ${status.label}
                        </span>
                    </td>

                    <td class="px-5 py-3 text-center text-xs text-slate-400">
                        ${record.observation ?? "—"}
                    </td>

                    <td class="px-5 py-3">
                        <div class="flex justify-center">
                        ${
                            record.status === "absent"
                                ? `
                            <button class="btn-justify w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #94a3b8;"
                                onmouseover="this.style.background='rgba(59,130,246,0.08)'; this.style.color='rgb(59,130,246)';"
                                onmouseout="this.style.background=''; this.style.color='#94a3b8';"
                                data-id="${record.codassistance}" title="Justificar">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </button>
                            ${
                                record.assistance_session?.mode === "closed"
                                    ? `
                            <button class="btn-mark-present w-7 h-7 flex items-center justify-center rounded transition-all"
                                style="color: #94a3b8;"
                                onmouseover="this.style.background='rgba(16,185,129,0.08)'; this.style.color='rgb(5,150,105)';"
                                onmouseout="this.style.background=''; this.style.color='#94a3b8';"
                                data-id="${record.codassistance}" title="Marcar presente">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                            `
                                    : ""
                            }
                        `
                                : ""
                        }
                          
                        </div>
                    </td>

                </tr>
            `;
        },
        createCard(record) {
            const person = record.student?.person ?? {};
            const fullName = [person.lastname_father, person.lastname_mom]
                .filter(Boolean)
                .join(" ");
            const photo = person.photo_url ?? "/img/person.webp";

            const statusMap = {
                present: {
                    label: "Presente",
                    bg: "rgba(16,185,129,0.10)",
                    color: "rgb(5,150,105)",
                },
                late: {
                    label: "Tardanza",
                    bg: "rgba(245,158,11,0.10)",
                    color: "rgb(180,115,0)",
                },
                absent: {
                    label: "Ausente",
                    bg: "rgba(239,68,68,0.10)",
                    color: "rgb(220,50,50)",
                },
                justify: {
                    label: "Justificado",
                    bg: "rgba(59,130,246,0.10)",
                    color: "rgb(37,99,235)",
                },
            };
            const status = statusMap[record.status] ?? statusMap.present;

            return `
        <div class="relative bg-white border-b border-slate-100" data-id="${record.codassistance}">
            <div class="p-4">

                <div class="flex items-center gap-3">
                    <img src="${photo}"
                        class="btn-preview w-12 h-12 rounded-xl object-cover border-2 border-slate-100 shadow-sm flex-shrink-0 cursor-pointer">

                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-800 truncate">
                            ${person.firstname ?? "—"} ${fullName}
                        </p>
                        <p class="text-xs text-slate-400 mt-0.5">
                            DNI: ${person.identify_number ?? "—"}
                        </p>
                        <p class="text-xs text-slate-400">
                            Cel: ${person.phone ?? "—"}
                        </p>
                        <div class="flex items-center gap-1.5 mt-1">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded truncate"
                                style="background: rgba(20,80,200,0.08); color: rgb(20,80,200);">
                                ${record.assistance_session?.course?.code ?? "—"}
                            </span>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                style="background: ${status.bg}; color: ${status.color};">
                                ${status.label}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 mt-3 px-1">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" style="color: #94a3b8;" fill="none"
                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span class="text-xs" style="color: #64748b;">
                        Entrada: <span class="font-semibold text-slate-700">
                            ${record.status === "absent" ? "—" : (record.time_entry ?? "—")}
                        </span>
                        &nbsp;·&nbsp;
                        Salida: <span class="font-semibold text-slate-700">
                            ${record.status === "absent" ? "—" : (record.time_exit ?? "—")}
                        </span>
                    </span>
                </div>

                ${
                    record.observation
                        ? `<p class="text-xs text-slate-400 mt-1 px-1">${record.observation}</p>`
                        : ""
                }

                <div class="border-t border-slate-100 mt-3 pt-3 flex justify-end gap-2">

                    ${
                        record.status === "absent"
                            ? `
                        <button class="btn-justify flex items-center justify-center py-1.5 px-3 rounded-lg transition-all text-xs font-semibold"
                            style="background: rgba(59,130,246,0.08); color: rgb(59,130,246);"
                            ontouchstart="this.style.background='rgba(59,130,246,0.18)'"
                            ontouchend="this.style.background='rgba(59,130,246,0.08)'"
                            data-id="${record.codassistance}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </button>
                        ${
                            record.assistance_session?.mode === "closed"
                                ? `
                        <button class="btn-mark-present flex items-center justify-center py-1.5 px-3 rounded-lg transition-all text-xs font-semibold"
                            style="background: rgba(16,185,129,0.08); color: rgb(5,150,105);"
                            ontouchstart="this.style.background='rgba(16,185,129,0.18)'"
                            ontouchend="this.style.background='rgba(16,185,129,0.08)'"
                            data-id="${record.codassistance}" title="Marcar presente">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7"/>
                            </svg>
                        </button>
                        `
                                : ""
                        }
                    `
                            : ""
                    }


                        </div>

                    </div>
                </div>
            `;
        },
    });

    /* ===============================
       FILTROS
    =============================== */
    courseFilter?.addEventListener("change", () => tableEngine.loadRecords());
    dateFilter?.addEventListener("change", () => tableEngine.loadRecords());

    /* ===============================
       APERTURAR SESIÓN
    =============================== */
    const openingModal = document.getElementById("openingModal");
    const openingCourseId = document.getElementById("openingCourseId");
    const openingCourseName = document.getElementById("openingCourseName");
    const openingDateLabel = document.getElementById("openingDateLabel");
    const btnConfirmOpening = document.getElementById("btnConfirmOpening");
    const closeOpeningModal = document.getElementById("closeOpeningModal");

    function showModal(el) {
        el.classList.remove("opacity-0", "pointer-events-none");
        el.querySelector(".modal-content")?.classList.remove(
            "scale-95",
            "opacity-0",
        );
    }
    function hideModal(el) {
        el.classList.add("opacity-0", "pointer-events-none");
        el.querySelector(".modal-content")?.classList.add(
            "scale-95",
            "opacity-0",
        );
    }

    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".btn-opening");
        if (!btn) return;

        openingCourseId.value = btn.dataset.course;
        openingCourseName.textContent = btn.dataset.name;
        openingDateLabel.textContent = new Date().toLocaleDateString("es-PE", {
            weekday: "long",
            year: "numeric",
            month: "long",
            day: "numeric",
        });
        showModal(openingModal);
    });

    closeOpeningModal?.addEventListener("click", () => hideModal(openingModal));

    btnConfirmOpening?.addEventListener("click", async () => {
        const codcourse = openingCourseId.value;
        if (!codcourse) return;

        try {
            const res = await fetch("/assistance/opening", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                },
                body: JSON.stringify({ codcourse }),
            });

            const data = await res.json();

            if (data.success) {
                hideModal(openingModal);
                location.reload();
            } else {
                showError(data.message ?? "Error al aperturar");
            }
        } catch (e) {
            showError("Error al aperturar la sesión");
        }
    });

    /* ===============================
       CERRAR SESIÓN
    =============================== */
    const closingModal = document.getElementById("closingModal");
    const closingCourseId = document.getElementById("closingCourseId");
    const closingCourseName = document.getElementById("closingCourseName");
    const closingOpenedAt = document.getElementById("closingOpenedAt");
    const btnConfirmClosing = document.getElementById("btnConfirmClosing");
    const closeClosingModal = document.getElementById("closeClosingModal");

    // openSessions viene del blade como JS object indexado por codcourse
    const openSessions = window.openSessions ?? {};

    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".btn-closing");
        if (!btn) return;

        const codcourse = btn.dataset.course;
        const session = openSessions[codcourse];

        closingCourseId.value = codcourse;
        closingCourseName.textContent =
            btn.dataset.code + " - " + btn.dataset.name;
        closingOpenedAt.textContent = session?.time_opening
            ? new Date(session.time_opening).toLocaleTimeString("es-PE", {
                  hour: "2-digit",
                  minute: "2-digit",
              })
            : "—";

        showModal(closingModal);
    });

    closeClosingModal?.addEventListener("click", () => hideModal(closingModal));

    /* ===============================
   MODO SALIDA
=============================== */
    const exitModal = document.getElementById("exitModal");
    const exitCourseId = document.getElementById("exitCourseId");
    const btnConfirmExit = document.getElementById("btnConfirmExit");

    // Abrir modal
    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".btn-start-exit");
        if (!btn || btn.disabled) return;

        exitCourseId.value = btn.dataset.course;
        showModal(exitModal);
    });

    // Cerrar modal
    document
        .getElementById("closeExitModal")
        ?.addEventListener("click", () => hideModal(exitModal));

    // Confirmar
    btnConfirmExit?.addEventListener("click", async () => {
        const codcourse = exitCourseId.value;
        if (!codcourse) return;

        btnConfirmExit.style.opacity = "0.6";
        btnConfirmExit.style.pointerEvents = "none";

        try {
            const res = await fetch("/assistance/start-exit", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                },
                body: JSON.stringify({ codcourse }),
            });

            const data = await res.json();

            if (data.success) {
                hideModal(exitModal);
                showSuccess(data.message ?? "Modo salida activado");
                location.reload();
            } else {
                showError(data.message ?? "Error al activar modo salida");
            }
        } catch (e) {
            showError("Error al activar modo salida");
        } finally {
            btnConfirmExit.style.opacity = "";
            btnConfirmExit.style.pointerEvents = "";
        }
    });

    btnConfirmClosing?.addEventListener("click", async () => {
        const codcourse = closingCourseId.value;
        if (!codcourse) return;

        try {
            const res = await fetch("/assistance/closing", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                },
                body: JSON.stringify({ codcourse }),
            });
            const data = await res.json();

            if (data.success) {
                hideModal(closingModal);
                location.reload();
            } else {
                showError(data.message ?? "Error al cerrar la sesión");
            }
        } catch (e) {
            console.error(e);
        }
    });

    // Abrir modal de selección de curso
    document
        .getElementById("btn-open-opening-modal")
        ?.addEventListener("click", () => {
            openingDateLabel.textContent = new Date().toLocaleDateString(
                "es-PE",
                {
                    weekday: "long",
                    year: "numeric",
                    month: "long",
                    day: "numeric",
                },
            );
            showModal(openingModal);
        });

    // Click en un curso dentro del modal
    document.addEventListener("click", async function (e) {
        const btn = e.target.closest(".btn-opening-course");
        if (!btn || btn.disabled) return;

        const codcourse = btn.dataset.course;
        const codname = btn.dataset.name;

        // Feedback visual
        btn.style.background = "rgba(34,197,94,0.08)";
        btn.style.borderColor = "rgba(34,197,94,0.4)";
        btn.style.pointerEvents = "none";

        try {
            const res = await fetch("/assistance/opening", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                    Accept: "application/json",
                },
                body: JSON.stringify({ codcourse }),
            });
            const data = await res.json();

            if (data.success) {
                hideModal(openingModal);
                location.reload();
            } else {
                hideModal(openingModal);
                showError(data.message ?? "Error al aperturar");
                btn.style.background = "";
                btn.style.borderColor = "#e8edf2";
                btn.style.pointerEvents = "";
            }
        } catch (e) {
            console.error(e);
            btn.style.pointerEvents = "";
        }
    });

    // Cerrar modal apertura
    document
        .getElementById("closeOpeningModal2")
        ?.addEventListener("click", () => hideModal(openingModal));

    // MODAL JUSTIFICACION
    const justifyModal = document.getElementById("justifyModal");
    const justifyId = document.getElementById("justifyId");
    const justifyObservation = document.getElementById("justifyObservation");
    const btnConfirmJustify = document.getElementById("btnConfirmJustify");

    // Abrir modal
    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".btn-justify");
        if (!btn) return;
        justifyId.value = btn.dataset.id;
        justifyObservation.value = "";
        showModal(justifyModal);
    });

    // Cerrar modal
    document
        .getElementById("closeJustifyModal")
        ?.addEventListener("click", () => hideModal(justifyModal));
    document
        .getElementById("closeJustifyModal2")
        ?.addEventListener("click", () => hideModal(justifyModal));

    // Confirmar
    btnConfirmJustify?.addEventListener("click", async () => {
        const observation = justifyObservation.value.trim();
        if (!observation) {
            justifyObservation.style.borderColor = "rgba(220,50,50,0.5)";
            return;
        }

        try {
            const res = await fetch(`/assistance/justify/${justifyId.value}`, {
                method: "PATCH",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        'meta[name="csrf-token"]',
                    ).content,
                },
                body: JSON.stringify({ observation }),
            });

            const data = await res.json();

            if (data.success) {
                hideModal(justifyModal);
                showSuccess(data.message);
                tableEngine.loadRecords();
            } else {
                showError(data.message ?? "Error al justificar");
            }
        } catch (e) {
            showError("Error al justificar la asistencia");
        }
    });

    // MARCAR PRESENTE (después de cerrar sesión)
    document.addEventListener("click", async function (e) {
        const btn = e.target.closest(".btn-mark-present");
        if (!btn) return;
        btn.style.pointerEvents = "none";
        try {
            const res = await fetch(
                `/assistance/mark-present/${btn.dataset.id}`,
                {
                    method: "PATCH",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector(
                            'meta[name="csrf-token"]',
                        ).content,
                    },
                },
            );
            const data = await res.json();
            if (data.success) {
                showSuccess(data.message);
                tableEngine.loadRecords();
            } else {
                showError(data.message ?? "Error al marcar presente");
                btn.style.pointerEvents = "";
            }
        } catch {
            showError("Error al marcar presente");
            btn.style.pointerEvents = "";
        }
    });

    /* ===============================
       INIT
    =============================== */
    initPreviewModal();
    registerPageActions("assistance");
}
