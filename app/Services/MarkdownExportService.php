<?php

namespace App\Services;

use App\Models\AssessmentCycle;
use App\Models\DiagnosticReport;

class MarkdownExportService
{
    public function render(AssessmentCycle $cycle, DiagnosticReport $report): string
    {
        $lines = [
            "# BandPulse Diagnostic Report — Cycle #{$cycle->cycle_number}",
            '',
            "- **Judul:** {$cycle->title}",
            "- **Target Snapshot:** IELTS {$cycle->target_ielts_snapshot} / CEFR {$cycle->target_cefr_snapshot}",
            "- **Tanggal Generate:** {$report->generated_at}",
            '',
            '## 1. Executive Summary',
            $report->executive_summary ?? '-',
            '',
            '## 2. Proficiency Profile (EF SET)',
            '- Overall Score: '.($report->proficiency_profile_json['overall_score'] ?? 'Belum terukur'),
            '- CEFR Level: '.($report->proficiency_profile_json['overall_cefr'] ?? 'Belum terukur'),
            '',
            '## 3. IELTS Skill Profile',
            '> Estimasi diagnostik — cut-score resmi dapat berbeda antarset soal.',
            '',
            '| Skill | Estimasi Band | Catatan |',
            '| :--- | :--- | :--- |',
        ];

        foreach ($report->ielts_skill_profile_json['skills'] ?? [] as $skill => $info) {
            $band = $info['band'] !== null ? number_format((float) $info['band'], 1) : 'Partial / Belum Lengkap';
            $note = $info['note'] ?? ($info['is_overridden'] ?? false ? 'Manual Override' : '-');
            $lines[] = '| '.ucfirst($skill)." | {$band} | {$note} |";
        }

        $lines[] = '';
        $lines[] = '## 4. Grammar Mapping';
        foreach ($report->grammar_mapping_json ?? [] as $item) {
            $lines[] = "- **{$item['component_label']}:** `{$item['status']}` (bukti: {$item['evidence_count']})";
        }

        $lines[] = '';
        $lines[] = '## 5. Vocabulary Mapping';
        foreach ($report->vocabulary_mapping_json ?? [] as $item) {
            $lines[] = "- **{$item['component_label']}:** `{$item['status']}` (bukti: {$item['evidence_count']})";
        }

        $lines[] = '';
        $lines[] = '## 6. Academic Readiness (Benchmark 4.0/5.0)';
        $lines[] = '- Rata-rata: '.($report->academic_readiness_avg !== null ? number_format($report->academic_readiness_avg, 2).'/5.00' : 'Belum Lengkap');
        $lines[] = '- Indikator skor 1–3: '.($report->skills_1_to_3_count ?? 0).'/8';

        $lines[] = '';
        $lines[] = '## 7. Root Cause Analysis';
        $lines[] = '- Total Error Items: '.($report->root_cause_analysis_json['total_errors'] ?? 0);
        foreach ($report->root_cause_analysis_json['top_codes'] ?? [] as $code => $count) {
            $lines[] = "  - `{$code}`: {$count} kali";
        }

        $lines[] = '';
        $lines[] = '## 8. Gap & Priority Analysis';
        foreach ($report->gap_priority_json ?? [] as $item) {
            $gap = $item['gap'] !== null ? (string) $item['gap'] : 'N/A';
            $lines[] = "- **{$item['area']}** — Current: {$item['current']} | Target: {$item['target']} | Gap: {$gap} | Prioritas: {$item['priority']}";
        }

        $lines[] = '';
        $lines[] = '## 9. Personal Learning Roadmap (90 Hari)';
        foreach ($report->learning_roadmap_90d_json ?? [] as $phase) {
            $lines[] = "### {$phase['phase']}";
            $lines[] = "Fokus: {$phase['focus']}";
            foreach ($phase['actions'] ?? [] as $action) {
                $lines[] = "- {$action}";
            }
            $lines[] = '';
        }

        if ($report->custom_notes) {
            $lines[] = '## Catatan Kustom Pengguna';
            $lines[] = $report->custom_notes;
            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}
