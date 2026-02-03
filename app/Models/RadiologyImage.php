<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class RadiologyImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'radiology_result_id',
        'image_path',
        'original_filename',
        'file_type',
        'file_size',
        'dicom_uid',
        'series_description',
        'instance_number',
        'slice_thickness',
        'window_width',
        'window_center',
        'view_projection',
        'thumbnail_path',
        'is_primary',
        'sort_order',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'instance_number' => 'integer',
        'slice_thickness' => 'integer',
        'window_width' => 'integer',
        'window_center' => 'integer',
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
    ];

    // Relationships
    public function result()
    {
        return $this->belongsTo(RadiologyResult::class, 'radiology_result_id');
    }

    // Accessors
    public function getImageUrlAttribute()
    {
        if (!$this->image_path) {
            return null;
        }
        
        // Check if file exists
        if (Storage::disk('public')->exists($this->image_path)) {
            return Storage::disk('public')->url($this->image_path);
        }
        
        // Fallback: try direct asset path if storage link exists
        return asset('storage/' . $this->image_path);
    }

    public function getThumbnailUrlAttribute()
    {
        if ($this->thumbnail_path) {
            return Storage::disk('public')->url($this->thumbnail_path);
        }
        return $this->image_url;
    }
}




