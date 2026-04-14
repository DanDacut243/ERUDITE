<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AiInsight;
use App\Services\AIService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiInsightController extends Controller
{
    protected $aiService;

    public function __construct(AIService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Display a listing of AI insights for the authenticated user.
     */
    public function index(Request $request)
    {
        $insights = AiInsight::where('user_id', Auth::id())
                           ->orderBy('created_at', 'desc')
                           ->paginate($request->get('limit', 20));

        return response()->json([
            'data' => $insights->items(),
            'total' => $insights->total(),
            'page' => $insights->currentPage(),
            'limit' => $insights->perPage()
        ]);
    }

    /**
     * Generate new AI insights for the user.
     */
    public function generateInsights(Request $request)
    {
        try {
            $user = Auth::user();
            $insights = $this->aiService->generateLearningInsights($user);

            // Store generated insights
            $storedInsights = [];
            foreach ($insights as $type => $content) {
                $insight = AiInsight::create([
                    'user_id' => $user->id,
                    'insight_type' => $type,
                    'title' => $this->extractTitle($type, $content),
                    'description' => $this->extractDescription($content),
                    'recommendation' => $content,
                    'confidence_score' => $this->calculateConfidence($content),
                    'expires_at' => now()->addDays(7), // Insights expire after 7 days
                ]);

                $storedInsights[] = $insight;
            }

            return response()->json([
                'insights' => $storedInsights,
                'message' => 'AI insights generated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate AI insights: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark insight as actioned.
     */
    public function markAsActioned(Request $request, $id)
    {
        $insight = AiInsight::where('id', $id)
                           ->where('user_id', Auth::id())
                           ->firstOrFail();

        $insight->update([
            'is_actioned' => true,
            'actioned_at' => now()
        ]);

        return response()->json([
            'insight' => $insight,
            'message' => 'Insight marked as actioned'
        ]);
    }

    /**
     * Get specific insight details.
     */
    public function show($id)
    {
        $insight = AiInsight::where('id', $id)
                           ->where('user_id', Auth::id())
                           ->firstOrFail();

        return response()->json($insight);
    }

    /**
     * Delete expired insights.
     */
    public function cleanupExpired()
    {
        $deleted = AiInsight::where('expires_at', '<', now())
                           ->delete();

        return response()->json([
            'deleted_count' => $deleted,
            'message' => 'Expired insights cleaned up successfully'
        ]);
    }

    /**
     * Extract title from insight content.
     */
    private function extractTitle($type, $content): string
    {
        $titles = [
            'pattern_analysis' => 'Learning Pattern Analysis',
            'recommendations' => 'Personalized Recommendations',
            'skill_gaps' => 'Skill Gap Analysis',
            'schedule_tips' => 'Study Schedule Optimization'
        ];

        return $titles[$type] ?? 'AI Learning Insight';
    }

    /**
     * Extract description from insight content.
     */
    private function extractDescription($content): string
    {
        if (is_string($content)) {
            return $content;
        }

        if (isset($content['description'])) {
            return $content['description'];
        }

        if (isset($content['recommendations'])) {
            return implode(', ', array_slice($content['recommendations'], 0, 3));
        }

        return 'Personalized AI-generated learning insight';
    }

    /**
     * Calculate confidence score for insight.
     */
    private function calculateConfidence($content): float
    {
        // Base confidence on content quality and completeness
        $confidence = 75.0; // Base confidence

        if (is_array($content)) {
            if (isset($content['recommendations']) && count($content['recommendations']) > 2) {
                $confidence += 10.0;
            }
            if (isset($content['data_points']) && count($content['data_points']) > 3) {
                $confidence += 10.0;
            }
        }

        return min($confidence, 95.0); // Cap at 95%
    }
}
