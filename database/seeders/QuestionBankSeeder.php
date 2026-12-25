<?php

namespace Database\Seeders;

use App\Models\QuestionSet;
use Illuminate\Database\Seeder;

class QuestionBankSeeder extends Seeder
{
    public function run(): void
    {
        $sets = [
            // Listening reference sets (metadata only — no copyrighted content)
            [
                'skill' => 'listening',
                'set_code' => 'LIS-REF-01',
                'title' => 'Academic Listening Practice Set A (Reference)',
                'cefr_level' => 'B2',
                'ielts_band_hint' => 6.5,
                'source_type' => 'official_ref',
                'items' => [
                    ['part_or_task' => 'Parts 1-4', 'prompt_text' => 'Gunakan 1 set lengkap Listening (40 soal, 30 menit audio) dari sumber resmi gratis seperti British Council atau IELTS Ready. Catat nomor set dan sumber di form hasil.', 'min_words' => null],
                ],
            ],
            [
                'skill' => 'listening',
                'set_code' => 'LIS-REF-02',
                'title' => 'Academic Listening Practice Set B (Reference)',
                'cefr_level' => 'B2',
                'ielts_band_hint' => 7.0,
                'source_type' => 'official_ref',
                'items' => [
                    ['part_or_task' => 'Parts 1-4', 'prompt_text' => 'Gunakan set Listening berbeda dari siklus sebelumnya (40 soal, tanpa mengulang audio) untuk mencegah bias hafalan.', 'min_words' => null],
                ],
            ],
            // Reading reference sets
            [
                'skill' => 'reading',
                'set_code' => 'RED-REF-01',
                'title' => 'Academic Reading Practice Set A (Reference)',
                'cefr_level' => 'B2',
                'ielts_band_hint' => 6.5,
                'source_type' => 'official_ref',
                'items' => [
                    ['part_or_task' => 'Passages 1-3', 'prompt_text' => 'Gunakan 1 set lengkap Academic Reading (3 passages, 40 soal, 60 menit) tanpa kamus. Catat durasi tiap passage.', 'min_words' => null],
                ],
            ],
            [
                'skill' => 'reading',
                'set_code' => 'RED-REF-02',
                'title' => 'Academic Reading Practice Set B (Reference)',
                'cefr_level' => 'C1',
                'ielts_band_hint' => 7.0,
                'source_type' => 'official_ref',
                'items' => [
                    ['part_or_task' => 'Passages 1-3', 'prompt_text' => 'Gunakan set Academic Reading baru yang belum pernah dikerjakan di siklus sebelumnya (3 passages, 40 soal, 60 menit).', 'min_words' => null],
                ],
            ],
            // Writing original prompts — Set A
            [
                'skill' => 'writing',
                'set_code' => 'WRT-B2-01',
                'title' => 'Writing Set A — Higher Education & Digital Learning',
                'cefr_level' => 'B2',
                'ielts_band_hint' => 6.5,
                'source_type' => 'custom',
                'items' => [
                    [
                        'part_or_task' => 'task_1',
                        'prompt_text' => 'The summary data below shows the percentage of postgraduate students enrolled in three study modes at a regional university between 2015 and 2025: On-campus (2015: 78%, 2020: 52%, 2025: 44%), Hybrid (2015: 14%, 2020: 28%, 2025: 36%), and Fully Online (2015: 8%, 2020: 20%, 2025: 20%). Summarise the information by selecting and reporting the main features, and make comparisons where relevant.',
                        'min_words' => 150,
                    ],
                    [
                        'part_or_task' => 'task_2',
                        'prompt_text' => 'Some educators argue that universities should shift most theoretical lectures online to increase flexibility, while others believe in-person seminar rooms remain essential for critical thinking. Discuss both views and give your own opinion.',
                        'min_words' => 250,
                    ],
                ],
            ],
            // Writing original prompts — Set B
            [
                'skill' => 'writing',
                'set_code' => 'WRT-B2-02',
                'title' => 'Writing Set B — Urban Transit & Research Funding',
                'cefr_level' => 'B2',
                'ielts_band_hint' => 6.5,
                'source_type' => 'custom',
                'items' => [
                    [
                        'part_or_task' => 'task_1',
                        'prompt_text' => 'A municipal report compared commuter mode shares in a mid-sized city in 2014 and 2024: Private cars (2014: 58%, 2024: 41%), Public rail & bus (2014: 26%, 2024: 35%), Cycling (2014: 7%, 2024: 15%), and Walking (2014: 9%, 2024: 9%). Summarise the key changes and highlight notable comparisons.',
                        'min_words' => 150,
                    ],
                    [
                        'part_or_task' => 'task_2',
                        'prompt_text' => 'Governments often face pressure to fund applied technology research that delivers immediate economic returns rather than fundamental scientific inquiry. To what extent do you agree or disagree that applied research should receive the majority of public funding?',
                        'min_words' => 250,
                    ],
                ],
            ],
            // Speaking original sets — Set A
            [
                'skill' => 'speaking',
                'set_code' => 'SPK-B2-01',
                'title' => 'Speaking Set A — Academic Habits & Lifelong Learning',
                'cefr_level' => 'B2',
                'ielts_band_hint' => 6.5,
                'source_type' => 'custom',
                'items' => [
                    [
                        'part_or_task' => 'part_1',
                        'prompt_text' => '1) Do you prefer studying in the morning or at night? Why? 2) How do you usually organize your reading notes? 3) Have your study habits changed over the past few years?',
                        'min_words' => null,
                    ],
                    [
                        'part_or_task' => 'part_2',
                        'prompt_text' => 'Describe a complex concept or skill you learned recently. You should say: what it was, why you needed to learn it, what challenges you faced, and explain how you overcame them. (1 min prep, 2 min speak)',
                        'min_words' => null,
                    ],
                    [
                        'part_or_task' => 'part_3',
                        'prompt_text' => '1) How can universities help graduates adapt to rapidly changing industries? 2) Do you think self-directed learning is harder than classroom learning? 3) What role does academic discussion play in deepening understanding?',
                        'min_words' => null,
                    ],
                ],
            ],
            // Speaking original sets — Set B
            [
                'skill' => 'speaking',
                'set_code' => 'SPK-B2-02',
                'title' => 'Speaking Set B — Technology & Community Impact',
                'cefr_level' => 'B2',
                'ielts_band_hint' => 6.5,
                'source_type' => 'custom',
                'items' => [
                    [
                        'part_or_task' => 'part_1',
                        'prompt_text' => '1) What digital tools do you use daily for work or study? 2) Do you prefer reading physical books or digital articles? 3) How often do you take breaks from screens?',
                        'min_words' => null,
                    ],
                    [
                        'part_or_task' => 'part_2',
                        'prompt_text' => 'Describe a public service or community project that positively affected your neighborhood. You should say: what the project was, who was involved, how people responded, and explain why it was effective. (1 min prep, 2 min speak)',
                        'min_words' => null,
                    ],
                    [
                        'part_or_task' => 'part_3',
                        'prompt_text' => '1) How should cities balance automation with human-centered public services? 2) Why do some communities resist technological changes? 3) What ethical responsibilities do researchers have when publishing new findings?',
                        'min_words' => null,
                    ],
                ],
            ],
            // Academic readiness sets
            [
                'skill' => 'academic',
                'set_code' => 'ACA-B2-01',
                'title' => 'Academic Simulation Pack A — Sustainability & Data Literacy',
                'cefr_level' => 'B2',
                'ielts_band_hint' => 6.5,
                'source_type' => 'custom',
                'items' => [
                    ['part_or_task' => '6.1-6.6', 'prompt_text' => 'Pilih 1 artikel open-access bertema sustainability atau data literacy dari jurnal di bidang studi Anda dan satu klip kuliah seminar (5–7 menit tanpa subtitle) untuk menyelesaikan tugas 6.1–6.6.', 'min_words' => null],
                ],
            ],
            [
                'skill' => 'academic',
                'set_code' => 'ACA-B2-02',
                'title' => 'Academic Simulation Pack B — Public Policy & Innovation',
                'cefr_level' => 'C1',
                'ielts_band_hint' => 7.0,
                'source_type' => 'custom',
                'items' => [
                    ['part_or_task' => '6.1-6.6', 'prompt_text' => 'Pilih 1 artikel jurnal open-access bertema kebijakan publik atau inovasi dan satu kuliah tamu singkat untuk latihan note-taking, summary, paraphrasing, evaluasi kritis, dan Q&A spontan.', 'min_words' => null],
                ],
            ],
        ];

        foreach ($sets as $setData) {
            $items = $setData['items'];
            unset($setData['items']);

            $set = QuestionSet::query()->updateOrCreate(
                ['set_code' => $setData['set_code']],
                $setData,
            );

            if ($set->items()->count() === 0) {
                $set->items()->createMany($items);
            }
        }
    }
}
