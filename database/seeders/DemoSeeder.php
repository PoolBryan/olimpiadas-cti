<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Datos de ejemplo para desarrollo y demostraciones.
 * Todos los nombres, DNI y correos son ficticios (Faker).
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Docentes de ejemplo: docente1 / docente2  (contraseña: SEED_DEMO_PASSWORD, por defecto Docente2026*)
 */
class DemoSeeder extends Seeder
{
    private Generator $faker;
    private Carbon $now;
    private array $usedDni = [];

    public function run(): void
    {
        if (DB::table('system.olympics')->exists()) {
            $this->command?->warn('Ya existen olimpiadas registradas: DemoSeeder no se vuelve a ejecutar.');
            return;
        }

        $this->faker = FakerFactory::create('es_PE');
        $this->faker->seed(2026);
        $this->now = now();
        $this->usedDni = DB::table('main.person')->pluck('identify_number')->flip()->all();

        DB::transaction(function () {
            $periods   = $this->seedPeriods();
            $olympics  = $this->seedOlympics($periods);
            $schools   = $this->seedSchools();
            $students  = $this->seedSchoolOlympic($olympics, $schools);
            $docentes  = $this->seedDocentes();
            $courses   = $this->seedCourses($docentes);
            $this->seedEnrollmentsAssistanceAndNotes($courses, $students, $periods['active']);
            $this->seedUniversity($olympics['university']);
        });

        $this->command?->info('Datos de ejemplo creados.');
    }

    /* ─────────────────────────── Periodos y olimpiadas ─────────────────────────── */

    private function seedPeriods(): array
    {
        $previous = $this->insert('system.period', 'codperiod', [
            'name' => '2025', 'start_date' => '2025-03-01', 'end_date' => '2025-12-20', 'is_active' => false,
        ]);
        $active = $this->insert('system.period', 'codperiod', [
            'name' => '2026', 'start_date' => '2026-03-01', 'end_date' => '2026-12-20', 'is_active' => true,
        ]);

        return ['previous' => $previous, 'active' => $active];
    }

    private function seedOlympics(array $periods): array
    {
        return [
            'previous'   => $this->insert('system.olympics', 'codolympic', [
                'codperiod' => $periods['previous'], 'type' => 'escolar',
                'name' => 'IV Olimpiadas Escolares en Tecnologías y Computación 2025',
            ]),
            'school'     => $this->insert('system.olympics', 'codolympic', [
                'codperiod' => $periods['active'], 'type' => 'escolar',
                'name' => 'V Olimpiadas Escolares en Tecnologías y Computación 2026',
            ]),
            'university' => $this->insert('system.olympics', 'codolympic', [
                'codperiod' => $periods['active'], 'type' => 'universitaria',
                'name' => 'I Olimpiada Universitaria de Innovación Tecnológica 2026',
            ]),
        ];
    }

    private function seedSchools(): array
    {
        $names = [
            'I.E. Santa Rosa',
            'I.E.P. Juan Jiménez Pimentel',
            'I.E. Ofelia Velásquez',
            'I.E. Virgen Dolorosa',
            'I.E.P. Los Ángeles',
            'I.E. Francisco Bolognesi',
        ];

        $ids = [];
        foreach ($names as $i => $name) {
            $ids[] = $this->insert('system.schools', 'codschool', [
                'name'        => $name,
                'slug'        => Str::slug($name),
                'description' => 'Institución educativa participante de las olimpiadas.',
                'director'    => $this->faker->name(),
                'sudirector'  => $this->faker->name(),
                'show_result' => $i < 4,
            ]);
        }
        return $ids;
    }

    /**
     * Inscribe colegios en las olimpiadas escolares, crea estudiantes y sus resultados.
     *
     * @return array<int,int> codstudent[]
     */
    private function seedSchoolOlympic(array $olympics, array $schools): array
    {
        $grades   = DB::table('main.grade')->whereNull('deleted_at')->pluck('codgrade')->all();
        $sections = DB::table('main.section')->whereNull('deleted_at')->orderBy('name_large')->limit(3)->pluck('codsection')->all();
        $students = [];

        foreach ([$olympics['previous'], $olympics['school']] as $codolympic) {
            foreach ($schools as $codschool) {
                $codolympicSchool = $this->insert('system.olympic_school', 'codolympic_school', [
                    'codolympic' => $codolympic, 'codschool' => $codschool,
                ]);

                // Estudiantes del colegio (se reutilizan entre olimpiadas)
                $schoolStudents = DB::table('system.student')->where('codschool', $codschool)->pluck('codstudent')->all();
                while (count($schoolStudents) < 10) {
                    $codperson = $this->createPerson(birthYearFrom: 2009, birthYearTo: 2016);
                    $schoolStudents[] = $this->insert('system.student', 'codstudent', [
                        'codperson' => $codperson, 'codschool' => $codschool,
                    ]);
                }

                // Resultados: puntaje 0–100, posiciones por colegio y becas a los 3 primeros
                $rows = collect($schoolStudents)->map(fn ($codstudent) => [
                    'codstudent' => $codstudent,
                    'codgrade'   => $this->faker->randomElement($grades),
                    'codsection' => $this->faker->randomElement($sections),
                    'score'      => $this->faker->randomFloat(2, 35, 100),
                ])->sortByDesc('score')->values();

                foreach ($rows as $position => $row) {
                    $this->insert('system.results', 'codresult', $row + [
                        'codolympic_school' => $codolympicSchool,
                        'position'          => $position + 1,
                        'type_scholarship'  => match (true) {
                            $position === 0 => 'BC',
                            $position <= 2  => 'BM',
                            default         => 'SB',
                        },
                    ]);
                }

                $students = array_merge($students, $schoolStudents);
            }
        }

        return array_values(array_unique($students));
    }

    /* ─────────────────────────── Docentes y cursos ─────────────────────────── */

    private function seedDocentes(): array
    {
        $password = Hash::make(env('SEED_DEMO_PASSWORD', 'Docente2026*'));
        $ids = [];

        foreach (['docente1', 'docente2'] as $username) {
            if ($existing = DB::table('security.user')->where('username', $username)->value('coduser')) {
                $ids[] = $existing;
                continue;
            }

            $ids[] = $this->insert('security.user', 'coduser', [
                'codprofile'           => SecuritySeeder::PROFILE_DOCENTE,
                'codperson'            => $this->createPerson(birthYearFrom: 1975, birthYearTo: 1995, withContact: true),
                'username'             => $username,
                'password'             => $password,
                'is_active'            => 'Y',
                'is_super'             => 'N',
                'must_change_password' => false,
            ]);
        }

        return $ids;
    }

    private function seedCourses(array $docentes): array
    {
        $courses = [
            ['568', 'Inducción Tecnológica en Ingeniería de Sistemas e Informática', 2, ['Fundamentos de computación', 'Algoritmos y lógica', 'Programación con Python', 'Herramientas de IA']],
            ['569', 'Robótica Educativa', 1, ['Electrónica básica', 'Programación por bloques', 'Proyecto final']],
            ['570', 'Ofimática para Escolares', 1, ['Procesador de textos', 'Hojas de cálculo', 'Presentaciones']],
        ];

        $ids = [];
        foreach ($courses as $i => [$code, $name, $codlevel, $modules]) {
            $fullName = "{$code} - {$name}";
            $codcourse = $this->insert('system.courses', 'codcourse', [
                'codlevel'    => $codlevel,
                'name'        => $fullName,
                'slug'        => Str::slug($fullName),
                'description' => "Curso de preparación: {$name}.",
                'code'        => $code,
                'status'      => 'A',
            ]);

            foreach ($modules as $order => $moduleName) {
                $this->insert('system.course_modules', 'codcourse_module', [
                    'codcourse' => $codcourse, 'name' => $moduleName, 'order' => $order + 1, 'status' => 'A',
                ]);
            }

            $this->insert('system.user_course', 'coduser_course', [
                'codcourse' => $codcourse, 'coduser' => $docentes[$i % count($docentes)],
            ]);

            $ids[] = $codcourse;
        }

        return $ids;
    }

    private function seedEnrollmentsAssistanceAndNotes(array $courses, array $students, int $codperiod): void
    {
        foreach ($courses as $codcourse) {
            $enrolled = $this->faker->randomElements($students, min(15, count($students)));
            $enrollments = [];

            foreach ($enrolled as $codstudent) {
                $enrollments[$codstudent] = $this->insert('system.enrollment', 'codenrollment', [
                    'codstudent' => $codstudent, 'codcourse' => $codcourse, 'codperiod' => $codperiod, 'status' => 'A',
                ]);
            }

            // 4 sesiones cerradas en las últimas semanas
            for ($week = 4; $week >= 1; $week--) {
                $date    = $this->now->copy()->subWeeks($week)->startOfWeek()->addDays(5)->setTime(8, 0);
                $session = $this->insert('system.assistance_session', 'codassistance_session', [
                    'codcourse'    => $codcourse,
                    'date'         => $date->toDateString(),
                    'time_opening' => $date,
                    'time_ending'  => $date->copy()->addHours(4),
                    'mode'         => 'closed',
                ]);

                foreach ($enrolled as $codstudent) {
                    $status = $this->faker->randomElement(['present', 'present', 'present', 'present', 'late', 'absent']);
                    $entry  = $status === 'absent' ? null : $date->copy()->addMinutes($status === 'late' ? rand(16, 40) : rand(0, 14));

                    $this->insert('system.assistance', 'codassistance', [
                        'codassistance_session' => $session,
                        'codstudent'            => $codstudent,
                        'time_entry'            => $entry,
                        'time_exit'             => $entry ? $date->copy()->addHours(4)->subMinutes(rand(0, 10)) : null,
                        'status'                => $status,
                        'status_exit'           => $entry ? 'present' : null,
                    ]);
                }
            }

            // Notas por módulo (0–20)
            $modules = DB::table('system.course_modules')->where('codcourse', $codcourse)->pluck('codcourse_module');
            foreach ($modules as $codmodule) {
                foreach ($enrollments as $codenrollment) {
                    $this->insert('system.student_notes', 'codnote', [
                        'codcourse_module' => $codmodule,
                        'codenrollment'    => $codenrollment,
                        'score'            => $this->faker->optional(0.9)->randomFloat(1, 8, 20),
                    ]);
                }
            }

            // Una justificación de ejemplo enviada por un padre
            $codstudent = $enrolled[0];
            $dni = DB::table('system.student')->join('main.person', 'person.codperson', '=', 'student.codperson')
                ->where('student.codstudent', $codstudent)->value('identify_number');
            $this->insert('system.justification', 'codjustification', [
                'codstudent' => $codstudent, 'codcourse' => $codcourse, 'dni' => $dni,
                'reason'     => 'Mi menor hijo no pudo asistir por motivos de salud. Adjunto certificado médico en secretaría.',
            ]);
        }
    }

    /* ─────────────────────────── Olimpiada universitaria ─────────────────────────── */

    private function seedUniversity(int $codolympic): void
    {
        foreach (['Universidad Nacional de San Martín', 'Universidad Nacional de la Amazonía Peruana'] as $name) {
            $this->insert('system.universities', 'coduniversity', [
                'name' => $name, 'description' => 'Universidad participante.', 'director' => $this->faker->name(),
            ]);
        }

        $careers = DB::table('main.career')->whereNull('deleted_at')->pluck('codcareer')->all();
        $cycles  = DB::table('main.cycle')->whereNull('deleted_at')->pluck('codcycle')->all();

        $rows = collect(range(1, 20))->map(fn () => [
            'codperson'                   => $this->createPerson(birthYearFrom: 1998, birthYearTo: 2007, withContact: true),
            'codcareer'                   => $this->faker->randomElement($careers),
            'codcycle'                    => $this->faker->randomElement($cycles),
            'score'                       => $this->faker->randomFloat(2, 40, 100),
            'participated_school_olympic' => $this->faker->boolean(30),
        ])->sortByDesc('score')->values();

        foreach ($rows as $position => $row) {
            $this->insert('system.university_results', 'coduniversity_result', $row + [
                'codolympic'       => $codolympic,
                'position'         => $position + 1,
                'type_scholarship' => $position === 0 ? 'BC' : ($position <= 2 ? 'BM' : 'SB'),
            ]);
        }
    }

    /* ─────────────────────────── Helpers ─────────────────────────── */

    private function createPerson(int $birthYearFrom, int $birthYearTo, bool $withContact = false): int
    {
        $gender = $this->faker->randomElement([1, 2]);
        $firstname = $gender === 1 ? $this->faker->firstNameMale() : $this->faker->firstNameFemale();

        return $this->insert('main.person', 'codperson', [
            'codtd_identify'  => 1,
            'codgender'       => $gender,
            'codcivil_status' => 1,
            'identify_number' => $this->uniqueDni(),
            'firstname'       => $firstname,
            'lastname_father' => $this->faker->lastName(),
            'lastname_mom'    => $this->faker->lastName(),
            'birthday'        => $this->faker->dateTimeBetween("{$birthYearFrom}-01-01", "{$birthYearTo}-12-31")->format('Y-m-d'),
            'phone'           => $withContact ? '9' . $this->faker->numerify('########') : null,
            'email'           => $withContact ? $this->faker->unique()->safeEmail() : null,
            'address'         => $this->faker->streetAddress(),
            'department'      => 'SAN MARTIN',
            'province'        => $this->faker->randomElement(['SAN MARTIN', 'MOYOBAMBA', 'RIOJA', 'LAMAS']),
            'district'        => $this->faker->randomElement(['TARAPOTO', 'MORALES', 'LA BANDA DE SHILCAYO']),
            'nationality'     => 'PERUANA',
        ]);
    }

    private function uniqueDni(): string
    {
        do {
            $dni = $this->faker->numerify('7#######');
        } while (isset($this->usedDni[$dni]));

        $this->usedDni[$dni] = true;
        return $dni;
    }

    private function insert(string $table, string $key, array $values): int
    {
        return DB::table($table)->insertGetId(
            $values + ['created_at' => $this->now, 'updated_at' => $this->now],
            $key
        );
    }
}
