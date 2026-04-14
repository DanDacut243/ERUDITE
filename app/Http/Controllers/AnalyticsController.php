<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LearningAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /**
     * Get comprehensive dashboard analytics.
     */
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $organizationId = $request->get('organization_id');

        // Basic stats
        $totalUsers = User::when($organizationId, function ($query, $organizationId) {
                                return $query->where('organization_id', $organizationId);
                            })
                            ->count();

        $totalCourses = Course::when($organizationId, function ($query, $organizationId) {
                                return $query->where('organization_id', $organizationId);
                            })
                            ->count();

        $totalEnrollments = Enrollment::when($organizationId, function ($query, $organizationId) {
                                    return $query->whereHas('course', function ($courseQuery) use ($organizationId) {
                                        $courseQuery->where('organization_id', $organizationId);
                                    });
                                })
                                ->count();

        $completedCourses = Enrollment::when($organizationId, function ($query, $organizationId) {
                                        return $query->whereHas('course', function ($courseQuery) use ($organizationId) {
                                            $courseQuery->where('organization_id', $organizationId);
                                        });
                                    })
                                    ->where('status', 'completed')
                                    ->count();

        // Learning metrics
        $avgCompletionTime = Enrollment::when($organizationId, function ($query, $organizationId) {
                                            return $query->whereHas('course', function ($courseQuery) use ($organizationId) {
                                                $courseQuery->where('organization_id', $organizationId);
                                            });
                                        })
                                        ->whereNotNull('completion_date')
                                        ->selectRaw('AVG(DATEDIFF(completion_date, enrollment_date)) as avg_days')
                                        ->value('avg_days');

        $totalLearningHours = Enrollment::when($organizationId, function ($query, $organizationId) {
                                           return $query->whereHas('course', function ($courseQuery) use ($organizationId) {
                                               $courseQuery->where('organization_id', $organizationId);
                                           });
                                       })
                                       ->join('courses', 'enrollments.course_id', '=', 'courses.id')
                                       ->sum('courses.duration_minutes') / 60;

        // Recent activity
        $recentEnrollments = Enrollment::when($organizationId, function ($query, $organizationId) {
                                            return $query->whereHas('course', function ($courseQuery) use ($organizationId) {
                                                $courseQuery->where('organization_id', $organizationId);
                                            });
                                        })
                                        ->with('user', 'course')
                                        ->orderBy('enrollment_date', 'desc')
                                        ->limit(10)
                                        ->get();

        // Course performance
        $topCourses = Course::when($organizationId, function ($query, $organizationId) {
                                return $query->where('organization_id', $organizationId);
                            })
                            ->withCount('enrollments')
                            ->withCount(['enrollments' => function ($query) {
                                $query->where('status', 'completed');
                            }])
                            ->orderBy('enrollments_count', 'desc')
                            ->limit(5)
                            ->get();

        // User engagement metrics
        $activeUsersThisMonth = User::when($organizationId, function ($query, $organizationId) {
                                        return $query->where('organization_id', $organizationId);
                                    })
                                    ->whereHas('enrollments', function ($query) {
                                        $query->where('enrollment_date', '>=', now()->subMonth());
                                    })
                                    ->count();

        return response()->json([
            'overview' => [
                'total_users' => $totalUsers,
                'total_courses' => $totalCourses,
                'total_enrollments' => $totalEnrollments,
                'completed_courses' => $completedCourses,
                'completion_rate' => $totalEnrollments > 0 ? round(($completedCourses / $totalEnrollments) * 100, 2) : 0,
                'avg_completion_time_days' => round($avgCompletionTime ?? 0, 1),
                'total_learning_hours' => round($totalLearningHours, 1),
                'active_users_this_month' => $activeUsersThisMonth
            ],
            'recent_enrollments' => $recentEnrollments,
            'top_courses' => $topCourses,
            'generated_at' => now()->toISOString()
        ]);
    }

    /**
     * Get learning progress analytics.
     */
    public function learningProgress(Request $request)
    {
        $userId = $request->get('user_id', Auth::id());
        $courseId = $request->get('course_id');
        $organizationId = $request->get('organization_id');

        $query = Enrollment::with(['user', 'course'])
                           ->when($userId, function ($query, $userId) {
                               return $query->where('user_id', $userId);
                           })
                           ->when($courseId, function ($query, $courseId) {
                               return $query->where('course_id', $courseId);
                           })
                           ->when($organizationId, function ($query, $organizationId) {
                               return $query->whereHas('course', function ($courseQuery) use ($organizationId) {
                                   $courseQuery->where('organization_id', $organizationId);
                               });
                           });

        // Progress distribution
        $progressDistribution = $query->selectRaw('
                CASE 
                    WHEN progress_percentage >= 90 THEN "Nearly Complete (90-100%)"
                    WHEN progress_percentage >= 75 THEN "Advanced (75-89%)"
                    WHEN progress_percentage >= 50 THEN "Halfway (50-74%)"
                    WHEN progress_percentage >= 25 THEN "Started (25-49%)"
                    ELSE "Just Beginning (0-24%)"
                END as progress_range,
                COUNT(*) as count
            ')
            ->groupBy('progress_range')
            ->orderByRaw('MIN(progress_percentage)')
            ->get();

        // Time-based progress
        $progressOverTime = $query->selectRaw('
                DATE(enrollment_date) as enrollment_date,
                AVG(progress_percentage) as avg_progress,
                COUNT(*) as enrollment_count
            ')
            ->groupBy(DB::raw('DATE(enrollment_date)'))
            ->orderBy('enrollment_date', 'desc')
            ->limit(30)
            ->get();

        // Course completion trends
        $completionTrends = $query->whereNotNull('completion_date')
                               ->selectRaw('
                    DATE(completion_date) as completion_date,
                    COUNT(*) as completed_count,
                    AVG(DATEDIFF(completion_date, enrollment_date)) as avg_completion_days
                ')
                               ->groupBy(DB::raw('DATE(completion_date)'))
                               ->orderBy('completion_date', 'desc')
                               ->limit(90)
                               ->get();

        return response()->json([
            'progress_distribution' => $progressDistribution,
            'progress_over_time' => $progressOverTime,
            'completion_trends' => $completionTrends,
            'summary' => [
                'total_enrollments' => $query->count(),
                'avg_progress' => round($query->avg('progress_percentage'), 2),
                'completed_count' => $query->whereNotNull('completion_date')->count(),
                'currently_active' => $query->where('status', 'active')->count()
            ]
        ]);
    }

    /**
     * Get course statistics.
     */
    public function courseStats(Request $request)
    {
        $courseId = $request->get('course_id');
        $organizationId = $request->get('organization_id');

        $query = Course::when($courseId, function ($query, $courseId) {
                            return $query->where('id', $courseId);
                        })
                        ->when($organizationId, function ($query, $organizationId) {
                            return $query->where('organization_id', $organizationId);
                        })
                        ->with(['enrollments', 'instructor', 'category']);

        if ($courseId) {
            $course = $query->firstOrFail();
            
            // Detailed stats for specific course
            $enrollmentStats = $course->enrollments()
                                   ->selectRaw('
                            status,
                            COUNT(*) as count,
                            AVG(progress_percentage) as avg_progress,
                            AVG(CASE WHEN completion_date IS NOT NULL 
                                THEN DATEDIFF(completion_date, enrollment_date) 
                                ELSE NULL END) as avg_completion_days
                        ')
                                   ->groupBy('status')
                                   ->get();

            $progressByModule = DB::table('module_progress')
                                   ->join('modules', 'module_progress.module_id', '=', 'modules.id')
                                   ->join('enrollments', 'module_progress.enrollment_id', '=', 'enrollments.id')
                                   ->where('enrollments.course_id', $courseId)
                                   ->selectRaw('
                            modules.title as module_title,
                            AVG(module_progress.progress_percentage) as avg_progress,
                            COUNT(*) as learner_count,
                            AVG(module_progress.time_spent_minutes) as avg_time_spent
                        ')
                                   ->groupBy('modules.id', 'modules.title')
                                   ->orderBy('modules.sort_order')
                                   ->get();

            return response()->json([
                'course' => $course,
                'enrollment_stats' => $enrollmentStats,
                'module_performance' => $progressByModule,
                'summary' => [
                    'total_enrollments' => $course->enrollments->count(),
                    'completion_rate' => $this->calculateCompletionRate($course),
                    'avg_progress' => round($course->enrollments->avg('progress_percentage'), 2),
                    'avg_time_to_complete' => $this->calculateAvgCompletionTime($course)
                ]
            ]);
        }

        // General course statistics
        $courses = $query->get();
        $courseStats = $courses->map(function ($course) {
            return [
                'id' => $course->id,
                'title' => $course->title,
                'enrollment_count' => $course->enrollments_count ?? 0,
                'completion_rate' => $this->calculateCompletionRate($course),
                'avg_progress' => round($course->enrollments->avg('progress_percentage') ?? 0, 2),
                'rating' => $course->rating,
                'difficulty_level' => $course->difficulty_level
            ];
        });

        return response()->json([
            'courses' => $courseStats,
            'summary' => [
                'total_courses' => $courses->count(),
                'avg_completion_rate' => $courses->avg(function ($course) {
                    return $this->calculateCompletionRate($course);
                }),
                'total_enrollments' => $courses->sum('enrollments_count')
            ]
        ]);
    }

    /**
     * Track learning events for analytics.
     */
    public function trackEvent(Request $request)
    {
        $validator = validator($request->all(), [
            'event_type' => 'required|string|max:100',
            'course_id' => 'nullable|exists:courses,id',
            'module_id' => 'nullable|exists:modules,id',
            'event_data' => 'nullable|array',
            'session_id' => 'nullable|string|max:100'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $analytics = LearningAnalytics::create([
            'user_id' => Auth::id(),
            'course_id' => $request->get('course_id'),
            'event_type' => $request->get('event_type'),
            'event_data' => $request->get('event_data'),
            'session_id' => $request->get('session_id'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return response()->json([
            'analytics' => $analytics,
            'message' => 'Event tracked successfully'
        ]);
    }

    /**
     * Get engagement metrics.
     */
    public function engagementMetrics(Request $request)
    {
        $organizationId = $request->get('organization_id');
        $dateRange = $request->get('date_range', '30'); // days

        $startDate = now()->subDays($dateRange);

        // Daily active users
        $dailyActiveUsers = User::when($organizationId, function ($query, $organizationId) {
                                    return $query->where('organization_id', $organizationId);
                                })
                                ->whereHas('enrollments', function ($query) use ($startDate) {
                                    $query->where('enrollment_date', '>=', $startDate);
                                })
                                ->selectRaw('DATE(last_login_at) as date, COUNT(*) as active_users')
                                ->whereNotNull('last_login_at')
                                ->groupBy(DB::raw('DATE(last_login_at)'))
                                ->orderBy('date', 'desc')
                                ->limit($dateRange)
                                ->get();

        // Course engagement
        $courseEngagement = Course::when($organizationId, function ($query, $organizationId) {
                                    return $query->where('organization_id', $organizationId);
                                })
                                ->withCount(['enrollments' => function ($query) use ($startDate) {
                                    $query->where('enrollment_date', '>=', $startDate);
                                }])
                                ->withCount(['enrollments as completed_enrollments' => function ($query) {
                                    $query->where('status', 'completed');
                                }])
                                ->orderBy('enrollments_count', 'desc')
                                ->limit(10)
                                ->get();

        // Learning time distribution
        $learningTimeDistribution = DB::table('module_progress')
                                   ->join('enrollments', 'module_progress.enrollment_id', '=', 'enrollments.id')
                                   ->join('courses', 'enrollments.course_id', '=', 'courses.id')
                                   ->join('users', 'enrollments.user_id', '=', 'users.id')
                                   ->when($organizationId, function ($query, $organizationId) {
                                       return $query->where('users.organization_id', $organizationId);
                                   })
                                   ->where('enrollments.enrollment_date', '>=', $startDate)
                                   ->selectRaw('
                            HOUR(module_progress.created_at) as hour_of_day,
                            SUM(module_progress.time_spent_minutes) as total_minutes
                        ')
                                   ->groupBy(DB::raw('HOUR(module_progress.created_at)'))
                                   ->orderBy('hour_of_day')
                                   ->get();

        return response()->json([
            'daily_active_users' => $dailyActiveUsers,
            'course_engagement' => $courseEngagement,
            'learning_time_distribution' => $learningTimeDistribution,
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => now()->toDateString(),
                'days' => $dateRange
            ]
        ]);
    }

    /**
     * Generate custom report.
     */
    public function generateReport(Request $request)
    {
        $reportType = $request->get('report_type');
        $organizationId = $request->get('organization_id');

        switch ($reportType) {
            case 'completion_rates':
                return $this->generateCompletionReport($organizationId);
            
            case 'user_activity':
                return $this->generateUserActivityReport($organizationId);
            
            case 'course_performance':
                return $this->generateCoursePerformanceReport($organizationId);
            
            case 'learning_outcomes':
                return $this->generateLearningOutcomesReport($organizationId);
            
            default:
                return response()->json(['message' => 'Invalid report type'], 400);
        }
    }

    /**
     * Calculate completion rate for a course.
     */
    private function calculateCompletionRate($course): float
    {
        $totalEnrollments = $course->enrollments->count();
        $completedEnrollments = $course->enrollments->where('status', 'completed')->count();
        
        return $totalEnrollments > 0 ? round(($completedEnrollments / $totalEnrollments) * 100, 2) : 0;
    }

    /**
     * Calculate average completion time for a course.
     */
    private function calculateAvgCompletionTime($course): float
    {
        return $course->enrollments()
                   ->whereNotNull('completion_date')
                   ->selectRaw('AVG(DATEDIFF(completion_date, enrollment_date)) as avg_days')
                   ->value('avg_days') ?? 0;
    }

    /**
     * Generate completion rate report.
     */
    private function generateCompletionReport($organizationId)
    {
        $courses = Course::when($organizationId, function ($query, $organizationId) {
                            return $query->where('organization_id', $organizationId);
                        })
                        ->with(['enrollments', 'category'])
                        ->get();

        $reportData = $courses->map(function ($course) {
            return [
                'course_title' => $course->title,
                'category' => $course->category->name ?? 'Uncategorized',
                'total_enrollments' => $course->enrollments->count(),
                'completed_enrollments' => $course->enrollments->where('status', 'completed')->count(),
                'completion_rate' => $this->calculateCompletionRate($course),
                'avg_completion_days' => $this->calculateAvgCompletionTime($course)
            ];
        });

        return response()->json([
            'report_type' => 'completion_rates',
            'data' => $reportData,
            'generated_at' => now()->toISOString()
        ]);
    }

    /**
     * Generate user activity report.
     */
    private function generateUserActivityReport($organizationId)
    {
        $users = User::when($organizationId, function ($query, $organizationId) {
                          return $query->where('organization_id', $organizationId);
                      })
                      ->withCount(['enrollments' => function ($query) {
                          $query->where('enrollment_date', '>=', now()->subDays(30));
                      }])
                      ->withCount(['enrollments as completed_courses' => function ($query) {
                          $query->where('status', 'completed');
                      }])
                      ->orderBy('enrollments_count', 'desc')
                      ->limit(50)
                      ->get();

        return response()->json([
            'report_type' => 'user_activity',
            'data' => $users,
            'generated_at' => now()->toISOString()
        ]);
    }

    /**
     * Generate course performance report.
     */
    private function generateCoursePerformanceReport($organizationId)
    {
        $courses = Course::when($organizationId, function ($query, $organizationId) {
                            return $query->where('organization_id', $organizationId);
                        })
                        ->withCount('enrollments')
                        ->withCount(['enrollments as completed_enrollments' => function ($query) {
                            $query->where('status', 'completed');
                        }])
                        ->orderBy('enrollments_count', 'desc')
                        ->get();

        return response()->json([
            'report_type' => 'course_performance',
            'data' => $courses,
            'generated_at' => now()->toISOString()
        ]);
    }

    /**
     * Generate learning outcomes report.
     */
    private function generateLearningOutcomesReport($organizationId)
    {
        // This would include assessment scores, skill improvements, etc.
        // For now, return a placeholder
        return response()->json([
            'report_type' => 'learning_outcomes',
            'message' => 'Learning outcomes report coming soon',
            'generated_at' => now()->toISOString()
        ]);
    }
}
