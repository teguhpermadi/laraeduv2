<?php

namespace Tests\Unit;

use App\Enums\CategoryLegerEnum;
use App\Models\LegerWeight;
use App\Models\TeacherSubject;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class TeacherSubjectLegerScoreTest extends TestCase
{
    public function test_full_semester_average_includes_mid_score_when_available(): void
    {
        $teacherSubject = $this->teacherSubjectWithWeights(40, 30, 30);

        $result = $teacherSubject->calculateLegerScore(
            $this->studentCompetencies(60, 90, 80),
            CategoryLegerEnum::FULL_SEMESTER->value
        );

        $this->assertSame(75.0, $result['avg_score']);
    }

    public function test_full_semester_average_renormalizes_weights_when_all_mid_scores_are_zero(): void
    {
        $teacherSubject = $this->teacherSubjectWithWeights(40, 30, 30);

        $result = $teacherSubject->calculateLegerScore(
            $this->studentCompetencies(60, 0, 80),
            CategoryLegerEnum::FULL_SEMESTER->value
        );

        $this->assertSame(69.0, $result['avg_score']);
    }

    public function test_full_semester_fallback_average_ignores_zero_mid_scores(): void
    {
        $teacherSubject = $this->teacherSubjectWithWeights(0, 0, 0);

        $result = $teacherSubject->calculateLegerScore(
            $this->studentCompetencies(60, 0, 80),
            CategoryLegerEnum::FULL_SEMESTER->value
        );

        $this->assertSame(70.0, $result['avg_score']);
    }

    private function teacherSubjectWithWeights(int $daily, int $mid, int $final): TeacherSubject
    {
        $teacherSubject = new class extends TeacherSubject
        {
            public ?LegerWeight $testWeight = null;

            public function getActiveWeight(): ?LegerWeight
            {
                return $this->testWeight;
            }
        };

        $teacherSubject->testWeight = new LegerWeight([
            'daily_weight' => $daily,
            'mid_weight' => $mid,
            'final_weight' => $final,
        ]);

        return $teacherSubject;
    }

    private function studentCompetencies(int $dailyScore, int $midScore, int $finalScore): Collection
    {
        return new Collection([
            $this->competencyScore($dailyScore, false, 'daily'),
            $this->competencyScore($midScore, true, 'mid'),
            $this->competencyScore($finalScore, false, CategoryLegerEnum::FULL_SEMESTER->value),
        ]);
    }

    private function competencyScore(int $score, bool $isMid, string $code): object
    {
        return (object) [
            'score' => $score,
            'score_skill' => $score,
            'competency' => (object) [
                'half_semester' => $isMid,
                'code' => $code,
            ],
        ];
    }
}
