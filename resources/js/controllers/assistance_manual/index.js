import initTomSelect from "../../plugins/tomselect";

const URL_COURSES  = '/assistance/manual/available-courses';
const URL_STUDENTS = '/assistance/manual/students';
const URL_STORE    = '/assistance/manual/store';
const URL_LIST     = '/assistance/list';

function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

// ── Destruye el Tom Select del course select si existe y lo re-inicia ───────
function reloadTomSelect() {
    const sel = document.getElementById('codcourse');
    if (!sel) return;
    if (sel.tomselect) sel.tomselect.destroy();
    initTomSelect(sel);
}

// ── Cargar cursos disponibles para una fecha ─────────────────────────────────
async function loadCourses(date) {
    const hint = document.getElementById('courseHint');
    const btn  = document.getElementById('btnLoadStudents');

    try {
        const res  = await fetch(`${URL_COURSES}?date=${date}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const json = await res.json();

        const sel = document.getElementById('codcourse');
        if (sel.tomselect) sel.tomselect.destroy();

        sel.innerHTML = '';
        sel.disabled  = false;

        if (!json.success || !json.data.length) {
            const opt = document.createElement('option');
            opt.value       = '';
            opt.textContent = '— Sin cursos disponibles para esta fecha —';
            sel.appendChild(opt);
            if (hint) hint.textContent = 'todos los cursos ya tienen sesión';
        } else {
            const def = document.createElement('option');
            def.value       = '';
            def.textContent = '— Selecciona un curso —';
            sel.appendChild(def);

            json.data.forEach(c => {
                const opt = document.createElement('option');
                opt.value       = c.codcourse;
                opt.textContent = `${c.code} — ${c.name}`;
                sel.appendChild(opt);
            });

            if (hint) hint.textContent =
                `${json.data.length} curso${json.data.length !== 1 ? 's' : ''} disponible${json.data.length !== 1 ? 's' : ''}`;
        }

        // Re-inicializar Tom Select sobre el elemento actualizado
        initTomSelect(sel);

        if (btn) btn.disabled = true;

    } catch (e) {
        console.error('Error cargando cursos:', e);
    }
}

// ── Renderizar tabla ─────────────────────────────────────────────────────────
function setStatus(tr, status) {
    tr.dataset.current = status;
    const [btnA, btnF] = tr.querySelectorAll('.att-btn');
    if (status === 'present') {
        btnA.style.background = 'rgb(34,120,0)';  btnA.style.color = '#fff';
        btnF.style.background = '#f1f5f9';         btnF.style.color = '#94a3b8';
    } else {
        btnA.style.background = '#f1f5f9';         btnA.style.color = '#94a3b8';
        btnF.style.background = 'rgb(185,30,30)';  btnF.style.color = '#fff';
    }
    updateCounts();
}

function renderTable(students) {
    const tbody = document.getElementById('studentsTableBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    students.forEach((s, i) => {
        const tr = document.createElement('tr');
        tr.style.background    = i % 2 === 0 ? '#fff' : '#f8fafc';
        tr.dataset.codstudent  = s.codstudent;
        tr.dataset.current     = 'present';

        tr.innerHTML = `
            <td class="px-3 py-2.5 text-xs text-center text-slate-400 font-semibold" style="border:1px solid #e8edf2;">${i + 1}</td>
            <td class="px-3 py-2.5 text-xs text-center font-mono text-slate-600" style="border:1px solid #e8edf2;">${s.dni}</td>
            <td class="px-3 py-2.5 text-sm font-semibold text-slate-800" style="border:1px solid #e8edf2;">${s.name}</td>
            <td class="px-3 py-2.5 text-center" style="border:1px solid #e8edf2;">
                <div class="inline-flex rounded-lg overflow-hidden" style="border:1.5px solid #e2e8f0;">
                    <button type="button" class="att-btn px-4 py-1 text-xs font-bold transition-all"
                        data-status="present" style="background:rgb(34,120,0); color:#fff;">A</button>
                    <button type="button" class="att-btn px-4 py-1 text-xs font-bold transition-all"
                        data-status="absent" style="background:#f1f5f9; color:#94a3b8;">F</button>
                </div>
            </td>
        `;

        tr.querySelectorAll('.att-btn').forEach(btn =>
            btn.addEventListener('click', () => setStatus(tr, btn.dataset.status))
        );

        tbody.appendChild(tr);
    });
}

function updateCounts() {
    let p = 0, a = 0;
    document.querySelectorAll('#studentsTableBody tr').forEach(tr => {
        tr.dataset.current === 'present' ? p++ : a++;
    });
    const cp = document.getElementById('countPresent');
    const ca = document.getElementById('countAbsent');
    if (cp) cp.textContent = p;
    if (ca) ca.textContent = a;
}

// ── Init principal ───────────────────────────────────────────────────────────
export default function () {
    const dateInput = document.getElementById('date');
    if (!dateInput) return;

    // Carga inicial de cursos
    loadCourses(dateInput.value);

    // Al cambiar la fecha → recargar cursos disponibles
    dateInput.addEventListener('change', () => {
        loadCourses(dateInput.value);
        document.getElementById('studentsPanel')?.classList.add('hidden');
    });

    // Listener único en el select nativo — Tom Select dispara el 'change' nativo al seleccionar
    document.getElementById('codcourse')?.addEventListener('change', function () {
        const btn = document.getElementById('btnLoadStudents');
        if (btn) btn.disabled = !this.value;
        document.getElementById('studentsPanel')?.classList.add('hidden');
    });

    // Cargar estudiantes
    document.getElementById('btnLoadStudents')?.addEventListener('click', async () => {
        const sel        = document.getElementById('codcourse');
        const codcourse  = sel?.value;
        const date       = dateInput.value;
        const time_entry = document.getElementById('time_entry')?.value;

        if (!codcourse)  return;
        if (!date)       return;
        if (!time_entry) return;

        try {
            const res  = await fetch(`${URL_STUDENTS}?codcourse=${codcourse}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const json = await res.json();

            if (!json.success || !json.data.length) return;

            renderTable(json.data);
            updateCounts();
            document.getElementById('studentsPanel')?.classList.remove('hidden');
            document.getElementById('studentsPanel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (e) {
            console.error('Error cargando estudiantes:', e);
        }
    });

    // Marcar todos
    document.getElementById('btnMarkAll')?.addEventListener('click', () => {
        document.querySelectorAll('#studentsTableBody tr').forEach(tr => setStatus(tr, 'present'));
    });
    document.getElementById('btnMarkAllAbsent')?.addEventListener('click', () => {
        document.querySelectorAll('#studentsTableBody tr').forEach(tr => setStatus(tr, 'absent'));
    });

    // Guardar
    document.getElementById('btnSave')?.addEventListener('click', async () => {
        const sel        = document.getElementById('codcourse');
        const codcourse  = sel?.value;
        const date       = dateInput.value;
        const time_entry = document.getElementById('time_entry')?.value;

        if (!codcourse || !date || !time_entry) return;

        const attendance = {};
        document.querySelectorAll('#studentsTableBody tr').forEach(tr => {
            attendance[tr.dataset.codstudent] = tr.dataset.current;
        });

        if (!Object.keys(attendance).length) return;

        const btn     = document.getElementById('btnSave');
        btn.disabled  = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span> Guardando...';

        try {
            const res  = await fetch(URL_STORE, {
                method  : 'POST',
                headers : {
                    'Content-Type'    : 'application/json',
                    'X-CSRF-TOKEN'    : getCsrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ codcourse, date, time_entry, attendance }),
            });
            const json = await res.json();

            if (json.success) {
                window.location.href = URL_LIST;
            } else {
                btn.disabled  = false;
                btn.innerHTML = '<span class="material-symbols-outlined text-[18px]">save</span> Guardar sesión';
            }
        } catch (e) {
            btn.disabled  = false;
            btn.innerHTML = '<span class="material-symbols-outlined text-[18px]">save</span> Guardar sesión';
        }
    });
}
