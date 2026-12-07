export default function () {
    const form = document.getElementById("mainForm");
    const btn  = document.getElementById("btnSubmit");
    const txt  = document.getElementById("btnText");

    form?.addEventListener("submit", () => {
        if (!btn) return;
        btn.disabled = true;
        btn.style.opacity = "0.7";
        if (txt) txt.textContent = "Generando...";

        // Restaurar tras 8 segundos (tiempo prudente para PDF grande)
        setTimeout(() => {
            btn.disabled = false;
            btn.style.opacity = "1";
            if (txt) txt.textContent = "Generar PDF";
        }, 8000);
    });
}
