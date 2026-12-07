import TomSelect from "tom-select";

/**
 * Re-sincroniza un TomSelect cuyas <option> fueron modificadas por JS
 * (innerHTML / appendChild). Destruye la instancia y la vuelve a crear
 * leyendo las opciones actuales del select nativo.
 *
 * ⚠️ OJO: TomSelect.destroy() restaura el <select> nativo al HTML que
 * tenía en el momento de la primera inicialización (revertSettings),
 * no al HTML actual — por lo que cualquier <option> agregada después de
 * ese primer init se pierde. Para repoblar opciones dinámicamente
 * (ej. colegios según la olimpiada elegida) usa setTomSelectOptions().
 * @param {string|HTMLElement} target - Selector CSS o elemento del DOM.
 */
export function refreshTomSelect(target) {
    const el =
        typeof target === "string" ? document.querySelector(target) : target;
    if (!(el instanceof HTMLElement)) return;

    const value = el.value;
    if (el.tomselect) el.tomselect.destroy();
    initTomSelect(el);
    if (value !== "" && el.tomselect) el.tomselect.setValue(value, true);
}

/**
 * Reemplaza por completo las opciones disponibles de un TomSelect sin
 * destruir la instancia (evita el bug de refreshTomSelect que revierte
 * el <select> a su HTML original). Deja seleccionada la primera opción
 * (normalmente el placeholder tipo "Todos los colegios").
 * @param {string|HTMLElement} target - Selector CSS o elemento del DOM.
 * @param {Array<{value: string, text: string}>} options - Opciones nuevas, en orden.
 */
export function setTomSelectOptions(target, options) {
    const el =
        typeof target === "string" ? document.querySelector(target) : target;
    if (!(el instanceof HTMLElement)) return;

    const ts = el.tomselect;

    if (!ts) {
        // Aún no se inicializó TomSelect en este elemento: basta con
        // reconstruir el <select> nativo normalmente.
        el.innerHTML = "";
        options.forEach(({ value, text }) => {
            const opt = document.createElement("option");
            opt.value = value;
            opt.textContent = text;
            el.appendChild(opt);
        });
        initTomSelect(el);
        return;
    }

    ts.clear(true); // deselecciona en silencio (sin disparar "change")
    ts.clearOptions();
    options.forEach((opt) => ts.addOption(opt));
    ts.refreshOptions(false);

    const first = options[0]?.value ?? "";
    ts.setValue(first, true); // selección inicial en silencio
}

/**
 * Inicializa TomSelect de forma segura con mensajes en español.
 * @param {string|HTMLElement} target - Selector CSS o elemento del DOM.
 */
export default function initTomSelect(target = ".tom-select") {
    const elements =
        typeof target === "string"
            ? document.querySelectorAll(target)
            : [target];

    elements.forEach((el) => {
        if (!(el instanceof HTMLElement) || el.tomselect) return;

        try {
            new TomSelect(el, {
                create: false,
                allowEmptyOption: true,
                placeholder: el.dataset.placeholder || "Seleccione...",
                copyClassesToDropdown: false,
                // Montar el dropdown en <body>: evita que lo recorten
                // contenedores con overflow (toolbars con scroll, tablas, etc.)
                dropdownParent: "body",

                // Configuración de mensajes en español
                render: {
                    no_results: function (data, escape) {
                        return `<div class="no-results">No se encontraron resultados para "${escape(data.input)}"</div>`;
                    },
                    option_create: function (data, escape) {
                        return `<div class="create">Añadir <strong>${escape(data.input)}</strong>...</div>`;
                    },
                },

                onInitialize() {
                    this.wrapper.classList.add("ts-ready");
                },

                // UX de búsqueda: al enfocar se limpia el texto mostrado
                // (incluida la opción por defecto) para escribir directo;
                // si no se elige nada, se restaura la selección anterior.
                onFocus() {
                    if (this.items.length) {
                        this._stashedValue = this.items[0];
                        this.clear(true); // silent: no dispara change
                    }
                },
                onBlur() {
                    if (!this.items.length && this._stashedValue != null) {
                        this.setValue(this._stashedValue, true); // restaurar silencioso
                    }
                    this._stashedValue = null;
                },
                onItemAdd() {
                    // Selección nueva: descartar lo guardado y cerrar limpio
                    this._stashedValue = null;
                    this.setTextboxValue("");
                    this.blur();
                },
            });
        } catch (error) {
            console.error("Error inicializando TomSelect:", error, el);
        }
    });
}
