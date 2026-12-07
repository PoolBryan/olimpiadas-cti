import http from "../core/https";
import { showError } from "../core/alert";

/**
 * initNameSearch
 *
 * Plugin para buscar un estudiante por nombre con dropdown de resultados.
 * Similar a documentSearch.js pero busca por texto en vez de DNI.
 *
 * @param {Object} options
 * @param {string} options.nameSelector    - Selector del input de nombre
 * @param {string} options.dniSelector     - Selector del input de DNI (para rellenarlo al seleccionar)
 * @param {string} options.codSelector     - Selector del input hidden del codstudent
 * @param {Function} options.onSuccess     - Callback cuando se selecciona un resultado
 */
export default function initNameSearch({
    nameSelector,
    dniSelector,
    codSelector,
    onSuccess = () => {},
}) {
    const $name = $(nameSelector);
    const $dni = $(dniSelector);
    const $cod = $(codSelector);

    if (!$name.length) return;

    const $dropdown = $("#nameSearchDropdown");
    const $results = $("#nameSearchResults");

    let searchTimeout = null;

    // ── Escuchar input ────────────────────────────────────────────────────────
    $name.on("input", function () {
        const q = $(this).val().trim();

        clearTimeout(searchTimeout);

        if (q.length < 3) {
            hideDropdown();
            return;
        }

        searchTimeout = setTimeout(() => doSearch(q, $name[0]), 350);
    });

    // Cerrar al perder foco (delay para permitir click en dropdown)
    $name.on("blur", function () {
        setTimeout(hideDropdown, 200);
    });

    // ── Búsqueda ──────────────────────────────────────────────────────────────
    async function doSearch(q, inputEl) {
        try {
            const { data } = await http.get("/actions/person-name", {
                params: { q },
            });

            if (!data.success || !data.data?.length) {
                showDropdown([], inputEl);
                return;
            }

            showDropdown(data.data, inputEl);
        } catch {
            showError("Error buscando estudiante");
            hideDropdown();
        }
    }

    // ── Mostrar dropdown ──────────────────────────────────────────────────────
    function showDropdown(students, inputEl) {
        if (!students.length) {
            $results.html(`
                <div class="px-4 py-3 text-xs text-slate-400 text-center">
                    Sin resultados
                </div>
            `);
        } else {
            $results.html(
                students
                    .map(
                        (s) => `
    <div class="name-result-item px-4 py-2.5 flex items-center gap-3 cursor-pointer transition-colors"
        style="border-bottom: 1px solid #f8fafc;"
        onmouseover="this.style.background='#f0f9fa'"
        onmouseout="this.style.background=''"
        data-fullname="${s.fullname}"
        data-dni="${s.identify}"
        data-firstname="${s.firstname}"
        data-lastname-father="${s.lastname_father}"
        data-lastname-mom="${s.lastname_mom}">
        <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
            style="background: rgb(20,80,200);">
            ${s.fullname.charAt(0).toUpperCase()}
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-semibold text-slate-700 truncate">${s.fullname}</p>
            <p class="text-[11px] text-slate-400">DNI: ${s.identify}</p>
        </div>
    </div>
`,
                    )
                    .join(""),
            );

            // Seleccionar resultado
            $results.find(".name-result-item").on("mousedown", function (e) {
                e.preventDefault();
                const student = {
                    fullname: $(this).data("fullname"),
                    dni: $(this).data("dni"),
                    firstname: $(this).data("firstname"),
                    lastnameFather: $(this).data("lastname-father"),
                    lastnameMom: $(this).data("lastname-mom"),
                };

                $name.val(student.fullname);
                $dni.val(student.dni);

                // Feedback visual
                $name.css("border-color", "rgba(160,185,0,0.5)");
                $dni.css("border-color", "rgba(160,185,0,0.5)");

                onSuccess(student);
                hideDropdown();
            });
        }

        // Posicionar bajo el input
        const rect = inputEl.getBoundingClientRect();
        $dropdown.css({
            top: rect.bottom + window.scrollY + 4,
            left: rect.left + window.scrollX,
            width: Math.max(rect.width, 300),
        });

        $dropdown.removeClass("hidden");
    }

    function hideDropdown() {
        $dropdown.addClass("hidden");
    }

    // Cerrar si se hace click fuera
    $(document).on("click.nameSearch", function (e) {
        if (
            !$(e.target).closest("#nameSearchDropdown").length &&
            !$(e.target).is($name)
        ) {
            hideDropdown();
        }
    });
}
