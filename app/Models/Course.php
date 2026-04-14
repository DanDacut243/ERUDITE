<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'short_description',
        'thumbnail_url',
        'instructor_id',
        'organization_id',
        'category_id',
        'difficulty_level',
        'duration_minutes',
        'price',
        'currency',
        'language',
        'status',
        'featured',
        'certificate_available',
        'auto_enrollment',
        'max_enrollments',
        'current_enrollments',
        'rating',
        'review_count',
        'ai_generated_content',
        'ai_assistance_level',
        'tags',
        'learning_objectives',
        'prerequisites',
        'settings',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'featured' => 'boolean',
        'certificate_available' => 'boolean',
        'auto_enrollment' => 'boolean',
        'ai_generated_content' => 'boolean',
        'rating' => 'decimal:2',
        'price' => 'decimal:2',
        'tags' => 'array',
        'learning_objectives' => 'array',
        'prerequisites' => 'array',
        'settings' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($course) {
            if (empty($course->slug)) {
                $course->slug = Str::slug($course->title);
            }
        });

        static::updating(function ($course) {
            if ($course->isDirty('title') && empty($course->slug)) {
                $course->slug = Str::slug($course->title);
            }
        });
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function modules()
    {
        return $this->hasMany(Module::class)->orderBy('sort_order');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function assessments()
    {
        return $this->hasMany(Assessment::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function analytics()
    {
        return $this->hasMany(LearningAnalytics::class);
    }

    public function publishedModules()
    {
        return $this->modules()->where('is_published', true);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    public function scopeByDifficulty($query, $level)
    {
        return $query->where('difficulty_level', $level);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeFree($query)
    {
        return $query->where('price', 0);
    }

    public function scopePaid($query)
    {
        return $query->where('price', '>', 0);
    }

    public function getFormattedPriceAttribute()
    {
        return $this->currency . ' ' . number_format($this->price, 2);
    }

    public function getDurationHoursAttribute()
    {
        return round($this->duration_minutes / 60, 1);
    }

    public function getEnrollmentPercentageAttribute()
    {
        if ($this->max_enrollments) {
            return ($this->current_enrollments / $this->max_enrollments) * 100;
        }
        return 0;
    }

    public function isEnrollableBy(User $user)
    {
        if ($this->max_enrollments && $this->current_enrollments >= $this->max_enrollments) {
            return false;
        }

        if ($this->status !== 'published') {
            return false;
        }

        return !$this->enrollments()->where('user_id', $user->id)->exists();
    }

    public function updateRating()
    {
        $this->rating = $this->reviews()->avg('rating') ?? 0;
        $this->review_count = $this->reviews()->count();
        $this->save();
    }
}
