<?php

namespace App\Services;

use App\Models\VoiceNote;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VoiceNoteService
{
    protected $disk = 'public';
    protected $path = 'voice-notes';

    /**
     * Save voice note
     */
    public function saveVoiceNote($file, $user, $noteable, $transcription = null)
    {
        // Generate unique filename
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        
        // Store file
        $filePath = Storage::disk($this->disk)->putFileAs(
            $this->path,
            $file,
            $filename
        );

        // Get file info
        $duration = $this->getAudioDuration($file);

        // Create voice note record
        $voiceNote = VoiceNote::create([
            'user_id' => $user->id,
            'noteable_id' => $noteable->id,
            'noteable_type' => get_class($noteable),
            'file_path' => $filePath,
            'file_type' => $file->getClientOriginalExtension(),
            'duration' => $duration,
            'transcription' => $transcription,
        ]);

        return $voiceNote;
    }

    /**
     * Get audio duration (in seconds)
     * Note: Requires ffmpeg to be installed on server
     */
    public function getAudioDuration($file)
    {
        try {
            $path = $file->getPathname();
            
            // Using ffmpeg command to get duration
            $output = shell_exec("ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1:noprint_wrappers=1 " . escapeshellarg($path) . " 2>&1");
            
            return (int) $output;
        } catch (\Exception $e) {
            return null; // Return null if ffmpeg not available
        }
    }

    /**
     * Delete voice note
     */
    public function deleteVoiceNote(VoiceNote $voiceNote)
    {
        // Delete file from storage
        Storage::disk($this->disk)->delete($voiceNote->file_path);
        
        // Delete record
        $voiceNote->delete();
    }

    /**
     * Get voice note URL
     */
    public function getVoiceNoteUrl(VoiceNote $voiceNote)
    {
        return Storage::disk($this->disk)->url($voiceNote->file_path);
    }

    /**
     * Transcribe voice note (Placeholder - can integrate with third-party API)
     */
    public function transcribeVoiceNote(VoiceNote $voiceNote)
    {
        // Placeholder for transcription logic
        // Can integrate with Google Speech-to-Text, Azure, AWS Transcribe, etc.
        
        return $voiceNote;
    }
}

















