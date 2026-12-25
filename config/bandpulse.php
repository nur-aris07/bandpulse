<?php

return [
    'academic_readiness_benchmark' => 4.0,
    'default_target_ielts' => 6.5,
    'default_target_cefr' => 'B2',
    'default_efset_cooldown_days' => 90,

    'storage' => [
        'backups_dir' => 'bandpulse/backups',
        'evidence_dir' => 'bandpulse/evidence',
    ],

    'stages' => [
        1 => [
            'name' => 'EF SET 4-Skill Baseline',
            'planned_minutes' => 90,
            'view' => 'stages.stage1-efset',
            'execution_mode' => 'external_hybrid',
            'action_hint' => 'Kerjakan tes di situs resmi EF SET, lalu kembali ke halaman ini untuk mencatat skor Anda.',
            'external_links' => [
                ['label' => 'Buka EF SET 4-Skill (efset.org)', 'url' => 'https://www.efset.org/'],
            ],
        ],
        2 => [
            'name' => 'Listening Lab',
            'planned_minutes' => 40,
            'view' => 'stages.stage2-listening',
            'execution_mode' => 'external_hybrid',
            'action_hint' => 'Gunakan set latihan Listening eksternal (tanpa mengulang audio), lalu catat jumlah benar & jenis kesalahan di BandPulse.',
            'external_links' => [
                ['label' => 'Latihan Listening (British Council)', 'url' => 'https://takeielts.britishcouncil.org/take-ielts/prepare/free-ielts-english-practice-tests/listening'],
            ],
        ],
        3 => [
            'name' => 'Reading Lab',
            'planned_minutes' => 70,
            'view' => 'stages.stage3-reading',
            'execution_mode' => 'external_hybrid',
            'action_hint' => 'Kerjakan 3 passage Academic Reading tanpa kamus, lalu catat durasi, skor benar, & kesalahan di BandPulse.',
            'external_links' => [
                ['label' => 'Latihan Reading (British Council)', 'url' => 'https://takeielts.britishcouncil.org/take-ielts/prepare/free-ielts-english-practice-tests/reading'],
            ],
        ],
        4 => [
            'name' => 'Writing Workspace',
            'planned_minutes' => 75,
            'view' => 'stages.stage4-writing',
            'execution_mode' => 'internal',
            'action_hint' => 'Dikerjakan langsung di aplikasi — prompt, timer, penghitung kata, dan penyimpanan otomatis tersedia di sini.',
            'external_links' => [],
        ],
        5 => [
            'name' => 'Speaking Logger',
            'planned_minutes' => 30,
            'view' => 'stages.stage5-speaking',
            'execution_mode' => 'external_hybrid',
            'action_hint' => 'Rekam suara Anda dengan perekam bawaan perangkat, lalu tempel transkrip dan referensi audio di halaman ini.',
            'external_links' => [],
        ],
        6 => [
            'name' => 'Academic Readiness',
            'planned_minutes' => 60,
            'view' => 'stages.stage6-academic',
            'execution_mode' => 'external_hybrid',
            'action_hint' => 'Pilih 1 jurnal open-access dan 1 klip kuliah tanpa subtitle, lalu selesaikan 6 tugas dan 8 penilaian di sini.',
            'external_links' => [],
        ],
        7 => [
            'name' => 'Diagnostic Report',
            'planned_minutes' => 25,
            'view' => 'reports.show',
            'execution_mode' => 'internal',
            'action_hint' => 'Dikerjakan langsung di aplikasi — tinjau pemetaan Grammar & Vocabulary lalu susun laporan akhir 9 bagian.',
            'external_links' => [],
        ],
    ],

    'stage0_checklist' => [
        'device_ready' => 'Laptop/komputer siap dengan baterai penuh atau terhubung charger',
        'headphone_audio' => 'Headphone/earphone berfungsi jernih untuk sesi audio',
        'mic_recorder' => 'Mikrofon/perekam suara lokal telah diuji untuk Speaking',
        'stable_browser' => 'Browser bersih tanpa ekstensi penerjemah atau auto-correct aktif',
        'timer_ready' => 'Timer aplikasi aktif dan notifikasi perangkat disenyapkan',
        'notes_stationery' => 'Kertas & alat tulis tersedia untuk catatan Listening/Academic',
        'no_assistive_tools' => 'Tidak membuka kamus, Google Translate, Grammarly, atau AI',
        'quiet_room' => 'Ruangan kondusif tanpa gangguan eksternal selama sesi',
        'archive_folder' => 'Folder arsip bukti lokal (screenshot EF SET & audio) telah disiapkan',
    ],

    'efset_cefr_ranges' => [
        ['min' => 0.0, 'max' => 30.0, 'cefr' => 'A1', 'inclusive_min' => true],
        ['min' => 30.0, 'max' => 40.0, 'cefr' => 'A2', 'inclusive_min' => false],
        ['min' => 40.0, 'max' => 50.0, 'cefr' => 'B1', 'inclusive_min' => false],
        ['min' => 50.0, 'max' => 60.0, 'cefr' => 'B2', 'inclusive_min' => false],
        ['min' => 60.0, 'max' => 70.0, 'cefr' => 'C1', 'inclusive_min' => false],
        ['min' => 70.0, 'max' => 100.0, 'cefr' => 'C2', 'inclusive_min' => false],
    ],

    'ielts_conversion' => [
        'listening' => [
            ['min' => 39, 'max' => 40, 'band' => 9.0],
            ['min' => 37, 'max' => 38, 'band' => 8.5],
            ['min' => 35, 'max' => 36, 'band' => 8.0],
            ['min' => 32, 'max' => 34, 'band' => 7.5],
            ['min' => 30, 'max' => 31, 'band' => 7.0],
            ['min' => 26, 'max' => 29, 'band' => 6.5],
            ['min' => 23, 'max' => 25, 'band' => 6.0],
            ['min' => 18, 'max' => 22, 'band' => 5.5],
            ['min' => 16, 'max' => 17, 'band' => 5.0],
            ['min' => 13, 'max' => 15, 'band' => 4.5],
            ['min' => 10, 'max' => 12, 'band' => 4.0],
            ['min' => 6, 'max' => 9, 'band' => 3.5],
            ['min' => 4, 'max' => 5, 'band' => 3.0],
            ['min' => 2, 'max' => 3, 'band' => 2.5],
            ['min' => 1, 'max' => 1, 'band' => 2.0],
            ['min' => 0, 'max' => 0, 'band' => 0.0],
        ],
        'reading' => [
            ['min' => 39, 'max' => 40, 'band' => 9.0],
            ['min' => 37, 'max' => 38, 'band' => 8.5],
            ['min' => 35, 'max' => 36, 'band' => 8.0],
            ['min' => 33, 'max' => 34, 'band' => 7.5],
            ['min' => 30, 'max' => 32, 'band' => 7.0],
            ['min' => 27, 'max' => 29, 'band' => 6.5],
            ['min' => 23, 'max' => 26, 'band' => 6.0],
            ['min' => 19, 'max' => 22, 'band' => 5.5],
            ['min' => 15, 'max' => 18, 'band' => 5.0],
            ['min' => 13, 'max' => 14, 'band' => 4.5],
            ['min' => 10, 'max' => 12, 'band' => 4.0],
            ['min' => 8, 'max' => 9, 'band' => 3.5],
            ['min' => 6, 'max' => 7, 'band' => 3.0],
            ['min' => 4, 'max' => 5, 'band' => 2.5],
            ['min' => 2, 'max' => 3, 'band' => 2.0],
            ['min' => 1, 'max' => 1, 'band' => 1.0],
            ['min' => 0, 'max' => 0, 'band' => 0.0],
        ],
    ],

    'error_codes' => [
        'listening' => [
            'L01' => 'Distractor / Self-Correction Trap — Terjebak ralat informasi pembicara',
            'L02' => 'Accent / Connected Speech Speed — Gagal menangkap aksen atau kecepatan bicara',
            'L03' => 'Spelling / Number / Plural Dictation — Salah ejaan, angka, tanggal, atau akhiran -s',
            'L04' => 'Unfamiliar Vocabulary / Idiom — Kosakata atau parafrasa audio tidak dikenali',
            'L05' => 'Signposting / Topic Transition Missed — Kehilangan penanda perpindahan soal',
            'L06' => 'Working Memory / Context Drift — Lupa konteks percakapan panjang (Part 3/4)',
            'L07' => 'Instruction / Word Limit Violation — Melanggar batas jumlah kata/angka instruksi',
            'L08' => 'Attention Drop / Listening Fatigue — Hilang konsentrasi di tengah audio',
            'L09' => 'Unanswered / Blank Guess — Tidak terjawab atau menebak tanpa petunjuk',
        ],
        'reading' => [
            'R01' => 'TFNG / YNNG Logic Trap — Tertukar antara False/No dan Not Given',
            'R02' => 'Synonym / Paraphrase Mismatch — Gagal mengenali padanan kata antara soal & teks',
            'R03' => 'Passage Time Misallocation — Kehabisan waktu di Passage 2/3',
            'R04' => 'Skimming / Scanning Misread — Membaca paragraf yang salah atau terlewat detail kunci',
            'R05' => 'Reference / Cohesion Tracking — Salah menafsirkan rujukan pronoun atau konjungsi',
            'R06' => 'Matching Headings / Information Distractor — Terjebak detail minor dibanding ide utama',
            'R07' => 'Academic Lexicon / Dense Syntax — Terhambat istilah akademik atau kalimat majemuk panjang',
            'R08' => 'Reading Stamina / Fatigue — Penurunan fokus pada teks panjang',
            'R09' => 'Unanswered / Rushed Guess — Soal kosong atau ditebak terburu-buru saat waktu habis',
        ],
        'writing' => [
            'W01' => 'Task Response / Overview Kurang Tajam',
            'W02' => 'Cohesion / Paragraphing Lemah',
            'W03' => 'Lexical Repetition / Register Kurang Akademik',
            'W04' => 'Complex Grammar / Clause Error',
            'W05' => 'Under Word Count / Time Pressure',
        ],
        'speaking' => [
            'S01' => 'Frequent Hesitation / Filler Overload',
            'S02' => 'Word Recall / Lexical Gap',
            'S03' => 'Tense / Agreement Slip Spontan',
            'S04' => 'Pronunciation / Intonation Clarity',
            'S05' => 'Underdeveloped Part 2/3 Argument',
        ],
        'academic' => [
            'A01' => 'Journal Structure / Abstract Misread',
            'A02' => 'Lecture Note-Taking Lag',
            'A03' => 'Patchwriting / Weak Paraphrase',
            'A04' => 'Unclear Critical Stance',
            'A05' => 'Spontaneous Q&A Freeze',
        ],
    ],

    'error_categories' => [
        'language_ability' => 'Kemampuan Bahasa',
        'test_technique' => 'Teknik Mengerjakan Tes',
        'fatigue' => 'Kelelahan / Fokus',
        'unknown' => 'Belum Teridentifikasi',
    ],

    'grammar_components' => [
        'tenses_aspect' => 'Tenses & Aspect Consistency',
        'agreement_articles' => 'Subject-Verb Agreement & Articles',
        'clauses_conditionals' => 'Complex Clauses & Conditionals',
        'passive_voice' => 'Passive Voice & Academic Agency',
        'punctuation_syntax' => 'Punctuation & Sentence Boundaries',
    ],

    'vocabulary_components' => [
        'academic_lexicon' => 'Academic Word List & Precision',
        'collocations' => 'Natural Collocations',
        'register_tone' => 'Formal Register & Hedging',
        'word_formation' => 'Word Formation & Derivatives',
        'paraphrase_range' => 'Paraphrasing & Synonym Range',
    ],

    'mapping_statuses' => [
        'menguasai' => 'Menguasai',
        'belum_konsisten' => 'Belum Konsisten',
        'perlu_pengembangan' => 'Perlu Pengembangan',
        'belum_terukur' => 'Belum Terukur',
    ],

    'mapping_status_rubric' => [
        'belum_terukur' => '0 sampel bukti teramati pada siklus ini (wajib tetap Belum Terukur).',
        'perlu_pengembangan' => '≥ 1 sampel bukti dengan pola kesalahan berulang/sistematis.',
        'belum_konsisten' => '≥ 1 sampel bukti dengan akurasi sebagian, namun masih muncul slip di konteks kompleks.',
        'menguasai' => '≥ 1 sampel bukti konsisten tepat dan natural di berbagai konteks akademik.',
    ],

    'evidence_sources' => [
        'tenses_aspect' => ['error_codes' => ['W04', 'S03'], 'stages' => 'Writing / Speaking'],
        'agreement_articles' => ['error_codes' => ['W04', 'S03'], 'stages' => 'Writing / Speaking'],
        'clauses_conditionals' => ['error_codes' => ['W04', 'R07'], 'stages' => 'Writing / Reading'],
        'passive_voice' => ['error_codes' => ['W04'], 'stages' => 'Writing'],
        'punctuation_syntax' => ['error_codes' => ['W02', 'W04'], 'stages' => 'Writing'],
        'academic_lexicon' => ['error_codes' => ['L04', 'R07', 'W03'], 'stages' => 'Listening / Reading / Writing'],
        'collocations' => ['error_codes' => ['W03', 'S02'], 'stages' => 'Writing / Speaking'],
        'register_tone' => ['error_codes' => ['W03'], 'stages' => 'Writing'],
        'word_formation' => ['error_codes' => ['L03', 'W03'], 'stages' => 'Listening / Writing'],
        'paraphrase_range' => ['error_codes' => ['R02', 'A03', 'W03'], 'stages' => 'Reading / Academic / Writing'],
    ],

    'academic_rubric' => [
        1 => 'Belum Mampu — Tidak dapat menyelesaikan tugas tanpa kamus/terjemahan; ide pokok tidak tertangkap.',
        2 => 'Sangat Terbatas — Hanya menangkap sebagian kecil informasi; banyak distorsi atau terhenti.',
        3 => 'Cukup (Perlu Penguatan) — Menyelesaikan tugas dasar tetapi lambat atau masih bergantung pada pola sederhana.',
        4 => 'Siap S2 (Benchmark) — Mandiri, akurat, dan terstruktur dalam batas waktu standar kuliah S2.',
        5 => 'Sangat Siap — Presisi akademik tinggi, kritis, dan spontan tanpa hambatan bermakna.',
    ],

    'academic_indicators_meta' => [
        'reading_comprehension' => ['source_task' => '6.1', 'error_codes' => ['A01'], 'skill_check' => 'reading'],
        'listening_comprehension' => ['source_task' => '6.2', 'error_codes' => ['A02'], 'skill_check' => 'listening'],
        'note_taking' => ['source_task' => '6.2', 'error_codes' => ['A02'], 'skill_check' => 'listening'],
        'summarising' => ['source_task' => '6.3', 'error_codes' => ['A03'], 'skill_check' => 'writing'],
        'paraphrasing' => ['source_task' => '6.4', 'error_codes' => ['A03'], 'skill_check' => 'writing'],
        'critical_thinking' => ['source_task' => '6.5', 'error_codes' => ['A04'], 'skill_check' => 'writing'],
        'academic_presentation' => ['source_task' => '6.6', 'error_codes' => ['A05'], 'skill_check' => 'speaking'],
        'spontaneous_qa' => ['source_task' => '6.6', 'error_codes' => ['A05'], 'skill_check' => 'speaking'],
    ],

    'academic_indicators' => [
        'reading_comprehension' => 'Academic Reading Comprehension',
        'listening_comprehension' => 'Lecture Listening Comprehension',
        'note_taking' => 'Structured Note-Taking',
        'summarising' => 'Academic Summarising',
        'paraphrasing' => 'Accurate Paraphrasing',
        'critical_thinking' => 'Critical Thinking & Synthesis',
        'academic_presentation' => 'Academic Presentation Delivery',
        'spontaneous_qa' => 'Spontaneous Academic Q&A',
    ],

    'academic_tasks' => [
        '6.1' => [
            'title' => 'Membaca Jurnal S2',
            'duration' => '15 mnt',
            'instructions' => 'Baca abstrak dan 1 bagian temuan dari artikel jurnal ilmiah di bidang studi Anda tanpa kamus. Catat pertanyaan riset, metodologi, dan 2 temuan utama.',
        ],
        '6.2' => [
            'title' => 'Kuliah Tanpa Subtitle & Note-Taking',
            'duration' => '10 mnt',
            'instructions' => 'Simak 1 klip kuliah akademik berdurasi 5–7 menit tanpa subtitle. Gunakan metode Cornell atau bullet hierarkis untuk menangkap poin inti dan contoh.',
        ],
        '6.3' => [
            'title' => 'Ringkasan Akademik (100–150 Kata)',
            'duration' => '10 mnt',
            'instructions' => 'Tulis ringkasan sepanjang 100–150 kata dari jurnal/kuliah sebelumnya menggunakan kalimat Anda sendiri tanpa menyalin kalimat utuh.',
        ],
        '6.4' => [
            'title' => 'Paraphrasing Akademik',
            'duration' => '8 mnt',
            'instructions' => 'Pilih 2 kalimat padat dari sumber jurnal lalu tulis ulang dengan struktur kalimat dan pilihan kata berbeda sambil mempertahankan makna asli.',
        ],
        '6.5' => [
            'title' => 'Opini & Argumen Kritis',
            'duration' => '10 mnt',
            'instructions' => 'Tulis 1 paragraf evaluasi kritis yang menyebutkan minimal 1 kekuatan, 1 keterbatasan bukti, dan implikasi praktis dari topik tersebut.',
        ],
        '6.6' => [
            'title' => 'Presentasi Singkat & Tanya Jawab Spontan',
            'duration' => '7 mnt',
            'instructions' => 'Rekam/sampaikan ringkasan temuan selama 2 menit dalam gaya seminar, lalu jawab secara spontan 2 pertanyaan lanjutan tanpa membaca naskah.',
        ],
    ],
];
