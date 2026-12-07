import initTomSelect from "../../plugins/tomselect";
import initFormHandler from "../../modules/form/FormEngine";
import { showSuccess, showError } from "../../core/alert";

export default function () {
    /* ══════════════════════════════════════
       SELECTOR DE CURSOS
    ══════════════════════════════════════ */
    const selected = new Map(); // codcourse => label

    // Precargar en modo edición
    if (Array.isArray(window.selectedCourses)) {
        window.selectedCourses.forEach((code) => {
            const course = window.allCourses?.find(
                (c) => String(c.code) === String(code),
            );
            if (course) selected.set(String(code), course.label); // ← todo como string
        });
        renderChips();
        updateAvailableList();
    }

    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".btn-add-course");
        if (!btn) return;
        const item = btn.closest(".course-available-item");
        const code = item.dataset.code; // esto es string
        const label = item.dataset.label;

        selected.set(code, label); // guarda como string
        renderChips();
        updateAvailableList();
    });

    // Buscador
    document
        .getElementById("courseSearch")
        ?.addEventListener("input", function () {
            const q = this.value.toLowerCase().trim();
            document
                .querySelectorAll(".course-available-item")
                .forEach((item) => {
                    item.style.display = item.dataset.name.includes(q)
                        ? ""
                        : "none";
                });
        });

    // Agregar curso
    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".btn-add-course");
        if (!btn) return;
        const item = btn.closest(".course-available-item");
        selected.set(item.dataset.code, item.dataset.label);
        renderChips();
        updateAvailableList();
    });

    // Quitar curso
    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".btn-remove-chip");
        if (!btn) return;
        selected.delete(btn.dataset.code);
        renderChips();
        updateAvailableList();
    });

    function renderChips() {
        const container = document.getElementById("courseChips");
        const empty = document.getElementById("courseChipsEmpty");
        const hidden = document.getElementById("courseHiddenInputs");

        container.querySelectorAll(".course-chip").forEach((el) => el.remove());
        hidden.innerHTML = "";

        if (selected.size === 0) {
            empty?.classList.remove("hidden");
            return;
        }

        empty?.classList.add("hidden");

        selected.forEach((label, code) => {
            // Chip visual
            const chip = document.createElement("div");
            chip.className =
                "course-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold";
            chip.style.cssText =
                "background: rgba(20,80,200,0.08); color: rgb(20,80,200);";
            chip.innerHTML = `
                ${label}
                <button type="button" class="btn-remove-chip font-bold"
                    data-code="${code}"
                    style="opacity:.6; font-size:14px; line-height:1;"
                    onmouseover="this.style.opacity='1'"
                    onmouseout="this.style.opacity='.6'">×</button>
            `;
            container.appendChild(chip);

            // Input hidden — el FormEngine los tomará en el FormData automáticamente
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = "codcourses[]";
            input.value = code;
            hidden.appendChild(input);
        });
    }

    function updateAvailableList() {
        document.querySelectorAll(".course-available-item").forEach((item) => {
            const isSelected = selected.has(String(item.dataset.code)); // ← String()
            item.querySelector(".btn-add-course").disabled = isSelected;
            item.style.opacity = isSelected ? "0.4" : "1";
            item.style.pointerEvents = isSelected ? "none" : "";
        });
    }

    /* ══════════════════════════════════════
       VALIDACIÓN ANTES DEL SUBMIT
       (interceptamos antes que FormEngine)
    ══════════════════════════════════════ */
    document.getElementById("mainForm")?.addEventListener(
        "submit",
        function (e) {
            // Limpiar error previo
            const errEl = document.querySelector(
                '[data-error-for="codcourses"]',
            );
            errEl?.classList.add("hidden");

            if (selected.size === 0) {
                e.preventDefault(); // cortamos ANTES que FormEngine procese
                e.stopImmediatePropagation();
                if (errEl) {
                    errEl.textContent = "Debes seleccionar al menos un curso";
                    errEl.classList.remove("hidden");
                }
            }
            // Si hay cursos → no hacemos nada, FormEngine toma el control
        },
        true,
    ); // ← capture: true para ejecutarse ANTES que el listener de FormEngine

    /* ══════════════════════════════════════
       FORM ENGINE (no se toca)
    ══════════════════════════════════════ */
    initFormHandler({
        formSelector: "#mainForm",
        submitButtonSelector: "#btnSubmit",
        baseUrl: "/enrollment",
    });

    initTomSelect();

    /* ══════════════════════════════════════
       TABS: Individual / Masivo por curso
       (solo existen en modo "crear", no al editar)
    ══════════════════════════════════════ */
    const tabIndividual = document.getElementById("tabIndividual");
    const tabMassive = document.getElementById("tabMassive");
    const individualPanel = document.getElementById("individualPanel");
    const massivePanel = document.getElementById("massivePanel");

    function styleTab(btn, isActive) {
        if (!btn) return;
        btn.style.background = isActive ? "white" : "";
        btn.style.color = isActive ? "rgb(0,140,165)" : "#64748b";
        btn.style.boxShadow = isActive ? "0 1px 3px rgba(0,0,0,0.08)" : "";
    }

    function activateTab(tab) {
        const isIndividual = tab === "individual";
        individualPanel?.classList.toggle("hidden", !isIndividual);
        massivePanel?.classList.toggle("hidden", isIndividual);
        styleTab(tabIndividual, isIndividual);
        styleTab(tabMassive, !isIndividual);
    }

    if (tabIndividual && tabMassive) {
        tabIndividual.addEventListener("click", () => activateTab("individual"));
        tabMassive.addEventListener("click", () => activateTab("massive"));
        activateTab("individual");
    }

    /* ══════════════════════════════════════
       INSCRIPCIÓN MASIVA POR CURSO
    ══════════════════════════════════════ */
    if (massivePanel) {
        const selectedStudents = new Map(); // codstudent => label

        document.addEventListener("click", function (e) {
            const btn = e.target.closest(".btn-add-massive-student");
            if (!btn) return;
            const item = btn.closest(".massive-student-item");
            selectedStudents.set(item.dataset.code, item.dataset.label);
            renderStudentChips();
            updateStudentAvailableList();
        });

        document.addEventListener("click", function (e) {
            const btn = e.target.closest(".btn-remove-massive-chip");
            if (!btn) return;
            selectedStudents.delete(btn.dataset.code);
            renderStudentChips();
            updateStudentAvailableList();
        });

        document
            .getElementById("massiveStudentSearch")
            ?.addEventListener("input", function () {
                const q = this.value.toLowerCase().trim();
                document
                    .querySelectorAll(".massive-student-item")
                    .forEach((item) => {
                        item.style.display = item.dataset.name.includes(q)
                            ? ""
                            : "none";
                    });
            });

        function renderStudentChips() {
            const container = document.getElementById("massiveStudentChips");
            const empty = document.getElementById("massiveStudentChipsEmpty");

            container
                .querySelectorAll(".massive-student-chip")
                .forEach((el) => el.remove());

            if (selectedStudents.size === 0) {
                empty?.classList.remove("hidden");
                return;
            }

            empty?.classList.add("hidden");

            selectedStudents.forEach((label, code) => {
                const chip = document.createElement("div");
                chip.className =
                    "massive-student-chip inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold";
                chip.style.cssText =
                    "background: rgba(20,80,200,0.08); color: rgb(20,80,200);";
                chip.innerHTML = `
                    ${label}
                    <button type="button" class="btn-remove-massive-chip font-bold"
                        data-code="${code}"
                        style="opacity:.6; font-size:14px; line-height:1;"
                        onmouseover="this.style.opacity='1'"
                        onmouseout="this.style.opacity='.6'">×</button>
                `;
                container.appendChild(chip);
            });
        }

        function updateStudentAvailableList() {
            document
                .querySelectorAll(".massive-student-item")
                .forEach((item) => {
                    const isSelected = selectedStudents.has(
                        String(item.dataset.code),
                    );
                    item.querySelector(
                        ".btn-add-massive-student",
                    ).disabled = isSelected;
                    item.style.opacity = isSelected ? "0.4" : "1";
                    item.style.pointerEvents = isSelected ? "none" : "";
                });
        }

        const btnSubmitMassive = document.getElementById("btnSubmitMassive");
        const btnSubmitMassiveText = document.getElementById(
            "btnSubmitMassiveText",
        );

        btnSubmitMassive?.addEventListener("click", async function () {
            // Limpiar errores previos
            document
                .querySelectorAll('#massivePanel [data-error-for]')
                .forEach((el) => el.classList.add("hidden"));
            document.getElementById("massiveResult")?.classList.add("hidden");

            const codcourse = document.getElementById("massiveCourse")?.value;
            const codperiod = document.getElementById("massivePeriod")?.value;

            let hasError = false;
            if (!codcourse) {
                document
                    .querySelector('[data-error-for="massive-codcourse"]')
                    ?.classList.remove("hidden");
                hasError = true;
            }
            if (!codperiod) {
                document
                    .querySelector('[data-error-for="massive-codperiod"]')
                    ?.classList.remove("hidden");
                hasError = true;
            }
            if (selectedStudents.size === 0) {
                const errEl = document.querySelector(
                    '[data-error-for="massive-codstudents"]',
                );
                if (errEl) {
                    errEl.textContent =
                        "Debes seleccionar al menos un estudiante";
                    errEl.classList.remove("hidden");
                }
                hasError = true;
            }
            if (hasError) return;

            const token = document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute("content");

            btnSubmitMassive.disabled = true;
            if (btnSubmitMassiveText)
                btnSubmitMassiveText.textContent = "Inscribiendo...";

            try {
                const resp = await fetch("/enrollment/store-massive", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": token,
                        Accept: "application/json",
                    },
                    body: JSON.stringify({
                        codcourse,
                        codperiod,
                        codstudents: Array.from(selectedStudents.keys()),
                    }),
                });
                const data = await resp.json();

                if (!resp.ok || !data.success) {
                    showError(
                        data.message ??
                            "No se pudo completar la inscripción masiva",
                    );
                    return;
                }

                showSuccess(data.message);

                const resultBox = document.getElementById("massiveResult");
                const summary = document.getElementById(
                    "massiveResultSummary",
                );
                const failedList = document.getElementById(
                    "massiveResultFailedList",
                );

                if (summary) summary.textContent = data.message;
                if (failedList) {
                    if (data.failed?.length > 0) {
                        failedList.classList.remove("hidden");
                        failedList.innerHTML = data.failed
                            .map(
                                (f) =>
                                    `<div class="mb-1">• <b>${f.name ?? f.id}</b>: ${f.reason}</div>`,
                            )
                            .join("");
                    } else {
                        failedList.classList.add("hidden");
                    }
                }
                resultBox?.classList.remove("hidden");

                // Quitar de la lista disponible a los que ya quedaron inscritos
                if (data.created > 0) {
                    selectedStudents.clear();
                    renderStudentChips();
                    updateStudentAvailableList();
                }
            } catch (err) {
                showError("Error de conexión al inscribir masivamente");
            } finally {
                btnSubmitMassive.disabled = false;
                if (btnSubmitMassiveText)
                    btnSubmitMassiveText.textContent = "Inscribir a todos";
            }
        });
    }
}
