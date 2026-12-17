<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lietotajs;
use App\Models\Gramata;
use App\Models\Zanrs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    /** Parbauda administratora tiesibas 
     * Kas dara: Parbauda, vai lietotajs ir admins
     * Kad izmantojas: Pirms katra admina darbibas
     * 
     * @param Request $request
     * @return bool true - ja ir admins, false - ja nav 
     */
    private function checkAdmin($request)
    {
        $user = $this->userFromToken($request);
        if (!$user || $user->loma !== 'admins') {
            Log::warning('checkAdmin failed', [
                'user_exists' => !!$user,
                'loma' => $user ? $user->loma : null
            ]);
            return false;
        }
        return true;
    }

    /** Iegūst lietotaja no tokena
     * Kas dara: Ņem lietotaja ID no tokena un atrod viņu datu bazē
     * Kad izmantojas: Visos metodus, kur nepieciešams lietotajs
     * Tokena forma: 'ID_laiks'(piemeram, '15_20260301')
     */
    private function userFromToken(Request $request)
    {
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return null;
        }

        $token = str_replace('Bearer ', '', $authHeader);
        $parts = explode('_', $token);         
        $userId = $parts[0] ?? null;
        if (!$userId) {
            return null;
        }

        return Lietotajs::where('kodsID', $userId)->first();
    }

    /**  Admina statistika
     * Kas dara: Sāvac sistemu statistikas kopumu 
     * Kad izmantojas: Admin paneli
     * Kas atgriež:
     * totalViews - kopejas skatijuma skaits
     * totalDowloads - kopejas lejupielades skaits
     * totalbooks - kopejas gramatas skaits
     * averageViews - videjais skatijuma skaits uz gramatiem
     */
    public function getStats(Request $request)
 {
    if (!$this->checkAdmin($request)) {
        return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
    }

    $totalViews     = DB::table('Parskata')->sum('parskatas_skaits');
    $totalDownloads = DB::table('Lejupielade')->count();
    $totalBooks     = Gramata::count();
    $averageViews   = $totalBooks > 0 ? round($totalViews / $totalBooks, 1) : 0;

    return response()->json([
        'success' => true,
        'data'    => [
            'totalViews'     => $totalViews,
            'totalDownloads' => $totalDownloads,
            'totalBooks'     => $totalBooks,
            'averageViews'   => $averageViews,
        ]
    ]);
 }

    /** 
     * Iegūst visus lietotājus
     * Kas dara: Atgriež visus lietotājus, izņemot pašreizējo adminu
     * Kad izmantojas: Admin paneli, lietotāju pārvaldība
     * Kas atgriež: ID, lietotaja_vards, epasts, loma, status
    */
    public function getUsers(Request $request)
    {
        
        $authHeader = $request->header('Authorization');
        \Log::info('Auth header: ' . $authHeader);
        
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json([
                'success' => false,
                'message' => 'Nav Authorization header',
                'your_loma' => null
            ], 401);
        }
        
        $token = str_replace('Bearer ', '', $authHeader);
        \Log::info('Token: ' . $token);
        
        
        $tokenParts = explode('_', $token);
        $userId = $tokenParts[0] ?? null;
        
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Nederīgs tokena formāts',
                'your_loma' => null
            ], 401);
        }
        
        
        $user = \App\Models\Lietotajs::where('kodsID', $userId)->first();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Lietotājs nav atrasts',
                'your_loma' => null
            ], 401);
        }
        
        
        if ($user->status !== 'aktivs') {
            return response()->json([
                'success' => false,
                'message' => 'Lietotāja konts nav aktīvs',
                'your_loma' => $user->loma
            ], 403);
        }
        
        if ($user->loma !== 'admins') {
            return response()->json([
                'success' => false,
                'message' => 'Piekļuve liegta. Nepieciešama administratora tiesības.',
                'your_loma' => $user->loma
            ], 403);
        }
        
        try {
            $users = \App\Models\Lietotajs::select('kodsID', 'lietotaja_vards', 'epasts', 'loma', 'status', 'registresanas_datums')
                ->orderBy('registresanas_datums', 'desc')
                ->get();

            $users = $users->filter(function($u) use ($user) {
                return $u->kodsID !== $user->kodsID;
            });


            return response()->json([
                'success' => true,
                'data' => $users,
                'count' => count($users),
                'admin' => $user->lietotaja_vards
            ]);

        } catch (\Exception $e) {
            \Log::error('Error in getUsers: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lietotājus neizdevās ielādēt. Mēģiniet vēlreiz.',
                'your_loma' => $user->loma
            ], 500);
        }
    }
    
    /** 
      * blokē vai aktivizē lietotāju
      * Kas dara: Maina lietotāja statusu uz 'aktivs' vai 'blokets'
    */
    public function updateUserStatus(Request $request, $id)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Piekļuve liegta'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:aktivs,blokets'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = Lietotajs::where('kodsID', $id)->first();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lietotājs nav atrasts'
                ], 404);
            }

            $user->update(['status' => $request->status]);
            
            return response()->json([
                'success' => true,
                'message' => 'Lietotāja statuss veiksmīgi atjaunināts',
                'data' => $user
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lietotāja statusu neizdevās atjaunināt. Mēģiniet vēlreiz.'
            ], 500);
        }
    }

    /** 
     * Pievieno jaunu grāmatu
     * Kas dara: Pievieno jaunu grāmatu datu bāzē
     * Kad izmantojas: Admin paneli, gramatu pievienošanas forma
    */
    public function storeBook(Request $request)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $validator = Validator::make($request->all(), [
            'ISBN' => 'required|integer|unique:Gramata,ISBN',
            'nosaukums' => 'required|string|max:50',
            'autors' => ['required', 'string', 'max:255', 'regex:/^[^\d]*$/'],
            'gads' => 'nullable|string|size:4',
            'lapu_skaits' => 'nullable|integer|min:1',
            'apraksts' => 'nullable|string|max:1000',
            'Zanra_ID' => 'required|integer|exists:Zanrs,Zanra_ID',
            'Nodala_ID' => 'required|integer|exists:Nodala,Nodala_ID',
            'faila_pdf' => 'nullable|string|max:250',
            'vaku_attels' => 'nullable|string|max:250'
        ], $this->bookValidationMessages(), $this->bookValidationAttributes());

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $book = Gramata::create($request->all());
            
            $this->updateGenreBookCount($request->Zanra_ID);

            return response()->json([
                'success' => true,
                'message' => 'Grāmata veiksmīgi pievienota',
                'data' => $book
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Grāmatu neizdevās pievienot. Mēģiniet vēlreiz.'
            ], 500);
        }
    }

    /** 
     * Atjaunina grāmatas informāciju
     * Kas dara: Atjaunina grāmatas informāciju datu bāz
     * Kad izmantojas: Admin paneli, gramatu rediģēšanas forma
     */
    public function updateBook(Request $request, $isbn)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $book = Gramata::where('ISBN', $isbn)->first();
        
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Grāmata nav atrasta'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nosaukums' => 'sometimes|required|string|max:50',
            'autors' => ['sometimes', 'required', 'string', 'max:255', 'regex:/^[^\d]*$/'],
            'gads' => 'nullable|string|size:4',
            'lapu_skaits' => 'nullable|integer|min:1',
            'apraksts' => 'nullable|string|max:1000',
            'Zanra_ID' => 'sometimes|required|integer|exists:Zanrs,Zanra_ID',
            'Nodala_ID' => 'sometimes|required|integer|exists:Nodala,Nodala_ID',
            'faila_pdf' => 'nullable|string|max:250',
            'vaku_attels' => 'nullable|string|max:250'
        ], $this->bookValidationMessages(), $this->bookValidationAttributes());

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $oldGenreId = $book->Zanra_ID;
            $book->update($request->all());

            if ($oldGenreId != $book->Zanra_ID) {
                $this->updateGenreBookCount($oldGenreId);
                $this->updateGenreBookCount($book->Zanra_ID);
            } else {
                $this->updateGenreBookCount($book->Zanra_ID);
            }

            return response()->json([
                'success' => true,
                'message' => 'Grāmata veiksmīgi atjaunota',
                'data' => $book
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Grāmatas informāciju neizdevās atjaunināt. Mēģiniet vēlreiz.'
            ], 500);
        }
    }


    /**
     * Dzēš grāmatu pēc ISBN
     * Kas dara: Dzēš grāmatu no datu bāzes un atjaunina žanra grāmatu skaitu
     * Kad izmantojas: Admin paneli, gramatu dzēšanas funkcija
    */
    public function deleteBook(Request $request, $isbn)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $book = Gramata::where('ISBN', $isbn)->first();
        
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Grāmata nav atrasta'], 404);
        }

        try {
            $genreId = $book->Zanra_ID;
            $book->delete();
            
            $this->updateGenreBookCount($genreId);
            
            return response()->json([
                'success' => true,
                'message' => 'Grāmata veiksmīgi dzēsta'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Grāmatu neizdevās dzēst. Mēģiniet vēlreiz.'
            ], 500);
        }
    }

   /** 
    * Pievieno jaunu žanru
    * Kas dara: Pievieno jaunu žanru datu bāzē
    * Kad izmantojas: Admin paneli, žanru pievienošanas forma
   */
    public function storeGenre(Request $request)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $validator = Validator::make($request->all(), [
            'nosaukums' => 'required|string|max:40|unique:Zanrs,nosaukums',
            'Nodala' => 'required|integer|exists:Nodala,Nodala_ID'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $genre = Zanrs::create([
                'nosaukums' => $request->nosaukums,
                'Nodala' => $request->Nodala,
                'gramatu_skaits' => 0
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Žanrs veiksmīgi pievienots',
                'data' => $genre
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Žanru neizdevās pievienot. Mēģiniet vēlreiz.'
            ], 500);
        }
    }

   /** 
    * Gramatu redigešanas funkcija
    * Kas dara: Atjaunina žanra informāciju datu bāzē
    * Kad izmantojas: Admin paneli, žanru rediģēšanas forma
    */
    public function updateGenre(Request $request, $id)
    {

        \Log::info('Update genre request', [
         'id' => $id,
         'all_data' => $request->all(),
         'headers' => $request->headers->all()
        ]);


        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $genre = Zanrs::where('Zanra_ID', $id)->first();
        
        if (!$genre) {
            return response()->json(['success' => false, 'message' => 'Žanrs nav atrasts'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nosaukums' => 'sometimes|required|string|max:40|unique:Zanrs,nosaukums,' . $id . ',Zanra_ID',
            'Nodala' => 'sometimes|required|integer|exists:Nodala,Nodala_ID'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {

            $updateData = [];

             if ($request->has('nosaukums')) {
            $updateData['nosaukums'] = $request->nosaukums;
        }
        
            if ($request->has('Nodala_id')) {
                $updateData['Nodala'] = $request->Nodala_id;
            }
            
            \Log::info('Updating genre with data', ['updateData' => $updateData, 'genre_id' => $id]);
        
            
            $updated = Zanrs::where('Zanra_ID', $id)->update($updateData);
            
            \Log::info('Update result', ['updated_rows' => $updated]);
            
            
            $updatedGenre = Zanrs::where('Zanra_ID', $id)->first();
            \Log::info('Updated genre', ['updated_genre' => $updatedGenre]);
            
          if ($updated) {
                return response()->json([
                    'success' => true,
                    'message' => 'Žanrs veiksmīgi atjaunots',
                    'data' => $updatedGenre
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Netika veiktas izmaiņas'
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Žanra informāciju neizdevās atjaunināt. Mēģiniet vēlreiz.'
            ], 500);
        }
    }

    /**
     * Dzēš žanru pēc ID
     * Kas dara: Dzēš žanru no datu bāzes
     * Kad izmantojas: Admin paneli, žanru dzēšanas funkcija
     */
    public function deleteGenre(Request $request, $id)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $genre = Zanrs::where('Zanra_ID', $id)->first();
        
        if (!$genre) {
            return response()->json(['success' => false, 'message' => 'Žanrs nav atrasts'], 404);
        }

      

        try {
            Gramata::where('Zanra_ID', $id)->update(['Zanra_ID' => null]);

            $genre->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Žanrs veiksmīgi dzēsts'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Žanru neizdevās dzēst. Mēģiniet vēlreiz.'
            ], 500);
        }
    }

    /** 
     * Iegūst grāmatas statistiku pēc ISBN
     * Kas dara: Skaita grāmatas skatījumus un lejupielādes
     * Kad izmantojas: Admin paneli, grāmatu statistikas funkcija
    */
    public function bookStats(Request $request, $isbn)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $book = Gramata::with(['zanrs', 'nodala'])
            ->where('ISBN', $isbn)
            ->first();
        
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Grāmata nav atrasta'], 404);
        }
        
        $views = DB::table('Parskata')->where('Gramatas', $isbn)->sum('parskatas_skaits');

        $downloads = DB::table('Lejupielade')->where('Gramatas_ID', $isbn)->count();

        
    $stats = [
        'isbn' => $book->ISBN,
        'title' => $book->nosaukums,
        'author' => $book->autors,
        'views' => $views,
        'downloads' => $downloads,
        'genre' => $book->zanrs ? $book->zanrs->nosaukums : null,
        'nodala' => $book->nodala ? $book->nodala->tips : null,
    ];

    return response()->json([
        'data' => $stats
    ]);
       
    }

    /**
     * Iegūst lietotāju statistiku
     * Kas dara: Skaita kopējo lietotāju skaitu, aktīvos, bloķētos, adminus, reģistrētos klientus un viesus
    */
   public function userStats(Request $request)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $stats = [
            'total_users' => Lietotajs::count(),
            'active_users' => Lietotajs::where('status', 'aktivs')->count(),
            'blocked_users' => Lietotajs::where('status', 'blokets')->count(),
            'admins' => Lietotajs::where('loma', 'admins')->count(),
            'registered_clients' => Lietotajs::where('loma', 'registretajsklients')->count(),
            'guests' => Lietotajs::where('loma', 'viesis')->count(),
            'recent_registrations' => Lietotajs::where('registresanas_datums', '>=', now()->subDays(30))->count()
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

   /**
    * Atjaunina žanra grāmatu skaitu
    * Kas dara: Skaita grāmatas pēc žanra un atjaunina gramatu_skaits lauku
    * Kad izmantojas: Pēc grāmatu pievienošanas, dzēšanas vai rediģēšanas
    */
    private function updateGenreBookCount($genreId)
    {
        if (!$genreId) return;
        $count = Gramata::where('Zanra_ID', $genreId)->count();
        Zanrs::where('Zanra_ID', $genreId)->update(['gramatu_skaits' => $count]);
    }

    private function bookValidationMessages(): array
    {
        return [
            'required' => 'Lauks :attribute ir obligāts.',
            'integer' => 'Laukam :attribute jābūt veselam skaitlim.',
            'unique' => 'Lauks :attribute jau tiek izmantots.',
            'string' => 'Laukam :attribute jābūt tekstam.',
            'max.string' => 'Lauks :attribute nedrīkst pārsniegt :max rakstzīmes.',
            'size.string' => 'Laukam :attribute jābūt tieši :size rakstzīmēm garam.',
            'min.numeric' => 'Laukam :attribute jābūt vismaz :min.',
            'exists' => 'Izvēlētais :attribute nav atrasts.',
            'regex' => 'Lauka :attribute vērtība nav derīga.',
            'autors.regex' => 'Autora vārds nedrīkst saturēt ciparus.',
        ];
    }

    private function bookValidationAttributes(): array
    {
        return [
            'ISBN' => 'ISBN',
            'nosaukums' => 'grāmatas nosaukums',
            'autors' => 'autors',
            'gads' => 'izdošanas gads',
            'lapu_skaits' => 'lapu skaits',
            'apraksts' => 'apraksts',
            'Zanra_ID' => 'žanrs',
            'Nodala_ID' => 'nodaļa',
            'faila_pdf' => 'PDF fails',
            'vaku_attels' => 'vāka attēls',
        ];
    }

    /** 
     * Ieraksta lejupielādi datu bāzē
     * Kas dara: Ieraksta lejupielādi tabulā Lejupielade ar grāmatas ISBN un lietotāja ID
     * Kad izmantojas: Kad lietotājs lejupielādē grāmatu
    */
    public function trackDownload(Request $request, $isbn)
    {
        try {
            $user = $this->userFromToken($request);
            
            DB::table('Lejupielade')->insert([
                'Gramatas_ID' => $isbn,
                'Lietotaja_ID' => $user ? $user->kodsID : null,
                'laiks' => now()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Lejupielāde reģistrēta.'
            ]);
        } catch (\Exception $e) {
            Log::error('Error tracking download: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Lejupielādi neizdevās reģistrēt.'
            ], 500);
        }
    }

        
        public function getChartsData(Request $request)
    {
        if (!$this->checkAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Piekļuve liegta'], 403);
        }

        $days = $request->input('days', 30);

        
        $downloadsLastXDays = \DB::table('Lejupielade')
            ->select(\DB::raw('DATE(Datums) as date'), \DB::raw('count(*) as count'))
            ->where('Datums', '>=', now()->subDays($days)->toDateString())
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        
        $booksByGenre = \DB::table('Gramata')
            ->join('Zanrs', 'Gramata.Zanra_ID', '=', 'Zanrs.Zanra_ID')
            ->select('Zanrs.nosaukums as genre', \DB::raw('count(*) as count'))
            ->groupBy('Zanrs.nosaukums')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        
        $usersByMonth = \DB::table('Lietotajs')
            ->select(\DB::raw('DATE_FORMAT(registresanas_datums, "%Y-%m") as month'), \DB::raw('count(*) as count'))
            ->groupBy('month')
            ->orderBy('month')
            ->limit(6)
            ->get();
        
        
        $totalViews = \DB::table('Parskata')->sum('parskatas_skaits');
        $totalDownloads = \DB::table('Lejupielade')->count();
        $conversionRate = $totalViews > 0 ? round(($totalDownloads / $totalViews) * 100, 1) : 0;

        
        $topUsers = \DB::table('LietotajGramatas')
            ->join('Lietotajs', 'LietotajGramatas.Lietotajs', '=', 'Lietotajs.kodsID')
            ->select('Lietotajs.lietotaja_vards', 'Lietotajs.epasts', 'Lietotajs.foto', \DB::raw('count(*) as books_count'))
            ->groupBy('Lietotajs.kodsID', 'Lietotajs.lietotaja_vards', 'Lietotajs.epasts')
            ->orderByDesc('books_count')
            ->limit(5)
            ->get();

        
        $readingStats = \DB::table('LasisanasProgress')
            ->join('Gramata', 'LasisanasProgress.Gramatas', '=', 'Gramata.ISBN')
            ->select(
                'Gramata.nosaukums',
                'Gramata.lapu_skaits',
                \DB::raw('count(*) as total_started'),
                \DB::raw('sum(case when LasisanasProgress.pabeigts = 1 and LasisanasProgress.pavadits_laiks_sekundes >= ((COALESCE(Gramata.lapu_skaits, 100) / 2) * (CASE WHEN Gramata.Nodala_ID = 1 THEN 60 ELSE 30 END)) then 1 else 0 end) as total_completed'),
                \DB::raw('avg(LasisanasProgress.pasreizeja_lappuse) as avg_page_stopped'),
                \DB::raw('avg(LasisanasProgress.kopejais_lappusu_skaits) as avg_total_pages')
            )
            ->groupBy('Gramata.ISBN', 'Gramata.nosaukums', 'Gramata.lapu_skaits', 'Gramata.Nodala_ID')
            ->get();

        $completionStats = $readingStats->map(function ($item) {
            $item->completion_rate = $item->total_started > 0 
                ? round(($item->total_completed / $item->total_started) * 100, 1) 
                : 0;
            return $item;
        })->sortBy('completion_rate')->values();

        
        return response()->json([
            'success' => true,
            'downloads' => $downloadsLastXDays,
            'genres' => $booksByGenre,
            'users' => $usersByMonth,
            'conversion_rate' => $conversionRate,
            'top_users' => $topUsers,
            'completion_stats' => $completionStats
        ]);
    }

 



}