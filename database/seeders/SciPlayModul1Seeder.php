<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SciPlayModul1Seeder extends Seeder
{
    /**
     * Run the database seeds for SciPlay Modul 1 (Litar Bersiri dan Litar Selari).
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedUsersAndPermissions();
            $this->seedExperiments();
        });
    }

    /**
     * Seed the default teacher and student group accounts along with student permissions.
     */
    private function seedUsersAndPermissions(): void
    {
        $now = now();
        $hashedPassword = Hash::make('password123');

        $accounts = [
            [
                'name' => 'Cikgu Sains',
                'username' => 'guru_sains',
                'email' => 'guru@sciplay.test',
                'role' => 'teacher',
                'class_name' => null,
                'group_name' => null,
                'is_active' => true,
            ],
            [
                'name' => '5 Bestari - Kumpulan 1',
                'username' => 'kumpulan1',
                'email' => 'kumpulan1@sciplay.test',
                'role' => 'student',
                'class_name' => '5 Bestari',
                'group_name' => 'Kumpulan 1',
                'is_active' => true,
            ],
            [
                'name' => '5 Bestari - Kumpulan 2',
                'username' => 'kumpulan2',
                'email' => 'kumpulan2@sciplay.test',
                'role' => 'student',
                'class_name' => '5 Bestari',
                'group_name' => 'Kumpulan 2',
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $account) {
            $existingUser = DB::table('users')
                ->where('username', $account['username'])
                ->orWhere('email', $account['email'])
                ->first();

            $userValues = [
                'name' => $account['name'],
                'username' => $account['username'],
                'email' => $account['email'],
                'email_verified_at' => $now,
                'password' => $hashedPassword,
                'role' => $account['role'],
                'class_name' => $account['class_name'],
                'group_name' => $account['group_name'],
                'is_active' => $account['is_active'],
                'updated_at' => $now,
            ];

            if ($existingUser !== null) {
                DB::table('users')
                    ->where('id', $existingUser->id)
                    ->update($userValues);
                $userId = (int) $existingUser->id;
            } else {
                $userId = (int) DB::table('users')->insertGetId(array_merge($userValues, [
                    'created_at' => $now,
                ]));
            }

            if ($account['role'] === 'student') {
                $this->upsertRecord(
                    'student_permissions',
                    ['user_id' => $userId],
                    [
                        'ai_access' => true,
                        'modul1_enabled' => true,
                        'can_export_pdf' => true,
                    ],
                );
            }
        }
    }

    /**
     * Seed the six Modul 1 experiments (E1.1 to E1.6) aligned with DSKP Sains Tahun 5.
     */
    private function seedExperiments(): void
    {
        foreach ($this->getExperimentsData() as $experiment) {
            $this->upsertRecord(
                'experiments',
                ['code' => $experiment['code']],
                [
                    'title' => $experiment['title'],
                    'sp_code' => $experiment['sp_code'],
                    'template_type' => $experiment['template_type'],
                    'intro_notes' => $experiment['intro_notes'],
                    'experiment_notes' => $experiment['experiment_notes'],
                    'steps_json' => json_encode($experiment['steps_json'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ],
            );
        }
    }

    /**
     * Insert or update a record idempotently while preserving created_at on updates.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $values
     */
    private function upsertRecord(string $table, array $attributes, array $values): void
    {
        $now = now();
        $existing = DB::table($table)->where($attributes)->first();

        if ($existing !== null) {
            DB::table($table)
                ->where($attributes)
                ->update(array_merge($values, [
                    'updated_at' => $now,
                ]));
        } else {
            DB::table($table)->insert(array_merge($attributes, $values, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    /**
     * Return structured DSKP Sains Tahun 5 Modul 1 experiment definitions.
     *
     * @return list<array{
     *     code: string,
     *     title: string,
     *     sp_code: string,
     *     template_type: string,
     *     intro_notes: ?string,
     *     experiment_notes: string,
     *     steps_json: array{
     *         circuit_type: string,
     *         steps: list<array{
     *             step: int,
     *             title: string,
     *             instruction: string,
     *             checkpoint: array{code: string, prompt: string, expected: string},
     *             hint_level_1: string,
     *             hint_level_2: string,
     *             hint_level_3: string
     *         }>
     *     }
     * }>
     */
    private function getExperimentsData(): array
    {
        return [
            [
                'code' => 'E1.1',
                'title' => 'Kecerahan Mentol dalam Litar Bersiri dan Litar Selari',
                'sp_code' => '5.2.3',
                'template_type' => 'full_report',
                'intro_notes' => <<<'TEXT'
### Pengenalan Asas Litar Elektrik (Sains Tahun 5)

**1. Apakah Litar Elektrik Lengkap?**
Litar elektrik lengkap ialah laluan tertutup yang membolehkan arus elektrik mengalir dari sumber tenaga (sel kering) melalui wayar penyambung, suis tertutup, dan mentol sehingga mentol menyala. Jika wayar terputus atau suis terbuka, litar menjadi tidak lengkap dan mentol tidak akan menyala.

**2. Litar Bersiri**
- Semua komponen disusun sebaris dalam **satu laluan arus elektrik sahaja**.
- Arus elektrik yang sama mengalir melalui setiap mentol satu demi satu.
- Tenaga elektrik daripada sel kering dikongsi oleh semua mentol dalam litar tersebut.

**3. Litar Selari**
- Komponen disusun pada **dua atau lebih laluan (cabang) arus elektrik**.
- Setiap mentol mempunyai laluannya sendiri yang bersambung terus ke sumber tenaga.
- Setiap cabang menerima tenaga elektrik yang sama penuh daripada sel kering.

**4. Simbol Komponen Elektrik**
- **Sel kering**: Garisan panjang (terminal positif, `+`) dan garisan pendek tebal (terminal negatif, `-`). Berfungsi membekalkan tenaga elektrik.
- **Mentol**: Bulatan dengan tanda pangkah (`⊗`) di tengah. Berfungsi menukarkan tenaga elektrik kepada tenaga cahaya dan haba.
- **Suis**: Dua titik dengan garisan pemutus yang boleh dibuka (suis terbuka — arus terputus) atau ditutup (suis tertutup — arus mengalir). Berfungsi menyambung dan memutuskan litar elektrik.
- **Wayar penyambung**: Garisan lurus yang menghubungkan semua komponen untuk mengalirkan arus elektrik.
TEXT,
                'experiment_notes' => 'Dalam eksperimen ini, kamu akan membandingkan kecerahan mentol antara litar bersiri dengan litar selari menggunakan bilangan sel kering dan bilangan mentol yang sama (contohnya 2 sel kering dan 2 mentol). Perhatikan dengan teliti susunan mentol mana yang menyala lebih cerah dan fikirkan sebabnya berdasarkan laluan arus elektrik!',
                'steps_json' => [
                    'circuit_type' => 'comparison',
                    'steps' => [
                        [
                            'step' => 1,
                            'title' => 'Bina Litar Bersiri',
                            'instruction' => 'Susun 2 sel kering, 1 suis, dan 2 mentol dalam satu laluan tunggal (litar bersiri). Tutup suis dan perhatikan kecerahan kedua-dua mentol.',
                            'checkpoint' => [
                                'code' => 'E1.1-CP1',
                                'prompt' => 'Adakah kedua-dua mentol dalam litar bersiri menyala dengan tahap kecerahan yang malap atau sederhana?',
                                'expected' => 'Litar bersiri lengkap dibina (2 sel kering, 2 mentol, suis tertutup) dan kedua-dua mentol menyala lebih malap.',
                            ],
                            'hint_level_1' => 'Pastikan semua komponen disambung dalam satu gelung tertutup tanpa bercabang.',
                            'hint_level_2' => 'Sambungkan sel kering → suis → mentol 1 → mentol 2 → kembali ke sel kering, kemudian klik suis untuk menutupnya.',
                            'hint_level_3' => 'Pilih mod Litar Bersiri, tetapkan 2 sel kering dan 2 mentol, pastikan semua wayar bersambung kemas, dan tekan suis ke kedudukan TUTUP.',
                        ],
                        [
                            'step' => 2,
                            'title' => 'Bina Litar Selari',
                            'instruction' => 'Seterusnya, bina litar selari menggunakan bilangan komponen yang sama: 2 sel kering, suis, dan 2 mentol pada dua cabang berbeza. Tutup suis dan perhatikan nyalaan mentol.',
                            'checkpoint' => [
                                'code' => 'E1.1-CP2',
                                'prompt' => 'Apakah perubahan kecerahan mentol dalam litar selari berbanding litar bersiri tadi?',
                                'expected' => 'Litar selari lengkap dibina (2 sel kering, 2 mentol pada 2 cabang) dan kedua-dua mentol menyala lebih cerah.',
                            ],
                            'hint_level_1' => 'Pastikan setiap mentol berada pada cabang wayarnya sendiri dan bilangan sel kering kekal 2.',
                            'hint_level_2' => 'Letakkan Mentol 1 pada cabang atas dan Mentol 2 pada cabang bawah yang kedua-duanya bersambung ke sel kering, lalu tutup suis.',
                            'hint_level_3' => 'Pilih mod Litar Selari, tetapkan 2 sel kering dan 2 mentol, tutup suis utama dan suis cabang, kemudian bandingkan kecerahan cahaya mentol.',
                        ],
                        [
                            'step' => 3,
                            'title' => 'Rekod Pemerhatian Perbandingan',
                            'instruction' => 'Bandingkan bacaan dan visual kecerahan mentol bagi kedua-dua jenis litar dan rekodkan pemerhatian kamu dalam jadual.',
                            'checkpoint' => [
                                'code' => 'E1.1-CP3',
                                'prompt' => 'Litar manakah yang menghasilkan nyalaan mentol lebih cerah?',
                                'expected' => 'Mentol dalam litar selari menyala lebih cerah berbanding mentol dalam litar bersiri.',
                            ],
                            'hint_level_1' => 'Lihat perbezaan saiz dan kekuatan cahaya mentol antara kedua-dua litar yang mempunyai bilangan sel kering yang sama.',
                            'hint_level_2' => 'Dalam litar bersiri, tenaga elektrik dikongsi oleh 2 mentol; dalam litar selari, setiap mentol mendapat laluan sendiri.',
                            'hint_level_3' => 'Catatkan bahawa mentol dalam litar selari menyala LEBIH CERAH daripada mentol dalam litar bersiri.',
                        ],
                        [
                            'step' => 4,
                            'title' => 'Bina Kesimpulan Eksperimen',
                            'instruction' => 'Lengkapkan pemboleh ubah (dimanipulasi, bergerak balas, dimalarkan) serta kesimpulan untuk laporan eksperimen.',
                            'checkpoint' => [
                                'code' => 'E1.1-CP4',
                                'prompt' => 'Mengapakah mentol dalam litar selari lebih cerah?',
                                'expected' => 'Mentol dalam litar selari lebih cerah kerana terdapat lebih daripada satu laluan arus elektrik dan tenaga elektrik tidak dikongsi secara bersiri.',
                            ],
                            'hint_level_1' => 'Fikirkan apa yang diubah (jenis litar), apa yang diperhatikan (kecerahan mentol), dan apa yang ditetapkan sama.',
                            'hint_level_2' => 'Pemboleh ubah dimanipulasi ialah jenis susunan litar; pemboleh ubah dimalarkan ialah bilangan sel kering dan bilangan mentol.',
                            'hint_level_3' => 'Tulis kesimpulan: Mentol dalam litar selari menyala lebih cerah berbanding mentol dalam litar bersiri apabila bilangan sel kering dan bilangan mentol adalah sama.',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'E1.2',
                'title' => 'Kesan Bilangan Sel Kering terhadap Kecerahan Mentol dalam Litar Bersiri',
                'sp_code' => '5.2.5',
                'template_type' => 'full_report',
                'intro_notes' => null,
                'experiment_notes' => 'Dalam eksperimen ini, kamu akan menyiasat bagaimana bilangan sel kering (1, 2, dan 3 sel kering) mempengaruhi kecerahan mentol dalam litar bersiri. Kekalkan bilangan mentol supaya ujian kamu adil (contohnya 2 mentol sahaja sepanjang penyiasatan).',
                'steps_json' => [
                    'circuit_type' => 'series',
                    'steps' => [
                        [
                            'step' => 1,
                            'title' => 'Uji dengan 1 Sel Kering',
                            'instruction' => 'Bina litar bersiri dengan 1 sel kering, 1 suis, dan 2 mentol. Tutup suis dan perhatikan tahap kecerahan mentol.',
                            'checkpoint' => [
                                'code' => 'E1.2-CP1',
                                'prompt' => 'Bagaimanakah tahap kecerahan mentol apabila hanya 1 sel kering digunakan?',
                                'expected' => 'Litar bersiri dengan 1 sel kering dan 2 mentol menyala malap.',
                            ],
                            'hint_level_1' => 'Mulakan dengan bilangan sel kering paling sedikit iaitu 1 biji.',
                            'hint_level_2' => 'Pastikan susunan adalah litar bersiri dengan 2 mentol dan suis ditutup untuk melihat cahaya mentol.',
                            'hint_level_3' => 'Tetapkan bilangan sel kering = 1, bilangan mentol = 2 dalam litar bersiri, tutup suis, dan rekodkan nyalaan sebagai "Malap".',
                        ],
                        [
                            'step' => 2,
                            'title' => 'Tambah kepada 2 Sel Kering',
                            'instruction' => 'Tambahkan sel kering menjadi 2 biji (disusun bersiri) sambil mengekalkan 2 mentol. Tutup suis dan perhatikan perubahan kecerahan.',
                            'checkpoint' => [
                                'code' => 'E1.2-CP2',
                                'prompt' => 'Apakah yang berlaku kepada kecerahan mentol apabila bilangan sel kering ditambah kepada 2?',
                                'expected' => 'Mentol menyala lebih cerah (sederhana) berbanding ketika menggunakan 1 sel kering.',
                            ],
                            'hint_level_1' => 'Ubah bilangan sel kering sahaja; jangan ubah bilangan mentol.',
                            'hint_level_2' => 'Bandingkan cahaya mentol sekarang dengan pemerhatian 1 sel kering tadi.',
                            'hint_level_3' => 'Tetapkan bilangan sel kering = 2 (mentol kekal 2), tutup suis, dan rekodkan nyalaan sebagai "Sederhana cerah".',
                        ],
                        [
                            'step' => 3,
                            'title' => 'Tambah kepada 3 Sel Kering',
                            'instruction' => 'Tambahkan lagi kepada 3 sel kering dalam litar bersiri yang sama dengan 2 mentol. Perhatikan dan rekodkan kecerahan mentol.',
                            'checkpoint' => [
                                'code' => 'E1.2-CP3',
                                'prompt' => 'Apakah corak perubahan kecerahan dari 1 ke 2 ke 3 sel kering?',
                                'expected' => 'Mentol menyala paling cerah dengan 3 sel kering; kecerahan semakin bertambah.',
                            ],
                            'hint_level_1' => 'Perhatikan trend kecerahan daripada ujian pertama hingga ujian ketiga.',
                            'hint_level_2' => 'Lebih banyak sel kering bermakna lebih banyak tenaga elektrik dibekalkan ke litar.',
                            'hint_level_3' => 'Tetapkan bilangan sel kering = 3 (mentol kekal 2), tutup suis, dan rekodkan nyalaan sebagai "Paling cerah".',
                        ],
                        [
                            'step' => 4,
                            'title' => 'Rumuskan Hubungan Pemboleh Ubah',
                            'instruction' => 'Nyatakan hipotesis, pemboleh ubah, dan kesimpulan berdasarkan data eksperimen litar bersiri kamu.',
                            'checkpoint' => [
                                'code' => 'E1.2-CP4',
                                'prompt' => 'Apakah hubungan antara bilangan sel kering dengan kecerahan mentol dalam litar bersiri?',
                                'expected' => 'Semakin bertambah bilangan sel kering, semakin bertambah kecerahan mentol dalam litar bersiri.',
                            ],
                            'hint_level_1' => 'Gunakan ayat pola "Semakin..., semakin..." untuk menghubungkan pemboleh ubah.',
                            'hint_level_2' => 'Pemboleh ubah dimanipulasi ialah bilangan sel kering; pemboleh ubah bergerak balas ialah kecerahan mentol.',
                            'hint_level_3' => 'Kesimpulan: Semakin bertambah bilangan sel kering dalam litar bersiri, semakin cerah nyalaan mentol.',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'E1.3',
                'title' => 'Kesan Bilangan Mentol terhadap Kecerahan Mentol dalam Litar Bersiri',
                'sp_code' => '5.2.4',
                'template_type' => 'full_report',
                'intro_notes' => null,
                'experiment_notes' => 'Dalam eksperimen ini, kamu akan mengubah bilangan mentol (1, 2, dan 3 mentol) yang disusun secara bersiri sambil mengekalkan bilangan sel kering (contohnya 2 sel kering). Perhatikan apa yang berlaku apabila semakin banyak mentol berkongsi satu laluan arus elektrik yang sama!',
                'steps_json' => [
                    'circuit_type' => 'series',
                    'steps' => [
                        [
                            'step' => 1,
                            'title' => 'Uji dengan 1 Mentol',
                            'instruction' => 'Bina litar bersiri dengan 2 sel kering, 1 suis, dan 1 mentol. Tutup suis dan perhatikan kecerahan mentol tersebut.',
                            'checkpoint' => [
                                'code' => 'E1.3-CP1',
                                'prompt' => 'Bagaimanakah nyalaan mentol apabila hanya 1 mentol digunakan dalam litar bersiri?',
                                'expected' => 'Mentol tunggal menyala paling cerah kerana menerima semua tenaga elektrik.',
                            ],
                            'hint_level_1' => 'Tetapkan bilangan sel kering pada 2 biji sepanjang eksperimen ini.',
                            'hint_level_2' => 'Pasang hanya 1 mentol dalam litar bersiri dan tutup suis untuk melihat kecerahan awalnya.',
                            'hint_level_3' => 'Tetapkan sel kering = 2, mentol = 1 dalam litar bersiri, tutup suis, dan rekodkan nyalaan sebagai "Paling cerah".',
                        ],
                        [
                            'step' => 2,
                            'title' => 'Tambah kepada 2 Mentol Bersiri',
                            'instruction' => 'Tambahkan mentol kedua secara sebaris dalam litar bersiri yang sama (kekalkan 2 sel kering). Tutup suis dan bandingkan kecerahannya.',
                            'checkpoint' => [
                                'code' => 'E1.3-CP2',
                                'prompt' => 'Adakah mentol menjadi lebih cerah atau lebih malap selepas mentol kedua ditambah?',
                                'expected' => 'Kedua-dua mentol menjadi lebih malap (sederhana) berbanding 1 mentol sahaja.',
                            ],
                            'hint_level_1' => 'Ingat, dalam litar bersiri semua mentol berkongsi satu laluan arus yang sama.',
                            'hint_level_2' => 'Kekalkan 2 sel kering, ubah bilangan mentol kepada 2, dan bandingkan dengan pemerhatian Langkah 1.',
                            'hint_level_3' => 'Tetapkan sel kering = 2, mentol = 2 dalam litar bersiri, tutup suis, dan rekodkan nyalaan sebagai "Sederhana / kurang cerah".',
                        ],
                        [
                            'step' => 3,
                            'title' => 'Tambah kepada 3 Mentol Bersiri',
                            'instruction' => 'Tambahkan mentol ketiga secara bersiri (kekalkan 2 sel kering). Tutup suis dan rekodkan pemerhatian kecerahan.',
                            'checkpoint' => [
                                'code' => 'E1.3-CP3',
                                'prompt' => 'Apakah pemerhatian kecerahan apabila 3 mentol dipasang dalam litar bersiri?',
                                'expected' => 'Ketiga-tiga mentol menyala paling malap.',
                            ],
                            'hint_level_1' => 'Perhatikan bagaimana cahaya mentol semakin berkurang apabila lebih banyak mentol berkongsi tenaga.',
                            'hint_level_2' => 'Pastikan bilangan sel kering masih 2 supaya perbandingan sah.',
                            'hint_level_3' => 'Tetapkan sel kering = 2, mentol = 3 dalam litar bersiri, tutup suis, dan rekodkan nyalaan sebagai "Paling malap".',
                        ],
                        [
                            'step' => 4,
                            'title' => 'Bina Kesimpulan Pola Perubahan',
                            'instruction' => 'Lengkapkan laporan penuh termasuk hipotesis, pemboleh ubah, dan kesimpulan eksperimen.',
                            'checkpoint' => [
                                'code' => 'E1.3-CP4',
                                'prompt' => 'Apakah hubungan antara bilangan mentol dengan kecerahan mentol dalam litar bersiri?',
                                'expected' => 'Semakin bertambah bilangan mentol dalam litar bersiri, semakin malap nyalaan mentol.',
                            ],
                            'hint_level_1' => 'Perhatikan sama ada kecerahan meningkat atau menurun apabila bilangan mentol bertambah.',
                            'hint_level_2' => 'Pemboleh ubah dimanipulasi ialah bilangan mentol; pemboleh ubah dimalarkan ialah bilangan sel kering dan jenis litar.',
                            'hint_level_3' => 'Kesimpulan: Semakin bertambah bilangan mentol dalam litar bersiri, semakin berkurang (malap) kecerahan mentol.',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'E1.4',
                'title' => 'Kesan Bilangan Sel Kering terhadap Kecerahan Mentol dalam Litar Selari',
                'sp_code' => '5.2.5',
                'template_type' => 'full_report',
                'intro_notes' => null,
                'experiment_notes' => 'Sekarang kamu akan menyiasat kesan menambah bilangan sel kering (1, 2, dan 3 sel kering) terhadap kecerahan mentol dalam litar selari. Kekalkan bilangan mentol pada 2 cabang selari supaya penyiasatan kekal adil.',
                'steps_json' => [
                    'circuit_type' => 'parallel',
                    'steps' => [
                        [
                            'step' => 1,
                            'title' => 'Uji Litar Selari dengan 1 Sel Kering',
                            'instruction' => 'Bina litar selari dengan 1 sel kering dan 2 mentol pada dua cabang berasingan. Tutup suis dan perhatikan kecerahan kedua-dua mentol.',
                            'checkpoint' => [
                                'code' => 'E1.4-CP1',
                                'prompt' => 'Bagaimanakah nyalaan kedua-dua mentol dengan 1 sel kering dalam litar selari?',
                                'expected' => 'Kedua-dua mentol menyala dengan kecerahan rendah (malap/sederhana rendah) yang sama antara satu sama lain.',
                            ],
                            'hint_level_1' => 'Pastikan kedua-dua mentol disusun secara selari pada cabang masing-masing.',
                            'hint_level_2' => 'Gunakan 1 sel kering sahaja dahulu, tutup suis, dan perhatikan tahap cahaya mentol.',
                            'hint_level_3' => 'Pilih Litar Selari, tetapkan sel kering = 1, mentol = 2, tutup semua suis, dan rekodkan nyalaan awal sebagai "Malap / kurang cerah".',
                        ],
                        [
                            'step' => 2,
                            'title' => 'Tambah kepada 2 Sel Kering',
                            'instruction' => 'Tambahkan sumber tenaga kepada 2 sel kering sambil mengekalkan 2 mentol selari. Tutup suis dan perhatikan perubahan kecerahan.',
                            'checkpoint' => [
                                'code' => 'E1.4-CP2',
                                'prompt' => 'Apakah yang berlaku kepada kecerahan mentol apabila sel kering ditambah kepada 2?',
                                'expected' => 'Kedua-dua mentol menyala lebih cerah berbanding menggunakan 1 sel kering.',
                            ],
                            'hint_level_1' => 'Ubah bilangan sel kering sahaja dan kekalkan 2 cabang mentol.',
                            'hint_level_2' => 'Lebih banyak sel kering membekalkan tenaga elektrik yang lebih besar kepada setiap cabang selari.',
                            'hint_level_3' => 'Tetapkan sel kering = 2 (mentol kekal 2), tutup suis, dan rekodkan nyalaan sebagai "Cerah / sederhana cerah".',
                        ],
                        [
                            'step' => 3,
                            'title' => 'Tambah kepada 3 Sel Kering',
                            'instruction' => 'Tambahkan lagi kepada 3 sel kering dalam litar selari dengan 2 mentol. Perhatikan dan rekodkan kecerahan mentol.',
                            'checkpoint' => [
                                'code' => 'E1.4-CP3',
                                'prompt' => 'Ujian manakah yang menunjukkan nyalaan mentol paling cerah?',
                                'expected' => 'Litar selari dengan 3 sel kering menghasilkan nyalaan mentol paling cerah.',
                            ],
                            'hint_level_1' => 'Bandingkan kecerahan antara 1, 2, dan 3 sel kering.',
                            'hint_level_2' => 'Semak bahawa kedua-dua mentol masih menyala sama cerah pada kedua-dua cabang.',
                            'hint_level_3' => 'Tetapkan sel kering = 3 (mentol kekal 2), tutup suis, dan rekodkan nyalaan sebagai "Paling cerah".',
                        ],
                        [
                            'step' => 4,
                            'title' => 'Lengkapkan Laporan Eksperimen',
                            'instruction' => 'Tulis hipotesis, kenal pasti semua pemboleh ubah, dan nyatakan kesimpulan berdasarkan pemerhatian kamu.',
                            'checkpoint' => [
                                'code' => 'E1.4-CP4',
                                'prompt' => 'Apakah kesimpulan tentang kesan bilangan sel kering dalam litar selari?',
                                'expected' => 'Semakin bertambah bilangan sel kering, semakin cerah nyalaan mentol dalam litar selari.',
                            ],
                            'hint_level_1' => 'Bandingkan corak keputusan ini dengan E1.2 — adakah arah perubahannya sama?',
                            'hint_level_2' => 'Pemboleh ubah dimanipulasi: bilangan sel kering. Pemboleh ubah bergerak balas: kecerahan mentol. Pemboleh ubah dimalarkan: bilangan mentol dan jenis litar selari.',
                            'hint_level_3' => 'Kesimpulan: Semakin bertambah bilangan sel kering dalam litar selari, semakin cerah nyalaan mentol.',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'E1.5',
                'title' => 'Kesan Bilangan Mentol terhadap Kecerahan Mentol dalam Litar Selari',
                'sp_code' => '5.2.4',
                'template_type' => 'full_report',
                'intro_notes' => null,
                'experiment_notes' => 'Dalam eksperimen menarik ini, kamu akan menambah bilangan mentol (1, 2, dan 3 mentol) pada cabang-cabang selari sambil mengekalkan 2 sel kering. Berhati-hati semasa memerhati — adakah mentol menjadi semakin malap seperti dalam litar bersiri, atau kekal sama cerah?',
                'steps_json' => [
                    'circuit_type' => 'parallel',
                    'steps' => [
                        [
                            'step' => 1,
                            'title' => 'Uji 1 Mentol dalam Litar Selari',
                            'instruction' => 'Bina litar selari dengan 2 sel kering dan 1 mentol dahulu. Tutup suis dan perhatikan kecerahan mentol tersebut.',
                            'checkpoint' => [
                                'code' => 'E1.5-CP1',
                                'prompt' => 'Bagaimanakah tahap kecerahan 1 mentol dengan 2 sel kering?',
                                'expected' => 'Mentol menyala cerah.',
                            ],
                            'hint_level_1' => 'Mulakan dengan 1 cabang mentol dan 2 sel kering sebagai rujukan kecerahan.',
                            'hint_level_2' => 'Pastikan bilangan sel kering ditetapkan 2 biji sepanjang semua ujian.',
                            'hint_level_3' => 'Pilih Litar Selari, tetapkan sel kering = 2, mentol = 1, tutup suis, dan rekodkan nyalaan sebagai "Cerah".',
                        ],
                        [
                            'step' => 2,
                            'title' => 'Tambah Cabang Mentol Kedua',
                            'instruction' => 'Tambahkan mentol kedua pada cabang selari yang baharu (kekalkan 2 sel kering). Tutup suis dan bandingkan kecerahan kedua-dua mentol dengan Langkah 1.',
                            'checkpoint' => [
                                'code' => 'E1.5-CP2',
                                'prompt' => 'Adakah kecerahan mentol berkurang atau kekal sama apabila mentol kedua ditambah secara selari?',
                                'expected' => 'Kecerahan kedua-dua mentol kekal sama cerah seperti ujian 1 mentol.',
                            ],
                            'hint_level_1' => 'Perhatikan betul-betul — jangan keliru dengan keputusan litar bersiri!',
                            'hint_level_2' => 'Setiap cabang selari menerima tenaga elektrik terus daripada 2 sel kering secara berasingan.',
                            'hint_level_3' => 'Tetapkan sel kering = 2, mentol = 2 dalam litar selari, tutup suis, dan rekodkan kecerahan sebagai "Kekal sama cerah".',
                        ],
                        [
                            'step' => 3,
                            'title' => 'Tambah Cabang Mentol Ketiga',
                            'instruction' => 'Tambahkan mentol ketiga pada cabang selari ketiga (kekalkan 2 sel kering). Tutup suis dan perhatikan semua mentol.',
                            'checkpoint' => [
                                'code' => 'E1.5-CP3',
                                'prompt' => 'Apakah yang kamu perhatikan pada ketiga-tiga mentol dalam litar selari ini?',
                                'expected' => 'Ketiga-tiga mentol masih menyala sama cerah (tidak berubah/kekal sama).',
                            ],
                            'hint_level_1' => 'Bandingkan cahaya setiap mentol dengan ujian 1 mentol dan 2 mentol.',
                            'hint_level_2' => 'Kerana setiap mentol mempunyai laluan elektrik sendiri, penambahan cabang mentol tidak memalapkan mentol lain.',
                            'hint_level_3' => 'Tetapkan sel kering = 2, mentol = 3 dalam litar selari, tutup suis, dan rekodkan nyalaan sebagai "Kekal sama cerah".',
                        ],
                        [
                            'step' => 4,
                            'title' => 'Rumuskan Keistimewaan Litar Selari',
                            'instruction' => 'Lengkapkan laporan eksperimen kamu dengan menyatakan pemboleh ubah serta kesimpulan tentang kesan bilangan mentol dalam litar selari.',
                            'checkpoint' => [
                                'code' => 'E1.5-CP4',
                                'prompt' => 'Apakah kesimpulan eksperimen ini?',
                                'expected' => 'Apabila bilangan mentol bertambah dalam litar selari, kecerahan setiap mentol kekal sama.',
                            ],
                            'hint_level_1' => 'Bandingkan keputusan E1.5 ini dengan E1.3 (litar bersiri) untuk memahami kelebihan litar selari di rumah kita.',
                            'hint_level_2' => 'Pemboleh ubah dimanipulasi ialah bilangan mentol; pemboleh ubah bergerak balas ialah kecerahan mentol; pemboleh ubah dimalarkan ialah bilangan sel kering dan jenis litar.',
                            'hint_level_3' => 'Kesimpulan: Pertambahan bilangan mentol dalam litar selari tidak mengubah kecerahan mentol — semua mentol kekal menyala sama cerah.',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'E1.6',
                'title' => 'Kesan Buka dan Tutup Suis terhadap Nyalaan Mentol dalam Litar Bersiri dan Litar Selari',
                'sp_code' => '5.2.6, 5.2.7',
                'template_type' => 'short_report',
                'intro_notes' => null,
                'experiment_notes' => 'Dalam aktiviti ini, kamu akan menyiasat faktor yang berlaku apabila satu suis dibuka (dimatikan) atau ditutup (dihidupkan) dalam litar bersiri dan litar selari. Kamu akan faham mengapa lampu di bilik-bilik rumah kita disambung secara selari!',
                'steps_json' => [
                    'circuit_type' => 'comparison',
                    'steps' => [
                        [
                            'step' => 1,
                            'title' => 'Uji Suis dalam Litar Bersiri',
                            'instruction' => 'Dalam litar bersiri dengan 2 mentol dan 2 suis (S1 dan S2), tutup kedua-dua suis dahulu. Kemudian buka suis S1 sahaja dan perhatikan keadaan kedua-dua mentol.',
                            'checkpoint' => [
                                'code' => 'E1.6-CP1',
                                'prompt' => 'Apakah yang berlaku kepada Mentol 1 dan Mentol 2 apabila suis S1 dibuka dalam litar bersiri?',
                                'expected' => 'Kedua-dua mentol padam kerana satu-satunya laluan arus elektrik telah terputus.',
                            ],
                            'hint_level_1' => 'Ingat berapa banyak laluan arus elektrik yang wujud dalam litar bersiri.',
                            'hint_level_2' => 'Apabila satu suis dibuka dalam litar bersiri, arus tidak dapat melengkapkan pusingan litar.',
                            'hint_level_3' => 'Buka suis S1 dalam litar bersiri dan rekodkan: "Mentol 1 padam dan Mentol 2 juga padam".',
                        ],
                        [
                            'step' => 2,
                            'title' => 'Uji Suis Cabang dalam Litar Selari',
                            'instruction' => 'Dalam litar selari dengan 2 mentol (M1 pada cabang 1 dengan suis S1; M2 pada cabang 2 dengan suis S2), tutup semua suis dahulu. Kemudian buka suis S1 sahaja sambil mengekalkan S2 tertutup.',
                            'checkpoint' => [
                                'code' => 'E1.6-CP2',
                                'prompt' => 'Mentol manakah yang padam dan mentol manakah yang masih menyala apabila S1 dibuka?',
                                'expected' => 'Mentol 1 padam, manakala Mentol 2 masih terus menyala.',
                            ],
                            'hint_level_1' => 'Perhatikan sama ada cabang kedua masih mempunyai laluan tertutup ke sel kering.',
                            'hint_level_2' => 'Suis S1 hanya mengawal cabang Mentol 1; arus masih boleh mengalir melalui cabang Mentol 2.',
                            'hint_level_3' => 'Buka suis S1 sahaja dalam litar selari (S2 kekal tertutup) dan rekodkan: "Mentol 1 padam, Mentol 2 masih menyala".',
                        ],
                        [
                            'step' => 3,
                            'title' => 'Uji Suis Cabang Kedua dan Suis Utama',
                            'instruction' => 'Tutup semula S1 dan buka S2 sahaja, perhatikan nyalaan mentol. Jika litar mempunyai suis utama, buka suis utama dan perhatikan apa yang berlaku.',
                            'checkpoint' => [
                                'code' => 'E1.6-CP3',
                                'prompt' => 'Bagaimanakah keadaan mentol apabila S2 dibuka sahaja, berbanding apabila suis utama dibuka?',
                                'expected' => 'Apabila S2 dibuka sahaja, hanya Mentol 2 padam dan Mentol 1 kekal menyala; apabila suis utama dibuka, semua mentol padam.',
                            ],
                            'hint_level_1' => 'Kenal pasti suis yang mengawal satu cabang sahaja berbanding suis yang mengawal keseluruhan litar.',
                            'hint_level_2' => 'Membuka S2 memutuskan laluan cabang 2 sahaja, tetapi membuka suis utama memutuskan aliran dari sel kering ke semua cabang.',
                            'hint_level_3' => 'Uji S2 terbuka (M2 padam, M1 menyala) dan suis utama terbuka (semua mentol padam), kemudian catatkan kedua-dua pemerhatian.',
                        ],
                        [
                            'step' => 4,
                            'title' => 'Jawab Soalan Laporan Ringkas',
                            'instruction' => 'Lengkapkan laporan ringkas dengan membandingkan kesan membuka suis dalam kedua-dua litar serta kegunaan litar selari dalam kehidupan harian.',
                            'checkpoint' => [
                                'code' => 'E1.6-CP4',
                                'prompt' => 'Mengapakah peralatan elektrik di rumah dipasang secara litar selari?',
                                'expected' => 'Supaya setiap lampu atau alat elektrik boleh dihidupkan dan dimatikan secara berasingan tanpa mengganggu peralatan lain.',
                            ],
                            'hint_level_1' => 'Bayangkan apa terjadi di rumah jika lampu bilik tidur dimatikan lalu TV di ruang tamu turut terpadam.',
                            'hint_level_2' => 'Litar selari membolehkan setiap suis mengawal mentol pada cabangnya sendiri.',
                            'hint_level_3' => 'Tulis jawapan: Dalam litar bersiri, membuka satu suis memadamkan semua mentol; dalam litar selari, membuka suis cabang hanya memadamkan mentol pada cabang itu sahaja.',
                        ],
                    ],
                ],
            ],
        ];
    }
}
