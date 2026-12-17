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


        $existing = DB::table('LasisanasProgress')
            ->where('Lietotajs', $userId)
            ->where('Gramatas', $request->book_isbn)
            ->first();

        if ($existing) {

            DB::table('LasisanasProgress')
                ->where('LasisanasProgress_ID', $existing->LasisanasProgress_ID)
                ->update([

                    'pavadits_laiks_sekundes' => $existing->pavadits_laiks_sekundes + $request->time_spent_seconds,


                    'pabeigts' => $request->is_completed ? true : $existing->pabeigts,


                    'pasreizeja_lappuse' => $request->current_page,
                    'kopejais_lappusu_skaits' => $request->total_pages,
                    'updated_at' => now()
                ]);
        } else {

            DB::table('LasisanasProgress')->insert([
                'Lietotajs' => $userId,
                'Gramatas' => $request->book_isbn,
                'pasreizeja_lappuse' => $request->current_page,
                'kopejais_lappusu_skaits' => $request->total_pages,
                'pavadits_laiks_sekundes' => $request->time_spent_seconds,
                'pabeigts' => $request->is_completed ?? false,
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

        $progress = DB::table('LasisanasProgress')
            ->where('Lietotajs', $userId)
            ->where('Gramatas', $isbn)
            ->first();

        if ($progress) {
            return response()->json([
                'success' => true,
                'data' => [
                    'time_spent_seconds' => $progress->pavadits_laiks_sekundes,
                    'is_completed' => (bool) $progress->pabeigts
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
