<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PartnerModuleProgress;
use App\Models\PartnerTrainingModule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerTrainingController extends Controller
{
    /**
     * List all partner training LMS modules with current partner's progress.
     */
    public function modules(Request $request): JsonResponse
    {
        $user = $request->user();
        $modules = PartnerTrainingModule::with('category')
            ->orderBy('order', 'asc')
            ->get();

        $userProgress = PartnerModuleProgress::where('user_id', $user->id)
            ->get()
            ->keyBy('module_id');

        $mandatoryTotal = 0;
        $mandatoryPassed = 0;

        $modulesWithProgress = $modules->map(function ($mod) use ($userProgress, &$mandatoryTotal, &$mandatoryPassed) {
            $prog = $userProgress->get($mod->id);
            if ($mod->is_mandatory) {
                $mandatoryTotal++;
                if ($prog && $prog->quiz_passed) {
                    $mandatoryPassed++;
                }
            }

            return [
                'id' => $mod->id,
                'title' => $mod->title,
                'slug' => $mod->slug,
                'description' => $mod->description,
                'thumbnail_url' => $mod->thumbnail_url,
                'video_url' => $mod->video_url,
                'duration_minutes' => $mod->duration_minutes,
                'quiz_questions_count' => count($mod->quiz_questions ?? []),
                'quiz_questions' => $mod->quiz_questions,
                'passing_score' => $mod->passing_score,
                'order' => $mod->order,
                'is_mandatory' => (bool) $mod->is_mandatory,
                'is_watched' => (bool) ($prog?->is_watched ?? false),
                'quiz_score' => $prog?->quiz_score,
                'quiz_passed' => (bool) ($prog?->quiz_passed ?? false),
                'completed_at' => $prog?->completed_at,
            ];
        });

        $isCertified = ($mandatoryTotal > 0 && $mandatoryPassed >= $mandatoryTotal) || (bool) $user->training_completed;

        return response()->json([
            'modules' => $modulesWithProgress,
            'summary' => [
                'total_modules' => $modules->count(),
                'mandatory_total' => $mandatoryTotal,
                'mandatory_passed' => $mandatoryPassed,
                'is_certified' => $isCertified,
                'certificate_number' => $isCertified ? 'SKH-CERT-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT) : null,
                'partner_name' => $user->name,
            ],
        ]);
    }

    /**
     * Mark training video as watched.
     */
    public function completeVideo(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $module = PartnerTrainingModule::findOrFail($id);

        $progress = PartnerModuleProgress::updateOrCreate(
            [
                'user_id' => $user->id,
                'module_id' => $module->id,
            ],
            [
                'is_watched' => true,
            ]
        );

        return response()->json([
            'message' => 'Video marked as completed.',
            'progress' => $progress,
        ]);
    }

    /**
     * Submit answers for a module's quiz and evaluate score.
     */
    public function submitQuiz(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $module = PartnerTrainingModule::findOrFail($id);

        $data = $request->validate([
            'answers' => ['required', 'array'],
        ]);

        $questions = $module->quiz_questions ?? [];
        $totalQuestions = count($questions);

        if ($totalQuestions === 0) {
            $progress = PartnerModuleProgress::updateOrCreate(
                ['user_id' => $user->id, 'module_id' => $module->id],
                ['quiz_passed' => true, 'quiz_score' => 100, 'completed_at' => now()]
            );

            return response()->json([
                'message' => 'Module completed.',
                'quiz_passed' => true,
                'quiz_score' => 100,
            ]);
        }

        $correctCount = 0;
        $evaluations = [];

        foreach ($questions as $index => $q) {
            $userAns = $data['answers'][$index] ?? null;
            $correctAns = $q['correct_index'] ?? 0;
            $isCorrect = ($userAns !== null && (int) $userAns === (int) $correctAns);

            if ($isCorrect) {
                $correctCount++;
            }

            $evaluations[] = [
                'question_index' => $index,
                'question' => $q['question'],
                'user_answer' => $userAns,
                'correct_answer' => $correctAns,
                'is_correct' => $isCorrect,
                'explanation' => $q['explanation'] ?? null,
            ];
        }

        $scorePercentage = (int) round(($correctCount / $totalQuestions) * 100);
        $passed = $scorePercentage >= $module->passing_score;

        $progress = PartnerModuleProgress::updateOrCreate(
            ['user_id' => $user->id, 'module_id' => $module->id],
            [
                'is_watched' => true,
                'quiz_score' => $scorePercentage,
                'quiz_passed' => $passed,
                'completed_at' => $passed ? now() : null,
            ]
        );

        // Check if all mandatory modules are now passed
        $mandatoryModules = PartnerTrainingModule::where('is_mandatory', true)->pluck('id');
        $passedMandatory = PartnerModuleProgress::where('user_id', $user->id)
            ->whereIn('module_id', $mandatoryModules)
            ->where('quiz_passed', true)
            ->count();

        $allMandatoryPassed = ($mandatoryModules->count() > 0 && $passedMandatory >= $mandatoryModules->count());

        if ($allMandatoryPassed && ! $user->training_completed) {
            $user->update(['training_completed' => true]);
        }

        return response()->json([
            'message' => $passed ? 'Congratulations! You passed the quiz.' : 'You did not pass. Please review and try again.',
            'passed' => $passed,
            'score' => $scorePercentage,
            'passing_score' => $module->passing_score,
            'evaluations' => $evaluations,
            'all_mandatory_passed' => $allMandatoryPassed,
            'certificate_number' => $allMandatoryPassed ? 'SKH-CERT-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT) : null,
        ]);
    }
}
