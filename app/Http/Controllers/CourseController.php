<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\AIService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CourseController extends Controller
{
    protected $aiService;

    public function __construct(AIService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Display a listing of courses.
     */
    public function index(Request $request)
    {
        $query = Course::with(['instructor', 'category', 'enrollments']);

        // Apply filters
        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
        }

        if ($request->has('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->has('difficulty')) {
            $query->where('difficulty_level', $request->difficulty);
        }

        if ($request->has('featured')) {
            $query->where('featured', true);
        }

        if ($request->has('free')) {
            $query->where('price', 0);
        }

        $courses = $query->orderBy('created_at', 'desc')
                       ->paginate($request->get('limit', 20));

        return response()->json([
            'data' => $courses->items(),
            'total' => $courses->total(),
            'page' => $courses->currentPage(),
            'limit' => $courses->perPage()
        ]);
    }

    /**
     * Store a newly created course.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'difficulty_level' => 'required|in:beginner,intermediate,advanced,expert',
            'duration_minutes' => 'required|integer|min:15',
            'price' => 'required|numeric|min:0',
            'thumbnail_url' => 'nullable|url',
            'learning_objectives' => 'nullable|array',
            'prerequisites' => 'nullable|array',
            'tags' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $courseData = array_merge($request->all(), [
            'instructor_id' => Auth::id(),
            'slug' => $this->generateSlug($request->title),
            'status' => 'draft',
            'ai_generated_content' => false,
            'ai_assistance_level' => 'none'
        ]);

        $course = Course::create($courseData);

        return response()->json($course, 201);
    }

    /**
     * Generate course using AI
     */
    public function generateWithAI(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'target_audience' => 'required|string',
            'difficulty_level' => 'required|in:beginner,intermediate,advanced,expert',
            'duration_minutes' => 'required|integer|min:15|max:600',
            'category' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $aiContent = $this->aiService->generateCourse($request->all());

            $courseData = [
                'title' => $request->title,
                'description' => $request->description,
                'instructor_id' => Auth::id(),
                'slug' => $this->generateSlug($request->title),
                'difficulty_level' => $request->difficulty_level,
                'duration_minutes' => $request->duration_minutes,
                'price' => 0, // AI-generated courses start as free
                'status' => 'draft',
                'ai_generated_content' => true,
                'ai_assistance_level' => 'full',
                'learning_objectives' => $aiContent['objectives'] ?? [],
                'prerequisites' => $aiContent['prerequisites'] ?? [],
                'tags' => ['AI-generated'],
            ];

            $course = Course::create($courseData);

            // Create modules from AI content
            if (isset($aiContent['modules'])) {
                foreach ($aiContent['modules'] as $index => $moduleData) {
                    $course->modules()->create([
                        'title' => $moduleData['title'],
                        'description' => $moduleData['description'],
                        'sort_order' => $index + 1,
                        'duration_minutes' => $moduleData['duration_minutes'] ?? 30,
                        'content_type' => $moduleData['content_type'] ?? 'text',
                        'is_published' => false,
                        'ai_generated' => true,
                        'content_data' => $moduleData
                    ]);
                }
            }

            // Create assessments from AI content
            if (isset($aiContent['assessments'])) {
                foreach ($aiContent['assessments'] as $assessmentData) {
                    $course->assessments()->create([
                        'title' => $assessmentData['title'],
                        'description' => $assessmentData['description'],
                        'type' => $assessmentData['type'] ?? 'quiz',
                        'passing_score' => $assessmentData['passing_score'] ?? 70,
                        'is_published' => false,
                        'ai_generated' => true,
                        'settings' => $assessmentData
                    ]);
                }
            }

            return response()->json([
                'course' => $course->load(['modules', 'assessments']),
                'ai_content' => $aiContent,
                'message' => 'Course generated successfully with AI assistance'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate course with AI: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Enhance existing course with AI
     */
    public function enhanceWithAI(Request $request, $id)
    {
        $course = Course::findOrFail($id);

        // Check if user owns this course or is admin
        if ($course->instructor_id !== Auth::id() && !Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        try {
            $enhancements = $this->aiService->enhanceCourse($course);

            // Update course with AI enhancements
            $course->update([
                'ai_assistance_level' => 'enhanced',
                'ai_generated_content' => true
            ]);

            // Store enhancements for review
            $course->aiEnhancements()->create([
                'enhancement_data' => $enhancements,
                'applied' => false,
                'created_by' => Auth::id()
            ]);

            return response()->json([
                'course' => $course,
                'enhancements' => $enhancements,
                'message' => 'Course enhanced successfully with AI'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to enhance course with AI: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified course.
     */
    public function show($id)
    {
        $course = Course::with(['instructor', 'category', 'modules', 'assessments'])
                         ->findOrFail($id);

        return response()->json($course);
    }

    /**
     * Get course by slug
     */
    public function getBySlug($slug)
    {
        $course = Course::with(['instructor', 'category'])
                         ->where('slug', $slug)
                         ->firstOrFail();

        return response()->json($course);
    }

    /**
     * Update the specified course.
     */
    public function update(Request $request, $id)
    {
        $course = Course::findOrFail($id);

        // Check if user owns this course or is admin
        if ($course->instructor_id !== Auth::id() && !Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'category_id' => 'sometimes|required|exists:categories,id',
            'difficulty_level' => 'sometimes|required|in:beginner,intermediate,advanced,expert',
            'duration_minutes' => 'sometimes|required|integer|min:15',
            'price' => 'sometimes|required|numeric|min:0',
            'status' => 'sometimes|required|in:draft,published,archived',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $course->update($request->all());

        return response()->json($course);
    }

    /**
     * Remove the specified course.
     */
    public function destroy($id)
    {
        $course = Course::findOrFail($id);

        // Check if user owns this course or is admin
        if ($course->instructor_id !== Auth::id() && !Auth::user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $course->delete();

        return response()->json(['message' => 'Course deleted successfully']);
    }

    /**
     * Enroll user in course
     */
    public function enroll(Request $request, $id)
    {
        $course = Course::findOrFail($id);
        $user = Auth::user();

        // Check if already enrolled
        if ($course->enrollments()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Already enrolled in this course'], 400);
        }

        // Check course capacity
        if ($course->max_enrollments && $course->current_enrollments >= $course->max_enrollments) {
            return response()->json(['message' => 'Course is full'], 400);
        }

        $enrollment = $course->enrollments()->create([
            'user_id' => $user->id,
            'enrollment_date' => now(),
            'status' => 'active'
        ]);

        // Update course enrollment count
        $course->increment('current_enrollments');

        return response()->json([
            'enrollment' => $enrollment,
            'message' => 'Successfully enrolled in course'
        ]);
    }

    /**
     * Get course modules
     */
    public function getModules($id)
    {
        $course = Course::findOrFail($id);
        $modules = $course->modules()->orderBy('sort_order')->get();

        return response()->json($modules);
    }

    /**
     * Get course assessments
     */
    public function getAssessments($id)
    {
        $course = Course::findOrFail($id);
        $assessments = $course->assessments()->get();

        return response()->json($assessments);
    }

    /**
     * Display public courses
     */
    public function publicCourses(Request $request)
    {
        $query = Course::with(['instructor', 'category'])
                         ->where('status', 'published')
                         ->where('auto_enrollment', true);

        if ($request->has('featured')) {
            $query->where('featured', true);
        }

        $courses = $query->orderBy('created_at', 'desc')
                       ->paginate($request->get('limit', 12));

        return response()->json([
            'data' => $courses->items(),
            'total' => $courses->total(),
            'page' => $courses->currentPage(),
            'limit' => $courses->perPage()
        ]);
    }

    /**
     * Generate unique slug from title
     */
    private function generateSlug($title): string
    {
        $slug = strtolower(str_replace(' ', '-', $title));
        $originalSlug = $slug;
        $counter = 1;

        while (Course::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
