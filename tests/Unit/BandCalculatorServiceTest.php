<?php

namespace Tests\Unit;

use App\Models\WritingAttempt;
use App\Services\BandCalculatorService;
use Tests\TestCase;

class BandCalculatorServiceTest extends TestCase
{
    public function test_efset_cefr_boundaries_have_no_gaps(): void
    {
        $calculator = new BandCalculatorService;

        $this->assertSame('A1', $calculator->mapEfsetToCefr(0.0));
        $this->assertSame('A1', $calculator->mapEfsetToCefr(30.0));
        $this->assertSame('A2', $calculator->mapEfsetToCefr(30.5));
        $this->assertSame('A2', $calculator->mapEfsetToCefr(40.0));
        $this->assertSame('B1', $calculator->mapEfsetToCefr(40.5));
        $this->assertSame('B2', $calculator->mapEfsetToCefr(55.0));
        $this->assertSame('C1', $calculator->mapEfsetToCefr(65.0));
        $this->assertSame('C2', $calculator->mapEfsetToCefr(70.5));
        $this->assertSame('C2', $calculator->mapEfsetToCefr(100.0));
    }

    public function test_ielts_raw_score_conversion_matches_academic_table(): void
    {
        $calculator = new BandCalculatorService;

        $this->assertSame(9.0, $calculator->convertRawScoreToBand('listening', 40));
        $this->assertSame(6.5, $calculator->convertRawScoreToBand('listening', 26));
        $this->assertSame(6.0, $calculator->convertRawScoreToBand('listening', 25));
        $this->assertSame(0.0, $calculator->convertRawScoreToBand('listening', 0));

        $this->assertSame(7.0, $calculator->convertRawScoreToBand('reading', 30));
        $this->assertSame(6.5, $calculator->convertRawScoreToBand('reading', 27));
        $this->assertSame(6.0, $calculator->convertRawScoreToBand('reading', 26));
        $this->assertSame(1.0, $calculator->convertRawScoreToBand('reading', 1));
    }

    public function test_half_band_rounding_rounds_25_and_75_up(): void
    {
        $calculator = new BandCalculatorService;

        $this->assertSame(6.5, $calculator->roundToHalfBand(6.25));
        $this->assertSame(7.0, $calculator->roundToHalfBand(6.75));
        $this->assertSame(6.0, $calculator->roundToHalfBand(6.24));
    }

    public function test_writing_composite_weights_task2_twice_task1(): void
    {
        $calculator = new BandCalculatorService;

        $task1 = new WritingAttempt(['estimated_band' => 6.0]);
        $task2 = new WritingAttempt(['estimated_band' => 7.5]);

        $this->assertSame(7.0, $calculator->calculateWritingComposite($task1, $task2));

        $task1Override = new WritingAttempt(['estimated_band' => 5.5, 'override_band' => 6.0]);
        $this->assertSame(7.0, $calculator->calculateWritingComposite($task1Override, $task2));
    }

    public function test_speaking_status_forces_partial_transcript_only_without_audio_or_human_review(): void
    {
        $calculator = new BandCalculatorService;

        $this->assertSame(
            'partial_transcript_only',
            $calculator->resolveSpeakingBandStatus(false, false, 6.0, 6.0, 6.0, 6.0),
        );
        $this->assertSame(
            'needs_audio_review',
            $calculator->resolveSpeakingBandStatus(true, false, 6.0, 6.0, null, 6.0),
        );
        $this->assertSame(
            'estimated',
            $calculator->resolveSpeakingBandStatus(true, false, 6.0, 6.0, 6.0, 6.0),
        );
        $this->assertSame(
            'verified',
            $calculator->resolveSpeakingBandStatus(false, true, 6.5, 6.5, 6.0, 6.5),
        );
    }
}
