import initFormHandler from "../../modules/form/FormEngine";
import initTomSelect from "../../plugins/tomselect";
import initImagePreview from "../../plugins/imagePreview";
import initDocumentSearch from "../../plugins/documentSearch";

export default function initPersonForm() {
    initFormHandler({
        formSelector: "#mainForm",
        submitButtonSelector: "#btnSubmit",
        baseUrl: "/person",
    });

    initTomSelect();

    initImagePreview([
        {
            input: "#photo",
            preview: "#photoPreview",
        },
    ]);

    initDocumentSearch({
        inputSelector: "#identify_number",
        typeSelector: "#codtd_identify",
        btnSelector: "#btnDocument",
        onSuccess: (data) => {
            $("#firstname").val(data.firstname || "");
            $("#lastname_father").val(data.lastname_father || "");
            $("#lastname_mom").val(data.lastname_mom || "");
            $("#birthday").val(data.birthdate || "");
            $("#address").val(data.address || "");
            $("#codgender").val(data.gender || "");
            $("#civil_status").val(data.civil_status || "");
        },
    });

    const btnDeletePhoto = document.getElementById("btnDeletePhoto");
    if (btnDeletePhoto) {
        btnDeletePhoto.addEventListener("click", async () => {
            const id = btnDeletePhoto.dataset.id;

            if (!confirm("¿Estás seguro de eliminar la foto?")) return;

            try {
                const response = await fetch(`/person/destroy_image/${id}`, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute("content"),
                        Accept: "application/json",
                    },
                });
                const data = await response.json();

                if (data.success) {
                    // Resetear preview al estado sin foto
                    const preview = document.getElementById("photoPreview");
                    preview.innerHTML = `
                        <div class="flex flex-col items-center justify-center p-4 text-center">
                            <span class="material-symbols-outlined text-[40px] mb-1"
                                style="color: #cbd5e1;">account_circle</span>
                            <p class="text-[9px] font-bold uppercase tracking-tight"
                                style="color: #94a3b8;">Sin Foto</p>
                        </div>`;

                    // Ocultar el botón
                    btnDeletePhoto.style.display = "none";
                } else {
                    alert(data.message || "No se pudo eliminar la foto.");
                }
            } catch (error) {
                console.error("Error al eliminar foto:", error);
                alert("Ocurrió un error inesperado.");
            }
        });
    }
}
