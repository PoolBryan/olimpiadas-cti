import { showSuccess, showError } from "../../core/alert";

export default function () {
    const courseSelect = document.getElementById("courseSelect");
    const btnSaveAll   = document.getElementById("btnSaveAll");

    // Redirigir al cambiar de curso
    courseSelect?.addEventListener("change", () => {
        const val = courseSelect.value;
        window.location.href = val ? `/note/take?codcourse=${val}` : "/note/take";
    });

    // Guardar todas las notas
    btnSaveAll?.addEventListener("click", async () => {
        const inputs = document.querySelectorAll(".note-input");
        const notes  = [];

        inputs.forEach((inp) => {
            const val = inp.value.trim();
            notes.push({
                codcourse_module: parseInt(inp.dataset.codmodule),
                codenrollment:    parseInt(inp.dataset.codenrollment),
                score:            val !== "" ? parseFloat(val) : null,
            });
        });

        if (!notes.length) {
            showError("No hay notas para guardar");
            return;
        }

        btnSaveAll.disabled = true;
        btnSaveAll.textContent = "Guardando...";

        try {
            const res  = await fetch("/note/store", {
                method:  "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    codcourse: window.currentCourseId,
                    notes,
                }),
            });

            const json = await res.json();

            if (!res.ok || !json.success) {
                showError(json.message ?? "Error al guardar");
                return;
            }

            showSuccess(json.message);
        } catch {
            showError("Error de conexión");
        } finally {
            btnSaveAll.disabled = false;
            btnSaveAll.innerHTML = `<span class="material-symbols-outlined text-[16px]">save</span> Guardar todo`;
        }
    });
}
