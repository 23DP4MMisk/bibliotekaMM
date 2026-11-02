<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReadingController extends Controller
{
    public function saveProgress(Request $request)
    {
        
        $request->validate([
            'book_isbn' => 'required|string',
            'current_page' => 'required|integer|min:1',
            'total_pages' => 'required|integer|min:1',
            'time_spent_seconds' => 'required|integer|min:0',
            'is_completed' => 'boolean' 
        ]);

        
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $token = str_replace('Bearer ', '', $authHeader);
        $userId = explode('_', $token)[0] ?? null;
        
        if (!$userId) {
            return response()->json(['error' => 'Invalid token'], 401);
        }

        
        $existing = DB::table('reading_progress')
            ->where('user_id', $userId)
            ->where('book_isbn', $request->book_isbn)
            ->first();

        if ($existing) {
            
            DB::table('reading_progress')
                ->where('id', $existing->id)
                ->update([
                    
                    'time_spent_seconds' => $existing->time_spent_seconds + $request->time_spent_seconds,
                    
                    
                    'is_completed' => $request->is_completed ? true : $existing->is_completed,
                    
                    
                    'current_page' => $request->current_page,
                    'total_pages' => $request->total_pages,
                    'updated_at' => now()
                ]);
        } else {
            
            DB::table('reading_progress')->insert([
                'user_id' => $userId,
                'book_isbn' => $request->book_isbn,
                'current_page' => $request->current_page,
                'total_pages' => $request->total_pages,
                'time_spent_seconds' => $request->time_spent_seconds,
                'is_completed' => $request->is_completed ?? false, 
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        return response()->json(['success' => true]);
    }

        public function getProgress(Request $request, $isbn)
    {
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $token = str_replace('Bearer ', '', $authHeader);
        $userId = explode('_', $token)[0] ?? null;

        $progress = DB::table('reading_progress')
            ->where('user_id', $userId)
            ->where('book_isbn', $isbn)
            ->first();

        if ($progress) {
            return response()->json([
                'success' => true,
                'data' => [
                    'time_spent_seconds' => $progress->time_spent_seconds,
                    'is_completed' => (bool) $progress->is_completed
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'time_spent_seconds' => 0,
                'is_completed' => false
            ]
        ]);
    }
    
}