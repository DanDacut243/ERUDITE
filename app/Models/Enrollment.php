<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrollment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'course_id',
        'completion_date',
        'progress_percentage',
        'last_accessed_at',
        'status',
        'certificate_url',
        'final_score',
        'ai_learning_path',
        'notes',
    ];

    protected $casts = [
        'completion_date' => 'datetime',
        'last_accessed_at' => 'datetime',
        'progress_percentage' => 'decimal:2',
        'final_score' => 'decimal:2',
        'ai_learning_path' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function moduleProgress()
    {
        return $this->hasMany(ModuleProgress::class);
    }

    public function assessmentSubmissions()
    {
        return $this->hasMany(AssessmentSubmission::class);
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeDropped($query)
    {
        return $query->where('status', 'dropped');
    }

    public function isCompleted()
    {
        return $this->status === 'completed' && $this->progress_percentage >= 100;
    }

    public function updateProgress()
    {
        $totalModules = $this->course->modules()->count();
        $completedModules = $this->moduleProgress()->where('status', 'completed')->count();
        
        if ($totalModules > 0) {
            $this->progress_percentage = ($completedModules / $totalModules) * 100;
        } else {
            $this->progress_percentage = 0;
        }

        if ($this->progress_percentage >= 100 && $this->status !== 'completed') {
            $this->status = 'completed';
            $this->completion_date = now();
        }

        $this->last_accessed_at = now();
        $this->save();
    }
}
