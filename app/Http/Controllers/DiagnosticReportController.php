<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGrammarVocabMappingRequest;
use App\Models\AssessmentCycle;
use App\Models\GrammarVocabularyMapping;
use App\Services\DiagnosticReportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DiagnosticReportController extends Controller
{
    public function show(AssessmentCycle $cycle): View
    {
        $cycle->load([
            'grammarVocabularyMappings',
            'diagnosticReport',
            'stageLogs',
            'speakingAttempts',
            'errorItems',
        ]);

        $evidenceSources = config('bandpulse.evidence_sources', []);
        $errorCountsByCode = $cycle->errorItems->groupBy('error_code')->map->count()->all();
        $evidenceSummaryByKey = [];
        foreach ($evidenceSources as $componentKey => $sourceMeta) {
            $matchedErrors = 0;
            foreach ($sourceMeta['error_codes'] ?? [] as $code) {
                $matchedErrors += (int) ($errorCountsByCode[$code] ?? 0);
            }
            $evidenceSummaryByKey[$componentKey] = [
                'stages' => $sourceMeta['stages'] ?? '-',
                'error_codes' => $sourceMeta['error_codes'] ?? [],
                'matched_errors' => $matchedErrors,
            ];
        }

        $maxMappingUpdatedAt = $cycle->grammarVocabularyMappings->max('updated_at');
        $reportGeneratedAt = $cycle->diagnosticReport?->generated_at;
        $isReportStale = $reportGeneratedAt !== null
            && $maxMappingUpdatedAt !== null
            && $maxMappingUpdatedAt->gt(Carbon::parse((string) $reportGeneratedAt));

        return view('reports.show', [
            'cycle' => $cycle,
            'report' => $cycle->diagnosticReport,
            'grammarMappings' => $cycle->grammarVocabularyMappings->where('domain', 'grammar')->values(),
            'vocabularyMappings' => $cycle->grammarVocabularyMappings->where('domain', 'vocabulary')->values(),
            'mappingStatuses' => config('bandpulse.mapping_statuses', []),
            'mappingRubric' => config('bandpulse.mapping_status_rubric', []),
            'evidenceSummaryByKey' => $evidenceSummaryByKey,
            'isReportStale' => $isReportStale,
            'benchmark' => (float) config('bandpulse.academic_readiness_benchmark', 4.0),
            'canFinalizeReport' => $cycle->areCoreStagesCompleted(),
        ]);
    }

    public function updateMappings(UpdateGrammarVocabMappingRequest $request, AssessmentCycle $cycle): RedirectResponse
    {
        foreach ($request->validated('mappings') as $item) {
            $evidenceCount = (int) $item['evidence_count'];
            $status = $evidenceCount === 0 ? 'belum_terukur' : $item['status'];

            $domain = $item['domain'];
            $key = $item['component_key'];
            $label = $domain === 'grammar'
                ? config("bandpulse.grammar_components.{$key}", $key)
                : config("bandpulse.vocabulary_components.{$key}", $key);

            GrammarVocabularyMapping::query()->updateOrCreate(
                [
                    'cycle_id' => $cycle->id,
                    'domain' => $domain,
                    'component_key' => $key,
                ],
                [
                    'component_label' => $label,
                    'status' => $status,
                    'evidence_count' => $evidenceCount,
                    'sample_notes' => $item['sample_notes'] ?? null,
                ],
            );
        }

        return back()->with('status', 'Pemetaan Grammar & Vocabulary berhasil disimpan.');
    }

    public function generate(AssessmentCycle $cycle, DiagnosticReportService $reportService): RedirectResponse
    {
        $reportService->generate($cycle, markCycleCompleted: true);

        return redirect()
            ->route('reports.show', ['cycle' => $cycle])
            ->with('status', 'Diagnostic Report (9 bagian) berhasil di-generate.');
    }

    public function updateNotes(Request $request, AssessmentCycle $cycle): RedirectResponse
    {
        $validated = $request->validate([
            'custom_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $report = $cycle->diagnosticReport;
        if (! $report) {
            return back()->with('warning', 'Generate laporan terlebih dahulu sebelum menyimpan catatan kustom.');
        }

        $report->update(['custom_notes' => $validated['custom_notes'] ?? null]);

        return back()->with('status', 'Catatan kustom laporan berhasil disimpan.');
    }

    public function export(AssessmentCycle $cycle, string $format): Response
    {
        $report = $cycle->diagnosticReport;
        if (! $report) {
            abort(404, 'Laporan diagnostik belum di-generate.');
        }

        if ($format === 'md') {
            $filename = "bandpulse-cycle-{$cycle->cycle_number}-report.md";

            return response($report->markdown_export ?? '', 200, [
                'Content-Type' => 'text/markdown; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        if ($format === 'json') {
            $filename = "bandpulse-cycle-{$cycle->cycle_number}-report.json";
            $payload = [
                'cycle_number' => $cycle->cycle_number,
                'title' => $cycle->title,
                'target_ielts_snapshot' => $cycle->target_ielts_snapshot,
                'target_cefr_snapshot' => $cycle->target_cefr_snapshot,
                'generated_at' => $report->generated_at,
                'executive_summary' => $report->executive_summary,
                'proficiency_profile' => $report->proficiency_profile_json,
                'ielts_skill_profile' => $report->ielts_skill_profile_json,
                'grammar_mapping' => $report->grammar_mapping_json,
                'vocabulary_mapping' => $report->vocabulary_mapping_json,
                'academic_readiness' => $report->academic_readiness_json,
                'root_cause_analysis' => $report->root_cause_analysis_json,
                'gap_priority' => $report->gap_priority_json,
                'learning_roadmap_90d' => $report->learning_roadmap_90d_json,
                'custom_notes' => $report->custom_notes,
            ];

            return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        abort(404);
    }
}
