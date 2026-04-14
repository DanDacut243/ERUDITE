<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIService
{
    private $apiKey;
    private $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.openai.api_key');
        $this->baseUrl = 'https://api.openai.com/v1';
    }

    /**
     * Generate course content using AI
     */
    public function generateCourse(array $params): array
    {
        $prompt = $this->buildCoursePrompt($params);
        
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/chat/completions', [
                'model' => 'gpt-4',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an expert instructional designer and course creator. Create comprehensive, engaging course content following best practices in learning design.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'max_tokens' => 2000,
                'temperature' => 0.7,
            ]);

            $content = json_decode($response->body(), true)['choices'][0]['message']['content'];
            return $this->parseCourseContent($content, $params);

        } catch (\Exception $e) {
            Log::error('AI Course Generation Error: ' . $e->getMessage());
            throw new \Exception('Failed to generate course content using AI');
        }
    }

    /**
     * Enhance existing course with AI
     */
    public function enhanceCourse(Course $course): array
    {
        $prompt = $this->buildEnhancementPrompt($course);
        
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/chat/completions', [
                'model' => 'gpt-4',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an expert instructional designer. Analyze and enhance existing course content to improve engagement, learning outcomes, and accessibility.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'max_tokens' => 1500,
                'temperature' => 0.6,
            ]);

            $content = json_decode($response->body(), true)['choices'][0]['message']['content'];
            return $this->parseEnhancementContent($content);

        } catch (\Exception $e) {
            Log::error('AI Course Enhancement Error: ' . $e->getMessage());
            throw new \Exception('Failed to enhance course content using AI');
        }
    }

    /**
     * Generate learning insights for users
     */
    public function generateLearningInsights(User $user): array
    {
        $prompt = $this->buildInsightsPrompt($user);
        
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/chat/completions', [
                'model' => 'gpt-4',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an AI learning assistant. Analyze user learning patterns and provide personalized recommendations to improve learning outcomes.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'max_tokens' => 1000,
                'temperature' => 0.8,
            ]);

            $content = json_decode($response->body(), true)['choices'][0]['message']['content'];
            return $this->parseInsightsContent($content);

        } catch (\Exception $e) {
            Log::error('AI Insights Generation Error: ' . $e->getMessage());
            throw new \Exception('Failed to generate learning insights');
        }
    }

    private function buildCoursePrompt(array $params): string
    {
        return "Create a comprehensive course with the following specifications:
        
Title: {$params['title']}
Description: {$params['description']}
Target Audience: {$params['target_audience']}
Difficulty Level: {$params['difficulty_level']}
Duration: {$params['duration_minutes']} minutes
Category: {$params['category']}

Please generate:
1. Course objectives (3-5 specific, measurable learning outcomes)
2. Module structure (4-6 modules with logical progression)
3. Assessment strategy (quizzes, assignments, projects)
4. Interactive elements to enhance engagement
5. Prerequisites and recommended resources

Format the response as JSON with the following structure:
{
    \"objectives\": [...],
    \"modules\": [
        {
            \"title\": \"\",
            \"description\": \"\",
            \"duration_minutes\": 0,
            \"content_type\": \"\",
            \"learning_objectives\": [...]
        }
    ],
    \"assessments\": [
        {
            \"title\": \"\",
            \"type\": \"\",
            \"description\": \"\",
            \"passing_score\": 0
        }
    ],
    \"prerequisites\": [...],
    \"resources\": [...]
}";
    }

    private function buildEnhancementPrompt(Course $course): string
    {
        return "Analyze and enhance this course content:

Course Title: {$course->title}
Description: {$course->description}
Current Modules: " . $course->modules->pluck('title')->implode(', ') . "

Provide specific recommendations for:
1. Improving engagement and interactivity
2. Better learning progression and scaffolding
3. Additional assessment methods
4. Accessibility improvements
5. Multimedia integration suggestions
6. Personalization opportunities

Format as JSON with enhancement suggestions.";
    }

    private function buildInsightsPrompt(User $user): string
    {
        $enrollments = $user->enrollments()->with('course')->get();
        $completedCourses = $enrollments->where('status', 'completed')->count();
        $activeCourses = $enrollments->where('status', 'active')->count();
        $totalHours = $enrollments->sum(function ($enrollment) {
            return $enrollment->course->duration_minutes / 60;
        });

        return "Generate personalized learning insights for this user:

User Profile:
- Name: {$user->first_name} {$user->last_name}
- Role: {$user->role}
- Completed Courses: {$completedCourses}
- Active Courses: {$activeCourses}
- Total Learning Hours: {$totalHours}

Provide:
1. Learning pattern analysis
2. Recommended next courses
3. Study schedule optimization
4. Skill gap identification
5. Personalized learning tips

Format as JSON with actionable insights.";
    }

    private function parseCourseContent(string $content, array $params): array
    {
        try {
            $parsed = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                // Fallback if JSON parsing fails
                return $this->generateFallbackContent($params);
            }
            return $parsed;
        } catch (\Exception $e) {
            return $this->generateFallbackContent($params);
        }
    }

    private function parseEnhancementContent(string $content): array
    {
        try {
            $parsed = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->generateFallbackEnhancements();
            }
            return $parsed;
        } catch (\Exception $e) {
            return $this->generateFallbackEnhancements();
        }
    }

    private function parseInsightsContent(string $content): array
    {
        try {
            $parsed = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->generateFallbackInsights();
            }
            return $parsed;
        } catch (\Exception $e) {
            return $this->generateFallbackInsights();
        }
    }

    private function generateFallbackContent(array $params): array
    {
        return [
            'objectives' => [
                'Understand the fundamental concepts of ' . $params['title'],
                'Apply practical skills in real-world scenarios',
                'Demonstrate mastery through assessments'
            ],
            'modules' => [
                [
                    'title' => 'Introduction to ' . $params['title'],
                    'description' => 'Get started with the basics',
                    'duration_minutes' => $params['duration_minutes'] / 4,
                    'content_type' => 'video',
                    'learning_objectives' => ['Basic understanding', 'Key terminology']
                ],
                [
                    'title' => 'Core Concepts',
                    'description' => 'Deep dive into main topics',
                    'duration_minutes' => $params['duration_minutes'] / 4,
                    'content_type' => 'interactive',
                    'learning_objectives' => ['Detailed understanding', 'Practical application']
                ]
            ],
            'assessments' => [
                [
                    'title' => 'Knowledge Check',
                    'type' => 'quiz',
                    'description' => 'Test your understanding',
                    'passing_score' => 70
                ]
            ],
            'prerequisites' => ['Basic computer skills'],
            'resources' => ['Course materials', 'Reference guides']
        ];
    }

    private function generateFallbackEnhancements(): array
    {
        return [
            'engagement' => [
                'Add interactive quizzes between modules',
                'Include real-world case studies',
                'Use multimedia elements'
            ],
            'progression' => [
                'Create clear learning paths',
                'Add prerequisite checking',
                'Provide progress feedback'
            ],
            'assessments' => [
                'Mix quiz types (multiple choice, short answer)',
                'Add peer review assignments',
                'Include practical projects'
            ]
        ];
    }

    private function generateFallbackInsights(): array
    {
        return [
            'pattern_analysis' => 'Consistent learning pattern detected',
            'recommendations' => [
                'Focus on courses with hands-on projects',
                'Schedule regular study sessions',
                'Join discussion forums for collaboration'
            ],
            'skill_gaps' => [
                'Consider advanced topics in current areas',
                'Explore related skill areas'
            ],
            'schedule_tips' => [
                'Best study times: Morning hours',
                'Recommended session length: 45-60 minutes'
            ]
        ];
    }
}
